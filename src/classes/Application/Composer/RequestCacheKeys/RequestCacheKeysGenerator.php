<?php
/**
 * @package Application
 * @subpackage Composer
 */

declare(strict_types=1);

namespace Application\Composer\RequestCacheKeys;

use Application\Exception\ApplicationException;
use AppUtils\FileHelper\FolderInfo;
use Connectors\Request\BaseRequest;
use Connectors\Request\RequestCacheIdentity;
use PhpToken;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

/**
 * Build-time extraction of the request cache keys: writes the list of
 * hashed properties into every concrete {@see BaseRequest} subclass as
 * the generated constants {@see RequestCacheIdentity::CONSTANT_OWNER}
 * and {@see RequestCacheIdentity::CONSTANT_PROPERTIES}, so the request
 * identity is derived without reflection at runtime.
 *
 * The constants live between the {@see self::MARKER_START} and
 * {@see self::MARKER_END} marker comments, which are inserted at the
 * top of the class body when they are absent. Everything between the
 * markers is overwritten by each run; the rest of the file is never
 * touched. Only the source file of the class is modified, and only
 * when the generated content actually changed.
 *
 * Abstract classes, interfaces and anonymous classes are skipped:
 * they have no generated constants and cannot be hashed.
 *
 * Which properties take part is decided by the
 * {@see RequestCachePropertyResolver}.
 *
 * @package Application
 * @subpackage Composer
 * @see RequestCacheIdentity
 * @see RequestCachePropertyResolver
 */
class RequestCacheKeysGenerator
{
    public const int ERROR_CLASS_FILE_NOT_FOUND = 9991401;
    public const int ERROR_END_MARKER_MISSING = 9991402;
    public const int ERROR_CLASS_DECLARATION_NOT_FOUND = 9991403;
    public const int ERROR_WRITE_FAILED = 9991404;
    public const int ERROR_START_MARKER_MISSING = 9991405;
    public const int ERROR_ALIASED_REQUEST_CLASS = 9991406;

    public const string MARKER_START = '/* START CACHE HASH PROPERTIES */';
    public const string MARKER_END = '/* END CACHE HASH PROPERTIES */';

    private const string INDENT = '    ';

    /**
     * @var FolderInfo[]
     */
    private array $folders;
    private RequestCachePropertyResolver $resolver;

    /**
     * @var array<int,array{file:string,target:string,alias:string}> Aliased imports found by the last scan.
     */
    private array $aliases = array();

    /**
     * @param FolderInfo[] $folders The class folders to search (recursively) for request classes.
     */
    public function __construct(array $folders)
    {
        $this->folders = $folders;
        $this->resolver = new RequestCachePropertyResolver();
    }

    /**
     * Finds all classes in the folders that get generated constants.
     *
     * The folders are scanned as source text, following `extends` clauses
     * from the framework's request classes down by short class name, and only
     * the resulting candidates are loaded. Loading every class of a large
     * application just to check its parent would be slow and memory-hungry.
     * An import of a request class under a `use ... as` alias would hide
     * its subclasses from the scan, so it fails the build instead of
     * silently skipping them.
     *
     * @return class-string<BaseRequest>[]
     * @throws ApplicationException {@see self::ERROR_ALIASED_REQUEST_CLASS}
     */
    public function findClasses() : array
    {
        $declarations = $this->scanDeclarations();
        $known = array('BaseRequest' => true, 'MethodRequest' => true, 'URLRequest' => true);

        do
        {
            $added = false;

            foreach($declarations as $declaration)
            {
                if(isset($known[$declaration['parent']]) && !isset($known[$declaration['name']])) {
                    $known[$declaration['name']] = true;
                    $added = true;
                }
            }
        }
        while($added);

        foreach($this->aliases as $alias)
        {
            if(isset($known[$alias['target']])) {
                throw new ApplicationException(
                    sprintf(
                        'The request class [%s] is imported under the alias [%s] in [%s]. '.
                        'Subclasses of aliased request classes are not discovered, so their cache hash properties '.
                        'would not be generated. Import the class without an alias.',
                        $alias['target'],
                        $alias['alias'],
                        $alias['file']
                    ),
                    '',
                    self::ERROR_ALIASED_REQUEST_CLASS
                );
            }
        }

        $result = array();

        foreach($declarations as $declaration)
        {
            $class = $declaration['class'];

            if(isset($known[$declaration['name']]) && self::isGeneratable($class)) {
                $result[$class] = $class;
            }
        }

        ksort($result);

        return array_values($result);
    }

    /**
     * @return array<int,array{class:string,name:string,parent:string}> Class declarations that extend another class.
     */
    private function scanDeclarations() : array
    {
        $result = array();
        $this->aliases = array();

        foreach($this->folders as $folder)
        {
            if(!$folder->exists()) {
                continue;
            }

            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder->getPath(), RecursiveDirectoryIterator::SKIP_DOTS));

            foreach($files as $file)
            {
                if(!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                    continue;
                }

                $source = (string)file_get_contents($file->getPathname());

                if(preg_match_all('/^use\s+([\\\\\w]+)\s+as\s+(\w+)\s*;/m', $source, $aliasMatches, PREG_SET_ORDER))
                {
                    foreach($aliasMatches as $aliasMatch)
                    {
                        $parts = explode('\\', $aliasMatch[1]);

                        $this->aliases[] = array(
                            'file' => $file->getPathname(),
                            'target' => (string)end($parts),
                            'alias' => $aliasMatch[2]
                        );
                    }
                }

                if(!preg_match_all('/^[ \t]*(?:(?:final|abstract|readonly)\s+)*class\s+(\w+)\s+extends\s+([\\\\\w]+)/m', $source, $matches, PREG_SET_ORDER)) {
                    continue;
                }

                $namespace = '';

                if(preg_match('/^namespace\s+([\\\\\w]+)\s*;/m', $source, $nsMatch)) {
                    $namespace = $nsMatch[1].'\\';
                }

                foreach($matches as $match)
                {
                    $parts = explode('\\', $match[2]);

                    $result[] = array(
                        'class' => $namespace.$match[1],
                        'name' => $match[1],
                        'parent' => (string)end($parts)
                    );
                }
            }
        }

        return $result;
    }

    /**
     * Regenerates the constants of all request classes found in the folders.
     *
     * @return string[] The classes whose source file was changed.
     * @throws ApplicationException
     */
    public function generate() : array
    {
        $changed = array();

        foreach($this->findClasses() as $class)
        {
            if($this->processClass($class, true)) {
                $changed[] = $class;
            }
        }

        return $changed;
    }

    /**
     * Finds the classes whose generated constants are out of date
     * or missing, without touching any file.
     *
     * @return string[]
     * @throws ApplicationException
     */
    public function findOutdated() : array
    {
        $outdated = array();

        foreach($this->findClasses() as $class)
        {
            if($this->processClass($class, false)) {
                $outdated[] = $class;
            }
        }

        return $outdated;
    }

    /**
     * @param class-string $class
     * @param bool $write Whether to write the updated source file. When `false`, only reports whether it would change.
     * @return bool Whether the class source differs from the generated content.
     * @throws ApplicationException
     */
    public function processClass(string $class, bool $write) : bool
    {
        $reflection = new ReflectionClass($class);
        $file = $reflection->getFileName();

        if($file === false || !is_file($file)) {
            throw new ApplicationException(
                sprintf('Cannot generate the cache hash properties of [%s]: its source file was not found.', $class),
                '',
                self::ERROR_CLASS_FILE_NOT_FOUND
            );
        }

        $source = (string)file_get_contents($file);
        $updated = $this->applyBlock($source, $reflection->getShortName(), $this->renderBlock($class), $file);

        if($updated === $source) {
            return false;
        }

        if($write && file_put_contents($file, $updated) === false) {
            throw new ApplicationException(
                sprintf('Cannot generate the cache hash properties of [%s]: failed to write [%s].', $class, $file),
                '',
                self::ERROR_WRITE_FAILED
            );
        }

        return true;
    }

    /**
     * @param class-string $class
     */
    private static function isGeneratable(string $class) : bool
    {
        if($class === BaseRequest::class || !class_exists($class)) {
            return false;
        }

        $reflection = new ReflectionClass($class);

        return !$reflection->isAbstract() && !$reflection->isAnonymous();
    }

    /**
     * @param class-string $class
     */
    private function renderBlock(string $class) : string
    {
        $i = self::INDENT;
        $lines = array(
            self::MARKER_START,
            '/**',
            ' * Generated by `composer build` - do not edit. Marks the class that the',
            ' * property list belongs to, so a subclass without its own list is detected.',
            ' *',
            ' * @see '.'\\'.RequestCacheIdentity::class,
            ' */',
            'public const string '.RequestCacheIdentity::CONSTANT_OWNER.' = self::class;',
            '',
            '/**',
            ' * Generated by `composer build` - do not edit. The properties that make up',
            ' * the request\'s cache identity. Exclude a property with `#[ExcludeFromCacheHash]`.',
            ' *',
            ' * @var string[]',
            ' */',
            'public const array '.RequestCacheIdentity::CONSTANT_PROPERTIES.' = array('
        );

        foreach($this->resolver->resolve($class) as $key) {
            $lines[] = $i.self::quote($key).',';
        }

        $lines[] = ');';
        $lines[] = self::MARKER_END;

        // Blank lines stay free of indentation whitespace.
        return $i.str_replace("\n".$i."\n", "\n\n", implode("\n".$i, $lines));
    }

    private static function quote(string $value) : string
    {
        return "'".str_replace(array('\\', "'"), array('\\\\', "\\'"), $value)."'";
    }

    /**
     * @param string $source
     * @param string $shortName
     * @param string $block The rendered block, including the marker comments and the indentation of the first line.
     * @param string $file
     * @return string The source with the block replaced, or inserted at the top of the class body.
     * @throws ApplicationException
     */
    private function applyBlock(string $source, string $shortName, string $block, string $file) : string
    {
        list($bodyStart, $bodyEnd) = $this->findClassBody($source, $shortName, $file);

        $body = substr($source, $bodyStart, $bodyEnd - $bodyStart);

        $startPos = strpos($body, self::MARKER_START);
        $endPos = strpos($body, self::MARKER_END);

        if($startPos === false && $endPos === false)
        {
            if(trim($body) === '' && !str_contains($body, "\n")) {
                // A one-line empty body such as `{ }`: the block gets its own lines.
                return substr($source, 0, $bodyStart)."\n".$block."\n".substr($source, $bodyEnd);
            }

            // In an empty multi-line body, the closing brace already follows on its own line.
            $trailer = trim($body) === '' ? '' : "\n";

            return substr($source, 0, $bodyStart)."\n".$block.$trailer.substr($source, $bodyStart);
        }

        if($startPos === false) {
            throw new ApplicationException(
                sprintf('Start marker [%s] not found in [%s], but its end marker is present.', self::MARKER_START, $file),
                '',
                self::ERROR_START_MARKER_MISSING
            );
        }

        if($endPos === false || $endPos < $startPos) {
            throw new ApplicationException(
                sprintf('End marker [%s] not found after the start marker in [%s].', self::MARKER_END, $file),
                '',
                self::ERROR_END_MARKER_MISSING
            );
        }

        // Replace from the start of the first marker's indentation to the end of the last marker.
        $lineStart = strrpos(substr($body, 0, $startPos), "\n");
        $replaceFrom = $bodyStart + ($lineStart === false ? 0 : $lineStart + 1);
        $replaceTo = $bodyStart + $endPos + strlen(self::MARKER_END);

        return substr($source, 0, $replaceFrom).$block.substr($source, $replaceTo);
    }

    /**
     * Locates the body of the class declaration, so the markers
     * are only searched within the class itself.
     *
     * @return array{0:int,1:int} Byte offset right after the opening brace, and of the closing brace.
     * @throws ApplicationException
     */
    private function findClassBody(string $source, string $shortName, string $file) : array
    {
        $tokens = PhpToken::tokenize($source);
        $total = count($tokens);

        for($i = 0; $i < $total; $i++)
        {
            if(!$tokens[$i]->is(T_CLASS) || !$this->isDeclaration($tokens, $i, $shortName)) {
                continue;
            }

            for($open = $i; $open < $total && $tokens[$open]->text !== '{'; $open++);

            $depth = 0;

            for($j = $open; $j < $total; $j++)
            {
                $token = $tokens[$j];

                if($token->text === '{' || $token->is(array(T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES))) {
                    $depth++;
                } else if($token->text === '}') {
                    $depth--;

                    if($depth === 0) {
                        return array($tokens[$open]->pos + 1, $token->pos);
                    }
                }
            }
        }

        throw new ApplicationException(
            sprintf('The declaration of class [%s] was not found in [%s].', $shortName, $file),
            '',
            self::ERROR_CLASS_DECLARATION_NOT_FOUND
        );
    }

    /**
     * Whether the `class` keyword at the position declares the named class,
     * as opposed to `Foo::class`, an anonymous class or another class.
     *
     * @param PhpToken[] $tokens
     */
    private function isDeclaration(array $tokens, int $position, string $shortName) : bool
    {
        $previous = $this->neighbour($tokens, $position, -1);

        if($previous !== null && ($previous->is(T_DOUBLE_COLON) || $previous->is(T_NEW))) {
            return false;
        }

        $name = $this->neighbour($tokens, $position, 1);

        return $name !== null && $name->is(T_STRING) && $name->text === $shortName;
    }

    /**
     * @param PhpToken[] $tokens
     */
    private function neighbour(array $tokens, int $position, int $direction) : ?PhpToken
    {
        for($i = $position + $direction; isset($tokens[$i]); $i += $direction)
        {
            if(!$tokens[$i]->is(array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT))) {
                return $tokens[$i];
            }
        }

        return null;
    }
}
