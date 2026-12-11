<?php

declare(strict_types=1);

namespace AppFrameworkTests\Composer\RepositorySync;

use Application\Composer\BuildMessages;
use Application\Composer\RepositorySync\RepositoryDifference;
use Application\Composer\RepositorySync\RepositorySync;
use Application\Composer\RepositorySync\RepositorySyncException;
use AppFrameworkTestClasses\ApplicationTestCase;

/**
 * Unit tests for {@see RepositorySync}.
 */
final class RepositorySyncTest extends ApplicationTestCase
{
    private string $root;

    protected function setUp() : void
    {
        parent::setUp();

        BuildMessages::reset();

        $this->root = sys_get_temp_dir().'/repository-sync-test-'.uniqid('', true);
        mkdir($this->root.'/vendor/mistralys/application_framework', 0777, true);
    }

    protected function tearDown() : void
    {
        BuildMessages::reset();

        foreach(array(
            $this->root.'/vendor/mistralys/application_framework/composer.json',
            $this->root.'/composer.json'
        ) as $file) {
            if(file_exists($file)) {
                unlink($file);
            }
        }

        foreach(array('/vendor/mistralys/application_framework', '/vendor/mistralys', '/vendor', '') as $folder) {
            @rmdir($this->root.$folder);
        }

        parent::tearDown();
    }

    // region: Detection

    public function test_identicalRepositories_noDifferences() : void
    {
        $this->writeFramework(array($this->vcs('https://example.com/a.git'), $this->package('x/pkg', 'v1')));
        $this->writeConsumer(array($this->package('x/pkg', 'v1'), $this->vcs('https://example.com/a.git')));

        $this->assertFalse($this->createSync()->hasDifferences());
    }

    public function test_missingEntry_isDetected() : void
    {
        $this->writeFramework(array($this->package('x/pkg', 'v1')));
        $this->writeConsumer(array());

        $differences = $this->createSync()->getDifferences();

        $this->assertCount(1, $differences);
        $this->assertTrue($differences[0]->isMissing());
        $this->assertSame('package x/pkg', $differences[0]->getKey());
        $this->assertNull($differences[0]->getConsumerDefinition());
    }

    public function test_changedEntry_isDetected() : void
    {
        $this->writeFramework(array($this->package('x/pkg', 'v2')));
        $this->writeConsumer(array($this->package('x/pkg', 'v1')));

        $differences = $this->createSync()->getDifferences();

        $this->assertCount(1, $differences);
        $this->assertSame(RepositoryDifference::TYPE_CHANGED, $differences[0]->getType());
        $this->assertNotNull($differences[0]->getConsumerDefinition());
    }

    public function test_keyOrderInDefinitionIsIrrelevant() : void
    {
        $this->writeFramework(array(array('type' => 'vcs', 'url' => 'https://example.com/a.git')));
        $this->writeConsumer(array(array('url' => 'https://example.com/a.git', 'type' => 'vcs')));

        $this->assertFalse($this->createSync()->hasDifferences());
    }

    public function test_vcsUrlNormalization_treatsVariantsAsSameRepository() : void
    {
        $this->writeFramework(array($this->vcs('https://Example.com/a.git')));
        $this->writeConsumer(array($this->vcs('https://example.com/a/')));

        $this->assertSame(
            RepositoryDifference::TYPE_CHANGED,
            $this->createSync()->getDifferences()[0]->getType(),
            'Same repository, different spelling: must be a change, not a missing entry.'
        );
    }

    public function test_consumerOnlyEntries_areIgnored() : void
    {
        $this->writeFramework(array($this->package('x/pkg', 'v1')));
        $this->writeConsumer(array($this->package('x/pkg', 'v1'), $this->vcs('https://example.com/own.git')));

        $this->assertFalse($this->createSync()->hasDifferences());
    }

    public function test_missingFrameworkFile_throws() : void
    {
        $this->writeConsumer(array());

        $this->expectException(RepositorySyncException::class);
        $this->expectExceptionCode(RepositorySyncException::ERROR_FILE_NOT_FOUND);

        $this->createSync()->getDifferences();
    }

    public function test_invalidJson_throws() : void
    {
        $this->writeConsumer(array());
        file_put_contents($this->root.'/vendor/mistralys/application_framework/composer.json', '{ nope');

        $this->expectException(RepositorySyncException::class);
        $this->expectExceptionCode(RepositorySyncException::ERROR_INVALID_COMPOSER_FILE);

        $this->createSync()->getDifferences();
    }

    // endregion

    // region: Sync

    public function test_sync_appendsMissingAndReplacesChangedInPlace() : void
    {
        $this->writeFramework(array($this->package('x/new', 'v1'), $this->package('x/changed', 'v2')));
        $this->writeConsumer(array($this->vcs('https://example.com/own.git'), $this->package('x/changed', 'v1'), $this->vcs('https://example.com/last.git')), '    ');

        $applied = $this->createSync()->sync();

        $this->assertCount(2, $applied);

        $repositories = $this->readConsumer()['repositories'];

        $this->assertSame(
            array('vcs https://example.com/own', 'package x/changed', 'vcs https://example.com/last', 'package x/new'),
            array_map(static fn(array $r) : string => RepositorySync::resolveKey($r), $repositories),
            'Changed entries keep their position, missing ones are appended.'
        );
        $this->assertSame('v2', $repositories[1]['package']['version']);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function indentProvider() : array
    {
        return array(
            'four spaces' => array('    '),
            'two spaces' => array('  '),
            'tabs' => array("\t"),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('indentProvider')]
    public function test_sync_changesNothingButTheRepositories(string $indent) : void
    {
        $this->writeFramework(array($this->package('x/new', 'v1')));
        $this->writeConsumer(array($this->vcs('https://example.com/own.git')), $indent);

        $before = (string)file_get_contents($this->root.'/composer.json');

        $this->createSync()->sync();

        $after = (string)file_get_contents($this->root.'/composer.json');

        $removed = array();
        foreach(explode("\n", $before) as $line) {
            if(!str_contains($after, $line)) {
                $removed[] = $line;
            }
        }

        $this->assertStringEndsWith("}\n", $after);
        $this->assertStringContainsString($indent.'"name": "test/consumer"', $after);
        $this->assertStringContainsString('https://example.com/own.git', $after, 'The consumer\'s own entry is preserved.');
        $this->assertStringContainsString('"x/new"', $after);
        $this->assertSame(array(), array_filter($removed, static fn(string $l) : bool => !str_contains($l, 'repositories') && trim($l) !== '}' && trim($l) !== '},' && trim($l) !== ']' && trim($l) !== '],'), 'No unrelated line was altered.');
    }

    public function test_sync_isIdempotent() : void
    {
        $this->writeFramework(array($this->package('x/new', 'v1')));
        $this->writeConsumer(array());

        $sync = $this->createSync();
        $this->assertNotEmpty($sync->sync());

        $contents = file_get_contents($this->root.'/composer.json');

        $this->assertSame(array(), $sync->sync());
        $this->assertSame($contents, file_get_contents($this->root.'/composer.json'));
    }

    public function test_sync_createsRepositoriesWhenConsumerHasNone() : void
    {
        $this->writeFramework(array($this->package('x/new', 'v1')));
        file_put_contents($this->root.'/composer.json', json_encode(array('name' => 'test/consumer'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

        $this->createSync()->sync();

        $this->assertCount(1, $this->readConsumer()['repositories']);
    }

    public function test_sync_refusesToReformatUnreproducibleFile() : void
    {
        $this->writeFramework(array($this->package('x/new', 'v1')));

        // A compact inline array cannot be reproduced by the pretty printer.
        $original = "{\n    \"name\": \"test/consumer\",\n    \"keywords\": [\"a\", \"b\"],\n    \"repositories\": []\n}\n";
        file_put_contents($this->root.'/composer.json', $original);

        try {
            $this->createSync()->sync();
            $this->fail('An exception should have been thrown.');
        } catch (RepositorySyncException $e) {
            $this->assertSame(RepositorySyncException::ERROR_FORMATTING_NOT_REPRODUCIBLE, $e->getCode());
        }

        $this->assertSame($original, file_get_contents($this->root.'/composer.json'), 'The file must stay untouched.');
    }

    // endregion

    // region: Composer script entry points

    public function test_checkForBuild_inSync_addsNoMessages() : void
    {
        $this->writeFramework(array($this->package('x/pkg', 'v1')));
        $this->writeConsumer(array($this->package('x/pkg', 'v1')));

        $this->capture(fn() => RepositorySync::checkForBuild($this->root));

        $this->assertFalse(BuildMessages::hasMessages());
    }

    public function test_checkForBuild_drift_addsWarningsAndFixHint_withoutModifyingFile() : void
    {
        $this->writeFramework(array($this->package('x/pkg', 'v1')));
        $this->writeConsumer(array());

        $before = file_get_contents($this->root.'/composer.json');

        $this->capture(fn() => RepositorySync::checkForBuild($this->root));

        $this->assertTrue(BuildMessages::hasMessages());
        $this->assertFalse(BuildMessages::hasErrors());

        $this->expectOutputRegex('/FrameworkRepositories/');
        BuildMessages::printSummary();

        $this->assertSame($before, file_get_contents($this->root.'/composer.json'));
    }

    public function test_checkForBuild_unreadableFramework_warnsInsteadOfThrowing() : void
    {
        $this->writeConsumer(array());

        $this->capture(fn() => RepositorySync::checkForBuild($this->root));

        $this->assertTrue(BuildMessages::hasMessages());
    }

    public function test_runSync_printsWhatWasChanged() : void
    {
        $this->writeFramework(array($this->package('x/pkg', 'v1')));
        $this->writeConsumer(array());

        $output = $this->capture(fn() => RepositorySync::runSync($this->root));

        $this->assertStringContainsString('composer.json WAS MODIFIED', $output);
        $this->assertStringContainsString('package x/pkg', $output);
        $this->assertStringContainsString('composer update', $output);
    }

    public function test_runSync_inSync_saysSo() : void
    {
        $this->writeFramework(array());
        $this->writeConsumer(array());

        $this->assertStringContainsString('Already in sync', $this->capture(fn() => RepositorySync::runSync($this->root)));
    }

    // endregion

    // region: Support methods

    private function createSync() : RepositorySync
    {
        return RepositorySync::createForApplication($this->root);
    }

    private function capture(callable $callback) : string
    {
        ob_start();

        try {
            $callback();
        } finally {
            $output = (string)ob_get_clean();
        }

        return $output;
    }

    /**
     * @return array<string, mixed>
     */
    private function vcs(string $url) : array
    {
        return array('type' => 'vcs', 'url' => $url);
    }

    /**
     * @return array<string, mixed>
     */
    private function package(string $name, string $version) : array
    {
        return array(
            'type' => 'package',
            'package' => array(
                'name' => $name,
                'version' => $version,
                'source' => array('type' => 'git', 'url' => 'https://example.com/'.$name.'.git', 'reference' => $version)
            )
        );
    }

    /**
     * @param list<array<string, mixed>> $repositories
     */
    private function writeFramework(array $repositories) : void
    {
        $this->writeComposerFile($this->root.'/vendor/mistralys/application_framework/composer.json', $repositories, '  ');
    }

    /**
     * @param list<array<string, mixed>> $repositories
     */
    private function writeConsumer(array $repositories, string $indent = '    ') : void
    {
        $this->writeComposerFile($this->root.'/composer.json', $repositories, $indent);
    }

    /**
     * @param string $file
     * @param list<array<string, mixed>> $repositories
     * @param string $indent
     */
    private function writeComposerFile(string $file, array $repositories, string $indent) : void
    {
        $json = json_encode(
            array('name' => 'test/consumer', 'repositories' => $repositories, 'require' => array('php' => '^8.4')),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
        );

        $json = (string)preg_replace_callback(
            '/^( {4})+/m',
            static fn(array $m) : string => str_repeat($indent, intdiv(strlen($m[0]), 4)),
            $json
        );

        file_put_contents($file, $json."\n");
    }

    /**
     * @return array<string, mixed>
     */
    private function readConsumer() : array
    {
        return json_decode((string)file_get_contents($this->root.'/composer.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    // endregion
}
