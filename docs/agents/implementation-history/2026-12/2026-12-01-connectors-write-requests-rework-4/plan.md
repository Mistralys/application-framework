# Plan

## Plan Audit Cycles
- Audits: 1 (Sonnet 5.5 ×1) — Plan Auditor v1.15.0
- Architectural Reviews: 1 (Sonnet 5.5 ×1) — Plan Architect Reviewer v2.7.0

## Prior Project Context

- **Lineage:** `2026-11-23-connectors-write-requests` → `-rework-1` → `-rework-2` → `2026-11-27-connectors-write-requests-rework-3`, all COMPLETE. This plan addresses the deferred items of the rework-3 synthesis (`docs/agents/plans/2026-11-27-connectors-write-requests-rework-3/synthesis.md`). 7.9.0 is still untagged, so every change lands in the 7.9.0 WIP changelog entry.
- **Strategic vision (mid-term):** improve test coverage, stricter typing, PHPStan strictness. Every step here is coverage, an encapsulation fix, or removal of a warning that becomes an error in PHP 9.
- **Standing rulings:** "shit in, shit out" — validate only where a wrong value silently does the wrong thing; framework gaps are closed at the source; message-log audit entries are untranslated English and log values only for boolean, integer and float settings (rework-3).
- **Insights used:** `51cc26d9-18b3-41c1-934f-0b27c18f6b66` (app-setting audit logging: log quirks, date-only message-log sort, untested screen wiring) is the inventory of what this plan closes; `b4dd7505-a1d8-4e55-a36a-68ad011db479` (enable logging before creating the request; named test doubles) shapes the Connectors tests; `97f39643-897a-4851-aa66-fee01fe4e813` still carries the reconciliation rework-3 listed.

## Knowledge Base Reconciliation

| Insight ID | Title | What the plan overtakes | Executed by |
|------------|-------|-------------------------|-------------|
| 97f39643-897a-4851-aa66-fee01fe4e813 | Connectors TLS kill switch: wire only in BaseRequest::createTLSSettings(); it does not cover clients bypassing BaseRequest | Carried over from rework-3, not yet run: the closing sentence "Deferred: no audit log when the setting is toggled" no longer holds, because changes through `AppSettingsDevelMode` are audited by `AppSettingWriter`. The wiring and bypass limits stay accurate. | Ledger Knowledge Curator v1.4.2 (Targeted Reconciliation) |
| 51cc26d9-18b3-41c1-934f-0b27c18f6b66 | App-setting audit logging: AppSettingWriter covers only the devel screen; log semantics and untested screen wiring | Step 4 changes the quirks: an unchanged value is logged as "rewritten, value unchanged" and deleting a missing key logs nothing. Step 5 gives the message log a stable order (`log_id` tie-breaker), so "same-second entries have no stable order; tests must not assert on ordering" no longer holds. Step 7 moves the form gate and write into the tested `AppSettingsEditForm`, so "the screen's validation gate and write/delete wiring have no automated test" no longer holds; only the redirect and rendering remain untested. The "other callers unaudited by design" and "untranslated English" claims stay accurate. | Ledger Knowledge Curator v1.4.2 (Targeted Reconciliation) |

## Summary

Remedial rework closing the deferred items of the Connectors write-requests rework-3 synthesis that fit one framework-only plan. It removes the `TESTS_CAS_FIELD_*` double definition in the PHPStan bootstrap (a warning today, an error in PHP 9); makes the connector factory cache immune to class-name spelling variants and covers its remaining cache behaviours with tests; adds the missing negative assertion for the disabled-verification warning; tightens `AppSettingWriter` (integer range, pinned float forms, honest messages for unchanged writes, no log for deleting a missing key, a bulk delete); gives the message log a stable order by lifting the Media module's primary-key tie-breaker into the DBHelper filter-criteria base as an opt-in; makes `AppSettingDef` properties private; and moves the devel screen's form construction, validation gate and write into a testable `AppSettingsEditForm`, which closes the medium-priority "screen has no automated test" gap as far as it can be closed without an admin-screen harness. The Editor's `MailsCheckURLs` migration (another repository), the release itself, the browser check of the screen, and auditing other `AppSettingsFilterCriteria` write callers stay outside (see Human Actions and Deferred Items).

## Architectural Context

- **PHPStan bootstrap** — `phpstan.neon` loads `tests/phpstan/constants.php`, `tests/phpstan/cli-utilities-stubs.php`, then `tests/bootstrap.php`. The bootstrap includes the gitignored local `tests/application/config/test-cas-config.php` (via `TestDriver\Environments\LocalEnvironment`), which defines the same four `TESTS_CAS_FIELD_*` constants the stub file already defined.
- **Connector factory** — `src/classes/Connectors/Connectors.php` `createConnector()` resolves short IDs and uses a given class name verbatim, keying the static cache on `VariableHasher::create($class, $constructorArguments)`.
- **App settings** — `src/classes/Application/AppSettings/AppSettingWriter.php` (validate, write, delete with audit), `Admin/AppSettingValueRule.php` (cross-field form rule), `Admin/Screens/AppSettingsDevelMode.php` (the only UI write path; its redirects exit the process, so it cannot be driven by a test), `AppSettingDef.php` (definition with public properties).
- **Filter criteria ordering** — `Application_FilterCriteria_Database::buildOrderby()` orders by one field. `DBHelper_BaseFilterCriteria` knows the collection's primary name and table selector. `MediaFilterCriteria::buildOrderby()` already appends the primary key as a tie-breaker. `Application_Messagelogs` sorts by `date` (second resolution) DESC.
- **Docs** — `changelog.md` (v7.9.0 WIP), `src/classes/Connectors/README.md`, `src/classes/Application/Media/README.md`, `src/classes/DBHelper/Docs/dbhelper-record-collections.md`.

## Approach / Architecture

1. **CAS stub constants yield to the real ones.** The four stubs move out of `tests/phpstan/constants.php` into a new `tests/phpstan/cas-constants.php` that `phpstan.neon` loads *after* `tests/bootstrap.php`, each wrapped in `if(!defined(…)) { define(…, ''); }`. With the local file present, the real values win and nothing is redefined; without it, the stubs fill the gap as before.
2. **Canonical factory key.** When `class_exists($typeOrClass)`, the class is canonicalized through `ReflectionClass::getName()` (strips a leading backslash, restores declared case) before hashing.
3. **Writer refinements** stay inside `AppSettingWriter`: integer range check, documented float acceptance, "rewritten, value unchanged" wording, `delete(): bool` that does nothing and logs nothing for a missing key, and `deleteMany(array): int`.
4. **Opt-in primary-key tie-breaker** in `DBHelper_BaseFilterCriteria`: a protected `isPrimaryKeyTieBreakerEnabled(): bool` (default `false`) and a `buildOrderby()` override that appends `{table selector}.{primary}` in the order direction unless the order is already the primary key. `MediaFilterCriteria` drops its own override and opts in; `Application_Messagelogs_FilterCriteria` opts in.
5. **Testable edit form.** New `Application\AppSettings\Admin\AppSettingsEditForm` builds the `key`/`value` elements on any formable (with `AppSettingValueRule`), and `process()` performs the gate (`isFormValid()`) and the write, returning a new `AppSettingsEditResult` (key, overwritten) or `null`. The screen keeps only presentation (condensed layout, page vars, submit button, element IDs for the registry JS), the transaction and the redirect.
6. **Encapsulated definition.** `AppSettingDef` properties become private.

## Rationale

- **CAS stubs after the bootstrap, guarded:** the stub's job is to exist only when the real constant does not. Loading it last with `defined()` guards is the only order in which it can know that. Changing the `.dist` file would not fix existing local copies, which are gitignored and user-owned.
- **Reflection for canonical names:** PHP class lookup is case-insensitive and tolerates a leading backslash, so any string-based normalization would re-implement what the engine already knows. `ReflectionClass::getName()` returns the declared name and is only reached for names that `class_exists()` accepted.
- **Integer range, not float exponent:** `DriverSettings::getInt()` casts with `(int)`, which saturates silently at `PHP_INT_MAX` — exactly the silent wrong behaviour the validation exists for. `(float)"1e3"` reads correctly as `1000.0`, so rejecting exponent forms would be validation for its own sake; the decision is pinned in a test and the docblock.
- **Unchanged writes still logged:** re-saving a value is an operator action on the audit path, so it stays in the log; only the wording stops claiming a change. A delete of a missing key changes nothing, so it produces neither a deletion nor an entry; returning `bool` lets the screen report how many settings were really removed.
- **Tie-breaker lifted, opt-in:** the message log needs exactly what Media already does. A second copy would be the duplication the Justified Structure rule forbids; enabling it for every DBHelper collection would change the SQL of every list and grouped query in the framework and its applications. Opt-in gives two current consumers (Media, message log) and a named growth path (any date-sorted collection, e.g. changelogs) without that blast radius.
- **Extraction instead of a screen harness:** an admin mode's actions end in `Application::redirect()`, which exits the process in CLI, and no test drives `_handleActions()` today. Building that harness is a separate infrastructure project. Moving the gate and the write into `AppSettingsEditForm` puts every decision the QA finding named (validation gate, write wiring, added/overwritten) under test with existing tools (`createTestFormable()`, `makeSubmitted()`); the screen is left with glue a reviewer can read in one screen.
- **`AppSettingsEditResult` kept as its own class (re-examined after design review):** the screen needs two facts, the key and whether it was overwritten. A nullable `bool` would encode "not submitted" as a third state. The two-step alternative (`isSubmittedAndValid()` plus `process(): bool` mirroring `AppSettingWriter::write(): bool`) removes the class but moves reading and trimming the key back into the screen, which no test can drive; the trimmed key is behaviour this plan tests (`test_process_validValueStoresTrimmedAndReportsAdded`). One small final class is the cheaper price for keeping that decision under test, and it gives a later API or CLI write path a typed return to consume.
- **`AppSettingDef` private (re-examined after design review):** the coding constraints say "No `readonly` properties. Prefer conventional private/protected properties with getter methods" (`constraints.md` L13), so `public readonly`, which would have kept external reads compatible, is excluded by project rule rather than by the PHP floor (`^8.4` permits it). Every workspace consumer already uses the getters, and 7.9.0 is already a Breaking-L release, so the breaking note is the intended path.

## Considered Alternatives

| Decision | Chosen Shape | Alternatives Considered | Trade-Off Summary |
|----------|--------------|-------------------------|-------------------|
| CAS double define | Guarded stubs in a new bootstrap file loaded after `tests/bootstrap.php` | (a) Guard the definitions in `test-cas-config.dist.php`; (b) `require_once` the local file from the stub file | (a) leaves every existing local copy broken; (b) makes PHPStan fail where the local file is absent, which the stubs exist to avoid. |
| Factory canonical name | `ReflectionClass::getName()` for existing classes | `ltrim('\\')` + `strtolower()` on the key | Lower-casing would still return correct instances but loses the declared name for anything that reads the key; reflection gives the engine's own answer. |
| Float exponent | Accept, pin by test | Reject `e` notation | Exponent floats are read correctly; rejecting them adds validation without a silent-failure case to prevent. |
| Missing-key delete | No-op, no log, `delete()` returns `false` | Keep logging "deleted" | An audit entry for a change that did not happen misleads the reader of the log. |
| Same-second order | Opt-in tie-breaker in `DBHelper_BaseFilterCriteria`, Media and message log opt in | (a) Copy Media's override into the message log; (b) tie-breaker on by default for all DBHelper criteria; (c) microsecond `date` column | (a) duplicates logic; (b) alters every collection query; (c) is a schema migration for an ordering problem the primary key already solves. |
| Screen test gap | Extract `AppSettingsEditForm` + `AppSettingsEditResult`, test through a test formable | (a) Build an admin-screen test harness that intercepts redirects; (b) leave to manual browser check only | (a) is infrastructure for every screen and does not fit this plan; (b) leaves the gate unprotected by the suite. |
| Edit-form return shape | `process(): ?AppSettingsEditResult` | (a) `process(): ?bool`; (b) `isSubmittedAndValid()` plus `process(): bool` returning the writer's `$exists` | (a) encodes "not submitted" as a third state; (b) drops a class but puts the key lookup and trim back into the untestable screen. |
| `AppSettingDef` state | Private properties, getters only | (a) Keep public, add `@internal`; (b) `public readonly` properties | (a) docblock-only protection does not stop writes; (b) would keep reads compatible but `constraints.md` L13 prohibits `readonly` properties. |

## Pattern Alignment

- Follows the **guarded constant definition** of `tests/bootstrap.php` (L21–L23).
- Follows the **named test double** convention (`tests/application/assets/classes/TestDriver/Connectors/`) and the **logging-before-request** test pattern (insight `b4dd7505`, `RequestSendingTest::test_tls_logReportsBothSources`).
- Follows the **primary-key tie-breaker** of `src/classes/Application/Media/Collection/MediaFilterCriteria.php`, now hosted in `src/classes/DBHelper/BaseFilterCriteria.php`.
- Follows the **extract-screen-logic-to-a-testable-class** pattern of `src/classes/Application/AppSettings/Admin/AppSettingValueRule.php`, and the **form-path test** pattern of `tests/AppFrameworkTests/Forms/ValidationTest.php` (`createTestFormable()`, `makeSubmitted()`).
- Follows **private properties with getters** (`docs/agents/project-manifest/constraints.md` L13).
- Departure: none.

## Structural Improvements

| Structure | Observation | Decision | Reason |
|-----------|-------------|----------|--------|
| `tests/phpstan/constants.php` CAS stubs | Run before the file they stand in for; `const` cannot yield | Promoted to step 1 | Root cause of the synthesis item. |
| `src/classes/Connectors/Connectors.php` `createConnector()` | Cache identity depends on class-name spelling | Promoted to step 2 | Synthesis item. |
| `src/classes/Connectors/Connectors.php` `$connectors` | No read access for tests | Rejected (as a production accessor) | A test-only subclass (`InspectableConnectors`, step 2) reads the protected static; a public accessor would be API without a production consumer. |
| `src/classes/Connectors/README.md` "Connector Factory" example | Shows constructor arguments as an indexed array; the method is variadic | Promoted to step 8 | Defect in the section this plan edits anyway. |
| `src/classes/Application/AppSettings/AppSettingWriter.php` | Overflowing integers accepted; misleading "changed"/"deleted" entries; no bulk delete | Promoted to step 4 | Synthesis items. |
| `src/classes/Application/Media/Collection/MediaFilterCriteria.php` `buildOrderby()` | Tie-breaker logic local to Media; the message log needs the same | Promoted to step 5 | Lifting it avoids a second copy. |
| `src/classes/Application/Messagelogs/FilterCriteria.php` | Date-only order, no stable order within a second | Promoted to step 5 | Synthesis item. |
| `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php` | Form build, gate and write untestable inside the screen; delete message counts selections, not removals | Promoted to step 7 | Synthesis item (medium). |
| `src/classes/Application/AppSettings/AppSettingDef.php` | Public mutable properties | Promoted to step 6 | Synthesis item; matches coding constraints. |
| `src/classes/Application/AppSettings/AppSettingsFilterCriteria.php` `addSetting()`/`deleteSetting()` | Unaudited write methods on a query object | Rejected | Rework-3 decision ("by design"); other callers write without a user context. Recorded in Deferred Items. |
| Admin screen test harness (redirect interception) | No test can drive `_handleActions()` | Rejected | Infrastructure for all screens; out of this plan's blast radius. Recorded in Deferred Items. |

## Detailed Steps

1. **Fix the `TESTS_CAS_FIELD_*` double definition.**
   - `tests/phpstan/constants.php`: remove the four `TESTS_CAS_FIELD_*` constants and their comment. `ini_set()` and `APP_ENVIRONMENT` stay.
   - New file `tests/phpstan/cas-constants.php`: `declare(strict_types=1);`, a docblock saying the stubs stand in for `tests/application/config/test-cas-config.php` when that local file is absent and must load after `tests/bootstrap.php`, then for each of `TESTS_CAS_FIELD_EMAIL`, `TESTS_CAS_FIELD_FIRST_NAME`, `TESTS_CAS_FIELD_LAST_NAME`, `TESTS_CAS_FIELD_FOREIGN_ID`: `if(!defined('…')) { define('…', ''); }`.
   - `phpstan.neon`: append `- ./tests/phpstan/cas-constants.php` to `bootstrapFiles` after `./tests/bootstrap.php`.
   - Verify: `php -r 'require "tests/phpstan/constants.php"; require "tests/bootstrap.php"; require "tests/phpstan/cas-constants.php";'` prints no "already defined" warning, with the local file present; repeat with the local file temporarily renamed and check the four constants are defined (restore it afterwards). `composer analyze` prints no constant warning.
2. **Connector factory: canonical class key and cache tests.**
   - `src/classes/Connectors/Connectors.php` `createConnector()`: in the `class_exists($typeOrClass)` branch, set `$class = (new ReflectionClass($typeOrClass))->getName();`. Update the method docblock and the inline comment: spelling variants of a class name (leading backslash, case) share the instance.
   - New fixture `tests/application/assets/classes/TestDriver/Connectors/ParameterizedConnector.php`: `final class ParameterizedConnector extends BaseConnector`, constructor `(string $label)` stores the label then calls `parent::__construct()`, `getLabel(): string`, empty `checkRequirements()`, `getURL()` returns `''` (layout of `LegacyNamingConnector.php`).
   - New fixture `tests/application/assets/classes/TestDriver/Connectors/InspectableConnectors.php`: `final class InspectableConnectors extends Connectors` with `public static function countCachedInstances(): int` returning `count(self::$connectors)`; docblock: test-only reader for the protected cache.
   - `tests/AppFrameworkTests/Connectors/GeneralConnectorTest.php`: add the tests listed in the Test Plan.
   - Run `composer dump-autoload`.
3. **TLS: negative warning assertion.** `tests/AppFrameworkTests/Connectors/RequestSendingTest.php`: add `test_tls_logOmitsWarningWhenVerificationEnabled`, built like `test_tls_logReportsBothSources` (enable logging, `clearLog()`, create the request after enabling, `StaticTLSDefaults(true, '')`, `getData()`, restore in `finally`): the log contains `describe()` and does not contain `TLSSettings::WARNING_VERIFICATION_DISABLED`.
4. **`AppSettingWriter` refinements** (`src/classes/Application/AppSettings/AppSettingWriter.php`).
   - Integer: keep the `\A-?\d+\z` pattern and additionally reject values outside `PHP_INT_MIN`…`PHP_INT_MAX` (e.g. `filter_var()` with `FILTER_VALIDATE_INT` on the value with leading zeros of the magnitude removed, so `007` stays accepted). Error message names the range. Docblock: why (`DriverSettings::getInt()` saturates silently).
   - Float: behaviour unchanged; docblock states that any `is_numeric()` form including exponent notation (`1e3`) is accepted because `(float)` reads it correctly, and non-finite values are rejected.
   - `write()`: when the setting existed and the old value equals the new value, the message action is `rewritten, value unchanged` instead of `changed`; values are still appended for typed settings; still logged as info (or warning under the existing `warnWhenEnabled` rule).
   - `delete(string $name): bool`: the setting exists when `DriverSettings::exists($name)` is true or `DBHelper::recordExists(AppSettingsFilterCriteria::TABLE_NAME, array(AppSettingsFilterCriteria::COL_DATA_KEY => $name))` is true. If neither, return `false` with no deletion and no log entry. Otherwise behave as today and return `true`. The transaction requirement applies in both cases.
   - New `deleteMany(array $names): int`: calls `delete()` per name (cast to string), returns how many returned `true`.
   - Class docblock: describe the unchanged-write and missing-key semantics.
5. **Stable message-log order.**
   - `src/classes/DBHelper/BaseFilterCriteria.php`: add `protected function isPrimaryKeyTieBreakerEnabled(): bool { return false; }` with a docblock (purpose, when to opt in), and override `buildOrderby()`: call the parent and keep its result in a variable; when the hook returns `false`, return that result untouched as the first check, before any other inspection, so the SQL of collections that do not opt in stays byte-identical. Also return it unchanged when it is `''` or when `getOrderField()` equals `$this->recordPrimaryName`; otherwise append `', '.$this->resolveTableSelector().'.`'.$this->recordPrimaryName.'` '.$this->getOrderDir()`. Carry over the explanatory docblock from `MediaFilterCriteria::buildOrderby()`.
   - `src/classes/Application/Media/Collection/MediaFilterCriteria.php`: remove the `buildOrderby()` override; override `isPrimaryKeyTieBreakerEnabled()` returning `true`. `getColPrimary()` stays (used by `getCountColumn()`). Compare the generated `ORDER BY` with the previous one (`getQuery()` output for a default and a primary-key order) and keep them equivalent apart from identifier quoting.
   - `src/classes/Application/Messagelogs/FilterCriteria.php`: override `isPrimaryKeyTieBreakerEnabled()` returning `true`.
   - Tests per Test Plan; `MediaFilterCriteriaOrderTest` is the regression oracle and must stay green unchanged, and the new `FilterCriteriaTest` case guards a non-opted collection.
6. **Encapsulate `AppSettingDef`.** `src/classes/Application/AppSettings/AppSettingDef.php`: make `$name`, `$type`, `$description`, `$warnWhenEnabled` private. Search the framework (`src`, `tests`) for direct property access and switch any hit to the getters; `composer analyze` confirms none remain.
7. **Testable devel-screen form.**
   - New `src/classes/Application/AppSettings/Admin/AppSettingsEditResult.php`: `final class AppSettingsEditResult`, constructor `(string $key, bool $overwritten)`, getters `getKey()`, `isOverwritten()`.
   - New `src/classes/Application/AppSettings/Admin/AppSettingsEditForm.php`: `final class AppSettingsEditForm`; constants `ELEMENT_KEY = 'key'`, `ELEMENT_VALUE = 'value'`; constructor `(Application_Interfaces_Formable $formable, ?AppSettingWriter $writer = null)`; `build(): self` adds exactly the elements `AppSettingsDevelMode::createEditForm()` adds today (key text with `input-block`, trim filter, length 1–160, required; value textarea with the class changes, trim filter, required) and applies `AppSettingValueRule`; `getKeyElement()`, `getValueElement()`; `process(): ?AppSettingsEditResult` returns `null` unless `$formable->isFormValid()`, otherwise reads the form values, calls `AppSettingWriter::write()` and returns the result. Docblock: the form owns the gate, so a rejected value is never written; `process()` does not open a transaction itself, the caller must have one open, and it lets the writer's transaction exception propagate (`@throws` names it).
   - `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php`: `createEditForm()` keeps `createFormableForm()`, `makeCondensed()`, `removeClass()`, `addFormablePageVars()` and the submit button, and delegates the elements to `AppSettingsEditForm::build()`, taking the element IDs from its getters. `_handleActions()`: when the form is submitted, start the transaction, call `process()`, end the transaction, and redirect with the overwritten/added message from the result when it is not `null`. `handle_multiDelete()`: one `AppSettingWriter::deleteMany()` call inside the transaction; the success messages use the returned count (1 → single message with the key, >1 → count message, 0 → the existing "No settings deleted" info message).
   - Run `composer dump-autoload`.
8. **Documentation.**
   - `changelog.md` v7.9.0 WIP: lines for the canonical connector cache key (spelling variants share an instance); `AppSettingWriter` integer range check, unchanged-write wording, missing-key delete no-op and `deleteMany()`; `AppSettingsEditForm`; the opt-in `isPrimaryKeyTieBreakerEnabled()` on `DBHelper_BaseFilterCriteria` with Media and message log using it (stable message-log order). Under "Breaking Changes": `AppSettingDef` properties are now private, use the getters. Keep the `WIP; UNRELEASED` marker.
   - `src/classes/Connectors/README.md` "Connector Factory": fix the example to pass constructor arguments variadically (`createConnector(MyConnector::class, 'argument1', 42)`) and say so in the comment; add that spelling variants of a class name share the cached instance. In the "Audit trail" bullet, add that re-saving an unchanged value is logged as such and deleting a missing key logs nothing.
   - `src/classes/Application/Media/README.md` (L32–L37): the tie-breaker is now the DBHelper base feature, enabled by `MediaFilterCriteria` through `isPrimaryKeyTieBreakerEnabled()`.
   - `src/classes/DBHelper/Docs/dbhelper-record-collections.md` "The Filter Criteria": a short paragraph on the opt-in primary-key tie-breaker, when to enable it (order fields with duplicates, e.g. second-resolution dates), and that Media and the message log use it.
9. **Exit gate.** `composer dump-autoload`, `composer test` (no new failures), `composer analyze` (clean, `phpstan-baseline.neon` unchanged, no "already defined" warning in the output), and `composer test-group -- live-http` where a server is available at `APP_URL` (record a skip with its reason otherwise). Do not run `composer build`; do not commit `.context/`.

## Dependencies

- Steps 1, 2, 3, 4, 5 and 6 are independent of each other.
- Step 7 depends on step 4 (`deleteMany()`, `delete(): bool`).
- Step 8 depends on steps 2, 4, 5, 6 and 7 (it documents them).
- Step 9 depends on all prior steps.
- `changelog.md` and the READMEs are edited only in step 8, so no two work packages edit them concurrently.
- Work-package boundary: steps 4 and 7 touch the audited write path of a security-relevant switch and keep their own QA and code-review stages; step 5 changes shared DBHelper SQL generation and gets its own code review.

## Required Components

- `tests/phpstan/cas-constants.php` — **new**
- `tests/application/assets/classes/TestDriver/Connectors/ParameterizedConnector.php` — **new**
- `tests/application/assets/classes/TestDriver/Connectors/InspectableConnectors.php` — **new**
- `src/classes/Application/AppSettings/Admin/AppSettingsEditForm.php` — **new**
- `src/classes/Application/AppSettings/Admin/AppSettingsEditResult.php` — **new**
- `tests/AppFrameworkTests/AppSettings/AppSettingsEditFormTest.php` — **new**
- Modified: `tests/phpstan/constants.php`, `phpstan.neon`, `src/classes/Connectors/Connectors.php`, `src/classes/Application/AppSettings/AppSettingWriter.php`, `src/classes/Application/AppSettings/AppSettingDef.php`, `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php`, `src/classes/DBHelper/BaseFilterCriteria.php`, `src/classes/Application/Media/Collection/MediaFilterCriteria.php`, `src/classes/Application/Messagelogs/FilterCriteria.php`
- Modified tests: `tests/AppFrameworkTests/DBHelper/FilterCriteriaTest.php`, `tests/AppFrameworkTests/Connectors/GeneralConnectorTest.php`, `tests/AppFrameworkTests/Connectors/RequestSendingTest.php`, `tests/AppFrameworkTests/AppSettings/AppSettingWriterTest.php`, `tests/AppFrameworkTests/AppSettings/AppSettingTest.php`, `tests/AppFrameworkTests/Application/MessagelogsTest.php`
- Docs: `changelog.md`, `src/classes/Connectors/README.md`, `src/classes/Application/Media/README.md`, `src/classes/DBHelper/Docs/dbhelper-record-collections.md`

## Assumptions

- The rework-3 changes (currently uncommitted on `feature-connectors-write-requests`) are the base of this run; the branch and the 7.9.0 WIP entry stay the target.
- The developer's machine has `tests/application/config/test-cas-config.php` (the synthesis warning came from it); step 1's verification also covers its absence.
- No application outside this workspace writes `AppSettingDef` properties directly; the Breaking Changes note covers any that read them.
- The user did not rule on the unchanged-write wording, the missing-key no-op or float exponent acceptance; this plan follows the reasoning in Rationale and the handoff names them.

## Constraints

- `array()` syntax; `composer dump-autoload` after new files; PHPStan clean, baseline unchanged.
- Never commit `.context/`; do not run `composer build`.
- Message-log entries never contain values of string or unregistered settings (rework-3).
- Tests that read logs enable logging before creating the request (insight `b4dd7505`).

## Out of Scope

- Migrating the Editor's `MailsCheckURLs` to `HEAD` (hcp-editor's own plan).
- Tagging 7.9.0, finalizing the WIP marker and running `composer build` (human action).
- Auditing other callers of `AppSettingsFilterCriteria::addSetting()`/`deleteSetting()` (rework-3 decision).
- An admin-screen test harness that can drive `_handleActions()` through a redirect.
- `OPTIONS` support.
- Enabling the tie-breaker for every DBHelper collection.

## Human Actions

| # | Action | When | Why an agent cannot do it |
|---|--------|------|---------------------------|
| 1 | Open the devel app settings screen in a browser: submit `1` for `connectors_tls_verification_disabled` (rejected, nothing stored), submit `true` (stored, warning entry in the message log), re-submit `true` (entry says unchanged), delete it (one entry); check two entries made in the same second list newest first in the message log screen | After the run | Needs an interactive browser session on a running instance. |
| 2 | Release flow: run `composer build`, commit the regenerated `.context/` and manifest tables, finalize the 7.9.0 changelog marker, tag 7.9.0 | After the run | Releasing and tagging belong to the user. |
| 3 | Plan the Editor's `MailsCheckURLs` migration to `HEAD` requests with the Planner in hcp-editor | After the run | A separate planning session in another repository that a person starts. |

## Acceptance Criteria

- AC-01: With the local `test-cas-config.php` present, loading the PHPStan bootstrap files in their configured order emits no "already defined" warning, and with it absent the four `TESTS_CAS_FIELD_*` constants are still defined.
- AC-02: `Connectors::createConnector()` returns one instance for a class name with or without a leading backslash and in any letter case, distinct instances for different constructor arguments (which reach the constructor), and adds nothing to the cache when it throws for an unknown ID.
- AC-03: A request with TLS verification enabled logs `TLSSettings::describe()` and does not log `TLSSettings::WARNING_VERIFICATION_DISABLED`.
- AC-04: `AppSettingWriter::validateValue()` rejects integer values outside the PHP integer range, still accepts in-range values including leading zeros, accepts exponent-notation floats and rejects non-finite floats.
- AC-05: Writing an existing setting with its current value is logged as "rewritten, value unchanged"; deleting a key that exists in neither the driver nor `app_settings` returns `false`, deletes nothing and logs nothing; `deleteMany()` returns the number of settings actually deleted.
- AC-06: Message-log queries ordered by date return entries with identical dates in `log_id` order matching the order direction; `MediaFilterCriteriaOrderTest` passes unchanged; collections that do not opt in generate the same `ORDER BY` as before.
- AC-07: `AppSettingDef` has no public properties; all reads go through getters.
- AC-08: `AppSettingsEditForm::process()` returns `null` and stores nothing for an unsubmitted form or a rejected value, stores the trimmed key and value for a valid submission, and reports added versus overwritten; `AppSettingsDevelMode` builds its form through `AppSettingsEditForm` and deletes through `deleteMany()`.
- AC-09: `changelog.md`, the Connectors README, the Media README and the DBHelper record-collections doc describe the changes, including the `AppSettingDef` breaking note and the corrected factory example.
- AC-10: The exit gate passes: `composer test` with no new failures, `composer analyze` clean with an unchanged baseline, live-http group run or its skip recorded.

## Testing Strategy

Unit tests for every changed behaviour, using the existing harnesses: Connectors tests with named fixtures, the writer test's transaction-and-cleanup setup, and form-path tests through `createTestFormable()` and `makeSubmitted()` for the extracted edit form. The tie-breaker is covered twice: the untouched Media order tests as regression oracle and a new message-log test that forces identical dates. Step 1 is verified by a command-line reproduction (both with and without the local file) and by `composer analyze`. What remains outside the suite — the screen's redirect and rendering — is covered by Human Action 1.

## Test Plan

- Step 1 command-line check (with and without the local `test-cas-config.php`) and `composer analyze` output — AC-01
- `tests/AppFrameworkTests/Connectors/GeneralConnectorTest.php`:
  - `test_createConnectorClassNameSpellingVariantsShareInstance` — `ParameterizedConnector::class`, `'\\'.ParameterizedConnector::class` and `strtoupper(ParameterizedConnector::class)` with the same argument return the same instance. The canonical spelling is called first: Composer's autoloader is case-sensitive, so a differently cased name only resolves once the class is loaded, which is also the only situation in which it can occur at runtime — AC-02
  - `test_createConnectorDistinctArgumentsYieldDistinctInstances` — `'a'` and `'b'` give two instances whose `getLabel()` returns `'a'` and `'b'` — AC-02
  - `test_createConnectorUnknownIDLeavesCacheUntouched` — `InspectableConnectors::countCachedInstances()` is the same before and after a caught `ClassNotExistsException` — AC-02
  - existing `test_createConnectorShortIDAndClassNameShareInstance` and `test_createConnectorUnknownShortIDThrows` stay green — AC-02
- `tests/AppFrameworkTests/Connectors/RequestSendingTest.php` — `test_tls_logOmitsWarningWhenVerificationEnabled` — AC-03
- `tests/AppFrameworkTests/AppSettings/AppSettingWriterTest.php`:
  - `test_validateValue_integerRange` — `9223372036854775807`, `-9223372036854775808`, `007` accepted; `9223372036854775808`, `-9223372036854775809`, `99999999999999999999` rejected — AC-04
  - `test_validateValue_integerLeadingZeroEdgeCases` — the leading-zero strip before the range check: `0`, `000`, `-0`, `-007` and `0009223372036854775807` accepted; `-0009223372036854775809` rejected (design review, Decision 7) — AC-04
  - `test_validateValue_floatForms` — `1e3`, `-2.5E-3`, `0.5` accepted; `1e999`, `abc` rejected — AC-04
  - `test_write_unchangedValueLoggedAsRewritten` — writing the same value twice: second entry contains `rewritten, value unchanged`, not `changed` — AC-05
  - `test_delete_missingKeyIsNoOp` — returns `false`, no new message-log entry — AC-05
  - `test_delete_existingKeyReturnsTrue` — returns `true`, setting gone, one entry — AC-05
  - `test_deleteMany_countsDeleted` — two existing keys and one missing key: returns `2`, two entries — AC-05
- `tests/AppFrameworkTests/Application/MessagelogsTest.php`:
  - `test_sameDateOrderedByIDDescending` — inside a transaction, add three entries, set their `date` to one identical value with `DBHelper::update()`, fetch through a new `getFilterCriteria()` (default DESC): the three `log_id`s come back descending — AC-06
  - `test_sameDateOrderedByIDAscending` — same with `setOrderBy('date', ASC)`: ascending — AC-06
  - `test_orderByPrimaryKeyHasNoDuplicateTieBreaker` — ordering by `log_id`: the generated query contains `log_id` once in its `ORDER BY` — AC-06
- `tests/AppFrameworkTests/Media/Writer/MediaFilterCriteriaOrderTest.php` — unchanged, stays green — AC-06
- `tests/AppFrameworkTests/DBHelper/FilterCriteriaTest.php` — `test_orderByWithoutTieBreakerOptInIsSingleField`: on the existing `NewsFilterCriteria` fixture (no opt-in), `renderQuery()` contains an `ORDER BY` clause with exactly one field (the default label column), no comma and no `news_id`; guards the unchanged SQL of non-opted collections — AC-06
- `tests/AppFrameworkTests/AppSettings/AppSettingTest.php` — `test_definition_hasNoPublicProperties`: reflection on `AppSettingDef` finds no public properties — AC-07
- `tests/AppFrameworkTests/AppSettings/AppSettingsEditFormTest.php` (new; transaction and `cleanUpTables` as in `AppSettingWriterTest`; each test builds a fresh `createTestFormable()` and `AppSettingsEditForm::build()`):
  - `test_build_addsRequiredKeyAndValue` — both elements exist under the constants and are required — AC-08
  - `test_process_notSubmittedReturnsNull` — AC-08
  - `test_process_rejectedValueStoresNothing` — `makeSubmitted()` with the kill-switch key and value `1`: `null`, setting does not exist, no message-log entry — AC-08
  - `test_process_validValueStoresTrimmedAndReportsAdded` — key with surrounding spaces, value `true`: result key trimmed, `isOverwritten()` false, setting stored — AC-08
  - `test_process_existingKeyReportsOverwritten` — second submission on a fresh formable: `isOverwritten()` true — AC-08
- Docs reviewed in code review — AC-09
- Exit-gate runs — AC-10

## Documentation Updates

- `changelog.md` — v7.9.0 WIP lines for the factory key, writer refinements, `AppSettingsEditForm`, the opt-in tie-breaker; Breaking Changes note for `AppSettingDef` properties.
- `src/classes/Connectors/README.md` — corrected variadic constructor-argument example, spelling-variant sharing in "Connector Factory"; unchanged-write and missing-key semantics in "Audit trail".
- `src/classes/Application/Media/README.md` — tie-breaker now enabled through the DBHelper base hook.
- `src/classes/DBHelper/Docs/dbhelper-record-collections.md` — opt-in primary-key tie-breaker in "The Filter Criteria".
- Docblocks: `tests/phpstan/cas-constants.php`, `Connectors::createConnector()`, `AppSettingWriter` (class, `validateValue()`, `delete()`, `deleteMany()`), `DBHelper_BaseFilterCriteria::isPrimaryKeyTieBreakerEnabled()`, `AppSettingsEditForm`, `AppSettingsEditResult`.
- No change to `AGENTS.md`, `constraints.md`, `testing.md` or `.context/`; generated manifest tables follow at release (Human Action 2).

## Deferred Items

| # | Deferred Item | Origin | Reason Deferred | Notes |
|---|---------------|--------|-----------------|-------|
| 1 | Migrate the Editor's `MailsCheckURLs` to `HEAD` | rework-3 synthesis, WP-001 | Lives in hcp-editor; needs its own plan | Human Action 3. |
| 2 | Release flow (`composer build`, changelog marker, tag 7.9.0) | rework-3 synthesis, WP-001/WP-004 | Release belongs to the user | Human Action 2. |
| 3 | Audit other callers of `AppSettingsFilterCriteria::addSetting()`/`deleteSetting()` | rework-3 synthesis, WP-004 | Out of scope by design: those callers write without a user context | Reconsider if an API or CLI write path for settings appears; it should use `AppSettingWriter`. |
| 4 | Admin-screen test harness able to drive `_handleActions()` through redirects | rework-3 synthesis, WP-004 (screen-level test) | Framework-wide test infrastructure; this plan closes the gap by extraction instead | Reconsider when several screens need action-level tests; `Application::EVENT_REDIRECT` is a possible interception point. |

## Risks & Mitigations

| Risk | Mitigation |
|------|------------|
| **PHPStan loses the CAS constants** when the local file is absent | Guarded stubs still define them; step 1 verifies both cases. |
| **Tie-breaker lift changes Media ordering SQL** | The existing Media order tests run unchanged; step 5 compares the generated `ORDER BY` before and after. |
| **Tie-breaker leaks into collections that did not opt in** | Default hook returns `false` and is checked first, returning the parent's `ORDER BY` untouched; AC-06 requires unchanged SQL for non-opted collections and `FilterCriteriaTest::test_orderByWithoutTieBreakerOptInIsSingleField` checks it on News. |
| **`AppSettingDef` privatization breaks an external application** | Workspace search found getter-only use; Breaking Changes note in 7.9.0 (already Breaking-L). |
| **Extraction changes screen behaviour** (element IDs, registry click-to-insert) | `build()` adds the same elements with the same configuration; the screen reads IDs from the form's getters; Human Action 1 checks the screen. |
| **Integer range check rejects a legitimate value** | Only values `getInt()` cannot represent are rejected; leading zeros stay accepted. |
| **`ReflectionClass` on a non-connector class** | Only reached after `class_exists()`; the existing `requireObjectInstanceOf()` check still rejects non-connectors. |

## Recommended Workflow
- **Workflow:** ledger
- **Rationale:** Seven independent concerns across Connectors, app settings, DBHelper SQL generation and the PHPStan bootstrap, two of which touch the audited write path of the TLS kill switch and one shared query generation, which benefit from separate QA and review stages.
