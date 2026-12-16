# Application Composer - Core Architecture (Public API)
_SOURCE: BuildMessages, ComposerScripts, CSSClassesGenerator_
# BuildMessages, ComposerScripts, CSSClassesGenerator
```
// Structure of documents
└── src/
    └── classes/
        └── Application/
            └── Composer/
                └── BuildMessages.php
                └── CSSClassesGenerator.php
                └── ComposerScripts.php
                └── GeneratedFileWriter.php
                └── IconBuilder/
                    ├── AbstractLanguageRenderer.php
                    ├── IconBuilder.php
                    ├── IconDefinition.php
                    ├── IconsReader.php
                    ├── JSRenderer.php
                    ├── PHPRenderer.php
                └── KeywordGlossary/
                    ├── Events/
                    │   ├── BaseDecorateGlossaryListener.php
                    │   ├── DecorateGlossaryEvent.php
                    ├── GlossarySection.php
                    ├── GlossarySectionEntry.php
                    ├── KeywordEntry.php
                    ├── KeywordGlossaryBuilder.php
                    ├── KeywordGlossaryGenerator.php
                    ├── KeywordGlossaryRenderer.php
                    ├── KeywordParser.php
                └── ModulesOverview/
                    ├── ModuleContextFileFinder.php
                    ├── ModuleInfo.php
                    ├── ModuleInfoParser.php
                    ├── ModuleJsonExportGenerator.php
                    ├── ModulesOverviewGenerator.php
                    ├── ModulesOverviewRenderer.php
                    ├── ReadmeOverviewParser.php
                └── RepositorySync/
                    ├── RepositoryDifference.php
                    ├── RepositorySync.php
                    ├── RepositorySyncException.php
                └── RequestCacheKeys/
                    └── RequestCacheKeysGenerator.php
                    └── RequestCachePropertyResolver.php

```
###  Path: `/src/classes/Application/Composer/BuildMessages.php`

```php
namespace Application\Composer;

/**
 * Static registry that collects notices, warnings, and errors emitted
 * during a Composer build run ({@see ComposerScripts::build()} /
 * {@see ComposerScripts::buildDEV()}).
 *
 * Any build step can add a message via {@see self::addMessage()}. At the
 * end of the build {@see self::printSummary()} is called to render all
 * collected messages in a highlighted block so they are not lost in the
 * regular console log output.
 *
 * Usage example:
 *
 * ```php
 * BuildMessages::addMessage('MyGenerator', BuildMessages::LEVEL_WARNING, 'Something looks off.');
 * ```
 *
 * @package Application
 * @subpackage Composer
 */
class BuildMessages
{
	public const LEVEL_NOTICE = 'NOTICE';
	public const LEVEL_WARNING = 'WARNING';
	public const LEVEL_ERROR = 'ERROR';

	/**
	 * Adds a message to the build-time collection.
	 *
	 * @param string $source  Short label identifying the build step (e.g. `ModulesOverviewGenerator`).
	 * @param string $level   Severity — use one of the `LEVEL_*` constants.
	 * @param string $message The human-readable message text.
	 * @return void
	 */
	public static function addMessage(string $source, string $level, string $message): void
	{
		/* ... */
	}


	/**
	 * Convenience shorthand for {@see self::addMessage()} with level {@see self::LEVEL_WARNING}.
	 *
	 * @param string $source
	 * @param string $message
	 * @return void
	 */
	public static function addWarning(string $source, string $message): void
	{
		/* ... */
	}


	/**
	 * Convenience shorthand for {@see self::addMessage()} with level {@see self::LEVEL_ERROR}.
	 *
	 * @param string $source
	 * @param string $message
	 * @return void
	 */
	public static function addError(string $source, string $message): void
	{
		/* ... */
	}


	/**
	 * Returns `true` when at least one message has been collected.
	 *
	 * @return bool
	 */
	public static function hasMessages(): bool
	{
		/* ... */
	}


	/**
	 * Returns `true` when at least one message with level {@see self::LEVEL_ERROR}
	 * has been collected.
	 *
	 * @return bool
	 */
	public static function hasErrors(): bool
	{
		/* ... */
	}


	/**
	 * Prints the collected messages to stdout as a prominent summary block,
	 * grouped by source. Does nothing when no messages were collected.
	 *
	 * @return void
	 */
	public static function printSummary(): void
	{
		/* ... */
	}


	/**
	 * Clears all collected messages. Useful in tests.
	 *
	 * @return void
	 */
	public static function reset(): void
	{
		/* ... */
	}


	/**
	 * Serialises all collected messages to a JSON file so they survive across
	 * separate PHP process invocations (i.e. between Composer script entries).
	 *
	 * @param string $filePath Absolute path to the target file.
	 * @return void
	 */
	public static function saveToFile(string $filePath): void
	{
		/* ... */
	}


	/**
	 * Loads messages previously saved by {@see self::saveToFile()} into the
	 * in-memory registry. Each entry is passed through {@see self::addMessage()}
	 * so duplicate detection is always enforced. Silently does nothing when the
	 * file does not exist.
	 *
	 * @param string $filePath Absolute path to the source file.
	 * @return void
	 */
	public static function loadFromFile(string $filePath): void
	{
		/* ... */
	}


	/**
	 * Deletes the messages file if it exists. Call this at the start of a build
	 * run to ensure no stale data from a previous (possibly failed) run leaks in.
	 *
	 * @param string $filePath Absolute path to the file to remove.
	 * @return void
	 */
	public static function clearFile(string $filePath): void
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/CSSClassesGenerator.php`

```php
namespace Application\Composer;

use AppUtils\FileHelper\FileInfo as FileInfo;
use Application\AppFactory as AppFactory;
use ReflectionClass as ReflectionClass;
use UI\CSSClasses as CSSClasses;

/**
 * Generates the clientside JavaScript reference file for the
 * {@see CSSClasses} PHP class constants, so that clientside UI
 * handling can use the same class name definitions.
 *
 * The generated file is written to the theme's JS folder and
 * is automatically included in all page requests as part of
 * the core scripts.
 *
 * @package Application
 * @subpackage Composer
 * @see CSSClasses
 * @see ComposerScripts::generateCSSClassesJS()
 */
class CSSClassesGenerator
{
	public const TARGET_JS_FILE = 'ui/css-classes.js';

	public function generate(): void
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/ComposerScripts.php`

```php
namespace Application\Composer;

use AppUtils\FileHelper\FileInfo as FileInfo;
use AppUtils\FileHelper\FolderInfo as FolderInfo;
use AppUtils\Microtime as Microtime;
use Application\API\APIManager as APIManager;
use Application\Admin\Index\AdminScreenIndexer as AdminScreenIndexer;
use Application\AppFactory as AppFactory;
use Application\AppFactory\ClassCacheHandler as ClassCacheHandler;
use Application\Bootstrap\Screen\TestSuiteBootstrap as TestSuiteBootstrap;
use Application\CacheControl\CacheManager as CacheManager;
use Application\CacheControl\CacheManagerException as CacheManagerException;
use Application\Composer\IconBuilder\IconBuilder as IconBuilder;
use Application\Composer\KeywordGlossary\KeywordGlossaryGenerator as KeywordGlossaryGenerator;
use Application\Composer\ModulesOverview\ModulesOverviewGenerator as ModulesOverviewGenerator;
use Application\Composer\RequestCacheKeys\RequestCacheKeysGenerator as RequestCacheKeysGenerator;
use Application\EventHandler\OfflineEvents\Index\EventIndexer as EventIndexer;
use Application\Exception\ApplicationException as ApplicationException;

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
	public const ERROR_BOOTSTRAP_NOT_FOUND = 169801;

	public static function build(): void
	{
		/* ... */
	}


	public static function doUpdateModuleDocumentation(): void
	{
		/* ... */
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
	public static function buildDocs(): void
	{
		/* ... */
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
	public static function doUpdateContextGenerateDate(string $contextFolder): void
	{
		/* ... */
	}


	public static function clearCaches(): void
	{
		/* ... */
	}


	public static function doClearCaches(): void
	{
		/* ... */
	}


	public static function apiMethodIndex(): void
	{
		/* ... */
	}


	public static function indexAdminScreens(): void
	{
		/* ... */
	}


	public static function doIndexAdminScreens(): void
	{
		/* ... */
	}


	public static function indexOfflineEvents(): void
	{
		/* ... */
	}


	public static function doIndexOfflineEvents(): void
	{
		/* ... */
	}


	public static function doApiMethodIndex(): void
	{
		/* ... */
	}


	public static function generateOpenAPISpec(): void
	{
		/* ... */
	}


	public static function doGenerateOpenAPISpec(): void
	{
		/* ... */
	}


	public static function generateHtaccess(): void
	{
		/* ... */
	}


	public static function doGenerateHtaccess(): void
	{
		/* ... */
	}


	public static function generateRequestCacheKeys(): void
	{
		/* ... */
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
	public static function doGenerateRequestCacheKeys(array $folders): void
	{
		/* ... */
	}


	public static function generateCSSClassesJS(): void
	{
		/* ... */
	}


	public static function doGenerateCSSClassesJS(): void
	{
		/* ... */
	}


	public static function rebuildIcons(): void
	{
		/* ... */
	}


	/**
	 * Post-CTX-generation entry point: strips file statistics sections
	 * from all generated context Markdown files under `.context/`, then
	 * writes the `.context/generated-at.txt` timestamp.
	 *
	 * Called as a separate Composer script entry after `ctx generate`
	 * in both the `build` and `build-docs` script chains.
	 */
	public static function postCtxGenerate(): void
	{
		/* ... */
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
	public static function init(): void
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/GeneratedFileWriter.php`

```php
namespace Application\Composer;

use AppUtils\FileHelper\FileInfo as FileInfo;

/**
 * Writes generated documentation files, leaving them untouched when
 * only their "generated on" timestamp line would change.
 *
 * The timestamp in a generated file states when its **content** was last
 * updated. Rewriting it on every run would produce meaningless diffs and
 * dirty the working tree without any real change.
 *
 * The freshness marker `.context/generated-at.txt` is intentionally not
 * written with this class: it records when the generator last ran, so it
 * must be rewritten on every run.
 *
 * @package Application
 * @subpackage Composer
 */
final class GeneratedFileWriter
{
	/**
	 * Writes the content to the target file, unless the file exists and
	 * differs from the new content only in its timestamp lines.
	 *
	 * @param string $path Absolute path to the target file.
	 * @param string $content The newly generated content.
	 * @return bool True if the file was written, false if it was left untouched.
	 */
	public static function write(string $path, string $content): bool
	{
		/* ... */
	}


	/**
	 * Whether two versions of a generated document are identical
	 * once their timestamp lines are disregarded.
	 */
	public static function isUnchanged(string $existing, string $new): bool
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/IconBuilder/AbstractLanguageRenderer.php`

```php
namespace Application\Composer\IconBuilder;

/**
 * Abstract base class for language-specific icon method renderers. Provides
 * the shared region-marker structure and method iteration loop; subclasses
 * implement only the single-method rendering logic.
 *
 * The rendered output of {@see self::render()} is the text that replaces the
 * content between the `START METHODS` and `END METHODS` marker comments
 * inside the target PHP or JS file.
 *
 * @package Application
 * @subpackage Composer
 * @see PHPRenderer
 * @see JSRenderer
 * @see IconsReader
 */
abstract class AbstractLanguageRenderer
{
	/**
	 * Returns the icons reader instance providing the icon definitions
	 * to render.
	 *
	 * @return IconsReader
	 */
	public function getIconsReader(): IconsReader
	{
		/* ... */
	}


	/**
	 * Assembles and returns the complete replacement content that goes
	 * between the `START METHODS` and `END METHODS` marker comments.
	 *
	 * The output includes the region label marker, all generated icon
	 * method lines, and the endregion marker, surrounded by the blank
	 * lines that preserve the original file structure.
	 *
	 * @return string
	 */
	public function render(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/IconBuilder/IconBuilder.php`

```php
namespace Application\Composer\IconBuilder;

use AppUtils\OperationResult as OperationResult;

/**
 * Orchestrator that reads icon definitions from a JSON source file, renders
 * PHP and JS method blocks, and replaces the content between the
 * {@see self::MARKER_START} and {@see self::MARKER_END} marker comments in
 * the respective target files.
 *
 * Designed for build-time use and has no dependency on the full application
 * bootstrap, the `LocalFrameworkClone`, or the `t()` translation function.
 *
 * @package Application
 * @subpackage Composer
 * @see IconsReader
 * @see PHPRenderer
 * @see JSRenderer
 */
class IconBuilder
{
	public const ERROR_PHP_ICON_FILE_NOT_FOUND = 82301;
	public const ERROR_JS_ICON_FILE_NOT_FOUND = 82302;
	public const ERROR_START_MARKER_NOT_FOUND = 82303;
	public const ERROR_WRITE_FAILED = 82304;
	public const ERROR_END_MARKER_NOT_FOUND = 82305;
	public const ERROR_READ_FAILED = 82306;

	/**
	 * Returns the icons reader, creating it on first access.
	 *
	 * @return IconsReader
	 */
	public function getIcons(): IconsReader
	{
		/* ... */
	}


	/**
	 * Rebuilds the icon methods in both target PHP and JS files.
	 *
	 * Reads icon definitions from the JSON source, renders method code for
	 * each language, and replaces the content between the
	 * `START METHODS` / `END METHODS` marker comments in each target file.
	 *
	 * Returns a failed {@see OperationResult} when any of the following occur:
	 * - The PHP target file does not exist ({@see self::ERROR_PHP_ICON_FILE_NOT_FOUND}).
	 * - The JS target file does not exist ({@see self::ERROR_JS_ICON_FILE_NOT_FOUND}).
	 * - A start marker is absent in either target file ({@see self::ERROR_START_MARKER_NOT_FOUND}).
	 * - An end marker is absent in either target file ({@see self::ERROR_END_MARKER_NOT_FOUND}).
	 * - Reading a target file fails (e.g. permission denied) ({@see self::ERROR_READ_FAILED}).
	 * - Writing a target file fails (e.g. read-only file, full disk) ({@see self::ERROR_WRITE_FAILED}).
	 *
	 * @return OperationResult
	 */
	public function build(): OperationResult
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/IconBuilder/IconDefinition.php`

```php
namespace Application\Composer\IconBuilder;

/**
 * Value object for a single icon definition parsed from an icons JSON file.
 * Holds the icon's ID, FA icon name, and FA icon type (prefix), and provides
 * derived name forms used by the language renderers during code generation.
 *
 * @package Application
 * @subpackage Composer
 * @see IconsReader
 */
class IconDefinition
{
	/**
	 * Returns the icon's ID as defined in the JSON source file
	 * (e.g. `attention_required` or `apiClients`).
	 *
	 * @return string
	 */
	public function getID(): string
	{
		/* ... */
	}


	/**
	 * Returns the FontAwesome icon name (e.g. `exclamation-triangle`).
	 *
	 * @return string
	 */
	public function getIconName(): string
	{
		/* ... */
	}


	/**
	 * Returns the FontAwesome icon type / prefix (e.g. `far`, `fas`).
	 * Empty string when the default prefix applies.
	 *
	 * @return string
	 */
	public function getIconType(): string
	{
		/* ... */
	}


	/**
	 * Returns the full icon identifier in the form `type:name` when a type is
	 * present, or just the icon name when the type is empty.
	 *
	 * Examples: `far:sun`, `rocket`.
	 *
	 * @return string
	 */
	public function getFullIconName(): string
	{
		/* ... */
	}


	/**
	 * Returns the icon ID in UPPER_SNAKE_CASE form suitable for use as a
	 * PHP class constant name.
	 *
	 * Examples: `attention_required` → `ATTENTION_REQUIRED`,
	 * `apiClients` → `API_CLIENTS`, `actioncode` → `ACTIONCODE`.
	 *
	 * @return string
	 */
	public function getConstantName(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/IconBuilder/IconsReader.php`

```php
namespace Application\Composer\IconBuilder;

use AppUtils\FileHelper\JSONFile as JSONFile;
use UI\Icons\IconInfo as IconInfo;

/**
 * Parses an icons JSON file and returns a sorted, filtered list of
 * {@see IconDefinition} instances for use by the language renderers
 * during icon code generation.
 *
 * IDs are normalised on load (hyphens and spaces become underscores).
 * The spinner icon is excluded from the result set because it has
 * special runtime behaviour and must not be overwritten by the builder.
 *
 * @package Application
 * @subpackage Composer
 * @see IconDefinition
 * @see IconBuilder
 */
class IconsReader
{
	public const EXCLUDED_ICON_SPINNER = 'spinner';

	/**
	 * Returns the path to the icons JSON file.
	 *
	 * @return string
	 */
	public function getPath(): string
	{
		/* ... */
	}


	/**
	 * Returns all parsed icon definitions, sorted alphabetically by ID
	 * and with the spinner icon excluded.
	 *
	 * @return IconDefinition[]
	 */
	public function getIcons(): array
	{
		/* ... */
	}


	/**
	 * Returns the number of icon definitions in the parsed set.
	 *
	 * @return int
	 */
	public function countIcons(): int
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/IconBuilder/JSRenderer.php`

```php
namespace Application\Composer\IconBuilder;

/**
 * Renders JS icon accessor methods for insertion between the
 * `START METHODS` / `END METHODS` markers in a JS icon object.
 *
 * Each generated method follows the pattern:
 * <pre>
 *     {MethodName}:function() { return this.SetType('{iconName}'); },
 * </pre>
 *
 * The method name is the icon ID converted to PascalCase
 * (underscores are used as word separators).
 *
 * @package Application
 * @subpackage Composer
 * @see AbstractLanguageRenderer
 * @see PHPRenderer
 */
class JSRenderer extends AbstractLanguageRenderer
{
}


```
###  Path: `/src/classes/Application/Composer/IconBuilder/PHPRenderer.php`

```php
namespace Application\Composer\IconBuilder;

/**
 * Renders PHP icon accessor methods for insertion between the
 * `START METHODS` / `END METHODS` markers in a PHP icon class.
 *
 * Each generated method follows the pattern:
 * <pre>
 *     /**
 *      * @return $this
 *      *\/
 *     public function {methodName}() : self { return $this->setType('{iconName}'); }
 * </pre>
 *
 * The method name is the icon ID converted to camelCase
 * (underscores are used as word separators).
 *
 * @package Application
 * @subpackage Composer
 * @see AbstractLanguageRenderer
 * @see JSRenderer
 */
class PHPRenderer extends AbstractLanguageRenderer
{
}


```
###  Path: `/src/classes/Application/Composer/KeywordGlossary/Events/BaseDecorateGlossaryListener.php`

```php
namespace Application\Composer\KeywordGlossary\Events;

use AppUtils\ClassHelper as ClassHelper;
use Application\EventHandler\Event\EventInterface as EventInterface;
use Application\EventHandler\OfflineEvents\BaseOfflineListener as BaseOfflineListener;

/**
 * Base class for offline listeners that contribute sections to the
 * keyword glossary via {@see DecorateGlossaryEvent}.
 *
 * ## Usage
 *
 * Extend this class and implement {@see handleGlossaryDecoration()} to
 * add one or more {@see \Application\Composer\KeywordGlossary\GlossarySection}
 * instances to the event.
 *
 * @package Application
 * @subpackage Composer
 * @see DecorateGlossaryEvent
 */
abstract class BaseDecorateGlossaryListener extends BaseOfflineListener
{
	public function getEventName(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/KeywordGlossary/Events/DecorateGlossaryEvent.php`

```php
namespace Application\Composer\KeywordGlossary\Events;

use Application\Composer\KeywordGlossary\GlossarySection as GlossarySection;
use Application\EventHandler\OfflineEvents\BaseOfflineEvent as BaseOfflineEvent;

/**
 * Offline event fired when the keyword glossary is being decorated.
 * Listeners may contribute custom {@see GlossarySection} instances
 * which the generator will include in the rendered glossary document.
 *
 * ## Usage
 *
 * 1. Add listeners in the offline event folder named `DecorateGlossary`.
 * 2. Extend the base class {@see BaseDecorateGlossaryListener}.
 *
 * @package Application
 * @subpackage Composer
 */
class DecorateGlossaryEvent extends BaseOfflineEvent
{
	public const EVENT_NAME = 'DecorateGlossary';

	public function getName(): string
	{
		/* ... */
	}


	/**
	 * Appends a glossary section contributed by a listener.
	 *
	 * @param GlossarySection $section
	 * @return void
	 */
	public function addSection(GlossarySection $section): void
	{
		/* ... */
	}


	/**
	 * Returns all glossary sections collected from listeners.
	 *
	 * @return GlossarySection[]
	 */
	public function getSections(): array
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/KeywordGlossary/GlossarySection.php`

```php
namespace Application\Composer\KeywordGlossary;

/**
 * Immutable value object representing a single section in the keyword
 * glossary, with a heading, column headers, and a list of entries.
 *
 * @package Application
 * @subpackage Composer
 */
final class GlossarySection
{
	public function getHeading(): string
	{
		/* ... */
	}


	/**
	 * @return string[]
	 */
	public function getColumnHeaders(): array
	{
		/* ... */
	}


	/**
	 * @return GlossarySectionEntry[]
	 */
	public function getEntries(): array
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/KeywordGlossary/GlossarySectionEntry.php`

```php
namespace Application\Composer\KeywordGlossary;

/**
 * Immutable value object representing a single row in a {@see GlossarySection},
 * holding the cell values for that row.
 *
 * @package Application
 * @subpackage Composer
 */
final class GlossarySectionEntry
{
	/**
	 * @return string[]
	 */
	public function getValues(): array
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/KeywordGlossary/KeywordEntry.php`

```php
namespace Application\Composer\KeywordGlossary;

/**
 * Immutable value object representing a single keyword entry with its
 * optional context and the list of module IDs that declare it.
 *
 * @package Application
 * @subpackage Composer
 */
final class KeywordEntry
{
	public function getKeyword(): string
	{
		/* ... */
	}


	public function getContext(): string
	{
		/* ... */
	}


	/**
	 * @return string[]
	 */
	public function getModuleIds(): array
	{
		/* ... */
	}


	/**
	 * Returns a new instance with the given module ID appended (immutable update).
	 *
	 * @param string $moduleId
	 * @return self
	 */
	public function addModuleId(string $moduleId): self
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/KeywordGlossary/KeywordGlossaryBuilder.php`

```php
namespace Application\Composer\KeywordGlossary;

use Application\Composer\ModulesOverview\ModuleInfo as ModuleInfo;

/**
 * Builds a deduplicated, sorted list of {@see KeywordEntry} objects
 * from a collection of {@see ModuleInfo} value objects.
 *
 * Encapsulates the keyword collection, conflict detection, deduplication,
 * and alphabetical sorting that was previously duplicated across
 * {@see KeywordGlossaryGenerator} and `ModuleJsonExportGenerator`.
 *
 * @package Application
 * @subpackage Composer
 */
final class KeywordGlossaryBuilder
{
	/**
	 * Builds the deduplicated and alphabetically sorted keyword entry list.
	 *
	 * Keywords are keyed by their lowercase form; only the first-seen casing is
	 * preserved. When the same keyword appears in multiple modules, the module
	 * IDs are merged. A conflict warning is issued via the progress callback when
	 * the same keyword carries different context strings across modules.
	 *
	 * @return KeywordEntry[]
	 */
	public function build(): array
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/KeywordGlossary/KeywordGlossaryGenerator.php`

```php
namespace Application\Composer\KeywordGlossary;

use AppUtils\FileHelper\FolderInfo as FolderInfo;
use Application\Composer\GeneratedFileWriter as GeneratedFileWriter;
use Application\Composer\KeywordGlossary\Events\DecorateGlossaryEvent as DecorateGlossaryEvent;
use Application\Composer\ModulesOverview\ModuleContextFileFinder as ModuleContextFileFinder;
use Application\Composer\ModulesOverview\ModuleInfoParser as ModuleInfoParser;
use Application\EventHandler\OfflineEvents\OfflineEventsManager as OfflineEventsManager;

/**
 * Orchestrates the keyword-glossary generation workflow.
 *
 * Discovers all `module-context.yaml` files via {@see ModuleContextFileFinder},
 * delegates parsing to {@see ModuleInfoParser} to obtain {@see ModuleInfo} value
 * objects from each (files lacking `id`, `label`, or `description` are skipped),
 * delegates keyword deduplication and sorting to {@see KeywordGlossaryBuilder},
 * fires {@see DecorateGlossaryEvent} via the offline events manager to collect
 * custom {@see GlossarySection} instances, renders the Markdown document
 * via {@see KeywordGlossaryRenderer}, and writes it to the specified output path.
 *
 * @package Application
 * @subpackage Composer
 */
final class KeywordGlossaryGenerator
{
	/**
	 * Returns the root folder.
	 *
	 * @return FolderInfo
	 */
	public function getRootFolder(): FolderInfo
	{
		/* ... */
	}


	/**
	 * Runs the full generation workflow and writes the output file.
	 *
	 * @param string $outputPath Absolute path to the Markdown output file.
	 * @return void
	 */
	public function generate(string $outputPath): void
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/KeywordGlossary/KeywordGlossaryRenderer.php`

```php
namespace Application\Composer\KeywordGlossary;

/**
 * Renders a Markdown keyword-glossary document from pre-sorted
 * {@see KeywordEntry} and {@see GlossarySection} collections.
 *
 * The caller is responsible for sorting both collections before construction.
 * Uses LF-only ("\n") line endings for OS-independent output.
 *
 * @package Application
 * @subpackage Composer
 */
final class KeywordGlossaryRenderer
{
	/**
	 * Returns the keyword entries.
	 *
	 * @return KeywordEntry[]
	 */
	public function getKeywords(): array
	{
		/* ... */
	}


	/**
	 * Returns the custom glossary sections.
	 *
	 * @return GlossarySection[]
	 */
	public function getSections(): array
	{
		/* ... */
	}


	/**
	 * Builds and returns the complete Markdown document string.
	 *
	 * @return string
	 */
	public function render(): string
	{
		/* ... */
	}


	/**
	 * Renders a single glossary section as an array of Markdown lines.
	 *
	 * Produces the section heading (`## {heading}`), a Markdown table
	 * header with the section's column headers, and one table row per
	 * {@see GlossarySectionEntry}.
	 *
	 * @param GlossarySection $section
	 * @return string[]
	 */
	public function renderSection(GlossarySection $section): array
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/KeywordGlossary/KeywordParser.php`

```php
namespace Application\Composer\KeywordGlossary;

/**
 * Parses a raw keyword string of the form "TERM (context description)"
 * into its constituent parts.
 *
 * Edge cases handled:
 * - No parenthesis present → context is empty string.
 * - Nested parentheses → context is trimmed to the last `)`.
 * - Empty string → returns empty keyword and context.
 *
 * @package Application
 * @subpackage Composer
 */
final class KeywordParser
{
	/**
	 * Parses a raw keyword string into its keyword and context parts.
	 *
	 * @param  string $rawKeyword Raw keyword string, e.g. "SOCCER (default enrichment system)".
	 * @return array{keyword: string, context: string}
	 */
	public static function parse(string $rawKeyword): array
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/ModulesOverview/ModuleContextFileFinder.php`

```php
namespace Application\Composer\ModulesOverview;

use AppUtils\FileHelper as FileHelper;
use AppUtils\FileHelper\FileInfo as FileInfo;
use AppUtils\FileHelper\FolderInfo as FolderInfo;
use Symfony\Component\Yaml\Yaml as Yaml;

/**
 * Discovers all `module-context.yaml` files in the project by
 * following the import chain defined in the project's `context.yaml`.
 *
 * Handles two import styles:
 * - Glob patterns ending in `module-context.yaml` (e.g. `assets/classes/ ** /module-context.yaml`)
 * - References to other `context.yaml` files (recursed into)
 *
 * @package Application
 * @subpackage Composer
 */
final class ModuleContextFileFinder
{
	/**
	 * Parses the project's `context.yaml` and recursively follows
	 * all `import` entries to collect every `module-context.yaml` file.
	 *
	 * @return FileInfo[]
	 */
	public function findAll(): array
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/ModulesOverview/ModuleInfo.php`

```php
namespace Application\Composer\ModulesOverview;

/**
 * Immutable value object holding parsed metadata for a single
 * module discovered from a `module-context.yaml` file.
 *
 * @package Application
 * @subpackage Composer
 */
final class ModuleInfo
{
	public function getId(): string
	{
		/* ... */
	}


	public function getLabel(): string
	{
		/* ... */
	}


	public function getDescription(): string
	{
		/* ... */
	}


	/**
	 * @return string[]
	 */
	public function getRelatedModules(): array
	{
		/* ... */
	}


	public function getSourcePath(): string
	{
		/* ... */
	}


	public function getContextOutputFolder(): string
	{
		/* ... */
	}


	public function getComposerPackage(): string
	{
		/* ... */
	}


	/**
	 * Returns the list of domain-specific keywords declared for this module
	 * in its `module-context.yaml` `moduleMetaData.keywords` field.
	 *
	 * @return string[]
	 */
	public function getKeywords(): array
	{
		/* ... */
	}


	/**
	 * Returns the list of relative paths to markdown files declared under
	 * `moduleMetaData.exportDocs` in the module's `module-context.yaml`.
	 * Paths are relative to the module's source directory.
	 *
	 * @return string[]
	 */
	public function getExportDocs(): array
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/ModulesOverview/ModuleInfoParser.php`

```php
namespace Application\Composer\ModulesOverview;

use AppUtils\FileHelper\FileInfo as FileInfo;
use AppUtils\FileHelper\FolderInfo as FolderInfo;
use AppUtils\FileHelper\JSONFile as JSONFile;
use Application\Composer\BuildMessages as BuildMessages;
use Symfony\Component\Yaml\Exception\ParseException as ParseException;
use Symfony\Component\Yaml\Yaml as Yaml;

/**
 * Parses individual `module-context.yaml` files into {@see ModuleInfo}
 * value objects.
 *
 * Encapsulates YAML parsing, source-path resolution, Composer-package
 * resolution, and CTX output-folder resolution so that every generator
 * that consumes module metadata ({@see ModulesOverviewGenerator},
 * application-level `ModuleJsonExportGenerator`, etc.) shares a single,
 * authoritative implementation.
 *
 * @package Application
 * @subpackage Composer
 */
final class ModuleInfoParser
{
	/**
	 * Parses a single `module-context.yaml` file and returns the corresponding
	 * {@see ModuleInfo}. Returns `null` if the file cannot be parsed or lacks a
	 * valid `moduleMetaData` section; diagnostics are registered via {@see BuildMessages}.
	 *
	 * @param FileInfo $file
	 * @return ModuleInfo|null
	 */
	public function parseFile(FileInfo $file): ?ModuleInfo
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/ModulesOverview/ModuleJsonExportGenerator.php`

```php
namespace Application\Composer\ModulesOverview;

use AppUtils\FileHelper\FileInfo as FileInfo;
use AppUtils\FileHelper\FolderInfo as FolderInfo;
use Application\Composer\KeywordGlossary\Events\DecorateGlossaryEvent as DecorateGlossaryEvent;
use Application\Composer\KeywordGlossary\KeywordGlossaryBuilder as KeywordGlossaryBuilder;
use Application\EventHandler\OfflineEvents\OfflineEventsManager as OfflineEventsManager;
use Symfony\Component\Yaml\Yaml as Yaml;

/**
 * Generic, subclassable generator that encapsulates the
 * application-agnostic module JSON export workflow.
 *
 * Discovers and parses all `module-context.yaml` files via
 * {@see ModuleContextFileFinder} and {@see ModuleInfoParser}, resolves
 * README overviews via {@see ReadmeOverviewParser} and module briefs via
 * {@see resolveModuleBrief()}, builds the keyword glossary via
 * {@see KeywordGlossaryBuilder}, fires {@see DecorateGlossaryEvent} to
 * collect custom glossary sections, and writes a JSON document with
 * `generatedAt`, `modules`, `glossary`, `glossarySections`, and
 * `projectDocs` keys.
 *
 * **Project-level docs (`projectDocs`):** Cross-cutting platform documentation
 * with no natural module owner can be declared in the root `context.yaml`
 * under a `projectMetaData.exportDocs` section:
 *
 * ```yaml
 * projectMetaData:
 *   exportDocs:
 *     - docs/platform/module-map.md
 *     - docs/platform/system-map.md
 * ```
 *
 * The generator reads these paths at build time, applies the same containment
 * guard used for module-level `additionalDocs`, and emits a `projectDocs`
 * top-level key in the JSON output (always present; empty array when no
 * project docs are declared).
 *
 * Applications can subclass this generator and override the hook methods
 * {@see resolveModuleSource()} and {@see resolveModuleBrief()} to customise
 * module source classification and brief resolution without duplicating the
 * core data-collection workflow.
 *
 * Progress output is routed through the optional `$onProgress` callable.
 * When `null`, no output is produced, which is suitable for automated or
 * test contexts.
 *
 * @package Application
 * @subpackage Composer
 */
class ModuleJsonExportGenerator
{
	/**
	 * Orchestrates the full workflow: discovers modules, resolves descriptions
	 * and briefs, builds the glossary, collects glossary sections, resolves
	 * project-level docs, and writes the JSON output file.
	 *
	 * By default only modules that have a brief are included in the output.
	 * Pass `true` for `$includeAll` to include modules without a brief.
	 *
	 * The JSON output always contains a `projectDocs` top-level key (an array
	 * of `{fileName, content}` objects). It is populated from the
	 * `projectMetaData.exportDocs` section in the root `context.yaml`. When
	 * that section is absent or declares no entries, `projectDocs` is an
	 * empty array.
	 *
	 * @param string $outputPath Absolute path to the JSON output file.
	 * @param bool   $includeAll When true, modules without a brief are also included.
	 * @return void
	 */
	public function generate(string $outputPath, bool $includeAll = false): void
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/ModulesOverview/ModulesOverviewGenerator.php`

```php
namespace Application\Composer\ModulesOverview;

use AppUtils\FileHelper\FolderInfo as FolderInfo;
use Application\Composer\BuildMessages as BuildMessages;
use Application\Composer\GeneratedFileWriter as GeneratedFileWriter;

/**
 * Orchestrates the module overview generation workflow.
 *
 * Discovers all `module-context.yaml` files via {@see ModuleContextFileFinder},
 * parses each into a {@see ModuleInfo} value object, renders the resulting
 * Markdown document via {@see ModulesOverviewRenderer}, and writes it to
 * `docs/agents/project-manifest/modules-overview.md`.
 *
 * @package Application
 * @subpackage Composer
 */
final class ModulesOverviewGenerator
{
	/**
	 * Runs the full generation workflow and writes the output file.
	 *
	 * @return void
	 */
	public function generate(): void
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/ModulesOverview/ModulesOverviewRenderer.php`

```php
namespace Application\Composer\ModulesOverview;

/**
 * Renders a Markdown overview document from a collection of {@see ModuleInfo}
 * objects. Modules are grouped by Composer package, sorted alphabetically
 * within each group. Packages themselves are sorted alphabetically.
 *
 * @package Application
 * @subpackage Composer
 */
final class ModulesOverviewRenderer
{
	/**
	 * Builds and returns the complete Markdown document string.
	 *
	 * @return string
	 */
	public function render(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/ModulesOverview/ReadmeOverviewParser.php`

```php
namespace Application\Composer\ModulesOverview;

/**
 * Utility class for extracting the `## Overview` section text
 * from a module's README.md file.
 *
 * @package Application
 * @subpackage Composer
 */
final class ReadmeOverviewParser
{
	/**
	 * Extracts the text content of the `## Overview` section from a README.md file.
	 *
	 * Returns the trimmed text between the `## Overview` heading and the next
	 * `##` heading (or the end of the file). Returns `null` if the file does
	 * not exist or contains no `## Overview` section.
	 *
	 * @param string $readmePath Absolute path to the README.md file.
	 * @return string|null The trimmed overview text, or null if not found.
	 */
	public static function extractOverview(string $readmePath): ?string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/RepositorySync/RepositoryDifference.php`

```php
namespace Application\Composer\RepositorySync;

/**
 * Describes one way in which a consumer's `repositories` entry
 * deviates from the framework's: either it is missing, or the
 * consumer's definition differs from the framework's.
 *
 * @package Application
 * @subpackage Composer
 * @see RepositorySync
 */
final class RepositoryDifference
{
	public const TYPE_MISSING = 'missing';
	public const TYPE_CHANGED = 'changed';

	public function getType(): string
	{
		/* ... */
	}


	public function isMissing(): bool
	{
		/* ... */
	}


	public function getKey(): string
	{
		/* ... */
	}


	/**
	 * @return array<string, mixed>
	 */
	public function getFrameworkDefinition(): array
	{
		/* ... */
	}


	/**
	 * @return array<string, mixed>|null
	 */
	public function getConsumerDefinition(): ?array
	{
		/* ... */
	}


	/**
	 * One-line summary, for build messages.
	 *
	 * @return string
	 */
	public function getSummary(): string
	{
		/* ... */
	}


	/**
	 * Multi-line description including the definitions, for the sync report.
	 *
	 * @return string
	 */
	public function getDetails(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/RepositorySync/RepositorySync.php`

```php
namespace Application\Composer\RepositorySync;

use Application\Composer\BuildMessages as BuildMessages;
use Throwable as Throwable;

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
	public const BUILD_MESSAGE_SOURCE = 'FrameworkRepositories';
	public const FRAMEWORK_VENDOR_PATH = 'vendor/mistralys/application_framework/composer.json';
	public const SYNC_COMMAND = 'composer sync-framework-repositories';

	/**
	 * Creates an instance for an application, using the framework
	 * copy installed in its `vendor` folder.
	 *
	 * @param string $applicationRoot Folder that contains the application's `composer.json`.
	 * @return self
	 */
	public static function createForApplication(string $applicationRoot): self
	{
		/* ... */
	}


	/**
	 * Finds all entries in which the consumer deviates from the framework.
	 *
	 * @return list<RepositoryDifference>
	 * @throws RepositorySyncException
	 */
	public function getDifferences(): array
	{
		/* ... */
	}


	public function hasDifferences(): bool
	{
		/* ... */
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
	public function sync(): array
	{
		/* ... */
	}


	/**
	 * Read-only check for a consumer's build script. Reports every
	 * deviation as a build warning, so that it appears in the summary
	 * block printed at the end of the build. Never throws: a failing
	 * check is reported as a warning as well, and does not stop the build.
	 *
	 * @param string $applicationRoot
	 * @return void
	 */
	public static function checkForBuild(string $applicationRoot): void
	{
		/* ... */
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
	public static function runSync(string $applicationRoot): void
	{
		/* ... */
	}


	/**
	 * Encodes a value as compact JSON with its keys sorted, for
	 * order-independent comparison and for display.
	 *
	 * @param mixed $value
	 * @return string
	 */
	public static function encodeInline(mixed $value): string
	{
		/* ... */
	}


	/**
	 * Determines the identity of a repository entry: inline packages are
	 * identified by the package name, all others by type and URL.
	 *
	 * @param array<string, mixed> $definition
	 * @return string
	 */
	public static function resolveKey(array $definition): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/RepositorySync/RepositorySyncException.php`

```php
namespace Application\Composer\RepositorySync;

use Application\Exception\ApplicationException as ApplicationException;

/**
 * Exception thrown by the {@see RepositorySync} when the Composer
 * files cannot be read, or the consumer's file cannot be rewritten.
 *
 * @package Application
 * @subpackage Composer
 */
class RepositorySyncException extends ApplicationException
{
	public const ERROR_FILE_NOT_FOUND = 9990601;
	public const ERROR_INVALID_COMPOSER_FILE = 9990602;
	public const ERROR_FORMATTING_NOT_REPRODUCIBLE = 9990603;
	public const ERROR_CANNOT_WRITE_FILE = 9990604;
}


```
###  Path: `/src/classes/Application/Composer/RequestCacheKeys/RequestCacheKeysGenerator.php`

```php
namespace Application\Composer\RequestCacheKeys;

use AppUtils\FileHelper\FolderInfo as FolderInfo;
use Application\Exception\ApplicationException as ApplicationException;
use Connectors\Request\BaseRequest as BaseRequest;
use Connectors\Request\RequestCacheIdentity as RequestCacheIdentity;
use PhpToken as PhpToken;
use RecursiveDirectoryIterator as RecursiveDirectoryIterator;
use RecursiveIteratorIterator as RecursiveIteratorIterator;
use ReflectionClass as ReflectionClass;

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
	public const ERROR_CLASS_FILE_NOT_FOUND = 9991401;
	public const ERROR_END_MARKER_MISSING = 9991402;
	public const ERROR_CLASS_DECLARATION_NOT_FOUND = 9991403;
	public const ERROR_WRITE_FAILED = 9991404;
	public const ERROR_START_MARKER_MISSING = 9991405;
	public const ERROR_ALIASED_REQUEST_CLASS = 9991406;
	public const MARKER_START = '/* START CACHE HASH PROPERTIES */';
	public const MARKER_END = '/* END CACHE HASH PROPERTIES */';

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
	public function findClasses(): array
	{
		/* ... */
	}


	/**
	 * Regenerates the constants of all request classes found in the folders.
	 *
	 * @return string[] The classes whose source file was changed.
	 * @throws ApplicationException
	 */
	public function generate(): array
	{
		/* ... */
	}


	/**
	 * Finds the classes whose generated constants are out of date
	 * or missing, without touching any file.
	 *
	 * @return string[]
	 * @throws ApplicationException
	 */
	public function findOutdated(): array
	{
		/* ... */
	}


	/**
	 * @param class-string $class
	 * @param bool $write Whether to write the updated source file. When `false`, only reports whether it would change.
	 * @return bool Whether the class source differs from the generated content.
	 * @throws ApplicationException
	 */
	public function processClass(string $class, bool $write): bool
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Application/Composer/RequestCacheKeys/RequestCachePropertyResolver.php`

```php
namespace Application\Composer\RequestCacheKeys;

use Connectors\Request\Attributes\ExcludeFromCacheHash as ExcludeFromCacheHash;
use ReflectionClass as ReflectionClass;
use ReflectionProperty as ReflectionProperty;

/**
 * Resolves which properties of a request class are part of its cache
 * identity. This is the reflection step of the build-time extraction:
 * the result is written into the class by {@see RequestCacheKeysGenerator},
 * so the runtime never needs to reflect.
 *
 * Every non-static property declared anywhere in the class chain is part
 * of the identity, unless it is marked with {@see ExcludeFromCacheHash}.
 * A property that is forgotten in a subclass therefore causes a cache
 * miss instead of a wrong cache hit.
 *
 * Properties contributed by traits are skipped, as are static ones.
 * A non-private property that is redeclared in a subclass is counted
 * once, and excluded if any of its declarations says so.
 *
 * @package Application
 * @subpackage Composer
 * @see RequestCacheKeysGenerator
 */
class RequestCachePropertyResolver
{
	/**
	 * @param class-string $class
	 * @return string[] Sorted property keys in the format `Declaring\Class::propertyName`.
	 */
	public function resolve(string $class): array
	{
		/* ... */
	}
}


```