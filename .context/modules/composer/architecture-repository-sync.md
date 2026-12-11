# Application Composer - RepositorySync Subpackage
_SOURCE: Framework repository drift check and sync for consuming applications_
# Framework repository drift check and sync for consuming applications
```
// Structure of documents
└── src/
    └── classes/
        └── Application/
            └── Composer/
                └── RepositorySync/
                    └── RepositoryDifference.php
                    └── RepositorySync.php
                    └── RepositorySyncException.php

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