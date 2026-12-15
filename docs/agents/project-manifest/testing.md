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

