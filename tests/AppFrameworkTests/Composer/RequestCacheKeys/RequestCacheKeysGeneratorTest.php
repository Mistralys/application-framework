<?php
/**
 * @package Application Tests
 * @subpackage Composer
 */

declare(strict_types=1);

namespace AppFrameworkTests\Composer\RequestCacheKeys;

use Application\Composer\RequestCacheKeys\RequestCacheKeysGenerator;
use Application\Exception\ApplicationException;
use AppFrameworkTestClasses\ApplicationTestCase;
use AppUtils\FileHelper;
use AppUtils\FileHelper\FolderInfo;
use AppFrameworkTestClasses\Connectors\IdentityRedeclaringRequest;
use AppFrameworkTestClasses\Connectors\IMUsedRecordingRequest;
use Connectors\Request\BaseRequest;
use Connectors\Request\MethodRequest;
use Connectors\Request\URLRequest;

/**
 * Tests the source rewriting of the {@see RequestCacheKeysGenerator},
 * using request classes written to temporary files.
 *
 * @package Application Tests
 * @subpackage Composer
 */
final class RequestCacheKeysGeneratorTest extends ApplicationTestCase
{
    private string $tempFolder;

    protected function setUp() : void
    {
        parent::setUp();

        $this->tempFolder = sys_get_temp_dir().'/rck-test-'.uniqid('', true);
        mkdir($this->tempFolder);
    }

    protected function tearDown() : void
    {
        FileHelper::deleteTree($this->tempFolder);

        parent::tearDown();
    }

    public function test_insertsBlockIntoEmptyClass() : void
    {
        list($class, $path) = $this->createClass("\n{\n}\n");

        $this->assertTrue($this->generator()->processClass($class, true));

        $source = (string)file_get_contents($path);

        $this->assertStringContainsString(RequestCacheKeysGenerator::MARKER_START, $source);
        $this->assertStringContainsString("'Connectors\\\\Request\\\\BaseRequest::url',", $source);
        $this->assertStringContainsString("\n}\n", $source);
        $this->assertStringNotContainsString("\n\n}", $source, 'No blank line before the closing brace of an empty class.');
        $this->assertStringNotContainsString(' '."\n", $source, 'No trailing whitespace.');
    }

    public function test_insertsBlockIntoOneLineEmptyClass() : void
    {
        list($class, $path) = $this->createClass(' { }');

        $this->assertTrue($this->generator()->processClass($class, true));

        $source = (string)file_get_contents($path);

        $this->assertStringContainsString(" {\n    ".RequestCacheKeysGenerator::MARKER_START, $source);
        $this->assertStringEndsWith(RequestCacheKeysGenerator::MARKER_END."\n}", $source);
    }

    public function test_aliasedRequestImportFailsTheScan() : void
    {
        $folder = $this->tempFolder.'/aliased';
        mkdir($folder);

        file_put_contents(
            $folder.'/Aliased.php',
            "<?php\nnamespace AliasedTest;\nuse Connectors\\Request\\URLRequest as BaseThing;\nclass Aliased extends BaseThing {}\n"
        );

        $this->expectExceptionCode(RequestCacheKeysGenerator::ERROR_ALIASED_REQUEST_CLASS);

        (new RequestCacheKeysGenerator(array(FolderInfo::factory($folder))))->findClasses();
    }

    public function test_unrelatedAliasIsIgnored() : void
    {
        $folder = $this->tempFolder.'/unrelated';
        mkdir($folder);

        file_put_contents($folder.'/Plain.php', "<?php\nnamespace UnrelatedTest;\nuse DateTime as Clock;\nclass Plain extends Clock {}\n");

        $this->assertSame(array(), (new RequestCacheKeysGenerator(array(FolderInfo::factory($folder))))->findClasses());
    }

    public function test_listsSubclassProperties() : void
    {
        list($class, $path) = $this->createClass("\n{\n    public string \$extra = '';\n}\n");

        $this->generator()->processClass($class, true);

        $this->assertStringContainsString("'".$class."::extra',", (string)file_get_contents($path));
    }

    public function test_secondRunChangesNothing() : void
    {
        list($class, $path) = $this->createClass("\n{\n    public string \$extra = '';\n}\n");

        $this->generator()->processClass($class, true);
        $after = (string)file_get_contents($path);

        $this->assertFalse($this->generator()->processClass($class, true));
        $this->assertSame($after, file_get_contents($path));
    }

    public function test_staleBlockIsReplacedAndSurroundingCodeKept() : void
    {
        $body = "\n{\n    /* START CACHE HASH PROPERTIES */\n    public const array CACHE_HASH_PROPERTIES = array('stale');\n    /* END CACHE HASH PROPERTIES */\n\n    public function keepMe() : string\n    {\n        return 'kept';\n    }\n}\n";

        list($class, $path) = $this->createClass($body);

        $this->assertTrue($this->generator()->processClass($class, true));

        $source = (string)file_get_contents($path);

        $this->assertStringNotContainsString("'stale'", $source);
        $this->assertStringContainsString("public function keepMe() : string\n    {\n        return 'kept';", $source);
        $this->assertSame(1, substr_count($source, RequestCacheKeysGenerator::MARKER_START));
    }

    public function test_dryRunReportsWithoutWriting() : void
    {
        list($class, $path) = $this->createClass("\n{\n}\n");
        $original = (string)file_get_contents($path);

        $this->assertTrue($this->generator()->processClass($class, false));
        $this->assertSame($original, file_get_contents($path));
    }

    public function test_blockGoesIntoTheNamedClassOnly() : void
    {
        $decoy = 'Decoy'.uniqid();
        $name = 'Target'.uniqid();

        $path = $this->tempFolder.'/'.$name.'.php';
        file_put_contents($path, sprintf(
            "<?php\nclass %s\n{\n    public function make() : object { return new class { public string \$x = '{'; }; }\n}\n\n".
            "class %s extends \\Connectors\\Request\\URLRequest\n{\n    public function name(string \$n) : string\n    {\n        return \"{\$n}\" . self::class;\n    }\n}\n",
            $decoy,
            $name
        ));

        require_once $path;

        $this->assertTrue($this->generator()->processClass($name, true));

        $source = (string)file_get_contents($path);
        $targetPos = (int)strpos($source, 'class '.$name);

        $this->assertSame(1, substr_count($source, RequestCacheKeysGenerator::MARKER_START));
        $this->assertGreaterThan($targetPos, (int)strpos($source, RequestCacheKeysGenerator::MARKER_START));
    }

    public function test_endMarkerWithoutStartMarkerFails() : void
    {
        list($class) = $this->createClass("\n{\n    /* END CACHE HASH PROPERTIES */\n}\n");

        $this->expectExceptionCode(RequestCacheKeysGenerator::ERROR_START_MARKER_MISSING);

        $this->generator()->processClass($class, true);
    }

    public function test_startMarkerWithoutEndMarkerFails() : void
    {
        list($class) = $this->createClass("\n{\n    /* START CACHE HASH PROPERTIES */\n}\n");

        $this->expectExceptionCode(RequestCacheKeysGenerator::ERROR_END_MARKER_MISSING);

        $this->generator()->processClass($class, true);
    }

    public function test_baseRequestIsNeverGenerated() : void
    {
        $generator = new RequestCacheKeysGenerator(array(FolderInfo::factory(__DIR__.'/../../../../src/classes/Connectors')));

        $this->assertNotContains(BaseRequest::class, $generator->findClasses());
    }

    public function test_findsDirectAndTransitiveSubclasses() : void
    {
        $generator = new RequestCacheKeysGenerator(array(
            FolderInfo::factory(__DIR__.'/../../../../src/classes/Connectors'),
            FolderInfo::factory(__DIR__.'/../../../AppFrameworkTestClasses/Connectors'),
            FolderInfo::factory(__DIR__.'/../../../application/assets/classes/TestDriver/Connectors'),
        ));

        $classes = $generator->findClasses();

        $this->assertContains(URLRequest::class, $classes);
        $this->assertContains(MethodRequest::class, $classes);
        $this->assertContains(IdentityRedeclaringRequest::class, $classes, 'A subclass of a subclass with an unrelated name.');
        $this->assertContains(IMUsedRecordingRequest::class, $classes, 'A subclass whose parent lives in another of the scanned folders.');
    }

    /**
     * Creates a request class in a temporary file and loads it.
     *
     * @param string $body The class body, starting with the line break before the opening brace.
     * @return array{0:string,1:string} The class name and the file path.
     */
    private function createClass(string $body) : array
    {
        $name = 'GenRequest'.str_replace('.', '', uniqid('', true));
        $path = $this->tempFolder.'/'.$name.'.php';

        file_put_contents($path, '<?php'."\n".'class '.$name.' extends \Connectors\Request\URLRequest'.$body);

        require_once $path;

        return array($name, $path);
    }

    private function generator() : RequestCacheKeysGenerator
    {
        return new RequestCacheKeysGenerator(array());
    }
}
