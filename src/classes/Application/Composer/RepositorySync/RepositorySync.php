<?php
/**
 * @package Application
 * @subpackage Composer
 */

declare(strict_types=1);

namespace Application\Composer\RepositorySync;

use Application\Composer\BuildMessages;
use Throwable;

/**
 * Compares the `repositories` of the framework's `composer.json` with
 * those of a consuming application, and can bring the application's
 * `composer.json` up to date.
 *
 * Composer ignores the `repositories` of dependencies, so every consumer
 * has to replicate the framework's inline package definitions and VCS
 * entries. This class detects drift in two ways:
 *
 * - **Missing** entries: the framework has a repository the consumer lacks.
 * - **Changed** entries: both have it, but the definitions differ.
 *
 * Entries that only the consumer has are never touched. Only the
 * consumer's own `composer.json` is ever written, and only by
 * {@see self::sync()}; the check performed by {@see self::checkForBuild()}
 * is read-only.
 *
 * The class is deliberately independent of the application bootstrap, so
 * it can run from any Composer script.
 *
 * ## Usage in a consumer
 *
 * ```php
 * // In the consumer's build script:
 * RepositorySync::checkForBuild(__DIR__.'/../../../..');
 *
 * // As a standalone Composer script:
 * RepositorySync::runSync(__DIR__.'/../../../..');
 * ```
 *
 * @package Application
 * @subpackage Composer
 */
final class RepositorySync
{
    public const string BUILD_MESSAGE_SOURCE = 'FrameworkRepositories';
    public const string FRAMEWORK_VENDOR_PATH = 'vendor/mistralys/application_framework/composer.json';
    public const string SYNC_COMMAND = 'composer sync-framework-repositories';

    private string $frameworkFile;
    private string $consumerFile;

    /**
     * @param string $frameworkFile Path to the framework's `composer.json`.
     * @param string $consumerFile Path to the consuming application's `composer.json`.
     */
    public function __construct(string $frameworkFile, string $consumerFile)
    {
        $this->frameworkFile = $frameworkFile;
        $this->consumerFile = $consumerFile;
    }

    /**
     * Creates an instance for an application, using the framework
     * copy installed in its `vendor` folder.
     *
     * @param string $applicationRoot Folder that contains the application's `composer.json`.
     * @return self
     */
    public static function createForApplication(string $applicationRoot) : self
    {
        $root = rtrim($applicationRoot, '/\\');

        return new self(
            $root.'/'.self::FRAMEWORK_VENDOR_PATH,
            $root.'/composer.json'
        );
    }

    /**
     * Finds all entries in which the consumer deviates from the framework.
     *
     * @return list<RepositoryDifference>
     * @throws RepositorySyncException
     */
    public function getDifferences() : array
    {
        $framework = $this->readRepositories($this->frameworkFile);
        $consumer = $this->readRepositories($this->consumerFile);

        $differences = array();

        foreach($framework as $key => $definition)
        {
            if(!isset($consumer[$key])) {
                $differences[] = new RepositoryDifference(RepositoryDifference::TYPE_MISSING, $key, $definition, null);
                continue;
            }

            if(self::encodeInline($consumer[$key]) !== self::encodeInline($definition)) {
                $differences[] = new RepositoryDifference(RepositoryDifference::TYPE_CHANGED, $key, $definition, $consumer[$key]);
            }
        }

        return $differences;
    }

    public function hasDifferences() : bool
    {
        return !empty($this->getDifferences());
    }

    /**
     * Applies the framework's definitions to the consumer's `composer.json`:
     * missing entries are appended, changed entries are replaced in place.
     * The file is only written when the original formatting can be
     * reproduced exactly, so the resulting diff contains nothing but the
     * repository changes.
     *
     * @return list<RepositoryDifference> The applied differences; empty if the consumer was already in sync.
     * @throws RepositorySyncException
     */
    public function sync() : array
    {
        $differences = $this->getDifferences();

        if(empty($differences)) {
            return array();
        }

        $raw = $this->readFile($this->consumerFile);
        $data = $this->decodeObject($raw, $this->consumerFile);

        $indent = self::detectIndent($raw);

        // Safeguard: re-encoding the untouched data must reproduce the
        // file byte by byte, otherwise the rewrite would reformat it.
        if(self::encodeFile($data, $indent, $raw) !== $raw) {
            throw new RepositorySyncException(
                'The composer.json formatting cannot be reproduced; it was not modified.',
                sprintf(
                    'File: %s. Apply these repository entries manually:'.PHP_EOL.'%s',
                    $this->consumerFile,
                    implode(PHP_EOL, array_map(static fn(RepositoryDifference $d) : string => $d->getDetails(), $differences))
                ),
                RepositorySyncException::ERROR_FORMATTING_NOT_REPRODUCIBLE
            );
        }

        $repositories = (isset($data->repositories) && is_array($data->repositories)) ? $data->repositories : array();

        foreach($differences as $difference)
        {
            $entry = $this->toObject($difference->getFrameworkDefinition());
            $position = $this->findPosition($repositories, $difference->getKey());

            if($position !== null) {
                $repositories[$position] = $entry;
            } else {
                $repositories[] = $entry;
            }
        }

        $data->repositories = array_values($repositories);

        if(file_put_contents($this->consumerFile, self::encodeFile($data, $indent, $raw)) === false) {
            throw new RepositorySyncException(
                'Could not write the composer.json file.',
                sprintf('File: %s.', $this->consumerFile),
                RepositorySyncException::ERROR_CANNOT_WRITE_FILE
            );
        }

        return $differences;
    }

    // region: Composer script entry points

    /**
     * Read-only check for a consumer's build script. Reports every
     * deviation as a build warning, so that it appears in the summary
     * block printed at the end of the build. Never throws: a failing
     * check is reported as a warning as well, and does not stop the build.
     *
     * @param string $applicationRoot
     * @return void
     */
    public static function checkForBuild(string $applicationRoot) : void
    {
        echo '- Checking the framework repositories in composer.json...'.PHP_EOL;

        try
        {
            $differences = self::createForApplication($applicationRoot)->getDifferences();
        }
        catch (Throwable $e)
        {
            BuildMessages::addWarning(self::BUILD_MESSAGE_SOURCE, 'The check could not be run: '.$e->getMessage());
            echo '  SKIPPED.'.PHP_EOL;
            return;
        }

        foreach($differences as $difference) {
            BuildMessages::addWarning(self::BUILD_MESSAGE_SOURCE, $difference->getSummary());
        }

        if(!empty($differences)) {
            BuildMessages::addWarning(
                self::BUILD_MESSAGE_SOURCE,
                sprintf(
                    'composer.json is out of sync with the framework. Run "%s", review the changes, then run "composer update".',
                    self::SYNC_COMMAND
                )
            );
        }

        echo '  DONE.'.PHP_EOL;
    }

    /**
     * Standalone Composer script: updates the consumer's `composer.json` and
     * prints a report of exactly what was changed. Errors are not caught, so
     * Composer exits with a failure status.
     *
     * @param string $applicationRoot
     * @return void
     * @throws RepositorySyncException
     */
    public static function runSync(string $applicationRoot) : void
    {
        echo '- Synchronizing the framework repositories in composer.json...'.PHP_EOL;

        $applied = self::createForApplication($applicationRoot)->sync();

        if(empty($applied)) {
            echo '  Already in sync, nothing to do.'.PHP_EOL;
            return;
        }

        $separator = str_repeat('=', 70);

        echo PHP_EOL.$separator.PHP_EOL;
        echo '  composer.json WAS MODIFIED ('.count($applied).' repository entries)'.PHP_EOL;
        echo $separator.PHP_EOL;

        foreach($applied as $difference) {
            echo $difference->getDetails().PHP_EOL.PHP_EOL;
        }

        echo '  Review the changes (e.g. "git diff composer.json"), then run "composer update".'.PHP_EOL;
        echo $separator.PHP_EOL;
    }

    // endregion

    // region: Helpers

    /**
     * Encodes a value as compact JSON with its keys sorted, for
     * order-independent comparison and for display.
     *
     * @param mixed $value
     * @return string
     */
    public static function encodeInline(mixed $value) : string
    {
        return json_encode(self::sortKeys($value), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private static function sortKeys(mixed $value) : mixed
    {
        if(!is_array($value)) {
            return $value;
        }

        foreach($value as $key => $item) {
            $value[$key] = self::sortKeys($item);
        }

        if(!array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }

    /**
     * Reads the repository entries of a Composer file, indexed by identity key.
     *
     * @param string $file
     * @return array<string, array<string, mixed>>
     * @throws RepositorySyncException
     */
    private function readRepositories(string $file) : array
    {
        $data = $this->decodeAssoc($this->readFile($file), $file);

        $repositories = $data['repositories'] ?? array();
        if(!is_array($repositories)) {
            return array();
        }

        $result = array();
        foreach($repositories as $definition)
        {
            if(is_array($definition)) {
                $result[self::resolveKey($definition)] = $definition;
            }
        }

        return $result;
    }

    /**
     * Determines the identity of a repository entry: inline packages are
     * identified by the package name, all others by type and URL.
     *
     * @param array<string, mixed> $definition
     * @return string
     */
    public static function resolveKey(array $definition) : string
    {
        $type = (string)($definition['type'] ?? '');

        if($type === 'package' && isset($definition['package']) && is_array($definition['package']))
        {
            $package = $definition['package'];

            if(array_is_list($package) && isset($package[0]) && is_array($package[0])) {
                $package = $package[0];
            }

            if(isset($package['name']) && is_string($package['name'])) {
                return 'package '.$package['name'];
            }
        }

        if(isset($definition['url']) && is_string($definition['url']))
        {
            $url = strtolower(rtrim($definition['url'], '/'));
            if(str_ends_with($url, '.git')) {
                $url = substr($url, 0, -4);
            }

            return ($type !== '' ? $type : 'repository').' '.$url;
        }

        return 'entry '.md5(self::encodeInline($definition));
    }

    /**
     * @param list<object> $repositories
     * @param string $key
     * @return int|null
     */
    private function findPosition(array $repositories, string $key) : ?int
    {
        foreach($repositories as $position => $entry)
        {
            $definition = json_decode(json_encode($entry, JSON_THROW_ON_ERROR), true);

            if(is_array($definition) && self::resolveKey($definition) === $key) {
                return $position;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $definition
     * @return object
     */
    private function toObject(array $definition) : object
    {
        return json_decode(json_encode($definition, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param string $file
     * @return string
     * @throws RepositorySyncException
     */
    private function readFile(string $file) : string
    {
        $raw = is_file($file) ? file_get_contents($file) : false;

        if($raw === false) {
            throw new RepositorySyncException(
                'A composer.json file could not be read.',
                sprintf('File: %s.', $file),
                RepositorySyncException::ERROR_FILE_NOT_FOUND
            );
        }

        return $raw;
    }

    /**
     * @param string $raw
     * @param string $file
     * @return array<string, mixed>
     * @throws RepositorySyncException
     */
    private function decodeAssoc(string $raw, string $file) : array
    {
        try
        {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        }
        catch (Throwable $e)
        {
            throw $this->createInvalidFileException($file, $e);
        }

        if(!is_array($data)) {
            throw $this->createInvalidFileException($file);
        }

        return $data;
    }

    /**
     * @param string $raw
     * @param string $file
     * @return object
     * @throws RepositorySyncException
     */
    private function decodeObject(string $raw, string $file) : object
    {
        try
        {
            $data = json_decode($raw, false, 512, JSON_THROW_ON_ERROR);
        }
        catch (Throwable $e)
        {
            throw $this->createInvalidFileException($file, $e);
        }

        if(!is_object($data)) {
            throw $this->createInvalidFileException($file);
        }

        return $data;
    }

    private function createInvalidFileException(string $file, ?Throwable $previous = null) : RepositorySyncException
    {
        return new RepositorySyncException(
            'A composer.json file does not contain a valid JSON object.',
            sprintf('File: %s.', $file),
            RepositorySyncException::ERROR_INVALID_COMPOSER_FILE,
            $previous
        );
    }

    /**
     * Detects the indentation unit of a JSON file.
     *
     * @param string $raw
     * @return string
     */
    private static function detectIndent(string $raw) : string
    {
        if(preg_match('/^([ \t]+)"/m', $raw, $matches) === 1) {
            return $matches[1];
        }

        return '    ';
    }

    /**
     * Encodes data the way the file is formatted: same indentation,
     * and the same trailing newline.
     *
     * @param object $data
     * @param string $indent
     * @param string $original
     * @return string
     */
    private static function encodeFile(object $data, string $indent, string $original) : string
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if($indent !== '    ')
        {
            $json = (string)preg_replace_callback(
                '/^( {4})+/m',
                static fn(array $m) : string => str_repeat($indent, intdiv(strlen($m[0]), 4)),
                $json
            );
        }

        return $json.(str_ends_with($original, "\n") ? "\n" : '');
    }

    // endregion
}
