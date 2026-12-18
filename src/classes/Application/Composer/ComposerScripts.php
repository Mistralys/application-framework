<?php
/**
 * @package Application
 * @subpackage Composer
 */

declare(strict_types=1);

namespace Application\Composer;

use Application\Admin\Index\AdminScreenIndexer;
use Application\API\APIManager;
use Application\AppFactory;
use Application\AppFactory\ClassCacheHandler;
use Application\Bootstrap\Screen\TestSuiteBootstrap;
use Application\CacheControl\CacheManager;
use Application\CacheControl\CacheManagerException;
use Application\Composer\IconBuilder\IconBuilder;
use Application\Composer\KeywordGlossary\KeywordGlossaryGenerator;
use Application\Composer\ModulesOverview\ModulesOverviewGenerator;
use Application\Composer\RequestCacheKeys\RequestCacheKeysGenerator;
use Application\EventHandler\OfflineEvents\Index\EventIndexer;
use Application\ErrorDetails\ExceptionRenderer;
use Application\Exception\ApplicationException;
use AppUtils\FileHelper\FileInfo;
use AppUtils\FileHelper\FolderInfo;
use AppUtils\Microtime;

/**
 * Class with static methods that are used as Composer scripts.
 *
 * See the {@see /composer.json} file for the scripts that are defined.
 *
 * @package Application
 * @subpackage Composer
 */
class ComposerScripts
{
    public const int ERROR_BOOTSTRAP_NOT_FOUND = 169801;

    public static function build() : void
    {
        self::init();

        self::clearCaches();
        self::indexOfflineEvents();
        self::indexAdminScreens();
        self::apiMethodIndex();
        self::generateOpenAPISpec();
        self::generateHtaccess();
        self::generateCSSClassesJS();
        self::generateRequestCacheKeys();
        self::rebuildIcons();
        self::updateModuleDocumentation();
    }

    private static function updateModuleDocumentation() : void
    {
        self::doUpdateModuleDocumentation();
    }

    public static function doUpdateModuleDocumentation() : void
    {
        echo '- Updating module documentation...'.PHP_EOL;

        $rootFolder = FolderInfo::factory(__DIR__.'/../../../../');

        (new ModulesOverviewGenerator($rootFolder))->generate();

        $glossaryOutputPath = rtrim($rootFolder->getPath(), '/').'/docs/agents/project-manifest/module-glossary.md';

        (new KeywordGlossaryGenerator($rootFolder))->generate($glossaryOutputPath);

        echo '  DONE.'.PHP_EOL;
    }

    /**
     * Standalone entry point for `composer build-docs`.
     *
     * Regenerates the Modules Overview and Keyword Glossary Markdown files,
     * then prints any {@see BuildMessages} diagnostics collected during the
     * run (warnings about asymmetric `relatedModules` entries, parse errors,
     * etc.) so they are not silently swallowed. After this method returns,
     * the Composer script chain runs `ctx generate` to rebuild all CTX files.
     *
     * @return void
     */
    public static function buildDocs() : void
    {
        self::init();

        self::doUpdateModuleDocumentation();

        BuildMessages::printSummary();
    }

    /**
     * Writes the current date and time into the `generated-at.txt` file
     * of the specified context folder, creating the folder if it does
     * not exist yet. Agents use this file as the freshness signal for
     * the CTX-generated documentation.
     *
     * Called by {@see self::postCtxGenerate()} after `ctx generate`, so
     * the timestamp reflects the actual CTX generation run in both the
     * `composer build` and `composer build-docs` script chains.
     *
     * @param string $contextFolder Absolute path to the `.context` folder.
     * @return void
     */
    public static function doUpdateContextGenerateDate(string $contextFolder) : void
    {
        echo '- Updating context generate date...'.PHP_EOL;

        $folder = FolderInfo::factory($contextFolder);

        if(!$folder->exists()) {
            $folder->create();
        }

        FileInfo::factory(rtrim($folder->getPath(), '/').'/generated-at.txt')
            ->putContents(Microtime::createNow()->getISODate(true));

        echo '  DONE.'.PHP_EOL;
    }

    public static function clearCaches() : void
    {
        self::init();

        self::doClearCaches();
    }

    public static function doClearCaches() : void
    {
        echo '- Clearing all caches...'.PHP_EOL;

        // Do this manually first, because the cache manager
        // depends on offline events being registered, and
        // which may not exist at this point.
        ClassCacheHandler::clearClassCache();

        try {
            CacheManager::getInstance()->clearAll();
        } catch (CacheManagerException $e) {
            if ($e->getCode() !== CacheManagerException::ERROR_REGENERATION_FAILED) {
                throw $e;
            }

            echo '  WARNING: Cache regeneration failed.'.PHP_EOL.
                preg_replace('/^/m', '    ', ExceptionRenderer::describeChain($e)).PHP_EOL;
        }

        echo '  DONE.'.PHP_EOL;
    }

    public static function apiMethodIndex() : void
    {
        self::init();

        self::doApiMethodIndex();
    }

    public static function indexAdminScreens() : void
    {
        self::init();

        self::doIndexAdminScreens();
    }

    public static function doIndexAdminScreens() : void
    {
        echo '- Indexing admin screens...'.PHP_EOL;

        $indexer = new AdminScreenIndexer(AppFactory::createDriver());
        $indexer->index();

        echo sprintf(
            '  Found %s screens total (%s content screens).'.PHP_EOL,
            $indexer->countScreens(),
            $indexer->countContentScreens()
        );

        echo '  DONE.'.PHP_EOL;
    }

    public static function indexOfflineEvents() : void
    {
        self::init();

        self::doIndexOfflineEvents();
    }

    public static function doIndexOfflineEvents() : void
    {
        echo '- Indexing offline event listeners...'.PHP_EOL;

        $indexer = EventIndexer::getInstance();
        $indexer->index();

        echo sprintf(
            '  Found [%s] offline events and [%s] listeners total.'.PHP_EOL,
            $indexer->countEvents(),
            $indexer->countListeners()
        );

        echo '  DONE.'.PHP_EOL;
    }

    public static function doApiMethodIndex() : void
    {
        self::doClearCaches();

        AppFactory::createLogger()->logModeEcho();

        APIManager::getInstance()->getMethodIndex()->build();
    }

    public static function generateOpenAPISpec() : void
    {
        self::init();

        self::doGenerateOpenAPISpec();
    }

    public static function doGenerateOpenAPISpec() : void
    {
        echo '- Generating OpenAPI specification...'.PHP_EOL;

        try {
            $apiDir = self::getFrameworkAPIOutputDirectory();
            $outputPath = $apiDir !== '' ? $apiDir.'/openapi.json' : '';
            $path = APIManager::getInstance()->generateOpenAPISpec($outputPath);
            echo sprintf('  Written to: %s'.PHP_EOL, $path);
        } catch (\Throwable $e) {
            error_log('OpenAPI spec generation failed: '.$e->getMessage());
            echo sprintf('  WARNING: OpenAPI spec generation failed: %s'.PHP_EOL, $e->getMessage());
        }

        echo '  DONE.'.PHP_EOL;
    }

    public static function generateHtaccess() : void
    {
        self::init();

        self::doGenerateHtaccess();
    }

    public static function doGenerateHtaccess() : void
    {
        echo '- Generating API .htaccess...'.PHP_EOL;

        try {
            $path = APIManager::getInstance()->generateHtaccess(self::getFrameworkAPIOutputDirectory());
            echo sprintf('  Written to: %s'.PHP_EOL, $path);
        } catch (\Throwable $e) {
            error_log('API .htaccess generation failed: '.$e->getMessage());
            echo sprintf('  WARNING: API .htaccess generation failed: %s'.PHP_EOL, $e->getMessage());
        }

        echo '  DONE.'.PHP_EOL;
    }

    public static function generateRequestCacheKeys() : void
    {
        self::init();

        $root = rtrim(FolderInfo::factory(__DIR__.'/../../../../')->getPath(), '/');

        self::doGenerateRequestCacheKeys(array(
            FolderInfo::factory($root.'/src/classes'),
            FolderInfo::factory($root.'/tests/application/assets/classes'),
            FolderInfo::factory($root.'/tests/AppFrameworkTestClasses')
        ));
    }

    /**
     * Writes the cache hash properties into the request classes found in
     * the folders (see {@see RequestCacheKeysGenerator}). Applications with
     * their own request classes call this from their own build script,
     * passing their class folders.
     *
     * @param FolderInfo[] $folders The class folders to search recursively for request classes.
     * @return void
     */
    public static function doGenerateRequestCacheKeys(array $folders) : void
    {
        echo '- Generating request cache hash properties...'.PHP_EOL;

        $changed = (new RequestCacheKeysGenerator($folders))->generate();

        foreach($changed as $class) {
            echo sprintf('  Updated: [%s]'.PHP_EOL, $class);
        }

        echo '  DONE.'.PHP_EOL;
    }

    public static function generateCSSClassesJS() : void
    {
        self::init();

        self::doGenerateCSSClassesJS();
    }

    public static function doGenerateCSSClassesJS() : void
    {
        echo '- Generating clientside CSS classes reference...'.PHP_EOL;

        new CSSClassesGenerator()->generate();

        echo '  DONE.'.PHP_EOL;
    }

    public static function rebuildIcons() : void
    {
        self::init();

        self::doRebuildIcons();
    }

    private static function doRebuildIcons() : void
    {
        echo '- Rebuilding icon methods...'.PHP_EOL;

        $root = rtrim(FolderInfo::factory(__DIR__.'/../../../../')->getPath(), '/');

        $result = (new IconBuilder(
            $root.'/src/themes/default/icons.json',
            $root.'/src/classes/UI/Icon.php',
            $root.'/src/themes/default/js/ui/icon.js'
        ))->build();

        if(!$result->isValid())
        {
            echo sprintf('  ERROR: %s'.PHP_EOL, $result->getErrorMessage());
            return;
        }

        echo '  DONE.'.PHP_EOL;
    }

    /**
     * Post-CTX-generation entry point: strips file statistics sections
     * from all generated context Markdown files under `.context/`, then
     * writes the `.context/generated-at.txt` timestamp.
     *
     * Called as a separate Composer script entry after `ctx generate`
     * in both the `build` and `build-docs` script chains.
     */
    public static function postCtxGenerate() : void
    {
        self::init();

        self::stripContextFileStatistics();
        self::doUpdateContextGenerateDate(self::getContextFolderPath());
    }

    /**
     * Absolute path to the project's `.context` folder (no trailing slash).
     */
    private static function getContextFolderPath() : string
    {
        return rtrim(FolderInfo::factory(__DIR__.'/../../../../')->getPath(), '/').'/.context';
    }

    /**
     * Recursively removes the "File Statistics" section from every Markdown
     * file under `.context/`. The section has the format:
     *
     * ```
     * ---
     * **File Statistics**
     * - **Size**: ...
     * - **Lines**: ...
     * File: `...`
     * ```
     */
    private static function stripContextFileStatistics() : void
    {
        $contextFolder = self::getContextFolderPath();

        if(!is_dir($contextFolder)) {
            return;
        }

        echo '- Stripping file statistics from context files...'.PHP_EOL;

        $count = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($contextFolder, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach($iterator as $file) {
            if(!($file instanceof \SplFileInfo) || $file->getExtension() !== 'md') {
                continue;
            }

            $content = file_get_contents($file->getPathname());
            if($content === false) {
                continue;
            }

            $stripped = preg_replace(
                '/\n---\n\*\*File Statistics\*\*\n(?:[^\n]*\n)*File: `[^`]+`\n?/',
                '',
                $content
            );

            if($stripped !== null && $stripped !== $content) {
                file_put_contents($file->getPathname(), $stripped);
                $count++;
            }
        }

        echo sprintf('  Stripped file statistics from %d file(s).'.PHP_EOL, $count);
        echo '  DONE.'.PHP_EOL;
    }

    private static bool $initialized = false;

    /**
     * Returns the absolute path to the framework's test application API directory
     * when running within the framework's own GIT package, so that generated files
     * (`.htaccess`, `openapi.json`) are written there instead of the default
     * `APP_INSTALL_FOLDER/api` which resolves to `/src/api` in the test bootstrap.
     *
     * Returns an empty string when running inside an application (where the
     * `tests/application/api` folder does not exist relative to this file).
     *
     * @return string Absolute path to `tests/application/api`, or empty string.
     */
    private static function getFrameworkAPIOutputDirectory() : string
    {
        $path = __DIR__.'/../../../../tests/application/api';
        if(is_dir($path)) {
            return (string)realpath($path);
        }
        return '';
    }

    /**
     * Loads the bootstrap file for the application.
     *
     * When running within the framework GIT package,
     * the test application's bootstrap file is loaded.
     * Otherwise, the application's bootstrap file is
     * used.
     *
     * This way, the scripts can be used interchangeably
     * when developing the framework and the application.
     *
     * @return void
     */
    public static function init() : void
    {
        if(self::$initialized) {
            return;
        }

        self::$initialized = true;

        $bootstrap = __DIR__.'/../../../../tests/bootstrap.php';

        $file = FileInfo::factory($bootstrap);
        if(!$file->exists()) {
            throw new ApplicationException(
                'The bootstrap file could not be found at: '.$bootstrap,
                '',
                self::ERROR_BOOTSTRAP_NOT_FOUND
            );
        }

        require_once (string)$file;

        // Removed this, as the application's composer scripts are
        // run using the testsuite bootstrap. The bootstrap screen
        // is still relevant for applications, however.
        //Application_Bootstrap::bootClass(ComposerScriptBootstrap::class);
    }
}
