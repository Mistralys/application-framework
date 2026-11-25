<?php
/**
 * @package Connectors
 * @subpackage Tests
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppFrameworkTestClasses\ApplicationTestCase;
use Rector\Config\RectorConfig;
use Rector\Configuration\RectorConfigBuilder;

/**
 * Guards the legacy-to-namespaced class rename of the Connectors
 * module (version 7.9) against drift between the class map, the
 * Rector config and the actual class files.
 *
 * @package Connectors
 * @subpackage Tests
 */
final class NamespaceMigrationTest extends ApplicationTestCase
{
    private const string CLASS_MAP_FILE = 'connectors-v7.9-class-map.php';
    private const string RECTOR_CONFIG_FILE = 'connectors-v7.9-rename.php';

    public function test_mapTargetsExist() : void
    {
        foreach($this->loadMap() as $legacy => $target)
        {
            $this->assertTrue(
                class_exists($target) || interface_exists($target),
                sprintf('Target class [%s] of legacy class [%s] cannot be loaded.', $target, $legacy)
            );
        }
    }

    public function test_mapSourcesNoLongerExist() : void
    {
        foreach(array_keys($this->loadMap()) as $legacy)
        {
            // The legacy name `Connectors` is now also the namespace
            // root, so it is excluded from the class check on purpose.
            if($legacy === 'Connectors') {
                $this->assertFalse(class_exists('\Connectors', false), 'The global Connectors class must not exist.');
                continue;
            }

            $this->assertFalse(
                class_exists($legacy) || interface_exists($legacy),
                sprintf('Legacy class [%s] must no longer exist.', $legacy)
            );
        }
    }

    public function test_mapHasNoDuplicateTargets() : void
    {
        $targets = array_values($this->loadMap());

        $this->assertSame(array_values(array_unique($targets)), $targets);
    }

    public function test_allModuleFilesAreNamespaced() : void
    {
        $moduleDir = $this->getRepositoryRoot().'/src/classes/Connectors';
        $files = $this->findPHPFiles($moduleDir);

        $this->assertNotEmpty($files);

        foreach($files as $file)
        {
            $this->assertMatchesRegularExpression(
                '/^namespace Connectors(\\\\[A-Za-z0-9_\\\\]+)?;$/m',
                (string)file_get_contents($file),
                sprintf('File [%s] does not declare a Connectors namespace.', $file)
            );
        }
    }

    public function test_rectorConfigLoadsMap() : void
    {
        $configFile = $this->getRectorDir().'/'.self::RECTOR_CONFIG_FILE;

        $this->assertFileExists($configFile);

        $config = require $configFile;

        $this->assertInstanceOf(RectorConfigBuilder::class, $config);

        $this->assertStringContainsString(
            self::CLASS_MAP_FILE,
            (string)file_get_contents($configFile),
            'The Rector config must reference the class map file.'
        );

        // Applying the builder to a RectorConfig must not fail.
        $config(new RectorConfig());
    }

    /**
     * @return array<string,string>
     */
    private function loadMap() : array
    {
        $file = $this->getRectorDir().'/'.self::CLASS_MAP_FILE;

        $this->assertFileExists($file);

        $map = require $file;

        $this->assertIsArray($map);
        $this->assertNotEmpty($map);

        return $map;
    }

    private function getRepositoryRoot() : string
    {
        return dirname(__DIR__, 3);
    }

    private function getRectorDir() : string
    {
        return $this->getRepositoryRoot().'/tools/rector';
    }

    /**
     * @param string $dir
     * @return string[]
     */
    private function findPHPFiles(string $dir) : array
    {
        $files = array();
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));

        foreach($iterator as $item)
        {
            if($item instanceof \SplFileInfo && $item->isFile() && $item->getExtension() === 'php') {
                $files[] = $item->getPathname();
            }
        }

        sort($files);

        return $files;
    }
}
