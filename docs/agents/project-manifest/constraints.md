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

### List-Method Search

**List-method search goes through the brick, never by hand.** A list method that
offers a `search` parameter uses `SearchAPIInterface`/`SearchAPITrait` (criteria
search) or `LookupSearchAPIInterface`/`LookupSearchAPITrait` (quick lookup), and
declares at most one of them. Hand-rolled `search` parameters copy the syntax
text and length limit and let documentation drift from behavior. See the API
module README for details.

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

### Counted Pagination

Use `PaginatedAPITrait::applyCountedPagination($response, $criteria)` as the one step
for count, keys and paginate: it counts the criteria, writes `limit`, `offset` and
`totalCount` to the response, applies the limit and offset to the criteria, and returns
the total count. Call it **after** every filter and search has been applied to the
criteria, because the count is taken at that moment and a later filter would not be
reflected in `totalCount`. `applyPagination()` and `addPaginationResponseKeys()` stay
public for special flows that cannot use the combined step (for example a total count
computed from a different source).

### API Parameter Descriptions — `setDescription()` vs. `appendDescription()`

- **`BaseAPIParameter::setDescription()` always formats its text with `sprintf`.** A literal `%` must always be written `%%`, whether or not any arguments are passed. Text that is not a valid format string (a stray `%`, too few arguments) throws an `APIParameterException` with the code `APIParameterException::ERROR_INVALID_DESCRIPTION_FORMAT` (183111) at registration, naming the parameter; the raw text and the PHP error are in the developer details. It fails loudly instead of silently dropping the method from the method index. The formatting semantics themselves are unchanged.
- **Appending literal text goes through `appendDescription()`.** `BaseAPIParameter::appendDescription()` adds a single space and the text to the current description (or sets it when empty) without any `sprintf` pass, so the text may contain `%` freely. Never work around `setDescription()` with `setDescription('%1$s', $text)`.

### Sort Option Names Must Be Strings

`SortableAPITrait::registerSortParams()` throws the sort configuration exception (`SortableAPIInterface::ERROR_INVALID_SORT_CONFIGURATION`) when an option name is not a string. PHP turns numeric-string array keys (`'1'`) into integers, so such a name would silently stop being a string; use non-numeric option names.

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

