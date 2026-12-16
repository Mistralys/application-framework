# Application Framework - Core System Overview
_SOURCE: Project README_
# Project README
```
// Structure of documents
└── README.md

```
###  Path: `README.md`

```md
<img src="src/themes/default/img/app-framework-logo.png" width="110" align="right">

# Application Framework

All-in-one PHP framework and UI layer for building web and intranet
applications.

## Introduction 

The framework is designed to be a solid foundation for custom-built web 
applications. The integrated functionality helps to focus on the application 
logic, while being able to create the necessary administration screens, 
APIs and more with minimal effort.

Note that it is not a CMS: it is exclusively a tool for building custom 
applications. Supporting features are available out of the box, like the 
notepad or image library, but anything your application needs to do must 
be implemented by you. 

One of the core functionalities of the framework is to provide an extensive
ecology of classes for accessing custom data stored in the database. 
This includes complex filtering capabilities as well as a versioning 
system with record state tracking (draft, published, etc.).

## Features overview

- PHP helper classes for UI elements
- Form building system - every screen is a form
- Rule-based application environment detection
- Advanced database-stored data handling tools
- Class-based extensible templating system
- Localization system for UI translation
- News central (release notes, etc.)
- Event handling system
- Image media library and UI
- Tagging system and UI
- Versioning system with state tracking
- Disposables system for automated garbage collection
- API response caching (file-based, opt-in via Interface + Trait; TTL and manual strategies)
- SSO via CAS
- Interface Translations: English, German, French
- Build-time module documentation generators (Modules Overview, Keyword Glossary)
- Own ecology of supporting libraries

## Requirements

- PHP 7.4 or higher (fully PHP 8 compatible)
- [Composer](https://getcomposer.org)
- MariaDB or MySQL database with InnoDB support
- Webserver 

## Installation

The framework can be installed as a regular Composer dependency.
However, the required application skeleton of folders and files
can currently only be generated dynamically using the 
[Framework Manager][], which is currently still a private project.

Documentation on how to set up an application using the framework
is still in progress. In the meantime, the example application can
be used as a reference (see [Example application](#example-application)).

## Example application

The framework includes a sample application which is used as a reference for 
available features, best practices, and testing. It can also be used as
the basis for a new application.

You will find it in the `tests/application` folder.

**Installation**

The quickest way to set up the example application is with the interactive
setup command:

```bash
composer setup
```

This will prompt you for database and UI settings, create the database if
it does not exist, import `docs/sql/pristine.sql`, and seed the test data
automatically. Re-running the command is safe — existing values are shown as
defaults and pressing Enter preserves them.

<details>
<summary>Manual setup (alternative)</summary>

1. Import the SQL file `docs/sql/pristine.sql` into a database.
2. Open the folder `tests/application/config`.
3. Copy `test-db-config.dist.php` to `test-db-config.php`.
4. Copy `test-ui-config.dist.php` to `test-ui-config.php`.
5. Edit the settings in both files.
6. Run `composer seed-tests` to seed the test data.

</details>

After setup, access the `tests/application` folder via the webserver.

> **Note:** The generated config files (`test-db-config.php`,
> `test-ui-config.php`) are listed in `.gitignore` and must never be
> committed to version control — they contain local credentials and are
> derived from the `.dist.php` templates.

## Composer commands

These are custom Composer commands that are available 
when developing locally.

### Build

The build step generates module documentation artefacts from `module-context.yaml`
files discovered throughout the codebase, regenerates the API method index, and
rebuilds offline event listeners. It then runs CTX generation and writes the
`.context/generated-at.txt` timestamp afterwards — `composer build-docs` does the
same for the documentation-only chain.

```bash
composer build
```

### Setup

Interactive one-command setup for the local development environment.
Prompts for database and UI settings, generates `test-db-config.php` and
`test-ui-config.php` from their `.dist.php` templates, creates the database
if it does not exist, imports `docs/sql/pristine.sql`, and runs
`composer seed-tests` automatically on completion.

```bash
composer setup
```

Re-running the command is safe (idempotent): existing config values are read
back and shown as defaults; pressing Enter without typing preserves them.
If the database connection fails, the script re-prompts for credentials until
a successful connection is established.

The script can also be invoked directly:

```bash
php tools/setup-local.php
```

> **Requires an interactive terminal (TTY).** Do not pipe or redirect input to
> this command — `stty -echo` (used to suppress password echo) relies on an
> attached TTY and will behave unexpectedly in non-interactive contexts.

### Seed test database

Truncates all tables in the test database and re-populates them with the
standard framework seed data (system users, locales, and countries).
Run this once after importing `docs/sql/pristine.sql`, and again whenever
the test database needs to be reset to a known state.

```bash
composer seed-tests
```

The command runs two process-isolated steps in sequence:

1. `php tools/seed-truncate.php` — empties all base tables
2. `php tools/seed-insert.php` — inserts system users, locales, and countries

The command requires the test database to be accessible and configured
(see `tests/application/config/test-db-config.php`). It is **idempotent**:
running it on an already-seeded database produces the same result with
no errors. On failure it prints a human-readable error message and exits
with code 1, making it safe to use in CI pipelines.

### Clear caches

Clears all caches used by the framework, including the dynamic
class cache.

```bash
composer clear-caches
```

## Developer Tools

The `tools/` directory contains local-development CLI scripts. These are
version-controlled and intended for developer use only — they are not part
of the framework runtime.

### Getting started as a contributor

The fastest way to get your local environment up and running is the interactive
developer menu. From the project root, run:

```bash
# Unix / macOS
./menu.sh

# Windows
menu.cmd
```

The menu will automatically run `composer install` if `vendor/` is missing,
then present a numbered list of common tasks. Choose **option 1** to run the
interactive local-environment setup wizard, which configures the database and
generates the required config files.

### Setup Script

`tools/setup-local.php` is the interactive local-environment setup script
(see [`composer setup`](#setup) above). It can be run directly with
`php tools/setup-local.php` or via `composer setup`.

**Generated files and version control**

The script generates `tests/application/config/test-db-config.php` and
`tests/application/config/test-ui-config.php` from their `.dist.php`
counterparts. Both generated files are listed in `.gitignore` and **must not
be committed** — they contain local database credentials. The `.dist.php`
templates (which contain no credentials) are version-controlled and serve as
the canonical structure reference.

**Platform and TTY notes**

| Scenario | Behaviour |
|---|---|
| Unix / macOS (interactive TTY) | Password input is hidden via `stty -echo`. Ctrl-C restores echo via a `pcntl_signal` SIGINT handler. |
| Windows | Password input is **visible in the terminal** — `stty` is not available on Windows. A warning is printed before the password prompt. |
| Windows (some PHP builds) | `pcntl_signal` may not be compiled in. If you interrupt the script with Ctrl-C during a password prompt, terminal echo may remain suppressed. Run `stty echo` in your terminal to restore it manually. |
| Non-interactive / piped context | The script is not designed for non-interactive use. Running it without an attached TTY (e.g. via pipe or CI) may leave echo enabled and produce garbled output. |

**CAS authentication mode**

By default the setup script writes `TESTS_SESSION_TYPE = 'NoAuth'` into
`test-ui-config.php`. This setting is not prompted interactively — it must be
changed manually when CAS authentication is required.

To enable CAS mode:

1. Open `tests/application/config/test-ui-config.php` and change the constant:
   ```php
   const TESTS_SESSION_TYPE = 'CAS';
   ```
2. Copy the CAS configuration template and fill in your server details:
   ```bash
   cp tests/application/config/test-cas-config.dist.php \
      tests/application/config/test-cas-config.php
   ```
3. Edit `test-cas-config.php` and set the following constants to match your
   CAS / LDAP environment:

   | Constant | Description |
   |---|---|
   | `APP_CAS_HOST` | CAS server hostname (e.g. `cas.example.com`) |
   | `APP_CAS_PORT` | CAS server port (default `443`) |
   | `TESTS_CAS_FIELD_EMAIL` | CAS response field for the user's email address |
   | `TESTS_CAS_FIELD_FIRST_NAME` | CAS response field for given name |
   | `TESTS_CAS_FIELD_LAST_NAME` | CAS response field for family name |
   | `TESTS_CAS_FIELD_FOREIGN_ID` | CAS response field used as the external user ID |
   | `APP_LDAP_HOST` / `APP_LDAP_PORT` | LDAP server connection details |
   | `APP_LDAP_DN` / `APP_LDAP_USERNAME` / `APP_LDAP_PASSWORD` | LDAP bind credentials |

> `test-cas-config.php` is gitignored alongside the other generated config
> files — it must never be committed.

**CAS service URL:** The CAS auth type sends one fixed service URL to the CAS
server: the application root (`rtrim(APP_URL, '/') . '/'`, see
`getServiceURL()`). Register exactly this URL with the CAS server for each
environment, not a pattern. It must point to a dispatcher that authenticates;
apps whose root dispatcher does not can override `getServiceURL()`. After
login, users are returned to the page they originally requested.

### CLI Utility Library

`tools/include/cli-utilities.php` is the shared helper library included by
every script in `tools/`. It provides four console I/O functions:

| Function | Signature | Description |
|---|---|---|
| `writeln` | `writeln(string $text = '') : void` | Writes a line to STDOUT followed by a newline. Pass an empty string for a blank line. |
| `color` | `color(string $text, string $color) : string` | Wraps text in ANSI colour codes. Supported values: `green`, `red`, `yellow`, `cyan`, `bold`. Returns plain text (no ANSI codes) when the colour name is unrecognised, or when running on Windows (`PHP_OS_FAMILY === 'Windows'`). The Windows fallback is intentionally conservative — plain text is returned for all Windows environments to avoid a dependency on runtime terminal-capability detection. Modern terminals such as Windows Terminal and PowerShell 7+ do support ANSI, but detecting them reliably requires additional checks. |
| `prompt` | `prompt(string $label, string $default = '') : string` | Displays a labelled prompt and reads a trimmed line from STDIN. Returns `$default` when the user submits an empty line. |
| `promptPassword` | `promptPassword(string $label, string $default = '') : string` | Like `prompt`, but suppresses character echo on Unix-like systems via `stty -echo`. On Windows or when `stty` is unavailable, input is read with echo visible and a warning is shown. |

All functions are guarded with `function_exists()` so the file can be safely
included more than once.

### Developer Menu

An interactive numbered menu that groups the most common developer tasks in a
single entry point. Launch it from the project root with:

```bash
# Unix
./menu.sh

# Windows
menu.cmd

# Direct (any platform)
php tools/menu.php
```

If the `vendor/` directory is missing when the menu starts, `composer install`
is run automatically before the menu is displayed.

**Available options**

| # | Label | Command invoked |
|---|---|---|
| 1 | Setup local environment | `php tools/setup-local.php` |
| 2 | Build | `composer build` |
| 3 | Run tests | `composer test` (full) or `composer test-filter -- <pattern>` |
| 4 | Clear caches | `composer clear-caches` |
| 5 | Seed test database | `composer seed-tests` |
| 6 | PHPStan analysis | `composer analyze` |
| 0 | Exit | — |

Option **3 (Run tests)** sub-prompts for an optional filter pattern. Leaving it
empty runs the full test suite; entering a pattern runs only matching tests.

The menu loops after each action completes so you can run multiple tasks in
sequence without re-launching the script.

**Launchers**

| File | Platform | Notes |
|---|---|---|
| `menu.sh` | Unix / macOS | Executable (`chmod +x`). Uses `#!/usr/bin/env bash` for portability. |
| `menu.cmd` | Windows | Uses `cd /d "%~dp0"` to handle drive-letter differences. |
| `tools/menu.php` | Any | Core implementation; can be invoked directly with `php`. |

## Build-Time Documentation Generators

The `Application\Composer` namespace provides build-time utilities that generate
two Markdown documentation artefacts automatically on every `composer build`:

- **Modules Overview** (`docs/agents/project-manifest/modules-overview.md`) — a
  Markdown table of all modules, their source paths, context doc locations, and
  inter-module dependencies. Discovered from `module-context.yaml` files.
- **Keyword Glossary** (`docs/agents/project-manifest/module-glossary.md`) — a
  Markdown glossary mapping opaque domain terms to the modules that define them.
  Application modules can contribute custom sections via the `DecorateGlossaryEvent`
  offline event.

To register a module for discovery, add a `module-context.yaml` next to its classes:

```yaml
moduleMetaData:
  id: "my-module"
  label: "My Module"
  description: "What this module does."
  keywords:
    - "Widget (the core UI component)"
```

See [`src/classes/Application/Composer/README.md`](src/classes/Application/Composer/README.md)
for full API documentation and the offline-event integration guide.

## CTX Integration

The project uses CTX to generate context files for AI-assisted development,
and to provide an MCP server for integration with IDEs like PHPStorm to 
access the framework's AI tools.

### Related commands

#### Start the MCP Server

```bash
ctx server
```

#### Generate all files

```bash
composer build-docs
```

This regenerates the module documentation and then the CTX files. Calling
`ctx generate` directly skips the post-processing step (file statistics
stripping and the `.context/generated-at.txt` timestamp).

#### Server information

This fetches a JSON-lines list of configurations and tools available 
in the server.

```bash
(echo '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2024-11-05","capabilities":{},"clientInfo":{"name":"test-client","version":"1.0.0"}}}'; \
 echo '{"jsonrpc":"2.0","method":"notifications/initialized"}'; \
 echo '{"jsonrpc":"2.0","id":2,"method":"tools/list","params":{}}') | ctx server -c context.yaml
```

## Documentation

The framework's documentation is available locally by pointing a browser to 
the `docs` folder, and online in the separate [Framework Documentation][]
package. 

> It is ideally viewed through the framework's documentation screen, as there
> are some features that are only available there (like code samples that are
> included dynamically). 

### Vendor Package

For convenience, a copy of the documentation is automatically checked out into 
the vendor folder during the Composer install process.

It can be found at [mistralys/application-framework-docs](/vendor/mistralys/application-framework-docs/README.md).

## History

The framework has its origins in several projects where the same development
paradigms were used and refined over time. In 2013, it started to crystallize
into a recognizable entity, and in 2015, it was officially split off into its
own project.

It was migrated to Github in february 2021, and modernizing the code has been
ongoing ever since. As a result, the current state of the code is a mix of
namespaced and non-namespaced code, with the goal of eventually moving to a
fully namespaced codebase.

[Framework Manager]: https://github.com/Mistralys/appframework-manager
[Framework Documentation]: https://github.com/Mistralys/application-framework-docs

```
_SOURCE: Framework Documentation_
# Framework Documentation
```
// Structure of documents
└── docs/
    └── agents/
        └── array-handling.md
        └── coding-guidelines.md
        └── coding-patterns.md
        └── deferred-topics.md
        └── exception-usage.md
        └── file-handling.md
        └── folder-structure.md
        └── insights/
            ├── 2026-12-16-request-cache-key-build-time-synthesis.md
        └── json-handling.md
        └── project-manifest/
            ├── README.md
            ├── constraints.md
            ├── context-documentation.md
            ├── module-glossary.md
            ├── modules-overview.md
            ├── session-authentication.md
            ├── testing.md
        └── readme.md
        └── references/
            ├── module-context-reference.md
        └── ui-localization.md
        └── whatsnew-editing.md

```
###  Path: `/docs/agents/array-handling.md`

```md
# Array Handling in the Framework

When working with associative arrays in the framework and applications built
using the framework, it is recommended to use the provided utility 
class `ArrayDataCollection`. It offers type-safety and utility methods.

Example:

```php
use AppUtils\ArrayDataCollection;

$data = ArrayDataCollection::create(array(
    'name' => 'John Doe',
    'integer' => 45,
    'booleanString' => 'true', // can also use `yes` and `no`,
    'float' => 3.14,
));

$name = $data->getString('name');
$age = $data->getInt('integer');
$isActive = $data->getBool('booleanString');
$piValue = $data->getFloat('float');
```

```
###  Path: `/docs/agents/coding-guidelines.md`

```md
# Coding Guidelines

## General Conventions

- **Null checks**: prefer `isset($this->property)` over strict `null` comparisons.
- **Exception Workflow**: 
- **Keep It Left**: minimize nesting by returning early from functions.
- **Avoid long functions**: break down complex logic into smaller private methods.
- **Consistent naming**: snake_case for DB fields; camelCase for PHP properties/methods.
- **Short acronyms like "ID"**: Always keep uppercase, e.g., `getID()`,  `getUserID()`.
- **Array Initialization**: Always define arrays with the verbose `array()` syntax.

```
###  Path: `/docs/agents/coding-patterns.md`

```md
## Coding Patterns

## Checking instance types

Use the `ClassHelper` static methods to check for class types. This will throw
an exception if the type does not match, and guarantees that static analyzers
like PHPStan can infer the correct type after the check.

```php
<?php
use AppUtils\ClassHelper;

$campaign = ClassHelper::requireObjectInstanceOf(
    CampaignRecord::class,
    $record
);
```

## Creating Objects Lazily

Use `isset()` for the property to initialize it as needed.

```php
<?php

class CampaignService 
{
    private ?CampaignManager $campaignManager = null;

    public function getCampaignManager() : CampaignManager 
    {
        if (!isset($this->campaignManager)) {
            $this->object = new CampaignManager();
        }
        
        return $this->campaignManager;
    }
}
```

## Testing Singletons

Singleton classes hold a static `$instance` that persists across test cases in the
same PHPUnit process. Without isolation, one test's state leaks into the next,
producing hard-to-diagnose failures.

**Convention:** any singleton that needs to be tested **must** expose a
`public static resetInstance() : void` method annotated with `@internal`. Test
classes covering that singleton **must** call `resetInstance()` in their
`tearDown()` method.

```php
<?php
// In the singleton class:

/**
 * Resets the singleton instance to null.
 *
 * @internal For use in tests only.
 * @return void
 */
public static function resetInstance() : void
{
    self::$instance = null;
}
```

```php
<?php
// In the corresponding test class:

protected function tearDown() : void
{
    MySingleton::resetInstance();
}
```

- `resetInstance()` is **unconditional** — no null-guard is needed because
  assigning `null` to an already-null property is a PHP no-op.
- `tearDown()` runs after every test, regardless of pass/fail, ensuring a clean
  slate for the next case.
- The `@internal` annotation signals that `resetInstance()` is not part of the
  public API and must not be called from production code.

See `IconCollection::resetInstance()` and `IconCollectionTest::tearDown()` for
the reference implementation.

```
###  Path: `/docs/agents/deferred-topics.md`

```md
# Deferred Topics

Topics where the current implementation is a known compromise and a cleaner solution
should be pursued when the right approach has been identified. Each entry describes
the limitation, the current workaround, and the conditions under which the deferred
work should be revisited.

---

## DT-001 — Replace `clearRecordCache()` with a proper test-isolation event

**Filed:** 2026-07-16  
**Status:** Deferred — awaiting clean solution  
**Area:** `DBHelper_BaseCollection`, `Application_Countries`, test infrastructure

### Background

`DBHelper_BaseCollection::clearRecordCache()` was introduced as a test-isolation helper
for the countries singleton. The intended approach (using `resetCollection()`) disposes
all cached record objects, which breaks any external code that legitimately holds
references to those objects across `setUp()` boundaries — for example, tenant country
collections (`TenantCountriesCollection`), notification locale managers
(`NotificationLocalesManager`), and API method instances.

`clearRecordCache()` works around this by only flushing the `getAll()` result cache
(`$allRecords`) and the ISO-to-ID lookup (`$idLookup`) without disposing records. This
is sufficient to prevent stale IDs from rolled-back test transactions from leaking into
subsequent tests. However, it has two known gaps:

1. **The per-ID record cache (`$records`) is not cleared.** A record created inside a
   rolled-back transaction remains reachable via `getByID()` for the remainder of the
   process lifetime. In practice this does not cause failures (no subsequent test has
   the stale ID), but it is a correctness gap.

2. **Co-resets must be managed manually.** Each singleton that lazily caches records
   from the countries collection (currently `Locales` via `clearLocaleCache()`) must be
   individually identified and co-reset in `setUp()`. This is fragile: adding a new
   singleton that caches country records elsewhere in the codebase will silently
   re-introduce the stale-reference problem unless the developer also adds a co-reset.

### Desired Long-Term Solution

The clean solution is an `onAfterClearCache` (or `onAfterResetCollection`) event on
`BaseCollection` that interested parties can subscribe to. The countries collection would
fire this event in both `clearRecordCache()` and `resetCollection()`. `Locales` and any
other singleton that caches country records would subscribe and self-reset automatically.

This would eliminate the manual co-reset calls in `MailTestCase::setUp()` and make the
cache-invalidation contract part of the collection's API rather than test infrastructure
knowledge.

### What Must Happen Before This Can Be Resolved

- Audit all singletons that hold references to `Application_Countries_Country` records.
  The countries collection is not the only one affected; other collections may have the
  same pattern.
- Design the event API so that `resetCollection()` and `clearRecordCache()` can fire
  distinct events (full dispose vs. cache-only flush), allowing subscribers to react
  differently if needed.
- Migrate all existing co-resets in `MailTestCase::setUp()` to event subscriptions.
- Verify the full test suite passes (countries filter, mail suite, notifications suite)
  after the migration.

### Generalized Test Isolation: Central Collection Cache Reset

A broader improvement to consider: a generalized `tearDown()` mechanism that resets
**all** loaded collection caches, not just Countries and Locales. The structural
challenges that make this non-trivial:

1. **Two unrelated collection hierarchies:** `DBHelper_BaseCollection` (has
   `clearRecordCache()`) and `BaseStringPrimaryCollection` from
   `application-utils-collections` (has `reset()` only). A single loop cannot call
   the same method on both.

2. **Three separate singleton registries:** `DBHelper::$collections` (collections
   created via `DBHelper::createCollection()`), `AppFactory::$instances` (collections
   created via `createClassInstance()`), and individual `getInstance()` statics
   (`Application_Countries`, `Locales`, `Languages`). No single registry covers all
   loaded collections.

**Possible solution path:**

- Introduce a `CacheResettable` interface with a single `clearCache(): void` method,
  implemented by both `DBHelper_BaseCollection` and `BaseStringPrimaryCollection`.
- Add a central `CollectionRegistry` where all singletons register on construction.
- Expose a `CollectionRegistry::clearAllCaches()` method callable from
  `ApplicationTestCase::tearDown()`.

This would replace the current manual co-reset calls (Countries + Locales) and
automatically cover any future collections without requiring test-infrastructure changes.

### Current State

- `clearRecordCache()` is documented with its limitation in its docblock in
  `src/classes/DBHelper/BaseCollection.php`.
- `Locales::clearLocaleCache()` is the only registered co-reset; it is called explicitly
  in `MailTestCase::setUp()` immediately after `clearRecordCache()`.
- The framework's `ApplicationTestCase::tearDown()` now clears Countries and Locales
  caches after every transaction rollback, preventing stale singleton state from leaking
  across tests at the framework level.
- The research paper that concluded `Locales` was the only affected singleton was
  incorrect. `TenantCountriesCollection` and `NotificationLocalesManager` also hold
  country references, which is why `resetCollection()` cannot safely replace
  `clearRecordCache()` today.

### References

- `src/classes/DBHelper/BaseCollection.php` — `clearRecordCache()` and `resetCollection()` docblocks
- `src/classes/Application/Locales/Locales.php` — `clearLocaleCache()`
- `tests/AppFrameworkTestClasses/ApplicationTestCase.php` — framework-level co-reset in `tearDown()`
- `hcp-editor/tests/MailEditorTestClasses/MailTestCase.php` — HCP Editor co-reset calls in `setUp()`
- `hcp-editor/docs/agents/projects/test-fixes.md` — full rationale for the current approach
- `hcp-editor/docs/agents/plans/2026-07-16-countries-reset-collection/synthesis.md` — implementation notes

```
###  Path: `/docs/agents/exception-usage.md`

```md
## Exception Usage

## Exception Code Flow

As a general rule:

- Return success values (including null) as early as possible.
- Throw exceptions at the end of the function.

### Error Code Constants

#### Unique Error Codes Service

All error codes are defined as constants in the relevant exception class.
The integer values are created using a dedicated error code service to ensure
that they are unique across the entire framework and all applications.

The service is available at:

```
https://mistralys.eu/ErrorcodesService?pw={APPLICATION_IDENTIFIER}&counter=appframework-manager
```

Where `{APPLICATION_IDENTIFIER}` is a unique identifier for the application
that has to be requested from Mistralys.

The service returns a single unique integer per request.

> NOTE: The service enforces a rate limit. New codes can be generated after
> a short delay (historically around 1 code per minute).

#### Error Code Format

The code always has the following structure: **Unique number + error number**.

Example: `505001`. 

In this number, `505` is the unique error identifier, and `001` is the error 
number. The error number can be incremented for multiple error codes within 
the same exception class.

The size of the error number portion is always three digits, with leading zeros
if necessary. This gives a maximum of 999 error codes per exception class,
which is sufficient for all practical purposes.

### Exception arguments

Exceptions in the framework all take four parameters:

- user-facing message - Does not contain any technical details.
- developer details - Contains all context needed to debug the issue, ideally with all relevant data included.
- code - Numeric error code for programmatic handling.
- previous exception

The message is designed to be shown to the user, and must not contain and system
information. Developer details are for logging and debugging purposes, and can
contain system information.

Example:

```php
use Application\Exception\ApplicationException;

throw new ApplicationException(
    'User-facing error message.',
    sprintf(
        'Detailed developer message with context: %s',
        $contextInfo
    ),
    1001,
    $previousException
);
```

### Throwing exceptions

In function paths that can fail, return success values first, and throw exceptions
at the end. This keeps the "happy path" less nested and easier to read.

```
###  Path: `/docs/agents/file-handling.md`

```md
# File Handling

## Working with Folders

Use the `FolderInfo` class to interact with folders.

```php
use AppUtils\FileHelper\FolderInfo;

$folder = FolderInfo::factory('/path/to/folder');

// List all files in the folder
foreach($folder->getSubFiles() as $file) {
    echo $file->getName() . PHP_EOL;
}
```

## Working with Files

Use the `FileInfo` class to interact with files.

```php
use AppUtils\FileHelper\FileInfo;

$file = FileInfo::factory('/path/to/file.txt');

// Read the contents of the file
$content = $file->getContents();
````

## Working with JSON files

Use the `JsonFile` class to read and write JSON files.

```php
use AppUtils\FileHelper\JSONFile;

$jsonFile = JSONFile::factory('/path/to/file.json');

// Load the data from the file into an associative array
$data = $jsonFile->getData();

// Save the data back to the file
$data['newKey'] = 'newValue';

$jsonFile->putData($data);
```


```
###  Path: `/docs/agents/folder-structure.md`

```md
# Framework Folder Structure

## Main Folders

- `docs`: This folder contains internal documentation and resource files.
- `localization`: This folder contains the UI for editing localizable UI strings.
- `src`: This folder contains all the PHP source files.
  - `classes`: 
    - `_deprecated`: Deprecated classes are stored here until they are removed. 
    - `Application`: All application-related classes (See [Application Class Folders](#application-class-folders)).
    - `Connectors`: Classes used to connect to external services and APIs.
    - `DBHelper`: Database abstraction and data collection handling classes (See [DBHelper](/src/classes/DBHelper/_readme.md)).
    - `DeeplHelper`: Utility classes to connect to DeepL services.
    - `Examples`: Example classes used in the Framework Test Application.
    - `TypeHinter`: Utility class to run PHP code type hinting adjustments.
    - `UI`: User Interface related management classes and object-oriented UI components.
    - `Utilities`: Global utility classes.
    - `AppFactory.php`: Factory for most framework functions and modules.
    - `Application.php`: Main Application management class.
    - `PackageInfo.php`: Information about this app framework package. 
  - `functions`
      - `functions.php`: Collection of global functions.
      - `code-discovery-constants.php`: Constants used for IDE Intellisense. Not loaded or used in the framework.
  - `localization`: Storage for the localized strings for supported locales.
  - `themes`: UI theming and template classes.
    - `default`: The default theme.
      - `css`: CSS stylesheet files.
      - `fonts`: Font files.
      - `img`: Image files.
      - `js`: JavaScript files and classes.
      - `templates`: PHP-based template files and classes.
      - `icons.json`: List of FontAwesome icons available for applications.
      - `theme.php`: Theme configuration class.
- `tests`: Test suites and which includes the Framework Test Application, built using the framework.
  - `AppFrameworkIntegrationTests`: Integration tests.
  - `AppFrameworkTestClasses`: Abstract test case classes, traits and mock classes.
  - `AppFrameworkTests`: Unit tests.
  - `application`: The test application, a working implementation of the framework.
  - `assets`: Test-related asset files.
  - `files`: Test-related files.
  - `phpstan`: CLI scripts to run the static PHPStan code analysis.
  - `sql`: Source SQL files to initialize the test database.
- `tools`: CLI tools and batch scripts for developer use.

## Application Class Folders

- `Admin`: The admin UI screen system. Management classes and scaffolding for app implementations.
- `Ajax`: The AJAX system. AJAX method management classes for app-internal AJAX requests.
- `AjaxMethods`: Bundled framework AJAX method classes.
- `API`: The API system. Management classes and scaffolding for public request methods.
- `AppFactory`: Support classes for the `AppFactory` class.
- `AppSets`: Enabled features system. Management classes for selecting which features of the application to enable for this installation.
- `AppSettings`: Management classes for application settings stored in the DB.
- `Bootstrap`: Bootstrapper system and entry classes for the application's render / process modes. `Screen/DeployCallbackBootstrap` sends a status mail after a deployment, built by `Screen/DeployCallbackMailBuilder` (English-only, no `t()`, usable without an initialized driver or selected locale); it falls back to a plain-text-only mail when the driver is not initialized. A failed mail is logged to the bootstrap log, the framework error log and PHP's `error_log()`, and never changes the HTTP status, which reflects only the deployment result.
- `CacheControl`: Cache storage handling system.
- `Changelog`: Changelog management classes.
- `Collection`: Interfaces and base classes for the record collection system.
- `Composer`: Composer dependency-loading integration classes.
  - `ComposerScripts` — static methods bound to Composer scripts in `composer.json`. `build()` runs the full build sequence (caches, event indexing, admin screen indexing, API method index, CSS classes JS, context date, module documentation). `doUpdateModuleDocumentation()` is public and callable from application `ComposerScripts` subclasses to add documentation generation to an application's own build script — it does not call `init()` so no application bootstrap is required.
  - `BuildMessages` — static registry that collects notices, warnings, and errors during a Composer build run and prints a highlighted summary at the end.
  - `KeywordGlossary/` — classes for the keyword-glossary generator; includes value objects and an offline event system for custom sections:
    - `KeywordGlossaryGenerator` — orchestrates keyword-glossary generation: parses YAML files, fires `DecorateGlossaryEvent` to collect `GlossarySection[]` from listeners, and passes them to `KeywordGlossaryRenderer` to write the output Markdown file. Requires a `symfony/yaml` dependency.
    - `KeywordGlossaryRenderer` — renders the Markdown glossary document from keyword entries and any custom `GlossarySection[]` contributed by offline event listeners.
    - `KeywordParser` — parses `"TERM (context)"` strings into structured entries.
    - `KeywordEntry` — immutable value object for a single parsed keyword with its module associations.
    - `GlossarySection` — immutable value object for a named glossary section with column headers and rows.
    - `GlossarySectionEntry` — immutable value object for a single row in a `GlossarySection`.
    - `Events/` — offline event system allowing application modules to contribute custom sections to the generated glossary:
      - `DecorateGlossaryEvent` — fired after building the keyword table; listeners receive it and call `addSection()` to append `GlossarySection` instances.
      - `BaseDecorateGlossaryListener` — abstract base class for glossary decoration listeners; extend and implement `handleGlossaryDecoration()`.
  - `ModulesOverview/` — discovers `module-context.yaml` files, parses module metadata, and renders the Markdown modules-overview document (written to `docs/agents/project-manifest/modules-overview.md`):
    - `ModulesOverviewGenerator` — orchestrates the full generation workflow: discovers files, parses metadata, renders and writes the output. Requires a `symfony/yaml` dependency.
    - `ModuleContextFileFinder` — discovers `module-context.yaml` files by following `context.yaml` import chains.
    - `ModuleInfo` — immutable value object for parsed module metadata (label, keywords, related modules, Composer package name).
    - `ModulesOverviewRenderer` — renders the Markdown overview document from a list of `ModuleInfo` objects.
- `ConfigSettings`: Configuration constant access and management classes.
- `CORS`: Management classes for CORS headers.
- `Countries`: Country collection classes.
- `CustomProperties`: Management classes to add custom property support to records.
- `DBDumps`: DB dump generation classes.
- `DeploymentRegistry`: Classes to handle the registry for application deployments.
- `Development`: Management classes for developer-only functionality.
- `Disposables`: The disposable system. Management classes and scaffolding for implementations.
- `Driver`: Application driver management classes (driver = application entry point).
- `Environments`: The environment handling system. Detection logic and scaffolding.
- `ErrorDetails`: Error parser and rendering for displaying app exception details.
- `ErrorLog`: Error log management classes.
- `EventHandler`: Event handling system classes.
- `Exception`: Framework exception classes.
- `Feedback`: UI user feedback collection and management classes.
- `FilterCriteria`: Record filtering system. Management classes and scaffolding for implementations.
- `FilterSettings`: Companion to the filtering system: Management and form generation for user-selected filtering settings.
- `Formable`: Form generation and management classes, built around HTML_QuickForm2.
- `Framework`: Framework-related utility and information classes.
- `HealthMonitor`: Management classes for the app health monitoring feature and scaffolding for implementations.
- `Installer`: (WIP) application installer feature.
- `Interfaces`: General-purpose interfaces.
- `Languages`: Language collection with available languages inferred from available countries.
- `LDAP`: LDAP connectivity management classes.
- `Locales`: Locales collection with available locales inferred from available countries.
- `Localization`: UI localization support classes.
- `LockManager`: Admin screen locking system management classes.
- `Logger`: Logging classes.
- `LookupItems`: Management classes for the UI's "Quick Lookup" feature to find records by ID or name.
- `Mail`: Classes used for system emails.
- `Maintenance`: The maintenance mode management classes.
- `MarkdownRenderer`: Framework-flavored Markdown document rendering based on the `league/commonmark` library.
- `Media`: Media library management classes.
- `Messagelogs`: Application DB message log management classes.
- `Messaging`: Management classes for user to user messages (via the LockManager system).
- `NewsCentral`: The news articles system for application news and detailed release notes.
- `OAuth`: OAuth implementation classes.
- `Ratings`: Management classes for user-provided ratings of admin screens.
- `Renamer`: Classes for the "DB Renamer" tool used to rename strings in supported database tables.
- `Request`: HTTP Request-handling classes.
- `RequestLog`: The request logging system.
- `Revisionable`: Scaffolding and collection classes for records that support versioning.
- `Session`: Session management classes.
- `SourceFolders`: Registry classes for folders from which classes can be loaded dynamically.
- `StateHandler`: Record state handling classes (draft, finalized, inactive...).
- `Stubs`: General-purpose stub classes, mainly used for static code analysis.
- `SystemMails`: Classes that handle known framework system emails. `SystemMailer` owns sender, configured recipients and the transport; `SystemMail` builds one PHPMailer and throws `SystemMailException` (codes 159601-159608) on any failure.
  - `Transport`: Delivery seam. `SystemMailTransportInterface` (label, diagnostics, `send(PHPMailer)`; locale-independent) with the default `MailFunctionTransport` using PHP `mail()`.
  - `Diagnostics`: `TestMailSender` sends a diagnostic test mail to one configured recipient and returns a `TestMailResult` value object (success flag, recipient, transport label, send time, `SystemMailException` on failure) instead of throwing, so a screen can show the full failure detail.
  - `Admin`: Module-local Developer tools screen, following the DeepL helper pattern. `SystemMailTestDevMode` (`devel.system-mail-test`, listed under "Tools") shows sender, recipients and transport diagnostics and sends a test mail to one configured recipient via `TestMailSender`, rendering the result in place. `SystemMailScreenRights::SCREEN_TEST_MAIL` is the developer right; `SystemMailAdminURLs` is reached through `SystemMailer::adminURL()`.
- `Tags`: The tagging system. Management and collection classes and scaffolding for tag handling.
- `TimeTracker`: The time tracking module for people to store time worked on projects.
- `Traits`: General-purpose traits.
- `Updaters`: Management classes for application update scripts (via CLI and HTTP).
- `Uploads`: Companion management to the `Media` classes to handle new uploaded documents.
- `User`: Authenticated user management classes.
- `Users`: Known users collection and management classes.
- `Validation`: Utility classes for validating records and data types.
- `WhatsNew`: Classes to manage the integrated `What's new?` dialog for new application versions.

```
###  Path: `/docs/agents/insights/2026-12-16-request-cache-key-build-time-synthesis.md`

```md

## Synthesis

### Completion Status
- Date: 2026-12-16
- Status: COMPLETE
- Completed by: Standalone Developer Agent
- Research brief: none found (no plan folder; the work followed a conversation)

### Outcome Summary

The request cache key no longer uses runtime reflection. A build step writes the hashed property list into each concrete request class as a generated constant, and the runtime reads it. A class without its own generated list fails hard when hashed.

### Implementation Summary
- `RequestCachePropertyResolver` holds the reflection rules (build time only); `RequestCacheKeysGenerator` discovers request classes by source scan and writes or checks the marker block in each class.
- `RequestCacheIdentity` reads `CACHE_HASH_PROPERTIES`, guarded by `CACHE_HASH_OWNER`, and throws `339014` for a class without its own block (including anonymous classes).
- Hooked into the framework build and the editor build (`composer generate-request-cache-keys`); the editor's test double was regenerated.
- Request fixtures that lived inside test files moved to `tests/AppFrameworkTestClasses/Connectors`.

### Documentation Updates
- Connectors README (Request Cache Identity), framework changelog and the v7.10.0 upgrade guide describe the build step and the new error. The editor dev-changelog notes the build step.
- The generated `.context` docs still describe the old reflection wording and refresh on the next `ctx generate`.

### Verification Summary
- Tests run: full framework suite; editor Coma, Links and Pigeon suites and the editor drift test; the full editor suite.
- Static analysis run: framework PHPStan (clean).
- Result: framework suite and PHPStan pass. The full editor suite has failures in Mail Forge rendering, a CoMa bundle vocabulary check and variable sources. None involve request hashing; they were not compared against a baseline run.

### Code Insights
Compiled from `2026-12-16-request-cache-key-build-time.jsonl`.

#### Implementation Decisions
- [MEDIUM] (decision) RequestCacheIdentity: `CACHE_HASH_OWNER` (`self::class`) detects a subclass that inherited its parent's list, giving a hard failure without reflection.
- [MEDIUM] (decision) RequestCacheKeysGenerator: discovery scans source text and loads only candidates; `ClassHelper::findClassesInFolder` exhausted memory in the editor. A parent extended through a `use ... as` alias is not found.
- [MEDIUM] (decision) tests/AppFrameworkTestClasses/Connectors: test-local request subclasses moved to the scanned fixture folder; anonymous ones only fail if their cache is enabled.

#### Follow-Up Items
- [LOW] (improvement) RequestCacheKeysGenerator: a one-line class body (`{ }`) gets the block glued before the brace; valid but ugly.
- [LOW] (debt) tests/application/storage/logs/error: test runs leave large `.trace` files that flood broad greps; consider ignoring or cleaning them.

### Additional Comments
- Run `composer dumpautoload` in the editor after pulling framework changes, or its classmap misses the new generator classes.

```
###  Path: `/docs/agents/json-handling.md`

```md
# JSON Handling

## Converting variables to JSON

Use the `JSONConverter::var2json` method to convert variables to JSON format.
This throws an exception on failure, which contains useful information. 
This makes it a much better alternative to PHP's built-in `json_encode()` function.

```php
use AppUtils\ConvertHelper\JSONConverter;

$var = [
    'name' => 'John Doe',
    'age' => 30,
    'is_member' => true,
    'preferences' => [
        'colors' => ['red', 'green', 'blue'],
        'notifications' => false
    ]
];

$json = JSONConverter::var2json($var);

// JSON parameters can be passed as the second argument
$jsonPretty = JSONConverter::var2json($var, JSON_PRETTY_PRINT);

// Variant that fails silently and returns an empty string on error
$jsonSilent = JSONConverter::var2jsonSilent($var, JSON_THROW_ON_ERROR);
```

## Converting JSON to Array

Using associative arrays when decoding JSON is the standard in the
Application Framework, and must be preferred over objects.

```php
use AppUtils\ConvertHelper\JSONConverter;

$jsonAssoc = '{"name":"John Doe","age":30,"is_member":true,"preferences":{"colors":["red","green","blue"],"notifications":false}}';

$assoc = JSONConverter::json2array($jsonAssoc);

// Variant that fails silently and returns an empty array on error
$assocSilent = JSONConverter::json2arraySilent($jsonAssoc);
```

## Converting JSON to Mixed

Use the `JSONConverter::json2var` method to convert JSON strings back to PHP variables.

**Note:** Valid JSON can be objects, arrays, or primitive values (numbers, strings, booleans, null).
When decoding primitive JSON values, the method returns the corresponding PHP type directly.

```php
use AppUtils\ConvertHelper\JSONConverter;

// Convert to an object (default behavior)
$object = JSONConverter::json2var('{"name":"John Doe","age":30,"is_member":true}');

// JSON can also be primitive values
$number = JSONConverter::json2var('10'); // Returns integer: 10
$float = JSONConverter::json2var('10.5'); // Returns float: 10.5
$string = JSONConverter::json2var('"hello"'); // Returns string: "hello"
$boolean = JSONConverter::json2var('true'); // Returns boolean: true
$null = JSONConverter::json2var('null'); // Returns NULL
```


```
###  Path: `/docs/agents/project-manifest/README.md`

```md
# Project Manifest

Canonical "Source of Truth" for AI agent sessions working with the Application Framework codebase.

> **Important:** Due to the size of this codebase (well over a thousand class files; see [Migration Status](constraints.md#migration-status)), a single monolithic manifest
> cannot cover the full API surface and data flows. This manifest handles **cross-cutting concerns**
> (conventions, testing, orientation). Module-specific architecture and API documentation is maintained
> separately in the `/.context/` folder via the CTX Generator — see the Context Documentation section below.

---

## Sections

| Section | File | Description |
|---|---|---|
| **Context Documentation** | [context-documentation.md](context-documentation.md) | How codebase knowledge is structured: the two-tier manifest + CTX module docs strategy, `.context/` folder layout, and agent orientation guide. **Read this first.** |
| **Constraints & Conventions** | [constraints.md](constraints.md) | Coding rules, naming conventions, architectural patterns, and non-obvious gotchas. |
| **Testing** | [testing.md](testing.md) | Test infrastructure, suites, base classes, configuration, and execution commands. |
| **Session & Authentication** | [session-authentication.md](session-authentication.md) | Authentication flow, return-URI capture, and CAS/SSO specifics (fixed service URL, ticket detection). |
| **Modules Overview** | [modules-overview.md](modules-overview.md) | Auto-generated overview of all modules in the codebase. Lists module IDs, labels, descriptions, source paths, CTX doc paths, and inter-module relationships. Regenerate with `composer build-dev`. |
| **Module Keyword Glossary** | [module-glossary.md](module-glossary.md) | Auto-generated keyword-to-module lookup for opaque domain terms. Regenerate with `composer build-dev`. |

```
###  Path: `/docs/agents/project-manifest/constraints.md`

```md
# Constraints & Conventions

Project-specific rules, conventions, and non-obvious gotchas for the Application Framework codebase.
For detailed examples and patterns, refer to the [agent documentation](/docs/agents/).

---

## PHP Version & Language Features

- **Minimum PHP version:** 8.4+ (`"php": "^8.4"` in `composer.json`).
- **Production PHP version:** The cluster runs PHP 8.4.28 (as of 2026-12-11). `config.platform.php` in `composer.json` is pinned to this version; `roave/security-advisories` conflicts with anything older, so raise the pin together with the cluster.
- **Repository definitions in consumers:** Composer ignores the `repositories` of dependencies. Whenever the `repositories` in the framework's `composer.json` change (inline packages, VCS entries), consumers must replicate them. `Application\Composer\RepositorySync` detects the drift in the consumer's build and `composer sync-framework-repositories` fixes it; see the Composer module README. Record such changes in the changelog under "Consumer Action Required".
- **Strict typing is the standard.** All new files must use `declare(strict_types=1);`.
- **No PHP enums.** Native PHP `enum` declarations are **prohibited**. They have caused hard-to-debug class autoloading failures on the live server. Enum-like patterns must instead be implemented via class constants and dedicated type classes.
- **No `readonly` properties.** Prefer conventional private/protected properties with getter methods.

---

## Namespace Migration (Ongoing)

The codebase is transitioning from a legacy pre-namespace class naming convention to fully namespaced classes.

### Legacy Convention (being phased out)

Legacy classes use **underscore-separated names** that mirror the directory path:

```php
class Application_Admin_Area_Settings extends Application_Admin_Area
```

These classes have **no `namespace` declaration**.

### Modern Convention (standard for new code)

New classes must use proper **PHP namespaces** matching the directory structure:

```php
namespace Application\Composer\ModulesOverview;

class ModulesOverviewGenerator
```

### Migration Status

- **1,649 PHP files** under `src/classes`: **1,139 use namespaces** (69%) and **510 still use the legacy convention** (31%, files without a `namespace` declaration). Refreshed 2026-11-27.
- **This is the only place these numbers are maintained.** Other documents describe the size qualitatively and link here; refresh the figures here after a namespace migration.
- Legacy classes are concentrated in older modules: Admin screens, AjaxMethods, DBHelper UI, and various Application subsystems.
- Migration is incremental — legacy classes may reference namespaced classes and vice versa.

### Autoloading

The project uses Composer's **classmap** autoloading (not PSR-4). This means both legacy and namespaced classes coexist without autoloader issues, but it requires running `composer dump-autoload` after adding or renaming files.

```json
"autoload": {
    "classmap": [
        "src/classes/",
        "src/themes/default/templates",
        "tests/application/assets/classes",
        "tests/AppFrameworkTestClasses"
    ]
}
```

---

## Array Syntax

**Always use the verbose `array()` syntax** for array initialization. Do not use short array syntax `[]` for creating arrays.

```php
// Correct
$data = array('key' => 'value');
$list = array();

// Wrong
$data = ['key' => 'value'];
$list = [];
```

Note: Square brackets for array access (`$arr['key']`, `$arr[] = $val`) are fine — this rule only applies to array **creation**.

---

## Naming Conventions

| Context | Convention | Example |
|---|---|---|
| PHP methods/properties | camelCase | `getLabel()`, `$campaignManager` |
| Database columns | snake_case | `record_id`, `created_at` |
| Class names | PascalCase | `AppFactory`, `DBHelper_BaseCollection` |
| Constants | UPPER_SNAKE_CASE | `ERROR_NO_DATA_AVAILABLE` |
| Short acronyms ("ID", "URL") | Always uppercase | `getID()`, `getUserID()` |
| Exception classes | Suffixed with `Exception` | `ApplicationException`, `ConnectorException` |
| Filter criteria classes | Named `FilterCriteria` or suffixed | `DBHelper_BaseFilterCriteria` |

---

## Class Architecture Patterns

### AppFactory

`AppFactory` is the **central factory class** for the framework. It provides static factory methods for all major collections and services:

```php
$media = AppFactory::createMedia();
$users = AppFactory::createUsers();
$countries = AppFactory::createCountries();
```

Application projects extend `AppFactory` into their own `ClassFactory` to register additional factory methods. All factory methods follow the `create{ModuleName}()` naming convention.

### Database Records & Collections

The framework provides a Collection/Record pattern for database entities:

- **Collections** extend `DBHelper_BaseCollection` or `BaseRevisionableCollection` — responsible for CRUD operations and querying.
- **Records** extend `DBHelper_BaseRecord` — represent individual database rows.
- **FilterCriteria** extend `DBHelper_BaseFilterCriteria` or `Application_FilterCriteria` — provide typed query building for collections.

### Type Checking

Use `ClassHelper::requireObjectInstanceOf()` for type assertions instead of manual `instanceof` checks with exceptions:

```php
use AppUtils\ClassHelper;

$record = ClassHelper::requireObjectInstanceOf(
    SomeRecord::class,
    $rawRecord
);
```

### Lazy Initialization

Use `isset()` to guard lazy initialization of nullable properties:

```php
private ?SomeManager $manager = null;

public function getManager(): SomeManager
{
    if (!isset($this->manager)) {
        $this->manager = new SomeManager();
    }
    return $this->manager;
}
```

---

## Exception Handling

### Exception Structure

All exceptions take four parameters in this order:

1. **User-facing message** — No technical details, safe to display.
2. **Developer details** — Full context for debugging (sprintf-formatted).
3. **Error code** — Unique integer constant.
4. **Previous exception** — For exception chaining.

### Error Code Generation

Error codes are **globally unique integers** obtained from a dedicated error code service. The format is `{unique_id}{error_number}`, e.g., `505001` where `505` is the class identifier and `001` is the error number (always 3 digits, zero-padded).

Error codes are defined as `public const ERROR_*` constants in the relevant exception or class:

```php
public const ERROR_NO_DATA_AVAILABLE = 44201;
public const ERROR_COULD_NOT_ENCODE_JSON = 44202;
```

### Exception Hierarchy

Module-specific exceptions extend the application's base exception, which extends `Application_Exception`:

```
Application_Exception
└── ApplicationException (namespaced alias)
    └── ModuleException
```

### Control Flow

Return success values early; throw exceptions at the end of the method (keep the "happy path" un-nested).

---

## Array Handling

Use `ArrayDataCollection` for type-safe access to associative array data:

```php
use AppUtils\ArrayDataCollection;

$data = ArrayDataCollection::create(array(
    'name' => 'John Doe',
    'integer' => 45,
));

$name = $data->getString('name');
$age = $data->getInt('integer');
```

---

## File & JSON Handling

- Use `FileInfo::factory()` / `FolderInfo::factory()` for filesystem operations.
- Use `JSONFile::factory()` for JSON file I/O.
- Use `JSONConverter::var2json()` / `JSONConverter::json2array()` instead of raw `json_encode()` / `json_decode()`.

---

## UI Localization

- Wrap user-facing strings with `t()` from `AppLocalize`.
- Use numbered `sprintf`-style placeholders: `t('Welcome, %1$s!', $username)`.
- Use `tex()` when translator context is needed for ambiguous placeholders.
- Systematically split sentences into multiple `t()` calls for maximum reuse.

---

## UI Icon Rendering

- All icons are rendered **server-side in PHP** via `UI::icon()` — never constructed in JavaScript or injected via CSS `::before` pseudo-element content.
- The `UI::icon()` factory returns a `UI_Icon` instance that renders as an `<i>` tag with FontAwesome CSS classes.
- For **toggle/state-driven icons** (e.g. active/inactive indicators, checkbox states), render **all state variants** server-side and use CSS `display` rules to show/hide the appropriate icon based on a state class (e.g. `.active`).
- JavaScript may toggle CSS classes to switch visual state, but must **not** create, replace, or modify icon DOM elements.
- Use `UI_Icon::addClass()` to apply state CSS classes directly to rendered `<i>` tags — no extra wrapper elements needed.
- **Canonical example:** `BigSelectionWidget` checkable items render both `UI::icon()->itemInactive()` (outline circle, unchecked) and `UI::icon()->itemActive()` (solid circle, checked) in `CheckableItem::_render()`. CSS rules toggle `display` between the two icons based on the `active` class on the parent `<li>`. The `checkable.js` handler only toggles the `active` class; it has no knowledge of icon elements or FontAwesome class names.

---

## Event System

Modules register behavior through **event listeners** extending framework base listener classes. The framework supports:

- **Global events** — application-wide via `EventHandler`.
- **Instance-scoped events** — via the `Eventable` trait on objects.
- **Offline events** — just-in-time listeners discovered and registered at build time.

Listener classes are stored in an `Events/` subdirectory within their module folder.

---

## API Methods

Public API methods extend `Application_API_Method` and follow a composition pattern with interfaces and traits for request/response handling.

API method classes are stored in `API/Methods/` subdirectories within their module folder.

**Method names must be PascalCase** — the `.htaccess` rewrite rule generated by the OpenAPI submodule uses the regex `^([A-Za-z][A-Za-z0-9]*)$`. Method names containing underscores, hyphens, or dots will not be rewritten and will return 404 on the clean-path URL.

### API Key Authorization

- **Rights questions for API keys go through `APIKeyRights::satisfies()` and are always method-scoped** — never derived from a user object or its rights set. The key is the authority.
- **The API key pseudo user is identity-only** (`APIKeyRecord::getPseudoUser()`). It must never be granted rights or used as a source of authorization. Rights must never be set on the pseudo user via `setRights()` or similar — doing so mutates a process-global memoized instance.

### Unexpected Throwables and Error Response Redaction

- **Never add a second `try`/`catch` around `_process()` or its callers.** `BaseAPIMethod::process()` and `processReturn()` already share one private execution boundary (`executeWithThrowableReporting()`) that routes every `Throwable` neither collector method's own `183001`/`183002` handling nor an `APIResponseDataException` accounts for — including a failure before either collector runs — through `ERROR_UNEXPECTED_THROWABLE` (183008). Adding another catch site around the same call risks either double-reporting or silently swallowing a throwable that this boundary is already responsible for.
- **Route request-derived content through `ErrorResponse::addRequestData()`, never `addData()`.** `addData()` is for method-owned domain data that must always reach the client (e.g. a validation payload) and is never redacted. `addRequestData()` feeds the channel `getErrorData()` rebuilds into a minimal method/API-version allowlist outside a development environment. Putting `$_REQUEST` content, a parsed request body, or any other request-sourced value through `addData()` bypasses this redaction entirely.
- **An API key parameter must stay header-only.** Never add an API key parameter that falls back to `$_REQUEST` (via `RequiredOnlyParamTrait`'s default resolution or similar) — it must resolve exclusively through `APIHeaderParameterTrait`/`APIHeaderParameterInterface`, the way `APIKeyParam` does. A `$_REQUEST`-visible API key would defeat the redaction boundary above, since `$_REQUEST` is exactly the channel it redacts.

### API Trait Composition Model (Lego Rule)

Each interface+trait pair in the API system is a **self-contained lego piece**:
the trait is the single canonical implementation of its interface's contract.
Every consuming class must **explicitly declare all traits** it uses — no trait
should silently compose other traits on behalf of its consumers.

**Rules:**

1. **Never copy a trait's method implementation into another trait or class.**
   Use the canonical trait via `use` instead. A hand-copied implementation
   diverges silently as the original evolves, creates a second source of truth,
   and is often the root cause of phantom type errors.

2. **Never add a `@phpstan-ignore` to work around a type mismatch caused by
   re-implementing a trait method.** A suppression of this kind is a symptom
   that the composition is wrong — fix the composition, not the static analyser.

3. **Traits must not compose other API traits via `use`.**
   Each consuming class must explicitly declare every trait it needs. This keeps
   dependencies visible and avoids "magic" behaviour where a trait silently
   provides methods the consumer did not ask for.

4. **Every interface contract must be satisfied by an explicit `use` in the
   consuming class.** If a method's interface extends several `*APIInterface`
   contracts, the consuming class declares the matching `*APITrait` for each
   one — including inherited interfaces, not only the one named directly in
   its own `implements` clause.

5. **One validation code range per interface.** A piece's validation codes
   stay inside its own numeric sub-range; mixing another piece's codes onto
   the same interface defeats the purpose of splitting the pieces apart.

**Framework references:**

- `Countries/API` (`AppCountryAPIInterface`/`AppCountryAPITrait` +
  `AppCountryParamsContainer` + `Params/AppCountryIDHandler`) — the
  record-resolution piece shape: a `manage{X}Params()` container composes
  parameter handlers and resolves to a single domain record.
- `API/Traits/DryRunAPIInterface`/`DryRunAPITrait` and
  `API/Traits/PaginatedAPIInterface`/`PaginatedAPITrait` — generic,
  module-independent pieces (dry-run mode, `limit`/`offset`/`totalCount`
  paging) any method in any module can combine.
- `Media/API` (`MediaDocumentAPIInterface`/`MediaMetadataAPIInterface`/
  `MediaFileUploadAPIInterface` and their traits) — three domain pieces for
  a single module, each with its own validation sub-range (`68120x`,
  `68121x`) and no inheritance between the piece interfaces: every one
  extends `APIMethodInterface` directly, so each piece stays usable on its
  own.

> **Reference:** Adapted from the HCP Editor's own copy of this rule
> (`hcp-editor/docs/agents/project-manifest/constraints.md`, "API Trait
> Composition Model (Lego Rule)"), codified there after `ComtypeAPITrait`
> accumulated a hand-copied `manageTenantParams()` that masked a
> pre-existing interface omission. The framework's own first composable
> domain pieces (`Media/API`) are documented here under the same rule.

### JSON Request Bodies

- **Read a `JSONRequestInterface` method's parameters through the registered parameter system, never by hand from `getRequestData()`.** Every registered, non-header, non-reserved parameter already resolves from the parsed JSON body (falling back to the query string/`$_REQUEST` for a key the body does not carry) via the injected `ParamValueSourceInterface` (`JSONBodyValueSource`, `src/classes/Application/API/Parameters/ValueSource/`). Reading `getRequestData()` directly in a method body bypasses required-checks, type validation and the OpenAPI documentation the parameter system already provides for free.
- **File content in a JSON body uses `base64File()` (`Application\API\Parameters\Type\Base64FileParameter`), never a plain string parameter with ad-hoc decoding.** It validates and decodes the content in one place, enforces a configurable size limit (`AppConfig::getAPIMaxFileContentSize()`) checked from the *encoded* length before any decoding, and retains only the decoded binary — never the oversized intermediate base64 copy.
- **A `ClearableStringParameter` (absent/empty/value three-state parameter) must resolve through `BaseAPIParameter::hasRawRequestValue()`/`getRawRequestValueUnprocessed()`, never through `getRawRequestValue()`'s normal no-source fallback (`RequestParam::get()`) or a direct `$_REQUEST` read.** `RequestParam::get()` collapses an empty string to `null`, which is harmless for every other parameter type (they already treat `''` as equivalent to absent) but destroys exactly the absent/empty distinction a clearable parameter exists to preserve — including when the value arrives through a `JSONBodyValueSource`'s request fallback, not just the no-value-source case.

### Request Body Reading

- **Read a request body only through `BaseAPIMethod::getRequestBody()`, never by hand from `php://input` or `$_SERVER['CONTENT_LENGTH']`.** `getRequestBody()` enforces the *effective* ceiling — the lower of the configured `AppConfig::getAPIMaxRequestBodySize()` and the server's own `post_max_size`, resolved via `RequestBodyReader::resolveEffectiveCeiling()` — via `RequestBodyReader`, built by the overridable `createRequestBodyReader()` factory, which resolves the effective ceiling before constructing the reader. It converts a `RequestBodyException` into the matching client-facing error: an over-ceiling body to `ERROR_REQUEST_BODY_TOO_LARGE` (182802, HTTP 413 via `ErrorResponse::makePayloadTooLarge()`) with its existing message; a body `post_max_size` silently discarded gets the same code and HTTP status but its own distinct message naming the declared length and `post_max_size`; a read failure still yields the existing `ERROR_FAILED_TO_READ_INPUT` (182801). Every rejection is logged via `$this->log()` when logging is enabled — a diagnostic entry, never an audit trail, since no authenticated caller identity exists yet at body-read time. Reading the stream directly bypasses the ceiling entirely, reintroducing the unbounded-buffering risk `RequestBodyReader` exists to close.

### Removed Parameters

- **Declare a removed or renamed request parameter with `addRemovedParam()`, never a hand-written `getParam()` guard in `collectRequestData()`.** `BaseAPIMethod::addRemovedParam()` registers the name on the method's `RemovedParamCollection`; the framework's `rejectRemovedParams()` lifecycle step then rejects any request still sending it — including an explicit empty value — with the standard `ERROR_REMOVED_PARAMETER_USED` (183009, HTTP 400) before `validate()` runs. A hand-written guard in `collectRequestData()` instead collapses into the generic `183001`/`183003` codes and loses the structured `removedParameters` response data.

### Example-Mode Pagination

A paginated method's example response (`JSONResponseWithExampleInterface`) must not
hand-write `limit`/`offset` values in `collectResponseData()` that can drift out of sync
with the list it actually queried for the example. Instead, register an example page
size via `PaginatedAPITrait::registerPaginationParams()`'s optional third parameter:

```php
$this->registerPaginationParams(
    defaultLimit: 10,
    maxLimit: 100,
    exampleLimit: 3, // used only while building an example response
);
```

While an example response is being built (`isExampleResponse()` true), `getPaginationLimit()`
resolves to the registered `$exampleLimit` (falling back to `$defaultLimit` when none was
registered) and `getPaginationOffset()` always resolves to `0`, regardless of any request
`limit`/`offset` values. Because `applyPagination()` and `addPaginationResponseKeys()`
already delegate to these two getters, an example built this way is structurally
guaranteed to report the same page it queried — there is nothing further to keep in sync
by hand. An out-of-range `$exampleLimit` (outside `1`–`$maxLimit`) throws `APIException`
code `183703` from `registerPaginationParams()` itself, before any pagination state is
mutated.

### Structural Consistency Across Sibling Methods

When a module implements a family of related write API methods (for example,
several state-transition endpoints for the same record type), keep the
structural template — trait composition, transaction handling, response
building, and request-variable compilation — identical across all siblings.
This lets maintainers reason about the whole family by analogy. Guard logic
(the checks deciding whether an action is permitted) is the one part of the
template that may legitimately diverge between siblings, since it depends on
what convenience methods the record's state-management trait actually exposes.

---

## Trait Consumer Policy

### Rule

**Never add `trait.unused` suppressions to `phpstan.neon`.** PHPStan's `trait.unused` notice indicates that a trait exists with no concrete consumer in the analysed codebase. The correct response is to **create a test-application consumer class**, not to suppress the notice.

### Why suppression is harmful

`trait.unused` suppression disables PHPStan's analysis of the **entire trait method body** for the duration of the suppression. This creates a static-analysis blind spot: type errors and logic bugs inside the trait's methods become invisible to the analyser. Every suppressed trait is untested dead code from PHPStan's perspective.

### What to do instead

When a library trait has no consumer in the main codebase:

1. Create a minimal screen or class in `tests/application/assets/classes/TestDriver/` that:
   - Implements the corresponding interface (if one exists).
   - Uses the trait.
   - Provides only the minimal stubs required to satisfy interface contracts.
2. Run `composer dump-autoload` so the classmap picks up the new file.
3. Verify with `composer analyze` that the `trait.unused` notice is gone and no new errors are introduced.

### Example

See [tests/application/assets/classes/TestDriver/Area/TestingScreen/CountryRequestScreen.php](../../../tests/application/assets/classes/TestDriver/Area/TestingScreen/CountryRequestScreen.php) as a reference implementation of this pattern for `CountryRequestTrait`.

---

## PHPStan Baseline (`phpstan-baseline.neon`)

### Rule

`phpstan-baseline.neon` is committed at the repository root and included from `phpstan.neon`
via its `includes:` block. It holds the static-analysis errors that were accepted as pre-existing
at the time it was generated. **`composer analyze` must exit `0`**: PHPStan fails the build on any
error that is not already listed in the baseline, so a new error introduced by a change surfaces
immediately rather than silently inflating an error count nobody is comparing against.

**Never hand-edit `phpstan-baseline.neon`.** Regenerate it only via:

```
composer analyze-baseline
```

...and only when an error was fixed (shrinking the baseline) or the accepted state is being
deliberately changed (e.g. a new, temporarily-tolerated error is being accepted). Review the
resulting diff before committing — an unexpected addition to the baseline is a new error being
suppressed rather than fixed.

The baseline is **not** a place to put the suppressions this manifest already prohibits elsewhere
(e.g. `trait.unused`, see above) — those rules apply regardless of whether the suppression is
written in `phpstan.neon`'s `ignoreErrors:` or regenerated into `phpstan-baseline.neon`.

---

## Module Context YAML (`module-context.yaml`)

### Required fields

Every `module-context.yaml` file **must** include all three of these fields inside its `moduleMetaData` section:

| Field | Purpose |
|---|---|
| `id` | Unique machine-readable module identifier (used for glossary and overview indexing). |
| `label` | Human-readable display name. |
| `description` | Short description of the module's purpose. |

### Silent-skip behaviour

`ModuleInfoParser::parseFile()` is the single authoritative parser for all `module-context.yaml` files consumed by framework build generators (`KeywordGlossaryGenerator`, `ModulesOverviewGenerator`, and application-level generators). Its validation rules are:

1. The file must contain a `moduleMetaData` key that is an array.
2. All three fields — `id`, `label`, and `description` — must be present.

**If any required field is absent, the parser returns `null` and emits a `BuildMessages` warning; the file is silently skipped.** No exception is thrown. As a consequence:

- A module whose `module-context.yaml` has `id` and `keywords` but lacks `label` or `description` will **not** appear in the keyword glossary, even though the keywords are present.
- The same module will also be absent from the modules overview and any downstream JSON export.

To diagnose a missing module after `composer build`, inspect the build output for `ModuleInfoParser` warnings.

### Optional fields

`keywords` and `relatedModules` are optional and default to an empty array when omitted.

---

## Security Patterns

### Path-Containment Guards

Any `str_starts_with($resolvedPath, $baseDir)` guard used to verify that a resolved file path
stays within a base directory **must append `'/'` to `$baseDir` before the comparison**.

**Why:** Without the trailing slash, a module whose directory is `/modules/foo` would
incorrectly pass paths under `/modules/foobar`, because `"foobar/..."` starts with `"foo"`.
The trailing slash eliminates this sibling-directory prefix collision.

**Correct pattern:**

```php
$resolvedSource = realpath(rtrim($sourcePath, '/'));
// Fallback to raw path when realpath() fails (e.g., dangling symlink).
$sourceBase = rtrim($resolvedSource !== false ? $resolvedSource : rtrim($sourcePath, '/'), '/') . '/';

if ($resolvedPath === false || !str_starts_with($resolvedPath, $sourceBase)) {
    // path is outside the allowed directory — skip or reject
}
```

**Rule:** Always construct `$sourceBase` as `rtrim($dir, '/') . '/'` before any
`str_starts_with()`-based containment check on directory paths.

See the implementation in `ModuleJsonExportGenerator::resolveAdditionalDocs()` for a
production example of this pattern.

### Served-File Response Headers (Media)

Every file `Application\Media\DocumentTrait` serves — through either `serveFromRequest()`
(`media.php` → `Application_Media_Delivery`) or `sendFile()` — must get its response headers
from `Application\Media\Delivery\MediaResponseHeaders::send()`, never a hand-written `header()`
call at the call site.

**Why:** `MediaResponseHeaders` is the single place both media documents and uploads get
`X-Content-Type-Options: nosniff`, and a sandboxing `Content-Security-Policy` for a file
extension in `MediaResponseHeaders::ACTIVE_CONTENT_EXTENSIONS` (currently `svg`/`svgz`) — closing
the risk of a browser executing inline `<script>` content from a file opened directly (never
reachable through `<img>` embedding). A second, independent `header()` call site would silently
drift from this policy the next time it changes.

**Rule:** A new file type that can carry active content a browser could execute when opened
directly extends `MediaResponseHeaders::ACTIVE_CONTENT_EXTENSIONS`, rather than adding a second
header-sending call site. The policy is keyed on the extension of the file actually sent (the
thumbnail/original path), not the document's stored extension, since those can differ once a
format's thumbnail is ever rendered to a different type than its source.

---

## System Mails

Rules for `Application\SystemMails` (see its `README.md`):

- Send through `AppFactory::createSystemMailer()` and `SystemMailer::createMail()`; never instantiate `SystemMail` directly in application code.
- `send()` throws `SystemMailException` (codes 159601 to 159608). Callers that must not fail wrap it and log it.
- No silent returns: every failure throws and is logged.
- Button URLs are limited to `https`, `http` and `mailto` (`MailButton::ALLOWED_URL_SCHEMES`); anything else throws 159608. Button labels are plain text.
- No `mail()` fallback in framework code. Boot-failure fallbacks belong to the application's dispatcher.
- No automatic format fallback. A caller without an HTML layer opts into `setPlainTextOnly()`; HTML rendering failures throw 159607.
- No `t()` on the build, send and failure path (mail, content blocks' plain text, transports, `SystemMailException` messages, the deploy-callback mail builder). It must work before `initLocalization()`.
- Tests never change the shared mailer from `AppFactory`. They instantiate a `SystemMailer` subclass that overrides `createTransport()`.

---

## Cache Locations for Generated Artefacts

A cache location whose artefact is required at runtime — e.g. a committed, git-tracked
index file — must never be left absent by a cache clear operation. Implement
`RegeneratingCacheLocationInterface` (extends `CacheLocationInterface`,
`src/classes/Application/CacheControl/`) in addition to the plain interface to opt a
location into "regenerate in place" instead of "delete."

**The interface:**

```php
interface RegeneratingCacheLocationInterface extends CacheLocationInterface
{
    /**
     * @throws \Throwable On any failure to regenerate the artefact.
     */
    public function regenerate() : void;
}
```

Implementations must never leave the artefact absent: on a failed `regenerate()`, the
previously existing artefact must be left untouched, and an exception thrown — never a
delete-then-fail. `APICacheLocation` (`src/classes/Application/API/Collection/`) is the
framework's own example: its `regenerate()` is `$this->index->build()->clearIndexCache()`,
and `APIMethodIndex::build()` only ever writes the data file after a successful build, so
a failed regeneration leaves the previous index file in place.

**Routing through `CacheManager`:** Every cache-clear call site — `CacheManager::clearAll()`,
`clearLocation()`, `clearLocations()`, and the admin Cache Control screen's
`CacheControlMode::handle_multiClearCache()` — must go through `CacheManager`'s own
`clearLocation()`/`clearLocations()` methods rather than calling a location's `clear()`
directly. A caller that calls `clear()` by hand bypasses the regenerate-in-place rule
entirely, deleting an artefact `CacheManager` would otherwise have rebuilt.

**The two-phase order:** `clearLocations()` processes its given locations in two phases:

1. Every plain (non-regenerating) location is cleared via `CacheLocationInterface::clear()`.
2. Every `RegeneratingCacheLocationInterface` location is then regenerated via
   `regenerate()`, never `clear()`.

A regenerating location is never cleared — only regenerated — and phase 2 always runs
after phase 1 completes.

**The `183801` failure contract:** A regeneration failure does not stop the remaining
locations from being processed. All regeneration failures are collected; once every
regenerating location has had a chance to run, `CacheManager` throws a single
`CacheManagerException` (`ERROR_REGENERATION_FAILED = 183801`) naming every failed
location ID, chaining the *first* encountered throwable as `previous`. Callers:

- `CacheControlMode::handle_multiClearCache()` catches `183801` per location, excludes
  the failed location from the affected list, lets the loop continue over the remaining
  selected locations, and reports the failed location labels as an error message on
  redirect. Any other exception still propagates.
- `ComposerScripts::doClearCaches()` catches `183801` and prints a `WARNING:` line instead
  of failing the Composer script — so `composer dump-autoload`'s `clearCaches` hook stays
  usable in an incompletely configured environment.

**Current regenerating locations:** Three locations implement
`RegeneratingCacheLocationInterface` today, all under `src/classes/Application/`:
`APICacheLocation` (`API/Collection/`, the API method index), `AdminScreenIndexCacheLocation`
(`Admin/Index/`, the admin screen sitemap), and `EventIndexCacheLocation`
(`EventHandler/OfflineEvents/Index/`, the offline-events index). Each pairs with an
`Events\Register…CacheListener` class that registers its location with `CacheManager`.

**Locale safety:** A regenerating location's build step must never leave the active app
locale changed as a side effect, even on failure. `AdminScreenIndexer::index()` captures
the active locale before indexing and restores it in a `finally` block wrapping the entire
index body (including the file write), because the indexer walks admin screens under a
fixed `en_GB` locale — without the restore, a mid-request regeneration (e.g. triggered by
the Cache Control screen) would silently switch the requesting user's UI language.

**In-place refresh — eager vs. lazy:** The two singleton-backed indexes refresh
differently after `regenerate()` runs, and the difference matters to callers that read
immediately afterward:

- `AdminScreenIndex::reload()` eagerly re-reads the index file and repopulates the
  singleton's in-memory state in the same call, so a caller reading the singleton
  immediately after `regenerate()` always sees the freshly rebuilt data.
- `EventIndex::clearIndexCache()` only resets the singleton's `$loaded`, `$events` and
  `$listeners` state — it does **not** re-read the index file itself. The offline-events
  index is therefore only refreshed lazily, on the *next* access that triggers
  `EventIndex`'s own lazy `load()` guard. A caller holding a reference to the singleton
  from before the clear transparently sees the new data on its next read, but nothing is
  eagerly reloaded at `regenerate()` time.

Both `AdminScreenIndex::reload()` and `EventIndex::clearIndexCache()` refresh the
*existing* singleton instance in place rather than resetting it — a caller already holding
a reference to the singleton never ends up pointing at stale, detached data.

---

## Connectors

- **Always send through `Connectors\Request\BaseRequest`.** Connector code must never build
  `HTTP_Request2` instances directly — all outgoing requests go through a
  `BaseRequest` subclass (e.g. `Connectors\Request\MethodRequest`,
  `Connectors\Request\URLRequest`), so method validation, body delivery, and response
  code checks stay consistent across the codebase.
- **Per-method facts live in the registry.** Which HTTP methods are supported,
  whether a method carries a request body, and a method's default success
  response codes are all defined in a single place:
  `Connectors\Request\HTTPMethod`. Do not re-introduce a separate list of
  supported methods, body-carrying methods, or default codes elsewhere.
- **Transport failures are `ConnectorException`.** A failed send (e.g. a
  connection error, timeout, or other transport-layer failure) surfaces as a
  `Connectors\Connector\ConnectorException` with code `339009`, not a raw
  `HTTP_Request2_Exception` — callers only need to catch the one exception
  type.
- **Parse RFC 9457 errors with `ProblemDetail`.** Use
  `ConnectorResponse::getProblemDetail()` / `ConnectorException::getProblemDetail()`
  (`Connectors\Response\ProblemDetail`); never write a per-connector copy of the parser.
- **Remote document parsers are lenient.** Parsers for remote documents (such as
  `ProblemDetail`) return `null` instead of throwing, check the JSON object notation up
  front, and tolerate a UTF-8 BOM. Remote text coming out of them is untrusted and must be
  escaped on render.
- **Never set `ssl_verify_*` directly.** TLS verification is controlled by
  `Connectors\Request\TLSSettings`, via the request (`setTLSVerification()`,
  `setTLSCAFile()`) or the app settings (`setConnectorsTLSVerify()`,
  `setConnectorsTLSCAFile()`). The fallbacks come from `TLSDefaultsInterface`;
  `BaseRequest::createTLSSettings()` is the single wiring point, so overrides must wrap
  or call the parent. The runtime kill switch (`connectors_tls_verification_disabled`)
  is documented in the
  [Connectors README](/src/classes/Connectors/README.md#emergency-kill-switch).
  A missing CA file fails with code `339010`.

---

## Known Gotchas

### `Application::createUser()` — cache

`Application::createUser()` maintains a `$knownUsers` static cache that is now populated
on every user creation. Subsequent calls with the same ID return the cached instance.

`APIKeyRecord::getPseudoUser()` maintains an additional per-record instance cache.

In tests that mutate user rights in-memory (e.g. `setRights()`), call
`Application::clearUserCache()` in `setUp()` and `tearDown()` to prevent stale cached
instances from leaking between test cases.

### `Application_Formable_RecordSettings_Extended` requires apply callbacks for revisionables

`Application_Formable_RecordSettings_Extended::saveRecord()` applies each submitted setting
value to the record either via the setting's apply callback (`Application_Formable_RecordSettings_Setting::setApplyCallback()`)
when one is registered, or via `DBHelperRecordInterface::setRecordKey()` otherwise.

`BaseRevisionable::setRecordKey()` is `final` and unconditionally throws — revisionables do
not support the generic key-write path, since writing a revision column requires the record's
own domain setter, which alone knows the field's structural flag and changelog ID (see
`BaseRevisionable::setCustomKey()`, which is `protected` for this reason).

**Any settings manager pairing `Application_Formable_RecordSettings_Extended` with a
`BaseRevisionable` record must call `setApplyCallback()` on every non-static, non-internal
setting**, routing the value to the record's public domain setter, e.g.:

```php
$this->registerSetting('alias')
    ->setApplyCallback(function(NotificationRecord $record, string $value) : void {
        $record->setAlias($value);
    });
```

Omitting the callback for even one setting on a revisionable-backed manager reproduces the
unconditional `setRecordKey()` throw on save.

### Changelog entry authorship follows the transaction owner, not the session user

`Changelog::commitQueueEntry()` stamps every committed entry's author from
`ChangelogableInterface::getChangelogOwner()` on the transaction's owning revisionable —
**not** from `Application::getUser()`. For the common case of a
`startCurrentUserTransaction()`, the owner is the session user, so this is invisible. For a
transaction started with an explicit, different owner ID (e.g. an API call acting as a
pseudo-user, or a script importing data on behalf of another account), the committed entry
is attributed to that owner, not to whichever user or process actually executed the request.
Any code reading a changelog entry's author to mean "who was logged in" must instead read
it as "who the transaction was recorded as belonging to."

### `BaseRevisionable::getFormValues()` is no longer data-keys-only

`getFormValues()` used to return only `BaseRevisionStorage::getDataKeys()`. It now merges, in
ascending precedence, the revision's data keys, `getCustomKeyValues()` (e.g. an alias or topic
ID), and the record's label under `RevisionableCollectionInterface::COL_REV_LABEL`. A data key
sharing a name with a custom key value or the label loses to the higher-precedence value.

Any code that previously relied on `getFormValues()` returning exactly the revision's raw data
keys (nothing more) must account for these additional keys. The framework's own caller,
`Application_Formable_RecordSettings::getDefaultValues()`, already tolerates this by filtering
the result down to registered setting names — new callers should apply the same discipline
rather than assuming the returned array is limited to data keys.

---

## Agent Workflow Notes

### `read_file` truncation on long PHP lines

When `read_file` output for a long single-line PHP statement appears truncated or
inconsistent (e.g. the line appears cut off mid-expression), verify the actual content
via the terminal:

```bash
sed -n '63,131p' path/to/File.php
```

This is a known tool limitation, not a codebase issue. The file on disk is correct; the
display layer may truncate very long lines. Always confirm via `sed -n` before concluding
that code is missing or malformed.


```
###  Path: `/docs/agents/project-manifest/context-documentation.md`

```md
# Context Documentation

How codebase knowledge is structured and delivered to AI agents working on the Application Framework.

---

## Why Module-Based Context

The Application Framework codebase contains **well over a thousand class files** (see [Migration Status](constraints.md#migration-status)) across dozens of modules. A traditional project manifest with a single API surface document and monolithic data-flow descriptions would be too large to fit in an agent's context window and too slow to scan.

Instead, the project uses a **two-tier documentation strategy**:

| Tier | Location | Scope | Maintained By |
|---|---|---|---|
| **Project Manifest** | `docs/agents/project-manifest/` | Cross-cutting concerns (conventions, testing, this guide) | Manifest Curator agent |
| **CTX Module Docs** | `.context/` (root-level) and `.context/modules/` (per-module) | Per-module architecture, API surface, data flows, file structures | CTX Generator, via `composer build-docs` / `composer build` |

The manifest provides the "how we work" layer; the CTX docs provide the "what the code does" layer.

---

## The `.context/` Folder

Generated by the [CTX Generator](https://github.com/context-hub/generator) from `context.yaml` configuration files distributed throughout the codebase. Each module defines its own `module-context.yaml` that declares which source files, READMEs, and structures to include.

### Generation

```bash
composer build-docs   # module docs + CTX
composer build        # full build (includes CTX)
```

Run from the project root. Both chains run `ctx generate` and then `ComposerScripts::postCtxGenerate()`, which strips the file statistics sections from the generated Markdown and writes the generation timestamp to `.context/generated-at.txt`. Running `ctx generate` on its own skips that post-processing: the output keeps its statistics sections and the timestamp is not updated.

### Freshness and drift

`.context/` is a snapshot. It is regenerated and committed on `main` as part of the pre-release checks (see `AGENTS.md` §1 and §4, and `.github/skills/framework-release-check/SKILL.md`). On a feature branch it drifts from the source after every change, by design, and that drift is not a documentation defect.

Agents that need current module docs on a feature branch run `composer build-docs` locally and do not commit the regenerated output. Documentation work on a feature branch updates the *sources* the CTX docs derive from — module `README.md` files and `module-context.yaml` — rather than the `.context/` files themselves.

### Root-Level Documents

| File | Contents |
|---|---|
| `framework-core-system-overview.md` | Agent coding guidelines, coding patterns, exception usage, file/JSON/array handling, UI localization, and folder structure. |
| `framework-file-structure.md` | Full annotated class file tree with character counts. |

### Module Documents (`.context/modules/`)

Each module folder contains a set of Markdown files covering that module's architecture, API surface, UI layer, and data models. The standard files are:

| File Pattern | Contents |
|---|---|
| `overview.md` | Module purpose, key concepts, entry points. |
| `architecture-core.md` | Core classes, public API signatures, class hierarchy. |
| `architecture-ui.md` / `architecture-admin.md` | Admin screens, list/detail views, UI controllers. |
| `architecture-api-methods.md` | REST API method classes and their signatures. |
| `architecture-*.md` | Additional architecture aspects (e.g., event architecture, request/response). |
| `file-structure.md` / `class-tree.md` | Directory tree for the module's source files. |

Not every module has every file — the set depends on the module's complexity.

### Available Modules

The authoritative, always-current list of modules and their `.context/modules/` paths is generated by `composer build-docs` into [modules-overview.md](modules-overview.md). Consult that file rather than maintaining a copy here.

---

## How Agents Should Use This

1. **Start with the manifest** (`docs/agents/project-manifest/`) for cross-cutting rules: coding conventions, testing practices, and this orientation guide.
2. **Read `.context/` files** for module-specific knowledge: architecture, API surface, data flows.
3. **Read the module's `overview.md` first** to understand purpose and key concepts before diving into architecture files.
4. **Fall back to source code** only when the context docs do not cover the specific detail needed.
5. **Check `.context/generated-at.txt`** to verify documentation freshness before relying on it. It is written at the end of both composer chains (`composer build` and `composer build-docs`), so it reflects the last composer-driven CTX run — a raw `ctx generate` does not update it. On a feature branch, expect it to predate recent source changes (see [Freshness and drift](#freshness-and-drift)).

---

## Configuration

The CTX generation is driven by YAML configuration files:

| File | Scope |
|---|---|
| `context.yaml` (project root) | Top-level project config, imports, root-level documents. |
| `src/classes/**/module-context.yaml` | Per-module context definitions (glob-imported by the root config). |

Each `module-context.yaml` declares the sources (files, trees, classes) that the CTX Generator aggregates into the module's `.context/modules/<name>/` output.

```
###  Path: `/docs/agents/project-manifest/module-glossary.md`

```md
> **Auto-generated** — do not edit. Regenerated by `composer build-dev`.
> Generated: 2026-12-11T13:27:42Z

# Keyword Glossary

| Keyword | Context | Module(s) |
|---------|---------|-----------|
| Action | an operation executed within a submode or mode | admin |
| AddMediaDocument / GetMediaDocument / GetMediaDocuments / UpdateMediaDocument / DeleteMediaDocument | the five media API methods | media |
| Admin URL | type-safe fluent builder for admin-screen navigation links using area/mode/submode routing | ui-admin-urls |
| AdminScreenIndex | build-time index of all registered admin screens | admin |
| AI tool | callable unit that returns structured data, discovered and executed by AI agents | ai |
| API client | registered external application authorized to consume the API; stored in api_clients | api-clients |
| API group | logical grouping of methods for documentation and API key permissions | api |
| API key | bearer token belonging to a client; stored in api_keys with a per-key method whitelist | api-clients |
| API method | named endpoint class registered with the APIManager; discovered via APIMethodIndex | api |
| APICacheException | exception class extending APIException; thrown by cache infrastructure for programming errors; error codes: ERROR_EMPTY_USER_CACHE_IDENTIFIER 59213009, ERROR_INVALID_METHOD_NAME 59213010, ERROR_CACHE_FILE_CORRUPT 59213011 | api-cache |
| APICacheManager | static utility; resolves storage paths under APP_STORAGE/api/cache/MethodName/; provides getCacheFolder, getMethodCacheFolder, invalidateMethod, clearAll, getCacheSize | api-cache |
| APICacheStrategyInterface | contract for cache validity strategies; requires getID returning a STRATEGY_ID string constant and isCacheFileValid accepting a JSONFile | api-cache |
| APIEnvelope | standard OpenAPI success response envelope schema | api-openapi |
| APIErrorEnvelope | standard OpenAPI error response envelope schema | api-openapi |
| APIInfo | OpenAPI schema for the api metadata sub-object in every JSON response | api-openapi |
| APIKeyMethodInterface | opt-in interface that makes an API method require bearer token authentication | api-clients |
| APIResponseCacheLocation | CacheControl integration; exposes the API response cache to the admin cache management UI; registered automatically via RegisterAPIResponseCacheListener | api-cache |
| APP_RECIPIENTS_DEV | comma-separated system mail recipients, all environments; read via AppConfig::getSystemEmailRecipients() | system-mails |
| AppAPIConnector | HTTP client for consuming another framework application's API remotely | api |
| AppCountriesAPITrait | mix-in for API methods that need multiple country parameters | countries-api |
| AppCountriesParamInterface | plural interface declaring getCountries() | countries-api |
| AppCountriesParamsContainer | plural handler container — resolves to country array | countries-api |
| AppCountryAPITrait | mix-in for API methods that need a single country parameter | countries-api |
| AppCountryIDsValidation | per-ID validation for country ID lists | countries-api |
| AppCountryParamInterface | singular interface declaring getCountry() | countries-api |
| AppCountryParamsContainer | single-country handler container — resolves to one country | countries-api |
| Application Sets | configuration controlling which administration areas are active per application instance | application-sets |
| Application_Countries | singleton collection class extending DBHelper_BaseCollection; entry point for all country operations | countries |
| Application_Countries_Country | record class extending DBHelper_BaseRecord; represents a single country with ISO code, label, and locale bridge | countries |
| Application_Media | legacy singleton entry point — type registry, createFromFile()/createImageFromFile()/createFromUpload() | media |
| Application_Media_Document | abstract per-document class — file paths, setSourceFile(), isContentValid() | media |
| Area | top-level admin section grouping related modes | admin |
| Base64FileParameter | file content as a base64-encoded string, with optional data URI prefix, decoded size checked against a configurable limit before decoding | api-parameters |
| BaseMailContent | content block base class; renderHTML() and renderPlainText() | system-mails |
| BigSelection widget | scrollable multi-item selector component built on Bootstrap v2 | ui-bootstrap |
| ButtonBar | persistent country selection widget storing user choice in user settings | countries |
| Cache strategy | pluggable caching policy per tool — fixed-duration or uncached | ai |
| CacheableAPIMethodInterface | interface API method classes implement to opt into file-based response caching; extends APIMethodInterface; requires getCacheStrategy() and getCacheKeyParameters() from the implementing class | api-cache |
| CacheableAPIMethodTrait | trait providing default implementations for getCacheKey, readFromCache, writeToCache, and invalidateCache; use alongside CacheableAPIMethodInterface | api-cache |
| CKEditor 5 | WYSIWYG rich-text editor integrated through the Markup Editor abstraction | ui-markup-editor |
| clearAll | APICacheManager static method; deletes the entire api/cache folder | api-cache |
| Collection | ORM-like container of typed database records with CRUD, filtering, and events | db-helper |
| common type | reusable domain-specific parameter preset like AliasParameter or EmailParameter | api-parameters |
| CommonMark | Markdown-to-HTML conversion engine used by the renderer | markdown-renderer |
| ComposerScripts | orchestrates all composer build steps: cache clearing, event/admin indexing, API method index, OpenAPI spec generation, .htaccess generation, CSS classes, context date, module docs | composer |
| convertParameter | converts a single API parameter to its OpenAPI representation; returns null for reserved parameters | api-openapi |
| convertParameters | batch-converts all parameters from APIParamManager into query/header and JSON-body buckets | api-openapi |
| convertResponses | returns a map of HTTP status codes to OpenAPI response objects for a given API method | api-openapi |
| CountriesCollection | utility wrapper for working with a resolved set of Application_Countries_Country instances; not a DBHelper collection | countries |
| countryID / countryISO | single-country parameter names | countries-api |
| countryIDs / countryISOs | multi-country parameter names | countries-api |
| CountrySettingsManager | Formable-based settings manager for country record editing | countries |
| Custom Tags | framework-specific tags like {media} and {api} processed around CommonMark | markdown-renderer |
| custom-icons.json | JSON source file defining application-specific FontAwesome icon mappings for the IconBuilder | composer |
| CustomIcon | application-level PHP class extending UI_Icon whose methods are auto-generated by the IconBuilder | composer |
| DataGrid | tabular list component with column sorting, pagination, and bulk actions | ui-datagrid |
| DataTable | raw SQL result wrapper for manual query output | db-helper |
| dry-run | optional mode where a method validates and reports what it would do without side effects | api |
| dryRun | validate-only preview semantics for the three write methods — never mutates disk or the database | media |
| Eventable | mixin trait that adds instance-level event emitter capabilities to any class | event-handler |
| FilterCriteria | query filter builder defining SQL WHERE conditions for a collection | db-helper |
| FilterSettings | persisted user-facing filter values for a collection's list view | db-helper |
| FixedDurationStrategy | built-in strategy with STRATEGY_ID=FixedDuration; cache file is valid if it is younger than the configured duration in seconds; ships with named constants DURATION_1_MIN, DURATION_5_MIN, DURATION_15_MIN, DURATION_1_HOUR, DURATION_6_HOURS, DURATION_12_HOURS, DURATION_24_HOURS | api-cache |
| flavor | cross-cutting parameter behavior like header-sourced or always-required | api-parameters |
| foreign ID | unique external identifier assigned to an API client for cross-system correlation | api-clients |
| generateHtaccess | APIManager convenience method; generates the API .htaccess for RESTful URL rewriting using the running driver context | api-openapi |
| generateOpenAPISpec | APIManager convenience method; generates the OpenAPI spec using the running driver's app name and version | api-openapi |
| getCacheKey | CacheableAPIMethodTrait: builds a deterministic MD5 hash from method name, version, and ksort-ed getCacheKeyParameters; same inputs always produce the same key | api-cache |
| getCacheKeyParameters | CacheableAPIMethodInterface method; implementing class returns an associative array of parameter name to scalar value pairs used in cache key generation | api-cache |
| getCacheSize | APICacheManager static method; returns total byte size of all files in the cache folder | api-cache |
| getCacheStrategy | CacheableAPIMethodInterface method; implementing class returns the APICacheStrategyInterface instance that controls cache file validity | api-cache |
| getMethodCacheFolder | APICacheManager static method; throws APICacheException ERROR_INVALID_METHOD_NAME if the method name is empty or contains path-traversal characters | api-cache |
| GetOpenAPISpec | framework built-in API method; serves the pre-generated openapi.json as raw JSON over HTTP at /api/GetOpenAPISpec; bypasses the standard JSON envelope; returns 500 when the spec file is missing | api-openapi |
| getSecuritySchemes | returns the components/securitySchemes definition for the HTTP Bearer API key scheme | api-openapi |
| getSpecURL | GetOpenAPISpec static helper; returns the absolute URL to the spec endpoint using APP_URL; used by APIMethodsOverviewTmpl to render the OpenAPI button on the API docs overview page | api-openapi |
| getUserCacheIdentifier | UserScopedCacheInterface method; returns a unique non-empty string identifying the current user context; must never return empty or APICacheException is thrown by UserScopedCacheTrait | api-cache |
| getUserScopedCacheKeyParameters | UserScopedCacheInterface method; returns method-specific cache key parameters excluding user identification; _userScope is a reserved key and the trait-injected value always takes precedence | api-cache |
| HtaccessGenerator | generates Apache .htaccess for RESTful URL rewriting of /api/ paths | api-openapi |
| HTML_QuickForm2 | underlying PHP form library wrapped and extended by the UI Form module | ui-form |
| HTTP connector | base class for building typed REST API clients with GET/HEAD/POST/PUT/PATCH/DELETE support | connectors |
| IconBuilder | build-time code generator that reads custom-icons.json and writes typed PHP and JS icon accessor methods into target files | composer |
| invalidateCache | CacheableAPIMethodTrait: deletes all cache files for this method by delegating to APICacheManager::invalidateMethod | api-cache |
| invalidateMethod | APICacheManager static method; deletes the entire MethodName cache subfolder; no-op if folder does not exist | api-cache |
| invariant country | special ISO code zz representing language-independent content; excluded by excludeInvariant filters | countries |
| isCacheFileValid | APICacheStrategyInterface method; given a JSONFile returns whether the cached response is still valid | api-cache |
| isContentValid() | per-document-type, in-memory, filesystem-free content verification | media |
| ISO alias | alternative ISO code mapped to the canonical code during lookup; rejected during creation | countries |
| JSON envelope | standard response wrapper with state/code/data/message keys | api |
| KeywordGlossaryGenerator | build-time tool that produces module-glossary.md from module keywords | composer |
| list builder | pluggable data source implementation that populates a DataGrid | ui-datagrid |
| load key | deduplication token ensuring each JS/CSS asset is injected once per page | ui-client-resources |
| LocaleCode | parses locale strings like de_DE into language and country components | countries |
| MailFunctionTransport | default transport using PHP mail() | system-mails |
| ManualOnlyStrategy | built-in strategy with STRATEGY_ID=ManualOnly; cached file never expires automatically; invalidation is triggered only via invalidateCache or APICacheManager::clearAll | api-cache |
| MarkdownRenderer | converts Markdown to styled HTML with CommonMark and custom tags | markdown-renderer |
| MCP server | Model Context Protocol server exposing tools over stdio transport | ai |
| MediaCollection / MediaRecord | namespaced DBHelper collection/record for the media table | media |
| MediaDocumentAPIInterface / MediaMetadataAPIInterface / MediaFileUploadAPIInterface | the three media API Lego Rule pieces | media |
| MediaDocumentSerializer | stateless document-shape serializer, including the dry-run preview shape | media |
| MediaDocumentWriter | the single namespaced write path — create/replaceFile/updateMetadata/delete, with disk/DB failure cleanup | media |
| MediaFileContent | immutable file name + binary content value object | media |
| MediaFileValidator | single in-memory validation channel, used by both dry and real writes | media |
| MediaFilterCriteria | type/extension filters, stable-paging tie-breaker ordering | media |
| MediaResponseHeaders | response-header policy for served files — nosniff everywhere, sandboxing CSP for SVG/SVGZ — applied by DocumentTrait's shared serving seam | media |
| MediaWriterException | 6810xx client-facing validation codes, 6811xx internal error codes | media |
| method index | cached class map of all API methods; rebuilt by composer build | api |
| method whitelist | per-key list of API methods the key is authorized to call; managed by APIKeyMethods | api-clients |
| MethodConverter | converts a single APIMethodInterface to an OpenAPI path item; adds security requirement for APIKeyMethodInterface methods and x-validation-rules for methods with parameter rules | api-openapi |
| Mode | primary screen within an area | admin |
| ModulesOverviewGenerator | build-time tool that produces modules-overview.md from module-context.yaml files | composer |
| Navigator | UI widget rendering a button bar for country selection | countries |
| offline event listener | deferred JIT listener registered before its target class is instantiated | event-handler |
| OpenAPIGenerator | main orchestrator; iterates all API methods, assembles the complete OpenAPI 3.1 document including securitySchemes and x-validation-rules, writes it as a JSON file | api-openapi |
| OpenAPISchema | OpenAPI 3.1 component schemas for APIEnvelope, APIErrorEnvelope, APIInfo and security schemes for APIKeyMethodInterface authentication | api-openapi |
| page frame | container template defining the overall admin page structure — header, sidebar, footer | ui-page |
| param handler | internal pipeline component that reads parameter values during method processing | api-parameters |
| ParameterConverter | converts APIParameterInterface instances to OpenAPI parameter objects or request body schema properties | api-openapi |
| ParamTypeSelector | fluent builder returned by addParam for choosing the parameter type | api-parameters |
| problem details | RFC 9457 ProblemDetail parsing, accessible from ConnectorResponse and ConnectorException | connectors |
| processReturn | test helper on BaseAPIMethod; executes the method without sending a response | api |
| Properties Grid | key/value table component for rendering record detail views | ui-properties-grid |
| readFromCache | CacheableAPIMethodTrait: returns null on missing file, invalid strategy check, or corrupt JSON; on a corrupt file the file is automatically deleted before returning null; returns parsed array on a valid cache hit | api-cache |
| Record | typed wrapper for a single database row with field accessors and lifecycle events | db-helper |
| Redactor | alternative WYSIWYG rich-text editor available through the Markup Editor | ui-markup-editor |
| removed parameter | declared request parameter name an API method has stopped accepting; detected and rejected via RemovedParamCollection | api-parameters |
| RepositorySync | compares the framework's composer.json repositories with a consuming application's and updates the application's file; check runs in the consumer's build | composer |
| RequestBodyReader | reads the raw request body under a byte ceiling, converting over-ceiling, post_max_size-discarded and unreadable-stream failures into a RequestBodyException | api |
| RequestType | typed request parameter helper for fetching records from HTTP requests | admin |
| reserved parameter | framework-owned parameter name that application code cannot register | api-parameters |
| ResponseConverter | converts API method response metadata into OpenAPI 3.1 response objects for 200/400/500 status codes | api-openapi |
| rule | cross-parameter constraint evaluated after individual validation; e.g. OrRule, RequiredIfOtherIsSetRule | api-parameters |
| SECURITY_SCHEME_API_KEY | OpenAPISchema constant identifying the 'apiKey' security scheme name used in both components definition and per-method security requirements | api-openapi |
| selectable value | fixed set of allowed values declared by a parameter for validation and documentation | api-parameters |
| Selector | form element for choosing countries from a filterable list | countries |
| Skeleton | base class defining the full rendering lifecycle for every admin screen | admin |
| StatementBuilder | fluent SQL SELECT/INSERT/UPDATE/DELETE query builder | db-helper |
| Submode | secondary screen within a mode | admin |
| SystemMail | builds one PHPMailer from subject and content blocks; send() throws on failure; setPlainTextOnly(), limitToRecipient(), escapeText() | system-mails |
| SystemMailer | obtained via AppFactory::createSystemMailer(); owns sender, configured recipients and the transport; createTransport() is the override point | system-mails |
| SystemMailException | error codes 159601 to 159608 | system-mails |
| SystemMailTestDevMode | the "System mail test" Developer tools screen, devel.system-mail-test | system-mails |
| SystemMailTransportInterface | delivery seam with label, diagnostics and send(PHPMailer) | system-mails |
| TestMailSender | sends a diagnostic test mail and returns a TestMailResult instead of throwing | system-mails |
| theme override | mechanism for transparently replacing framework templates at the application level | ui-themes |
| TLS verification | secure-by-default certificate checks, per-request override and CA file | connectors |
| Tool container | orchestrator that boots the environment, checks cache, runs a tool, stores the result | ai |
| Tree widget | hierarchical navigation component with nestable nodes supporting icons and action buttons | ui-tree |
| TypeMapper | maps framework API parameter type labels to OpenAPI 3.1 type/format pairs | api-openapi |
| UI singleton | central access point for all framework rendering components | ui |
| UserScopedCacheInterface | sub-interface of CacheableAPIMethodInterface for API methods returning user-specific data; declares getUserCacheIdentifier returning a unique non-empty string user identifier, and getUserScopedCacheKeyParameters returning method-specific parameters array; use with UserScopedCacheTrait; _userScope is a reserved key name | api-cache |
| UserScopedCacheTrait | pair trait for UserScopedCacheInterface; uses CacheableAPIMethodTrait internally; overrides getCacheKeyParameters to inject _userScope key via array union operator; throws APICacheException ERROR_EMPTY_USER_CACHE_IDENTIFIER if getUserCacheIdentifier returns empty; annotated with @phpstan-require-implements UserScopedCacheInterface | api-cache |
| ValueSource | ParamValueSourceInterface abstraction for a parameter's raw-value backing store; RequestValueSource for query/POST, JSONBodyValueSource for JSON request bodies | api-parameters |
| Wizard | multi-step screen flow with step validation and invalidation handling | admin |
| WizardConfigurator | session orchestrator and URL builder for the Wizard Preselection API | admin |
| WizardPreselection | typed key/value container for pre-populating wizard step fields before redirect | admin |
| writeToCache | CacheableAPIMethodTrait: writes response data to the resolved JSON cache file; parent directory is created automatically | api-cache |
| x-validation-rules | OpenAPI extension field added by MethodConverter to document inter-parameter validation constraints such as OrRule and RequiredIfOtherIsSetRule | api-openapi |

```
###  Path: `/docs/agents/project-manifest/modules-overview.md`

```md
# Modules Overview

> Auto-generated on 2026-12-11 10:45:12. Do not edit manually.

Total: 28 modules across 1 package.

## mistralys/application_framework

| ID | Label | Description | Source Path | Context Docs | Related Modules |
|----|-------|-------------|-------------|--------------|-----------------|
| `admin` | Administration Screens | Hierarchical administration screen system providing the Area → Mode → Submode → Action screen lifecycle, rendering pipeline, rights, locking, and navigation. | `src/classes/Application/Admin/` | `.context/modules/admin/` | ui, event-handler, application-sets, system-mails |
| `ai` | AI Tools | Infrastructure for exposing application logic as cacheable AI tools and serving them via an MCP server over stdio. | `src/classes/Application/AI/` | `.context/modules/ai/` | event-handler, countries |
| `api` | API | Central API subsystem providing request dispatching, method registration, versioning, response envelope construction, documentation, and remote API consumption. The APIManager singleton processes requests by resolving method names via APIMethodIndex, instantiating method classes extending BaseAPIMethod, and delegating the full lifecycle (parameter validation, execution, response). Methods declare group affiliation (APIGroupInterface), version support (VersionedAPIInterface/VersionedAPITrait with per-version response classes), and response format via mix-in traits (JSONResponseInterface, JSONRequestInterface, DryRunAPIInterface). AppAPIConnector provides an HTTP client for consuming other framework applications' APIs remotely. | `src/classes/Application/API/` | `.context/modules/api/` | api-parameters, api-cache, api-openapi, api-clients, connectors, event-handler, countries-api, media |
| `api-cache` | API Cache | File-based response caching for API methods. Provides a two-tier interface/trait composition pattern: (1) CacheableAPIMethodInterface + CacheableAPIMethodTrait for stateless, non-user-scoped methods; (2) UserScopedCacheInterface + UserScopedCacheTrait for user-specific methods that require per-user cache isolation — the trait automatically injects _userScope into the cache key using the array union operator so a user identifier can never be silently omitted or overwritten. Covers the full caching pipeline: strategy abstraction (APICacheStrategyInterface, FixedDurationStrategy, ManualOnlyStrategy with STRATEGY_ID PascalCase constants), file system management (APICacheManager: storage layout, method-level invalidation with path-traversal guard via APICacheException, cache size reporting), deterministic cache key generation via MD5 hash of method name + version + json_encode of sorted key parameters, read/write/invalidate operations (CacheableAPIMethodTrait: readFromCache returns null on miss, expired entry, or corrupt file — corrupt files are automatically deleted; writeToCache auto-creates parent dirs via JSONFile::putData; invalidateCache delegates to APICacheManager::invalidateMethod), error handling (APICacheException with ERROR_EMPTY_USER_CACHE_IDENTIFIER, ERROR_INVALID_METHOD_NAME, ERROR_CACHE_FILE_CORRUPT constants), and CacheControl admin UI integration (APIResponseCacheLocation). | `src/classes/Application/API/Cache/` | `.context/modules/api-cache/` | api-openapi, api, api-parameters |
| `api-clients` | API Clients | Manages API client registrations and their API keys using the Collection/Record pattern. An API client represents an external application authorized to consume the API, with multiple API keys each having their own activation status and method permissions. Provides bearer token authentication for API methods via APIKeyMethodInterface/APIKeyMethodTrait, the complete admin UI for client and key management (APIClientsArea with list/create/view modes and key sub-modes), and type-safe URL builders for all admin screens. | `src/classes/Application/API/Clients/` | `.context/modules/api/clients/` | api, api-openapi, db-helper, ui |
| `api-openapi` | API OpenAPI | End-to-end support for generating OpenAPI 3.1 specifications from the framework API system and serving them over HTTP. Covers parameter type mapping (TypeMapper), reusable component schemas and security schemes for the standard API response envelopes (OpenAPISchema), Apache .htaccess generation for RESTful URL rewriting (HtaccessGenerator), conversion of framework API parameters to OpenAPI parameter objects and request body schema properties (ParameterConverter), conversion of API method response metadata to OpenAPI response objects for 200/400/500 status codes (ResponseConverter), full spec assembly with error resilience and authentication/validation documentation (OpenAPIGenerator, MethodConverter), HTTP serving of the pre-generated spec as raw JSON (GetOpenAPISpec), and application-level convenience entry points (APIManager::generateOpenAPISpec, APIManager::generateHtaccess). The composer build pipeline calls both generation steps automatically via ComposerScripts. | `src/classes/Application/API/OpenAPI/` | `.context/modules/openapi/` | api, api-cache, api-clients, api-parameters |
| `api-parameters` | API Parameters | Complete parameter type system for API methods. Provides typed parameter classes (StringParameter, ClearableStringParameter, IntegerParameter, BooleanParameter, JSONParameter, IDListParameter, StringListParameter, Base64FileParameter), reusable domain-specific common types (AliasParameter, DateParameter, EmailParameter, etc.), a fluent registration API (APIParamManager, ParamTypeSelector), cross-parameter validation rules (OrRule, RequiredIfOtherIsSetRule, RequiredIfOtherValueEquals), per-parameter validations (RequiredValidation, EnumValidation, RegexValidation, CallbackValidation), selectable value lookups (SelectableValueParamInterface), header parameter support (APIHeaderParameterInterface), removed-parameter declarations (RemovedParameter, RemovedParamCollection) for rejecting requests that still send a parameter name the API method has stopped accepting, raw-value sources (ParamValueSourceInterface, RequestValueSource, JSONBodyValueSource) that abstract where a parameter's raw value comes from, and the internal handler pipeline (BaseParamHandler, BaseRuleHandler) that bridges parameters and rules into the API method processing lifecycle. | `src/classes/Application/API/Parameters/` | `.context/modules/api/parameters/` | api, api-openapi, api-cache, countries-api, media |
| `application-sets` | Application Sets | Configuration-level system to control which administration areas are enabled per application instance, supporting multiple feature configurations. | `src/classes/Application/AppSets/` | `.context/modules/application-sets/` | db-helper, admin |
| `composer` | Application Composer | Build-time utilities that generate Markdown documentation artefacts (Modules Overview and Keyword Glossary) from module-context.yaml files discovered throughout the codebase, generate the OpenAPI 3.1 specification JSON, generate the API .htaccess for RESTful URL rewriting, and rebuild application custom icon methods from JSON definitions. Includes a shared BuildMessages registry for build-time notices. All steps are orchestrated by ComposerScripts::build(). | `src/classes/Application/Composer/` | `.context/modules/composer/` | event-handler |
| `connectors` | Connectors | Scaffold for building HTTP connector classes to access external APIs, supporting GET, HEAD, POST, PUT, PATCH, and DELETE methods. | `src/classes/Connectors/` | `.context/modules/connectors/` | api |
| `countries` | Countries | Country management following the DBHelper Collection/Record pattern. Application_Countries (singleton collection) manages Application_Countries_Country records, supporting lookup by ID or ISO code, ISO aliases (e.g. uk→gb), invariant country (zz) handling, locale code parsing, and filter criteria. Includes admin UI for country CRUD, AI tool integrations, domain events, user rights, and UI components (navigator, selector, button bar, flag icons). | `src/classes/Application/Countries/` | `.context/modules/countries/` | countries-api, db-helper, event-handler, ui, ai |
| `countries-api` | Countries API | Reusable trait-based infrastructure for country parameter handling in API methods. Provides two complementary patterns: AppCountryAPITrait (singular — resolves one Application_Countries_Country from countryID or countryISO) and AppCountriesAPITrait (plural — resolves Application_Countries_Country[] from countryIDs or countryISOs). Both enforce mutual exclusivity via OrRule. Parameter classes live in Params/; OrRule components live in ParamSets/. | `src/classes/Application/Countries/API/` | `.context/modules/countries/api/` | countries, api, api-parameters |
| `db-helper` | DBHelper | Provides database abstraction for manual SQL operations and an ORM-like record collection system with filtering, events, and CRUD operations. | `src/classes/DBHelper/` | `.context/modules/db-helper/` | event-handler, ui, ui-datagrid, application-sets, api-clients, countries, media |
| `event-handler` | Event Handling | Comprehensive event handling system supporting global events, instance-scoped Eventable objects, and offline just-in-time event listeners. | `src/classes/Application/EventHandler/` | `.context/modules/event-handler/` | ui, ui-form, db-helper, composer, admin, ai, api, countries |
| `markdown-renderer` | Markdown Renderer | Converts Markdown text to styled HTML using CommonMark with GFM extensions, extended with custom tags for media library images and API documentation links. | `src/classes/Application/MarkdownRenderer/` | `.context/modules/markdown-renderer/` | ui |
| `media` | Media | Media document management for the Application Framework: storing, serving and validating uploaded files (images, PDFs and other registered document types), with database metadata (name, type, extension, size, description, keywords) and physical file storage kept in sync. Covers the legacy Application_Media/Application_Media_Document domain classes, the namespaced Collection/Record layer, the Writer/ write path (MediaFileContent, MediaFileValidator, MediaDocumentWriter, MediaWriterException), and the five-method Media Document API (Add/Get/GetList/Update/Delete), built from composable interface+trait pieces following the API Lego Rule. | `src/classes/Application/Media/` | `.context/modules/media/` | api, api-parameters, db-helper |
| `system-mails` | System Mails | Framework system emails such as the deployment callback's status mails: building a mail from subject and content blocks (HTML body plus plain-text alternative), sending it through a replaceable transport, and reporting every failure as a logged SystemMailException (codes 159601 to 159608). Locale-independent so it works before localization is initialized. Includes the System mail test screen in the Developer tools. | `src/classes/Application/SystemMails/` | `.context/modules/system-mails/` | admin |
| `ui` | User Interface | Central rendering layer of the framework: the UI singleton, Bootstrap component abstractions, page composition, client-side resource management, and the PHP-based theming engine. | `src/classes/UI/` | `.context/modules/ui/` | event-handler, db-helper, ui-datagrid, ui-tree, ui-markup-editor, ui-page, ui-form, ui-admin-urls, ui-bootstrap, ui-client-resources, ui-properties-grid, ui-themes, admin, api-clients, countries, markdown-renderer |
| `ui-admin-urls` | UI Admin URLs | Type-safe fluent URL builder for constructing admin-screen navigation links using the framework's area/mode/submode/action routing scheme. | `src/classes/UI/AdminURLs/` | `.context/modules/ui/admin-urls/` | ui, ui-tree |
| `ui-bootstrap` | UI Bootstrap Components | PHP abstractions for Bootstrap v2 UI components — dropdowns, tabs, button groups, popovers, and the BigSelection widget — each exposing a fluent builder API. | `src/classes/UI/Bootstrap/` | `.context/modules/ui/bootstrap/` | ui |
| `ui-client-resources` | UI Client Resources | Manages client-side JS and CSS resource registration with load-key deduplication, ensuring each asset is injected into the page exactly once across both full-page loads and AJAX requests. | `src/classes/UI/ClientResource/` | `.context/modules/ui/client-resources/` | ui |
| `ui-datagrid` | UI DataGrid | Renders tabular data with built-in column sorting, pagination, per-user column configuration, row selection, and bulk actions driven by a pluggable list-builder source. | `src/classes/UI/DataGrid/` | `.context/modules/ui/datagrid/` | ui, db-helper |
| `ui-form` | UI Form | Handles form creation, element composition, pluggable rendering, and server-side validation, built on HTML_QuickForm2 with framework-layer conventions for AJAX submit and typed rules. | `src/classes/UI/Form/` | `.context/modules/ui/form/` | ui, event-handler, ui-markup-editor |
| `ui-markup-editor` | UI Markup Editor | Integrates WYSIWYG rich-text editors (CKEditor 5 and Redactor) into forms through a unified abstract API with configurable toolbar composition. | `src/classes/UI/MarkupEditor/` | `.context/modules/ui/markup-editor/` | ui, ui-form, ui-themes |
| `ui-page` | UI Page | Orchestrates full-page composition by aggregating the header, sidebar, footer, breadcrumb trail, and named navigations, delegating rendering to the active theme's frame template. | `src/classes/UI/Page/` | `.context/modules/ui/page/` | ui, ui-themes |
| `ui-properties-grid` | UI Properties Grid | Renders a key/value property table for detail views, supporting typed property variants, inline action buttons, and conditional row visibility. | `src/classes/UI/PropertiesGrid/` | `.context/modules/ui/properties-grid/` | ui |
| `ui-themes` | UI Themes | PHP-based template and theming engine where templates are PHP classes; framework templates can be transparently overridden by application-level themes without copying the entire theme. | `src/classes/UI/Themes/` | `.context/modules/ui/themes/` | ui, ui-markup-editor, ui-page |
| `ui-tree` | UI Tree | Hierarchical tree widget composed of nestable nodes that support icons, URL or JavaScript link targets, active/selected states, and per-node action buttons. | `src/classes/UI/Tree/` | `.context/modules/ui/tree/` | ui, ui-admin-urls |

## Module Relationships

- **admin** → ui, event-handler, application-sets, system-mails
- **ai** → event-handler, countries
- **api** → api-parameters, api-cache, api-openapi, api-clients, connectors, event-handler, countries-api, media
- **api-cache** → api-openapi, api, api-parameters
- **api-clients** → api, api-openapi, db-helper, ui
- **api-openapi** → api, api-cache, api-clients, api-parameters
- **api-parameters** → api, api-openapi, api-cache, countries-api, media
- **application-sets** → db-helper, admin
- **composer** → event-handler
- **connectors** → api
- **countries** → countries-api, db-helper, event-handler, ui, ai
- **countries-api** → countries, api, api-parameters
- **db-helper** → event-handler, ui, ui-datagrid, application-sets, api-clients, countries, media
- **event-handler** → ui, ui-form, db-helper, composer, admin, ai, api, countries
- **markdown-renderer** → ui
- **media** → api, api-parameters, db-helper
- **system-mails** → admin
- **ui** → event-handler, db-helper, ui-datagrid, ui-tree, ui-markup-editor, ui-page, ui-form, ui-admin-urls, ui-bootstrap, ui-client-resources, ui-properties-grid, ui-themes, admin, api-clients, countries, markdown-renderer
- **ui-admin-urls** → ui, ui-tree
- **ui-bootstrap** → ui
- **ui-client-resources** → ui
- **ui-datagrid** → ui, db-helper
- **ui-form** → ui, event-handler, ui-markup-editor
- **ui-markup-editor** → ui, ui-form, ui-themes
- **ui-page** → ui, ui-themes
- **ui-properties-grid** → ui
- **ui-themes** → ui, ui-markup-editor, ui-page
- **ui-tree** → ui, ui-admin-urls

```
###  Path: `/docs/agents/project-manifest/session-authentication.md`

```md
# Session & Authentication

How a request becomes an authenticated user, and where the SSO (CAS) specifics live.

## Class Map

| Class | Role |
|---|---|
| `Application_Session_Base` (`src/classes/Application/Session/Base.php`) | Authentication flow, return-URI handling, user loading. |
| `Application_Session_Native` / `Application\Session\NativeCASSession` | Native PHP session storage; the CAS variant mixes in the CAS trait. |
| `Application_Session_AuthTypes_*` (`.../Session/AuthTypes/`) | Auth-type traits and interfaces: `None`, `OAuth`, `CAS`. |

Applications extend one of the concrete session base classes (for example `NativeCASSession`) and supply the auth-type configuration (the CAS field names, for instance).

## Authentication Flow

`authenticate()` is final and runs once per request. If the session holds no user ID, `runAuthentication()` does the following:

1. If auth is disabled, use the system user.
2. Otherwise `captureReturnURI()` stores the requested URI, then the auth type's `sendAuthenticationCallbacks()` authenticates the user (for CAS: redirect to the SSO, or validate the returned ticket).
3. On success the user ID is stored and `redirectToReturnURI()` sends the user to the page they originally requested.

The return URI is only a path and query: `unpackTargetURL()` rebuilds the target on the fixed `APP_URL` host, so it cannot cause an open redirect.

## Return-URI Capture

`captureReturnURI()` skips storing (and keeps the existing value) when either protected predicate says so:

| Predicate | Skips when | Default |
|---|---|---|
| `isAuthenticationCallbackRequest()` | The request is the auth provider's callback. The CAS trait detects a `ticket` parameter in `REQUEST_URI`. | `false` |
| `isNavigationRequest()` | The request is a background request: `X-Requested-With: XMLHttpRequest`, or a `Sec-Fetch-Mode` other than `navigate`. | `true` |

Without these, the callback URL or a keep-alive ping would overwrite the page the user asked for.

The stored URI is the raw request value. Only the copy written to the session log has control characters stripped (`sanitizeURIForLog()`), to prevent log-line forging.

## CAS Specifics

- **Fixed service URL.** `getServiceURL()` returns the application root, derived from `APP_URL` (never from the request `Host` header). The SSO matches this URL exactly, so each environment's `{APP_URL}/` must be registered at the SSO **before** deployment; a mismatch fails closed. Applications may override `getServiceURL()`.
- **Ticket detection reads `REQUEST_URI`, not `$_GET`.** phpCAS's client constructor unsets `$_GET['ticket']`, so `$_GET` depends on call order.
- **`setNoClearTicketsFromUrl()` is required.** Otherwise phpCAS's ticket-clearing redirect lands on the root and loses the requested page.
- **Host.** `APP_CAS_HOST` / `APP_CAS_PORT` configure the server; keep it HTTPS-only. Errors during login are logged with their message.
- **Known debt:** the trait still calls `SetNoCasServerValidation()` (TLS certificate validation of the CAS server is off).

## Testing

- `tests/AppFrameworkTests/SessionTests/CASServiceURLTest.php` covers the capture seam, ticket detection and service URL, using the stubs in `AppFrameworkTestClasses\Stubs\Session\`.
- Applications can pin inherited behaviour with a reflection check that their session class declares no override (`getDeclaringClass()`).
- CAS test configuration is described in the README, section "CAS authentication mode".

```
###  Path: `/docs/agents/project-manifest/testing.md`

```md
# Testing

Comprehensive guide to the Application Framework's test infrastructure, conventions, and execution.

---

## Overview

| Aspect | Detail |
|---|---|
| **Framework** | PHPUnit >= 13.0 |
| **PHP version** | 8.4+ |
| **Config file** | `phpunit.xml` (project root) |
| **Bootstrap** | `tests/bootstrap.php` |
| **Test count** | ~155 unit test files + 2 integration test files |
| **Test suite** | Two named suites: `Framework Tests` (all tests under `tests/AppFrameworkTests/`) and `big-selection` (BigSelection tests under `tests/AppFrameworkTests/UI/BigSelection/`) |

---

## Directory Structure

```
tests/
├── bootstrap.php                    # PHPUnit bootstrap — boots the framework test application
├── AppFrameworkTests/               # All unit test files (one folder per module)
│   ├── Admin/
│   ├── Ajax/
│   ├── API/
│   ├── AppFactory/
│   ├── Application/
│   ├── AppSets/
│   ├── AppSettings/
│   ├── Collection/
│   ├── Composer/
│   ├── Connectors/
│   ├── Countries/
│   ├── DataGrids/
│   ├── DBHelper/
│   ├── DeploymentRegistry/
│   ├── Disposables/
│   ├── Driver/
│   ├── ErrorLog/
│   ├── EventHandling/
│   ├── Eventables/
│   ├── Forms/
│   ├── Functions/
│   ├── GlobalTests/
│   ├── Helpers/
│   ├── Installer/
│   ├── LDAP/
│   ├── Locales/
│   ├── MarkdownParser/
│   ├── Media/
│   ├── News/
│   ├── OAuth/
│   ├── Ratings/
│   ├── RequestLogTests/
│   ├── Revisionables/
│   ├── SessionTests/
│   ├── SourceFolders/
│   ├── SystemMail/
│   ├── Tags/
│   ├── TypeHinter/
│   ├── UI/
│   ├── User/
│   ├── Users/
│   └── Validatable/
├── AppFrameworkIntegrationTests/    # Integration tests
│   ├── LDAP/
│   └── Logging/
├── AppFrameworkTestClasses/         # Base test cases, traits, mocks, stubs
│   ├── API/                         # API test cases and stubs
│   ├── Collection/
│   ├── Stubs/                       # Stub implementations for testing
│   ├── Traits/                      # Shared test traits (paired with interfaces)
│   ├── ApplicationTestCase.php      # Primary base test case (extends PHPUnit TestCase)
│   ├── ApplicationTestCaseInterface.php
│   └── ...                          # Domain-specific base test cases
├── application/                     # Framework Test Application (working implementation)
│   └── assets/classes/              # Test application classes
├── assets/                          # Test fixtures
├── files/                           # Test-related files
├── phpstan/                         # PHPStan test-related config
└── sql/                             # Source SQL files for the test database
```

---

## Test File Naming Convention

All unit test files under `tests/AppFrameworkTests/` must follow this convention:

| Element | Requirement | Example |
|---|---|---|
| **File name** | Must match the class name exactly (`.php` extension) | `CoreTest.php` |
| **Class name** | Must end in `Test`, PascalCase | `CoreTest` |
| **Namespace** | Must match the directory path under `AppFrameworkTests\` | `AppFrameworkTests\Disposables` |
| **Declaration** | Must include `declare(strict_types=1);` | — |

### Correct structure

```php
<?php

declare(strict_types=1);

namespace AppFrameworkTests\Disposables;

use AppFrameworkTestClasses\ApplicationTestCase;

class CoreTest extends ApplicationTestCase
{
    // ...
}
```

PHPUnit discovers tests by scanning the `tests/AppFrameworkTests/` directory tree for `.php` files. If the **class name does not match the file name**, PHPUnit emits a "Class X cannot be found" warning and the test is silently skipped. Always verify that both match before committing a new test file.

> **Note on `AppFrameworkTests\Global`:** `Global` is a reserved word in PHP. Tests that previously lived under the `Global/` directory have been placed in `AppFrameworkTests\GlobalTests` instead to avoid parser errors.

---

## Running Tests

### Composer Scripts

All test execution goes through Composer scripts defined in `composer.json`:

| Command | Purpose | Example |
|---|---|---|
| `composer test-file -- <path>` | Run a single test file | `composer test-file -- tests/AppFrameworkTests/DBHelper/CollectionTest.php` |
| `composer test-filter -- <pattern>` | Run tests matching a name filter | `composer test-filter -- CollectionTest::testSomeMethod` |
| `composer test-suite -- <name>` | Run all tests in a named suite | `composer test-suite -- "Framework Tests"` |
| `composer test-group -- <group>` | Run tests in a PHPUnit group | `composer test-group -- SomeGroup` |
| `composer seed-tests` | Truncate and fully re-seed the test database (users, locales, countries) | `composer seed-tests` |

All scripts pass `--no-progress` to PHPUnit by default (except `composer test`).

### Choosing the Right Scope

1. **Changed a single class?** → `composer test-file` with its test file.
2. **Changed a module?** → `composer test-filter -- ModuleName` to match by class name.
3. **Unsure which tests cover a change?** → `composer test-filter -- ClassName`.
4. **Full suite** → `composer test` (runs all tests).

---

## Base Test Cases

All tests extend `ApplicationTestCase`, which extends PHPUnit's `TestCase`. Specialized base classes provide domain-specific setup:

| Base Class | Namespace | Purpose |
|---|---|---|
| `ApplicationTestCase` | `AppFrameworkTestClasses` | Primary base — boots the application, provides common helpers, transaction management |
| `AjaxTestCase` | `AppFrameworkTestClasses` | AJAX method testing |
| `APITestCase` | `AppFrameworkTestClasses\API` | API method testing |
| `APIClientTestCase` | `AppFrameworkTestClasses\API` | API client testing |
| `CountriesTestCase` | `AppFrameworkTestClasses` | Country collection tests |
| `DBHelperTestCase` | `AppFrameworkTestClasses` | Database helper tests |
| `FormTestCase` | `AppFrameworkTestClasses` | Form building/validation tests |
| `LDAPTestCase` | `AppFrameworkTestClasses` | LDAP connectivity tests |
| `MediaTestCase` | `AppFrameworkTestClasses` | Media library tests |
| `NewsTestCase` | `AppFrameworkTestClasses` | News central tests |
| `RequestLogTestCase` | `AppFrameworkTestClasses` | Request logging tests |
| `RevisionableTestCase` | `AppFrameworkTestClasses` | Revisionable record tests |
| `TaggingTestCase` | `AppFrameworkTestClasses` | Tagging system tests |
| `UserTestCase` | `AppFrameworkTestClasses` | User management tests |

---

## Shared Test Traits

Reusable test behavior is implemented via trait + interface pairs in `tests/AppFrameworkTestClasses/Traits/`. A test class implements the interface and uses the trait:

| Trait | Interface | Purpose |
|---|---|---|
| `ConnectorTestTrait` | `ConnectorTestInterface` | Connector testing |
| `DBHelperTestTrait` | `DBHelperTestInterface` | DBHelper testing |
| `DataGridTestTrait` | — | DataGrid testing |
| `ImageMediaTestTrait` | `ImageMediaTestInterface` | Image media testing |
| `MythologyTestTrait` | `MythologyTestInterface` | Test application mythology testing |
| `OperationResultTestTrait` | `OperationResultTestInterface` | Operation result testing |
| `RevisionableTestTrait` | — | Revisionable record testing |

API-specific traits in `tests/AppFrameworkTestClasses/API/`:

| Trait | Interface | Purpose |
|---|---|---|
| `APIClientTestTrait` | `APIClientTestInterface` | API client testing |
| `APIMethodTestTrait` | `APIMethodTestInterface` | API method testing |

---

## Bootstrap Process

The test bootstrap (`tests/bootstrap.php`):

1. Defines `APP_ROOT` pointing to `tests/application/` (the framework test application).
2. Defines `TESTS_ROOT`, `APP_INSTALL_FOLDER`, `APP_VENDOR_PATH` constants.
3. Sets `APP_FRAMEWORK_TESTS = true` to signal the framework's own test suite.
4. Requires the framework bootstrap (`src/classes/Application/Bootstrap/Bootstrap.php`).
5. Initializes `Application_Bootstrap` and boots the `TestSuiteBootstrap` class.

This means the full application stack is available in tests (database, services, configuration).

### Transaction Shutdown Handler

During `_boot()`, `TestSuiteBootstrap` calls `registerTransactionCleanupHandler()`, which registers a PHP shutdown function that invokes `DBHelper::rollbackConditional()`. This handler fires whenever the PHP process exits — including after a crash, fatal error, or `Ctrl-C` during a test run.

**Why this matters:** If a test process dies mid-transaction (e.g., due to an out-of-memory error or an unhandled signal), InnoDB keeps the row locks held by that transaction until it times out. Subsequent test runs that try to acquire the same locks stall for the full `innodb_lock_wait_timeout` duration (default: 50 seconds). The shutdown handler ensures those locks are released immediately by rolling back any open transaction when the process terminates.

`DBHelper::rollbackConditional()` is guarded by `isTransactionStarted()` — it is a no-op when no transaction is active, so there is no risk of interfering with a test run that completed normally.

### SQL-Mode Parity With Dev/Live

`TestSuiteBootstrap::configureDatabase()` applies `APP_DEVEL_SQL_MODE` to the `tests` connection immediately after `DBHelper::selectDB('tests')`, when `Application::isDevelEnvironment()` is true — the same statement `Application\Bootstrap\Screen`'s `initDatabase()` issues for the devel environment. Without this, the PHPUnit `tests` connection ran with a narrower default SQL mode that omitted `ONLY_FULL_GROUP_BY`, silently diverging from every dev/live environment. `TestSuiteSQLModeTest` asserts `@@SESSION.sql_mode` for the `tests` connection contains `ONLY_FULL_GROUP_BY`, guarding against a regression of this gap.

**What a `1055 ... isn't in GROUP BY` test failure means:** a query selects a column MySQL cannot resolve to a single value per group — not wrapped in an aggregate function and not present in the `GROUP BY` clause. Fix it by adding the column to `GROUP BY`, wrapping it in an aggregate, or — for an `Application_FilterCriteria_DatabaseExtended` subclass — registering it via `registerCustomSelect()`, which automatically contributes a `GROUP BY` entry for every enabled custom column.

There is no per-connection reconnect between individual tests (see `DBHelper::selectDB()`), so this one `SET SESSION` statement persists for the whole PHPUnit process once applied during bootstrap.

### `APIClientTestCase`'s Ambient Transaction and Committed Fixtures

`APIClientTestCase::setUp()` calls `DBHelper::startConditional()`, so every test built on it runs inside an already-open transaction by default — `tearDown()`'s `DBHelper::rollbackConditional()` then discards all fixture writes automatically. This is convenient, but it means a test cannot observe "no transaction open" behavior (e.g. a record method that starts and commits its own transaction only when none is already open) without first **explicitly committing** the ambient transaction.

When a test does this deliberately (see `KeyAuthorizationTest::test_updateLastUsedStandaloneCommitsOwnTransaction()` for a worked example):

1. Create fixtures as usual — they land inside the still-open ambient transaction.
2. Call `DBHelper::commitTransaction()` to close it, persisting the fixtures.
3. Exercise the "no transaction open" behavior under test.
4. In a `finally` block: `DBHelper::startTransaction()`, delete the now-committed fixtures via their collection's `deleteRecord()`, then `DBHelper::commitTransaction()` again.

Step 4 is not optional — `tearDown()`'s rollback only reverts an *open* transaction; a fixture committed in step 2 will otherwise leak into every subsequent test run against the same database.

### Verifying a Generated Index After Editing It

Three committed, git-tracked index files are regenerated in place rather than deleted on
cache clear, because their cache locations implement `RegeneratingCacheLocationInterface`
(see "Cache Locations for Generated Artefacts" in `constraints.md`):

- `tests/application/storage/api/method-index.json`, rebuilt via `APIMethodIndex::build()`
  (`APICacheLocation`).
- `tests/application/storage/admin/sitemap.php`, rebuilt via `AdminScreenIndexer::index()`
  (`AdminScreenIndexCacheLocation`).
- `tests/application/storage/events/offline-events-index.php`, rebuilt via
  `EventIndexer::reindex()` (`EventIndexCacheLocation`).

`composer dump-autoload`'s `clearCaches` step regenerates all three in place — a manual
edit to any of them (e.g. adding a new test fixture's entry by hand) is still overwritten
by the regenerated content on the next `dump-autoload`, just no longer left absent. After
editing one of these files (or after running `composer dump-autoload` for any other
reason), run a test that exercises the matching build method — `MethodIndexEntryTest` for
the API index, `IndexerTests` for the admin screen index, `OfflineEventTest` for the
offline-events index — and re-inspect the file to confirm your fixture's entry survived
the regeneration before relying on it.

---

## Framework Test Application

The framework includes a working test application in `tests/application/` that provides concrete implementations of framework abstractions. This application is used by the test suite to exercise framework features against real database tables and screens.

---

## Local Test Environment Setup

The test suite requires local configuration files that are **not committed** to the repository. Before running tests for the first time, copy the distribution templates and configure them for the local environment:

1. Copy `tests/application/config/test-db-config.dist.php` → `tests/application/config/test-db-config.php`
2. Copy `tests/application/config/test-ui-config.dist.php` → `tests/application/config/test-ui-config.php`
3. Copy `tests/application/config/test-cas-config.dist.php` → `tests/application/config/test-cas-config.php`

Edit `test-db-config.php` and set the correct database host, name, user, and password. The database name defaults to `app_framework_testsuite`; import `docs/sql/pristine.sql` to initialise it.

Edit `test-ui-config.php` and adjust `TESTS_BASE_URL` to the URL at which `tests/application` is reachable on the local webserver.

`test-cas-config.php` is only required when `TESTS_SESSION_TYPE` is set to `CAS` in `test-ui-config.php`. For most local runs the default `NoAuth` session type is sufficient and the CAS config can be left as-is.

### Seeding the Test Database

After importing `docs/sql/pristine.sql`, run `composer seed-tests` to populate the test database before running the test suite:

```
composer seed-tests
```

The command runs two process-isolated steps in sequence:

1. **`php tools/seed-truncate.php`** — empties all base tables via `TestSuiteBootstrap::truncateAllTables()`, then exits. The process terminates, destroying all in-memory ORM caches.
2. **`php tools/seed-insert.php`** — boots in a fresh process (no ORM cache state), then calls `TestSuiteBootstrap::seedSystemUsers()`, `TestSuiteBootstrap::seedLocales()`, and `TestSuiteBootstrap::seedCountries()` in that order.

Because the insertion step starts in a new process, there are no stale ORM caches to invalidate.

The command is **idempotent**: running `composer seed-tests` twice in succession produces the same result with no errors. It is safe to run on an already-seeded database at any time.

**If system users are missing when the test suite boots**, `TestSuiteBootstrap::configureUsers()` throws a `BootException` (error code `175001`) with a message listing the missing user IDs and directing the developer to run `composer seed-tests`. You will see an error similar to:

```
BootException: System users [2, 5] are missing from the test database. Run: composer seed-tests
```

Re-run `composer seed-tests` to resolve it.

### Seeding Locales

`TestSuiteBootstrap::seedLocales()` inserts the two standard test locales (`de_DE`, `en_UK`) into both the `locales_application` and `locales_content` tables.

```php
TestSuiteBootstrap::seedLocales();
```

The method is **idempotent**: it uses `DBHelper::recordExists()` to check for each locale in both `locales_application` and `locales_content` before inserting, so it can be called on a non-empty database without throwing a duplicate-key exception.

All operations are wrapped in a transaction; any failure triggers a `DBHelper::rollbackConditional()` and re-throws the original exception.

### Seeding Countries

`TestSuiteBootstrap::seedCountries()` populates the test database with a standard set of countries. Call it after `seedSystemUsers()` and `seedLocales()` when building a fully seeded test environment.

```php
TestSuiteBootstrap::seedCountries();
```

The method creates the ZZ invariant country (via `Application_Countries::createInvariantCountry()`, which is internally idempotent), then inserts each country defined in the `SEED_COUNTRIES` constant. Each insert is guarded by an `isoExists()` check, making the method safe to call even without a preceding `truncateAllTables()`.

The eight countries seeded are:

| ISO | Country |
|---|---|
| `de` | Germany |
| `ca` | Canada |
| `fr` | France |
| `it` | Italy |
| `es` | Spain |
| `gb` | United Kingdom |
| `us` | United States |
| `mx` | Mexico |

> **Note on `gb` vs `uk`:** `gb` is the correct ISO 3166-1 alpha-2 code for the United Kingdom. `CountryCollection::filterCode()` normalizes legacy `uk` lookups to `gb` automatically.

All operations are wrapped in a transaction; any failure triggers a `DBHelper::rollbackConditional()` and re-throws the original exception.

### Resetting the Test Database

`TestSuiteBootstrap::truncateAllTables()` empties all base tables in the test database. Use it when you need to wipe and re-seed an already-populated database, for example when automating a fresh-seed flow programmatically.

```php
TestSuiteBootstrap::truncateAllTables();
```

**How it works:**

1. Disables FK checks via `SET FOREIGN_KEY_CHECKS=0`.
2. Fetches all base tables with `SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'` — this intentionally excludes views and temporary tables.
3. Calls `DBHelper::truncate()` for each table.
4. Re-enables FK checks in a `finally` block, guaranteeing restoration even if truncation fails mid-loop.

The method does **not** use a database transaction. MySQL `TRUNCATE` is a DDL statement that auto-commits and cannot be rolled back, so wrapping it in `DBHelper::startTransaction()` would have no effect.

> **Note:** `TRUNCATE` removes rows but leaves the table schema intact — `DBHelper::getTablesList()` remains accurate after truncation and does not return stale data.

---

## Stubs

Located in `tests/AppFrameworkTestClasses/Stubs/`:

| Stub | Purpose |
|---|---|
| `ClientFormStub` | Client form stub |
| `HiddenVariablesStub` | Hidden variables stub |
| `IDTableCollectionStub` | ID table collection stub |
| `LegacyUIRenderableStub` | Legacy UI renderable stub |
| `PropertizableStub` | Propertizable stub |
| `StringableStub` | Stringable stub |
| `ValidatableStub` | Validatable stub |

Additional stubs exist in subdirectories: `Stubs/Admin/`, `Stubs/DBHelper/`, `Stubs/Revisionables/`, `Stubs/Session/`, `Stubs/SystemMails/`, `Stubs/UI/`.

`Stubs/SystemMails/` holds the system mail test doubles: `TestSystemMailer` (a named `SystemMailer` subclass taking a transport and optional recipient list, so tests never touch the `AppFactory::createSystemMailer()` instance), `CapturingMailTransport`, `FailingMailTransport`, `HTMLFailureSystemMail` and `NoLocaleScope` (clears and restores the localization state around a callback, for code that must run before localization is initialized). Sending tests use a directly instantiated `TestSystemMailer`, never the shared factory instance. They are named classes, not anonymous ones, because `Application_Traits_Loggable` caches state per instance.

---

## API Test Stub Placement

API method stubs that invoke `processReturn()` must be placed in the test application's source directory:

```
tests/application/assets/classes/TestDriver/API/
```

**Do not** place such stubs in `tests/AppFrameworkTestClasses/` — they will not be discovered by the method index.

### Why this matters

`APIMethodParameter` validates that the method name passed to `processReturn()` exists in the framework's API method index. This index is built by scanning the test application's source folders (`tests/application/assets/classes/`). Classes in `AppFrameworkTestClasses/` are invisible to this discovery process and will trigger a "method not found" validation error.

Simple stubs that do not invoke `processReturn()` (e.g., those only used via `createStub()` / `createMock()`) can still reside in `AppFrameworkTestClasses/`.

---

## Live-HTTP Tests

Some tests make real HTTP requests to `APP_URL` (the running test application). These tests are
marked with the `#[Group('live-http')]` PHP attribute (PHPUnit 13) and are **excluded from the
default `composer test` run** via the `<groups><exclude>` block in `phpunit.xml`.

> **PHPUnit 13 note:** The legacy `@group` docblock annotation is silently ignored by PHPUnit 13.
> Always use the `#[Group(...)]` PHP 8 attribute with a `use PHPUnit\Framework\Attributes\Group;`
> import. Using the annotation form has no effect and will not exclude the test from the default run.

To run live-HTTP tests, a web server must be available at `APP_URL` (configured in
`tests/application/config/test-ui-config.php` via the `TESTS_BASE_URL` constant). Run them
explicitly with:

```
composer test-group -- live-http
```

**Rule:** run `composer test-group -- live-http` after every `pear/http_request2` update, before
committing the lock file. `Connectors\Request\Adapter\CurlAdapter` can be retired once
`RequestMethodsLiveHTTPTest` passes with the stock adapter (temporarily point
`ADAPTER_CLASSES[ADAPTER_CURL]` at `HTTP_Request2_Adapter_Curl`). The default-suite
`AppFrameworkTests\Connectors\CurlAdapterUpstreamContractTest` (not live-HTTP; no network) is a
structural guard that fails if the upstream hooks `CurlAdapter` relies on are renamed or removed.

Tests in this group:

| Test Class | Methods |
|---|---|
| `AppFrameworkTests\Ajax\AjaxRequestTest` | All (class-level `#[Group('live-http')]`) |
| `AppFrameworkTests\Connectors\RequestTest` | `test_adapterSockets`, `test_adapterCURL` |
| `AppFrameworkTests\Connectors\RequestMethodsLiveHTTPTest` | All — proves the curl adapter's body-delivery fix (`Connectors\Request\Adapter\CurlAdapter`) over real HTTP: `test_bodyIsDeliveredIntact()` is a data-provider matrix over `{curl, socket} × {POST, PUT, PATCH, DELETE}` sent to `request-tests/endpoint-echo.php`, asserting the echoed method, `Content-Type`, `Content-Length` and body are correct and `Transfer-Encoding` is never `chunked` — proving the original `PATCH` hang and the `PUT` dual `chunked`/`Content-Length` defect are both fixed, for both adapters. `test_binaryBodyIsDeliveredIntact()` runs the same matrix with a body of all bytes `0x00`-`0xFF` plus multi-byte UTF-8 text sent as `application/octet-stream`, compared via the echo endpoint's lossless `bodyBase64` field (the `body` field stays empty for non-UTF-8 bodies, which the test also asserts). `test_patchWithNoContentSucceeds()` proves a bodyless `204` response still completes. `test_headRequestSucceeds()` proves a `HEAD` request succeeds with `200` and an empty body on both adapters, checked through the endpoint's `X-Echo-Method` and `X-Echo-Content-Length` headers. `test_unexpectedResponseCodeFails()` proves a response code excluded by `setExpectedResponseCodes()` fails with code 339002 and carries the real response. `test_transportFailureIsWrappedAsConnectorException()` proves a request to a closed local port surfaces as code 339009, never a raw PEAR exception. `test_redirect303SwitchesToGet()` is a matrix over `{curl, socket} × {POST, PUT}` against `request-tests/endpoint-redirect.php`: the follow-up is a bodyless GET, except curl PUT, which fails as a transport error (documented in `CurlAdapter`). `test_emptyPostBodyIsDelivered()` proves an empty-body POST announces `Content-Length: 0` without chunked encoding on both adapters. |
| `AppFrameworkTests\API\UnexpectedThrowableLiveHTTPTest` | All — proves a pre-collector throwable dispatched via the real `process()` path (not `processReturn()`) never escapes as an HTML page or HTTP 200. |
| `AppFrameworkTests\API\ErrorPayloadRedactionLiveHTTPTest` | All — proves the `ErrorResponse` redaction shape over real HTTP dispatch matches the in-process `ErrorResponseTest` coverage. Cannot itself exercise the production ("not devel") redaction branch, since this test suite's own environment is permanently "dev" — see `ErrorResponseTest::withDevelEnvironment()` for that branch. |
| `AppFrameworkTests\API\RemovedParamLiveHTTPTest` | All — proves a request still sending a declared removed parameter is rejected with the stable `ERROR_REMOVED_PARAMETER_USED` (183009) error over the real `process()` path, never HTTP 200 or an HTML page. |
| `AppFrameworkTests\API\JSONBodyParamsLiveHTTPTest` | All — proves JSON-body parameter resolution (`JSONBodyValueSource`) works over real HTTP dispatch: body values resolve correctly, and a key absent from the body falls back to the query string. `test_unparseableBodyIsRejectedOverHTTP` proves the `process()`-path unparseable-body gap closed by the request-body ceiling work (HTTP 400, code 182801, dev-mode echo). `test_oversizedBodyIsRejectedOverHTTP` proves the request-body ceiling (`RequestBodyReader`) is enforced over `process()` dispatch (HTTP 413, code 182802) and that `maxRequestBodySize` reports the effective (server-aware) ceiling — **self-diagnosing**: if the webserver's `post_max_size` is below `AppConfig::getAPIMaxRequestBodySize()` and `display_errors` is on, PHP emits its own request-startup warning (`'POST Content-Length of'`) before the application boots; the test detects that exact signature and calls `markTestSkipped()` with a message naming `post_max_size`, `display_errors`, and this section, rather than failing on an under-provisioned environment. Remedy: raise the webserver's `post_max_size` to at least `AppConfig::getAPIMaxRequestBodySize()` bytes (or disable `display_errors`) to exercise the assertion instead of skipping it. |
| `AppFrameworkTests\Media\Delivery\MediaDeliveryHeadersLiveHTTPTest` | All — proves `Application\Media\Delivery\MediaResponseHeaders` is applied over real HTTP dispatch to `tests/application/media.php`: an SVG document is served inline with `nosniff` and the sandboxing CSP, a PNG document gets `nosniff` only. Creates and removes its own committed media record and file, since it must be visible to the separate PHP process serving `media.php`. Skips with a stated reason unless `TESTS_SESSION_TYPE === 'NoAuth'`. |

Do not remove the `#[Group('live-http')]` attribute or the `phpunit.xml` exclusion — without it,
the CI pipeline and local runs without a web server will fail with network errors.

---

## Reusable test patterns

- **Overridable protected factory pattern:** to let a test inject a collaborator a production class builds internally (e.g. `RequestBodyReader`), give the production class a `protected` factory method (`BaseAPIMethod::createRequestBodyReader()`), then in a `TestDriver` fixture subclass override it to return an injected test double when one has been set via a `setXxx()` method, falling back to `parent::createXxx()` otherwise (second example: `BaseRequest::createTLSSettings()`, overridden by `TestDriver\Connectors\RecordingRequest`); **constructor-time variant:** when the factory is called from within the production constructor (as `createTLSSettings()` is, from `BaseRequest::__construct()`), a `setXxx()` would run too late, so take the collaborator as an optional trailing constructor parameter and store it in a private property *before* `parent::__construct()`, with the factory override returning the injected one when present; add a thin `exposeXxx()` public accessor when a test needs to inspect the real (non-overridden) default's state. See `TestDriver\API\RequestBodyCeilingTestMethod` (`createRequestBodyReader()` / `setTestReader()` / `exposeCreateRequestBodyReader()`), used by `RequestBodyCeilingTest`.
- **Suppressed-warning assertion pattern (`error_reporting() & $errno`):** to assert that a call site never surfaces a PHP warning — even one normally raised by a native function (e.g. `ini_parse_quantity()` on malformed input) — install a `set_error_handler()` that checks `(error_reporting() & $errno) === 0` before recording the error; a true result means the warning was suppressed exactly as the `@` operator would mirror it (suppression sets `error_reporting()` to 0 for the call's duration but still invokes a custom handler), distinguishing a genuinely suppressed warning from one that would otherwise have surfaced. See `RequestBodyReaderTest::test_unreadableStreamThrowsReadFailed()` and its resolver-test uses.
- **`// region: AC-NN` grouping convention:** group test methods under a `// region: AC-NN — <short description>` comment naming the acceptance criterion (or criteria) they verify, one region per AC or tightly related AC cluster, so a reviewer can map test methods back to the WP's acceptance criteria without cross-referencing the ledger. See `RequestBodyCeilingTest.php` (`// region: AC-04`, `AC-05`, `AC-06`) and `JSONBodyParamResolutionTest.php` (`// region: AC-01`, `AC-02`, `AC-05`).
- **Overridable-seam test pattern (recording/throwing double):** to test a call site that must distinguish a successful transport call from specific transport-level exceptions without a real network call, give the production class a single `protected` seam around the external call (e.g. `Connectors\Request\BaseRequest::executeHTTPRequest()`, defaulting to `return $request->send();`), then in a `TestDriver` fixture subclass override that seam to record what it was given and either return a canned result or throw a configured exception. See `TestDriver\Connectors\RecordingRequest` (`executeHTTPRequest()` / `setCannedResponse()` / `setExceptionToThrow()` / `getRecordedRequest()`), used by `RequestSendingTest`.
- **Counting collection rows:** count rows with `countRecords()`, never `count(...->getAll())`. `getAll()` memoises its result on the collection instance, and collections obtained from `AppFactory` (e.g. `AppFactory::createMessageLog()`) are shared instances, so the memo survives the per-test transaction rollback and `cleanUpTables()` and yields stale counts. `countRecords()` queries the database on every call, so absolute expected values (including `0`) can be asserted. See `AppSettingsEditFormTest::test_process_rejectedValueStoresNothing`.
- **Namespace-migration guard:** when a module's legacy `Connectors_*`-style classes move into a namespace, add a test that pins the migration so the class map, the tree and the Rector config cannot drift apart: every map target exists, every map source is gone, no two sources share a target, and all module files carry a `namespace` declaration. Copy it per migration. See `AppFrameworkTests\Connectors\NamespaceMigrationTest`.
- **Upstream-contract guard:** when a workaround depends on internals of a vendor class (e.g. a protected hook or property), add a reflection test in the default suite that asserts those internals still exist with the expected visibility and signature, so a vendor update fails a unit test instead of silently disabling the workaround. Share one hint constant across the assertion messages that names the workaround and the README section describing it. See `AppFrameworkTests\Connectors\CurlAdapterUpstreamContractTest` (`HINT`).

---

## Superglobal Teardown

### Automatic $_REQUEST restore

`ApplicationTestCase` now automatically backs up `$_REQUEST` in `setUp()` and restores it in
`tearDown()`. This prevents inter-test pollution when test files write to `$_REQUEST` without
explicit cleanup.

**No per-class tearDown required for `$_REQUEST`.** Test classes that modify `$_REQUEST` no
longer need to manually unset those keys — the base class restore handles it globally.

### Other superglobals

`ApplicationTestCase` does **not** automatically restore `$_GET`, `$_POST`, or `$_SESSION`.
Test classes that write to these superglobals must still unset those keys in their own
`tearDown()` before calling `parent::tearDown()`.

### Why this matters

`BaseRecordSelectionTieIn::getRecord()` (and similar request-state-reading classes) caches
the first result it finds. If a previous test left a key in `$_REQUEST`, the next test in the
same file will read a stale cached value, causing assertions that depend on "nothing selected"
to fail — only when the tests are run as a file, not in isolation. This is a classic
inter-test pollution signature that is difficult to diagnose.

The automatic `$_REQUEST` backup/restore in `ApplicationTestCase` eliminates this category of
bug for the most common superglobal.

### Convention (for $_GET, $_POST, $_SESSION)

```php
protected function tearDown() : void
{
    // Unset every $_GET, $_POST, or $_SESSION key written by this test class.
    // (No need to unset $_REQUEST keys — ApplicationTestCase handles those automatically.)
    unset(
        $_GET['some_key'],
        $_POST['some_other_key']
    );

    parent::tearDown();
}
```

---

## API Key Method Tests

Any test that exercises an API method implementing `APIKeyMethodInterface` through
`processReturn()` must explicitly grant the method to the test API key before calling
`processReturn()`. The authorization gate in `BaseAPIMethod::authorize()` enforces
a method-access whitelist and derives right authority from the key's method grants
via `APIKeyRights::satisfies()` — not from pseudo-user rights.

### Required setup pattern

Use `createTestAPIKeyForMethod()` as the recommended single-call factory:

```php
$key = $this->createTestAPIKeyForMethod(TestAPIKeyMethod::METHOD_NAME);

$result = $this->processReturn(TestAPIKeyMethod::class, array(...));
```

Alternatively, the explicit two-step pattern is still valid when you need to
configure the key further before granting the method:

```php
$key = $this->createTestAPIKey();
$key->getMethods()->addMethod(TestAPIKeyMethod::METHOD_NAME); // required — grant method access

$result = $this->processReturn(TestAPIKeyMethod::class, array(...));
```

Omitting the method grant causes a silent 403 that is easy to misread as a test
logic error.

### Convention — negative isolation test

For methods that declare their own `getRequiredRight()`, pair the positive-grant test
above with a negative test that grants the key access to a *different* method and
asserts the call under test is still rejected. This proves method-scoped authorization
isolation — that a key's access to one method does not implicitly authorize another —
rather than only exercising the happy path.

> **Deprecated:** `createTestAPIKeyWithRights()` still exists for backward
> compatibility but no longer calls `setRights()` on the pseudo user. Prefer
> `createTestAPIKeyForMethod()` in all new tests.

---

## PHPUnit Mock Conventions

PHPUnit 13 emits a **Notice** — "No expectations were configured for the mock object for X"
— when `createMock()` is used without any `expects()` call. Use `createStub()` instead when
the test only needs a double that returns values (no call-count verification):

```php
// Correct — test only needs the object to return a value; no expectation needed
$method = $this->createStub(APIMethodInterface::class);

// Avoid — triggers a PHPUnit Notice when no expects() are added
$method = $this->createMock(APIMethodInterface::class);
```

When writing helper methods that return a test double, annotate the return type with
`&\PHPUnit\Framework\MockObject\Stub` (not `MockObject`) to match `createStub()`'s
actual return type:

```php
/** @return APIMethodInterface&\PHPUnit\Framework\MockObject\Stub */
private function createMethodStub() : APIMethodInterface
{
    return $this->createStub(APIMethodInterface::class);
}
```

Use `createMock()` only when the test explicitly verifies interaction (e.g., `expects(once())`).


```
###  Path: `/docs/agents/readme.md`

```md
# AGENT GUIDES

## Purpose

Canonical coding paradigms and patterns used across this project. Agents and contributors
should follow these rules when implementing interfaces, traits, and classes.

## Documents Index

- [Array Handling in the Framework](array-handling.md)
- [Coding Guidelines](coding-guidelines.md)
- [Coding Patterns](coding-patterns.md)
- [Exception Usage](exception-usage.md)
- [File Handling](file-handling.md)
- [Framework Folder Structure](folder-structure.md)
- [JSON Handling](json-handling.md)
- [UI Localization](ui-localization.md)
- [WHATSNEW XML Changelog Maintenance](whatsnew-editing.md)

## Individual Module Documentation

- [Application\Composer](/src/classes/Application/Composer/README.md) - Build-time module documentation generators (ModulesOverview, KeywordGlossary, BuildMessages)
- [DBHelper](/src/classes/DBHelper/README.md) - The database abstraction layer
- [Connectors](/src/classes/Connectors/README.md) - External service connection layer
- [UI](/src/classes/UI/README.md) - The user interface layer

```
###  Path: `/docs/agents/references/module-context-reference.md`

```md
# Module Context File Reference

Reference guide for creating and maintaining `module-context.yaml` files in the Application Framework project.

---

## Purpose

`module-context.yaml` files define what context documents the CTX generator produces for a given module. They serve two roles:

1. **CTX Generation** — The `documents` section tells the CTX generator which source files to extract, how to filter them, and where to write the output Markdown files in `.context/`.
2. **Module Metadata** — The `moduleMetaData` section provides machine-readable identity and relationship data for the module, used by tooling (e.g., a module index generator).

---

## File Location

Each `module-context.yaml` is placed **at the root of its module directory**, co-located with the source code it describes:

```
src/classes/DBHelper/module-context.yaml
src/classes/Connectors/module-context.yaml
src/classes/UI/module-context.yaml
src/classes/UI/DataGrid/module-context.yaml        # submodule
src/classes/UI/Bootstrap/module-context.yaml       # submodule
```

### Discovery

The root `context.yaml` auto-discovers all module-context files via a glob import:

```yaml
import:
  - path: "src/classes/**/module-context.yaml"
```

This means new modules are picked up automatically — no registration step is needed.

### Submodules

A module's subdirectory can have its own `module-context.yaml` when the submodule is large enough to warrant separate context documents. The parent-child relationship is implicit from the directory tree. Examples:

- `UI/` → parent module (`ui`)
  - `UI/DataGrid/` → submodule (`ui-datagrid`)
  - `UI/Bootstrap/` → submodule (`ui-bootstrap`)
  - `UI/Form/` → submodule (`ui-form`)
  - `UI/Tree/` → submodule (`ui-tree`)

---

## File Structure

A `module-context.yaml` has two top-level sections:

```yaml
# 1. Module metadata (custom, ignored by CTX schema)
moduleMetaData:
  id: "db-helper"
  label: "DBHelper"
  description: "Provides database abstraction for manual SQL operations and an ORM-like record collection system."
  relatedModules:
    - event-handler
    - ui

# 2. Document definitions (CTX schema)
documents:
  - description: '...'
    outputPath: '...'
    sources:
      - ...
```

---

## Section 1: `moduleMetaData`

Custom metadata block. The CTX generator ignores unknown top-level keys, so this is safe to include without affecting generation.

### Fields

| Field | Required | Type | Description |
|---|---|---|---|
| `id` | Yes | string | Machine-friendly lowercase slug. Must be unique across all modules. Used as an identifier in `relatedModules` references and should match the output folder name in `.context/modules/{id}/`. |
| `label` | Yes | string | Human-readable module name for display purposes. |
| `description` | Yes | string | One-sentence summary of the module's purpose and responsibility. Should answer "what does this module do?" |
| `relatedModules` | No | string[] | List of other module `id` values that this module has a significant relationship with. Captures cross-module dependencies that cannot be inferred from the directory tree. |
| `keywords` | No | string[] | Keyword entries for the module glossary generator. Each entry is a string in the form `Term (context description)`. Values containing `: ` must be quoted. See **Keyword Value Syntax Constraints** below. |
| `exportDocs` | No | string[] | Relative paths (from the `module-context.yaml` location) to `.md` files to include in the JSON export's `additionalDocs` array. Non-`.md` entries and paths resolving outside the project root are silently skipped with a progress warning. See **`exportDocs` Field** below. |

### Conventions

- **`id` format**: Lowercase, hyphen-separated. Examples: `db-helper`, `event-handler`, `ui-datagrid`, `ui-admin-urls`.
- **`description` length**: One sentence, ~10-25 words. Focus on the module's responsibility, not its implementation.
- **`relatedModules`**: Only list modules with direct, significant relationships (data dependencies, shared domain concepts). Do not list every module that happens to import a class.

### Example

```yaml
moduleMetaData:
  id: "ui-datagrid"
  label: "UI DataGrid"
  description: "Renders tabular data with built-in column sorting, pagination, per-user column configuration, and bulk actions."
  keywords:
    - DataGrid (tabular list component with column sorting, pagination, and bulk actions)
  relatedModules:
    - ui
    - db-helper
```

### Keyword Value Syntax Constraints

> **Warning:** Keyword values containing a colon followed by a space (`: `) **must be quoted**. Symfony YAML 
> parses an unquoted `word: text` as a mapping key, not a string scalar.

#### Why this matters

The `keywords` list items are YAML scalar strings. If a list item contains `: ` (colon + space), Symfony YAML
interprets everything before the colon as a mapping key and the rest as a nested mapping value. The
`ModulesOverviewGenerator::buildModuleInfo()` method receives an associative `array` instead of a `string`,
causing an `Array to string conversion` error during `composer build`.

#### Examples

```yaml
# CORRECT — plain string, no colon+space issue
keywords:
  - DataGrid (tabular list component with sorting and pagination)

# CORRECT — quoted string, colon+space is safe inside quotes
keywords:
  - "CacheableAPIMethodTrait: provides transparent read-through caching for API methods"

# BROKEN — Symfony YAML parses this as { "CacheableAPIMethodTrait" => "provides caching" }
keywords:
  - CacheableAPIMethodTrait: provides caching
```

**Rule:** If a keyword value must contain `: `, wrap the entire value in double quotes.

### `exportDocs` Field

The `exportDocs` list declares additional Markdown files that the JSON export generator should include alongside the module's metadata. These become the `additionalDocs` array entries for the module in `modules.json`.

```yaml
moduleMetaData:
  id: "short-messages"
  label: "Short Messages"
  description: "Sends and tracks outbound SMS messages via the Twilio connector."
  exportDocs:
    - Docs/twilio-connector.md
    - Docs/rate-limits.md
```

**Rules:**
- Paths are relative to the `module-context.yaml` file's directory.
- Only `.md` files are accepted; other file types are skipped with a warning.
- Paths that resolve outside the project root are rejected (containment guard).
- The `additionalDocs` key is always present in the JSON output (empty array when `exportDocs` is absent).

**Project-level docs:** Cross-cutting documentation that has no natural module owner can be declared in the root `context.yaml` under `projectMetaData.exportDocs` instead. These appear in the top-level `projectDocs` key of the JSON output. See `src/classes/Application/Composer/README.md` for the full configuration reference.

---

## Section 2: `documents`

Defines the context documents generated by the CTX generator. Each entry produces one Markdown file in `.context/`.

### Standard Document Types

Most modules should produce these document types (where applicable):

| Document | Output Path Pattern | Purpose |
|---|---|---|
| **Overview** | `modules/{id}/overview.md` | Module README and supplementary documentation. Human-written prose explaining purpose, concepts, and usage. |
| **Core Architecture** | `modules/{id}/architecture-core.md` | Public API signatures extracted from core module classes (collections, records, services, events, utilities). |
| **UI Architecture** | `modules/{id}/architecture-ui.md` | Public API signatures from the Admin UI layer (`Admin/` folder). |
| **API Methods** | `modules/{id}/architecture-api-methods.md` | Public API signatures from API method classes (`API/` folder). |
| **File Structure** | `modules/{id}/file-structure.md` | Directory tree of the module's files. Useful for large modules. |

Additional documents can be added when a module has distinct subdomains worth separating (e.g., `architecture-filters.md`, `architecture-events.md` for the DBHelper module).

### Document Entry Fields

```yaml
- description: 'DBHelper - Core Architecture'
  outputPath: 'modules/db-helper/architecture-core.md'
  overwrite: true                    # optional, default: true
  sources:
    - type: file
      description: "Interfaces and abstract classes"
      sourcePaths:
        - ./BaseCollection
        - ./BaseRecord
        - ./Interfaces
      excludePatterns:               # optional
        - 'Admin/'
      filePattern: "*.php"
      contains:                      # optional: only include files containing these strings
        - "interface"
        - "abstract class"
      modifiers:
        - name: php-content-filter
          options:
            method_visibility: [ "public" ]
            exclude_methods: [ "__construct" ]
            property_visibility: [ "public" ]
            constant_visibility: [ "public" ]
            keep_method_bodies: false
            keep_doc_comments: true
```

### Source Types

#### `file` — Extract content from files

The primary source type. Reads PHP or Markdown files and optionally applies filters.

**Key properties:**
- `sourcePaths`: Directories or files to scan, relative to the `module-context.yaml` location.
- `filePattern`: Glob for filename matching (e.g., `"*.php"`, `"README.md"`).
- `contains`: Optional string filter — only include files that contain at least one of these strings.
- `excludePatterns`: Optional directory/file patterns to skip.
- `modifiers`: Post-processing filters applied to the extracted content.

#### `tree` — Generate a directory tree

Produces an ASCII directory tree visualization.

```yaml
- type: tree
  description: 'PHP Files Structure'
  sourcePaths:
    - ./
  filePattern: '*'
  renderFormat: ascii
  showCharCount: true
  maxDepth: 5
```

### The `php-content-filter` Modifier

This is the most important modifier. It extracts public API signatures from PHP files while stripping implementation details.

**Standard configuration** (use this for architecture documents):

```yaml
modifiers:
  - name: php-content-filter
    options:
      method_visibility: [ "public" ]
      exclude_methods: [ "__construct" ]
      property_visibility: [ "public" ]
      constant_visibility: [ "public" ]
      keep_method_bodies: false
      keep_doc_comments: true
```

**What this produces:**
- Public method signatures (name, parameters, return type) — no method bodies.
- Public properties and constants.
- PHPDoc comments for context.
- Class/interface/trait declarations with extends/implements.

**What it strips:**
- Private and protected members.
- Method implementations.
- Constructor signatures (excluded by convention).

---

## Output Path Conventions

All output paths are relative to the `.context/` directory.

### For top-level modules

```
modules/{module-id}/overview.md
modules/{module-id}/architecture-core.md
modules/{module-id}/architecture-ui.md
modules/{module-id}/architecture-api-methods.md
```

### For submodules

Submodules nest under their parent's output folder:

```
modules/{parent-id}/{submodule-slug}/overview.md
modules/{parent-id}/{submodule-slug}/architecture-core.md
```

**Examples:**

| Module (id) | Parent | Output Folder |
|---|---|---|
| `ui` | — | `modules/ui/` |
| `ui-datagrid` | ui | `modules/ui/datagrid/` |
| `ui-bootstrap` | ui | `modules/ui/bootstrap/` |
| `ui-form` | ui | `modules/ui/form/` |
| `ui-tree` | ui | `modules/ui/tree/` |

Note: The output folder slug does not have to match the `id` exactly. Use judgement for readability.

---

## Complete Example

A typical module with overview, core architecture, and UI architecture:

```yaml
## ------------------------------------------------------------
## DBHELPER MODULE
## ------------------------------------------------------------

moduleMetaData:
  id: "db-helper"
  label: "DBHelper"
  description: "Provides database abstraction for manual SQL operations and an ORM-like record collection system with filtering, events, and CRUD operations."
  keywords:
    - Collection (ORM-like container of typed database records with CRUD, filtering, and events)
    - Record (typed wrapper for a single database row with field accessors and lifecycle events)
  relatedModules:
    - event-handler
    - ui

documents:

- description: 'DBHelper - Overview'
  outputPath: 'modules/db-helper/overview.md'
  sources:
    - type: file
      description: "Documentation"
      sourcePaths:
        - README.md
      filePattern: "README.md"

- description: 'DBHelper - Core Architecture'
  outputPath: 'modules/db-helper/architecture-core.md'
  sources:
    - type: file
      description: "Public Interfaces and APIs"
      sourcePaths:
        - ./BaseCollection
        - ./BaseRecord
        - ./Interfaces
        - ./Traits
      filePattern: "*.php"
      modifiers:
        - name: php-content-filter
          options:
            method_visibility: [ "public" ]
            exclude_methods: [ "__construct" ]
            property_visibility: [ "public" ]
            constant_visibility: [ "public" ]
            keep_method_bodies: false
            keep_doc_comments: true

- description: 'DBHelper - Admin UI Architecture'
  outputPath: 'modules/db-helper/architecture-ui.md'
  sources:
    - type: file
      description: "Public Interfaces and APIs"
      sourcePaths:
        - ./Admin
      filePattern: "*.php"
      modifiers:
        - name: php-content-filter
          options:
            method_visibility: [ "public" ]
            exclude_methods: [ "__construct" ]
            property_visibility: [ "public" ]
            constant_visibility: [ "public" ]
            keep_method_bodies: false
            keep_doc_comments: true
```

---

## Existing Modules Registry

Current modules with `module-context.yaml` files in the Framework:

| Module | Location |
|---|---|
| Connectors | `src/classes/Connectors/` |
| DBHelper | `src/classes/DBHelper/` |
| Event Handler | `src/classes/Application/EventHandler/` |
| Application Sets | `src/classes/Application/AppSets/` |

---

## When to Create a New `module-context.yaml`

Create one when a code area:

1. **Has its own domain** — it represents a distinct functional concern (e.g., "variable management", "tenant administration").
2. **Has enough public API surface** — at least several classes with public methods worth documenting.
3. **Has or should have a README** — if it warrants a README, it warrants a context file.
4. **Is large enough to benefit from separate context** — a handful of simple helper classes probably don't need their own context.

### Checklist for a New Module

- [ ] Create `module-context.yaml` in the module's root directory.
- [ ] Add `moduleMetaData` with `id`, `label`, `description`, and `relatedModules`.
- [ ] Add at least an Overview document sourcing from `README.md`.
- [ ] Add architecture documents for the public API surface using `php-content-filter`.
- [ ] If the module has an Admin UI layer, add a separate UI architecture document.
- [ ] If the module has API methods, add a separate API methods document.
- [ ] Ensure the `id` is unique and follows the lowercase-hyphenated convention.
- [ ] Run `composer build-docs` and verify the output in `.context/`.

---

## Maintenance Guidelines

### When to Update

- **New public classes or interfaces added** — verify the `sourcePaths` in architecture documents include the new directories.
- **Module restructured** — update `sourcePaths` and `excludePatterns` to match.
- **New submodule created** — create a new `module-context.yaml` in the submodule directory.
- **Cross-module dependency added/removed** — update `relatedModules`.

### What NOT to Include

- **Private/internal implementation** — the `php-content-filter` handles this, but also avoid pointing `sourcePaths` at purely internal helper directories that have no public API.
- **Test files** — tests have their own structure and are not part of module context.
- **Generated or vendored code** — only source files authored within the module.

### Validation

After any changes, run `composer build-docs` and verify:

1. The output files are created in `.context/modules/{id}/`.
2. The architecture documents contain only public signatures (no method bodies).
3. The overview document includes the README content.
4. No errors are reported by the CTX generator.

```
###  Path: `/docs/agents/ui-localization.md`

```md
# UI Localization

## Best Practices for Localizing User Interface Strings

- **Translation Function**: Wrap user-facing strings with `t()` from the `AppLocalize` package.
- **Placeholder Syntax**: Use placeholders for dynamic content with numbered placeholders, e.g. `%1$s`.
- **Placeholder Behavior**: Placeholders in translation functions work exactly like `sprintf`.
- **Splitting Sentences**: Systematically split sentences into multiple calls to `t()` for maximum reusability of texts.

Example:

```php
function getWelcomeMessage($username) {
    return t('Welcome, %1$s!', $username);
}
```

## Providing Context for Translators

For more complex texts with many placeholders or when the placeholder content is
difficult to infer from the context, context for translators can be added by using 
the `tex()` function. 

Example:

```php
function getOrderSummary($orderNumber, $itemCount, $totalPrice) 
{
    return tex(
        'Your order %1$s contains %2$s items totaling %3$s.',
        'Order summary message with 1) order number, 2) item count, and 3) total price.',
        $orderNumber,
        $itemCount,
        $totalPrice
    );
}
```

```
###  Path: `/docs/agents/whatsnew-editing.md`

```md
# Agent Guide: XML Changelog Maintenance

## Overview

The Application Framework project maintains a version changelog in XML format. These files document changes for end users across multiple languages. This guide explains the structure, constraints, and best practices for maintaining these changelog files.

## File Organization

### The Primary Changelog

The changelog is application-specific, and has a fixed location where it is
expected to be saved by the WhatsNew handling system:

- **File location:** `/WHATSNEW.xml`

### Changelog History Folder

To keep the size of the main `WHATSNEW.xml` file in check, previous versions
are archived in the changelog history folder, where a file is created for each
minor version within a folder for the main version.

Here is an example:

```
docs/changelog-history/
└── v19/              # Major version 19 (split by minor versions)
    ├── v19.0.xml
    ├── v19.1.xml
    ├── v19.2.xml
    ├── v19.3.xml
    ├── v19.4.xml
    ├── v19.5.xml
    ├── v19.6.xml
    └── v19.7.xml
```

### Organizational Rules

1. **Subfolders for each major version:** Each major version gets its own subfolder in the changelog history folder.
2. **Splitting by minor version**: Each minor version gets its own XML file within the major version folder.

## XML Structure

### Root Element

```xml
<?xml version="1.0" encoding="UTF-8"?>
<whatsnew>
    <version id="19.7.9">
        <!-- content -->
    </version>
</whatsnew>
```

### Version Entry Structure

Each version entry follows this structure:

```xml
<version id="MAJOR.MINOR.PATCH">
    <de>
        <!-- German language entries -->
    </de>
    <en>
        <!-- English language entries -->
    </en>
</version>
```

### Item Structure

Within each language block:

```xml
<de>
    <item category="Category Name">
        Description text that can span multiple lines
        and include formatting.
    </item>
    <item category="Another Category">
        Another change description.
    </item>
</de>
```

## Formatting Rules

### 1. XML Declaration

Always start with:
```xml
<?xml version="1.0" encoding="UTF-8"?>
```

### 2. Version Ordering

**Critical**: Versions must be ordered from newest to oldest (descending):

```xml
<whatsnew>
    <version id="19.7.9">...</version>  <!-- Newest first -->
    <version id="19.7.8">...</version>
    <version id="19.7.5">...</version>
    <version id="19.7.4">...</version>  <!-- Oldest last -->
</whatsnew>
```

### 3. Text Content

- Text content can span multiple lines
- Whitespace and indentation are preserved for readability
- Line breaks within text are natural and expected

### 4. Special Characters

XML special characters must be escaped:

| Character | Escaped Form | Example Context |
|-----------|--------------|-----------------|
| `<` | `&lt;` | `Menü Mail &gt; Erweitert` |
| `>` | `&gt;` | `Menü Mail &gt; Erweitert` |
| `&` | `&amp;` | `[Link](url?key=value&amp;other=123)` |
| `"` | `&quot;` | Used in attributes |

### 5. Markdown Links

Markdown-style links are supported within text:

```xml
<item category="API">
    Moe information in the [Online Guide](https://mistralys.eu/guide?paramA=A&amp;paramB=B).
</item>
```

**Important**: The `&` in URLs must be escaped as `&amp;`.

### 6. Code References

Use backticks for code/API references:

```xml
<item category="APIs">
    The `GetProducts`-API now contains all connected countries.
</item>
```

**Note**: Categories should be consistent within a language but may differ between German and English translations.

## Language Blocks

### Required Language Blocks

- `<de>`: German (primary language)
- `<en>`: English (required for all user-facing changes)

### Rules

1. **All user-facing changes must have both German and English entries**
2. **Content should match semantically between languages** (not necessarily word-for-word)
3. **Number of items should match** between `<de>` and `<en>` unless there's a good reason
4. **End-user facing changes only**, as developer-centric changes are handled separately

## Adding New Changelog Entries

### Step 1: Determine the Target File

New entries always go into the main `WHATSNEW.xml` file. 

> NOTE: The changelog version archiving is a separate process.

### Step 2: Create the Version Entry

```xml
<version id="19.7.10">
    <de>
        <item category="Appropriate Category">
            Deutsche Beschreibung der Änderung.
        </item>
    </de>
    <en>
        <item category="Appropriate Category">
            English description of the change.
        </item>
    </en>
</version>
```

### Step 3: Position the Entry

Insert the new version entry **at the top** of the file (after the root opening tag), maintaining descending version order.

**Before:**
```xml
<?xml version="1.0" encoding="UTF-8"?>
<whatsnew>
    <version id="19.7.9">
        ...
    </version>
```

**After:**
```xml
<?xml version="1.0" encoding="UTF-8"?>
<whatsnew>
    <version id="19.7.10">
        <de>
            <item category="System">
                Neue Funktion hinzugefügt.
            </item>
        </de>
        <en>
            <item category="System">
                Added new feature.
            </item>
        </en>
    </version>
    <version id="19.7.9">
        ...
    </version>
```

### Step 4: Multiple Changes in One Version

If a version has multiple changes, add multiple `<item>` elements within each language block:

```xml
<version id="19.7.10">
    <de>
        <item category="Mailings">
            Erste Änderung in Mailings.
        </item>
        <item category="API">
            Zweite Änderung in der API.
        </item>
        <item category="System">
            Dritte Änderung im System.
        </item>
    </de>
    <en>
        <item category="Mailings">
            First change in mailings.
        </item>
        <item category="API">
            Second change in the API.
        </item>
        <item category="System">
            Third change in the system.
        </item>
    </en>
</version>
```

## Complete Examples

### Example 1: Simple Bug Fix

```xml
<version id="19.7.10">
    <de>
        <item category="Mailings">
            Ein Fehler wurde behoben, der dazu führen konnte, dass
            Mailings nicht korrekt generiert wurden.
        </item>
    </de>
    <en>
        <item category="Mailings">
            A bug has been fixed that could cause mailings to not be
            generated correctly.
        </item>
    </en>
</version>
```

### Example 2: New Feature with API Reference

```xml
<version id="19.8.0">
    <de>
        <item category="API">
            Eine neue API wurde hinzugefügt: `CreateNotification`.
            Diese ermöglicht es, Push-Benachrichtigungen zu erstellen.
        </item>
        <item category="Benachrichtigungen">
            Push-Benachrichtigungen können jetzt über die Benutzeroberfläche
            verwaltet werden.
        </item>
    </de>
    <en>
        <item category="API">
            A new API has been added: `CreateNotification`.
            This allows creating push notifications.
        </item>
        <item category="Notifications">
            Push notifications can now be managed through the user interface.
        </item>
    </en>
</version>
```

### Example 3: With Links and Special Characters

```xml
<version id="19.8.2">
    <de>
        <item category="Dokumentation">
            Die API-Dokumentation wurde aktualisiert und ist jetzt
            unter [API Docs](https://maileditor.example.com/api?section=docs&amp;version=19.8)
            verfügbar.
        </item>
        <item category="Mailings">
            Das Menü wurde umstrukturiert: Mail &gt; Erweitert &gt; Einstellungen.
        </item>
    </de>
    <en>
        <item category="Documentation">
            The API documentation has been updated and is now available
            at [API Docs](https://maileditor.example.com/api?section=docs&amp;version=19.8).
        </item>
        <item category="Mailings">
            The menu has been restructured: Mail &gt; Advanced &gt; Settings.
        </item>
    </en>
</version>
```

## Validation Checklist

Before finalizing changelog entries, verify:

- [ ] XML declaration is present and correct
- [ ] Root element matches the file's existing convention
- [ ] Version ID is in `MAJOR.MINOR.PATCH` format
- [ ] New entry is positioned at the top (newest first)
- [ ] Both `<de>` and `<en>` blocks are present (for user-facing changes)
- [ ] Number of items matches between German and English
- [ ] Categories are consistent and follow established patterns
- [ ] Special characters (`<`, `>`, `&`) are properly escaped
- [ ] URLs in links use `&amp;` instead of `&`
- [ ] Code/API names are wrapped in backticks
- [ ] Text content is clear and concise
- [ ] File is properly indented (4 spaces per level)
- [ ] File ends with a closing `</whatsnew>` tag

## Tips and Best Practices

### 1. Writing Effective Changelog Entries

**Good:**
```xml
<item category="Mailings">
    Ein Fehler wurde behoben, der dazu führen konnte, dass Mailings
    mit bestimmten Inhalten nicht geöffnet werden konnten.
</item>
```

**Avoid (too vague):**
```xml
<item category="Mailings">
    Bug Fix.
</item>
```

### 2. Grouping Related Changes

Group related changes under the same version, but use separate items:

```xml
<version id="19.8.3">
    <de>
        <item category="Tenants">
            Neue Tenants wurden hinzugefügt: Brand A und Brand B.
        </item>
        <item category="Tenants">
            Die Tenant-Übersicht zeigt jetzt die Anzahl der Mailings
            pro Tenant an.
        </item>
    </de>
```

### 3. Version Number Gaps

It's normal to have gaps in patch versions (e.g., 19.7.5 followed by 19.7.8). 
This reflects internal development versioning, which is handled in a separate
developer-centric changelog.

### 4. Consistent Terminology

Maintain consistent terminology across versions:
- Use established category names
- Follow existing patterns for similar changes
- Review recent entries for style guidance

## Common Pitfalls

### ❌ Incorrect: Missing Translation

```xml
<version id="19.8.5">
    <de>
        <item category="API">
            Neue API hinzugefügt.
        </item>
    </de>
    <!-- Missing <en> block -->
</version>
```

### ❌ Incorrect: Unescaped Special Characters

```xml
<item category="Mailings">
    Menu: Mail > Advanced > Settings  <!-- Should be &gt; -->
    Link: https://example.com?key=value&other=123  <!-- Should be &amp; -->
</item>
```

### ❌ Incorrect: Wrong Version Order

```xml
<whatsnew>
    <version id="19.7.5">...</version>
    <version id="19.7.9">...</version>  <!-- Should be first -->
</whatsnew>
```

### ✅ Correct: Complete and Proper Entry

```xml
<version id="19.8.5">
    <de>
        <item category="API">
            Eine neue API wurde hinzugefügt: `GetStatistics`.
            Siehe [Dokumentation](https://example.com/api?method=GetStatistics&amp;v=19.8).
        </item>
    </de>
    <en>
        <item category="API">
            A new API has been added: `GetStatistics`.
            See [Documentation](https://example.com/api?method=GetStatistics&amp;v=19.8).
        </item>
    </en>
</version>
```

## Creating a New Major Version

When starting a new major version (e.g., v20):

1. **Create a subdirectory to archive the previous version**: `v19/`
2. **Create the minor version files**: `v19/v19.9.xml` (for each minor version in the WHATSNEW.xml)

### Creating a New Minor Version File

When creating a new minor version file (e.g., `v19.8.xml`):

1. **Create the file in the appropriate subdirectory** (e.g., `v19/`)
2. **Follow the naming convention**: `v{MAJOR}.{MINOR}.xml`

```xml
<?xml version="1.0" encoding="UTF-8"?>
<whatsnew>
    <version id="19.8.0">
        <!-- First entry for this minor version -->
    </version>
</whatsnew>
```

## Integration with WHATSNEW.xml

The main `WHATSNEW.xml` file in the project root typically contains the most recent changes and may be periodically archived into the `docs/changelog-history/` structure. When archiving:

1. Copy relevant entries to the appropriate history file
2. Maintain version ordering (newest first)
3. Ensure all formatting and escaping is preserved
4. Update both XML and markdown versions if applicable

---

## Quick Reference

**Version Format**: `MAJOR.MINOR.PATCH` (e.g., `19.7.9`)

**File Location**:
- v13-v18: `docs/changelog-history/v{MAJOR}.xml`
- v19+: `docs/changelog-history/v{MAJOR}/v{MAJOR}.{MINOR}.xml`

**Required Blocks**: `<de>` and `<en>` for user-facing changes

**Entry Position**: Always at the top (newest first)

**Escape These**:
- `<` → `&lt;`
- `>` → `&gt;`
- `&` → `&amp;`

**Root Element**: Use `<whatsnew>`.

---

This guide should be updated as conventions evolve. When in doubt, examine recent entries in the appropriate version file for guidance.

```