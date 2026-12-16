
# Plan

## Plan Audit Cycles
- Audits: 1 (Sonnet 5.5 ×1) — Plan Auditor v1.15.0
- Architectural Reviews: 1 (Sonnet 5.5 ×1) — Plan Architect Reviewer v2.7.0

## Prior Project Context

- **Lineage:** `2026-11-23-connectors-write-requests` → `-rework-1` → `-rework-2` → `-rework-3` → `2026-12-01-connectors-write-requests-rework-4`, all COMPLETE. This is the **last rework before the v7.9.0 release**, which the HCP Editor changes depend on. Its scope is fixed to six deferred items of the rework-4 synthesis chosen by the user; everything else is recorded under Deferred Items and does not block the release.
- **Repository state:** the rework-4 changes are still uncommitted in the working tree (HEAD `99884b24`). The exit-gate baseline is therefore captured from the working tree at the start of the run (step 1), not from a worktree on HEAD.
- **Strategic vision (mid-term):** improve test coverage, stricter typing. Every step is a test-correctness fix, a test addition, or a final API-shape correction of code that has not shipped yet.
- **Standing rulings:** "shit in, shit out" — validate only where meaningful; framework gaps are closed at the source; message-log audit entries are untranslated English.
- **Insights used:** `e6ab05be-226f-43ae-872c-dac1845b5c9b` (message-log "leak", non-idempotent `build()`) is the inventory for steps 2 and 5, and its leak diagnosis is corrected by this plan; `51cc26d9-18b3-41c1-934f-0b27c18f6b66` still carries the reconciliation rework-4 listed; `db178e9a-1f03-49b0-8602-b0f8d8afd276` (tie-breaker) is unaffected.

## Knowledge Base Reconciliation

| Insight ID | Title | What the plan overtakes | Executed by |
|------------|-------|-------------------------|-------------|
| e6ab05be-226f-43ae-872c-dac1845b5c9b | Message-log rows leak across tests despite cleanUpTables in an open transaction; admin screens are untestable because redirect() exits | Finding (1) is wrong: no rows leak. `DBHelper_BaseCollection::getAll()` memoises its result on the shared `AppFactory::createMessageLog()` instance, and neither a rollback nor `cleanUpTables()` clears that memo; tests must count with `countRecords()` (step 2), and absolute zero is then assertable. The closing claim "build() is not idempotent yet" no longer holds after step 5. Finding (2) about redirect() exiting stays accurate. | Ledger Knowledge Curator v1.4.2 (Targeted Reconciliation) |
| 51cc26d9-18b3-41c1-934f-0b27c18f6b66 | App-setting audit logging: AppSettingWriter covers only the devel screen; log semantics and untested screen wiring | Carried over from rework-4, not yet run: "rewriting the same value is logged as changed", "deleting a non-existent key is still logged", "same-second entries have no stable order" and "the screen's validation gate and write/delete wiring have no automated test" were all overtaken by rework-4. Additionally, after step 3 `deleteMany()` returns the deleted names. The "other callers unaudited by design" and "untranslated English" claims stay accurate. | Ledger Knowledge Curator v1.4.2 (Targeted Reconciliation) |

## Summary

Final remedial rework of the Connectors write-requests lineage, addressing the actionable items of `docs/agents/plans/2026-12-01-connectors-write-requests-rework-4/synthesis.md` that the user selected for inclusion before the v7.9.0 release. It corrects the rework-4 diagnosis of a message-log "leak" (a stale `getAll()` memo, not leaked rows) and makes the affected tests assert exact counts; changes the unreleased `AppSettingWriter::deleteMany()` to return the names it actually deleted, so the devel screen names the right key and tells an empty selection apart from a stale one; escapes setting keys in the devel screen's HTML redirect messages through one private helper; makes `AppSettingsEditForm::build()` idempotent; covers `AppSettingWriter::delete()`'s stored-empty-string fallback and transaction guard with tests; and cleans up the v7.9.0 changelog lines. The remaining deferred items of the synthesis are recorded under Deferred Items and do not block the release.

## Architectural Context

- **Collection memo** — `src/classes/DBHelper/BaseCollection.php`: `getAll()` memoises into `private ?array $allRecords`; the memo is reset by the collection's own create/delete paths and by `clearRecordCache()`, but not by `DBHelper::rollbackConditional()` or a raw `DBHelper::deleteRecords()`. `countRecords()` queries the database every call. `AppFactory::createMessageLog()` (`src/classes/AppFactory.php`) returns a shared instance, so a memo loaded in one test is visible in the next.
- **Test isolation** — `tests/AppFrameworkTestClasses/ApplicationTestCase.php`: `tearDown()` rolls back and clears the Countries and Locales caches only (DT-001 in `docs/agents/deferred-topics.md` tracks the general fix); `cleanUpTables()` empties tables inside the open transaction.
- **Audited writes** — `src/classes/Application/AppSettings/AppSettingWriter.php`: `write()`, `delete()` (no-op returning `false` for a missing key; existence also checked on the raw `app_settings` row because `DriverSettings::exists()` is false for `''`), `deleteMany()` (currently returns an `int` count).
- **Devel screen** — `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php`: delegates the form to `AppSettingsEditForm` and bulk deletion to `deleteMany()`; redirect messages are HTML and currently embed setting keys unescaped. The screen exits on redirect, so it is not testable in CLI.
- **Edit form** — `src/classes/Application/AppSettings/Admin/AppSettingsEditForm.php`: `build()` adds elements and the `AppSettingValueRule`; lazy getters call `build()` when their element is missing.

## Approach / Architecture

The six items are independent edits inside the AppSettings module, its tests, and two documents. Only one is an API change: `deleteMany()` moves from `int` to `list<string>` while v7.9.0 is unreleased, so the change costs one changelog wording update instead of a breaking-change entry later. The devel screen derives both the single-key name and the count from that list, distinguishes "nothing selected" from "selected, but none existed" when the list is empty, and routes every key it prints through one private escaping helper. The form gains a build-once guard. The test changes replace memo-sensitive `count(getAll())` with `countRecords()` and add the missing `delete()` coverage. A baseline captured at the start makes the exit gate comparable despite the uncommitted rework-4 state.

## Rationale

- **Fix the tests, not the harness.** The "leak" is a memo in a shared collection instance; counting with `countRecords()` is the correct way to ask the database a question, needs no harness change, and lets the rejection test assert zero as the synthesis wanted. Clearing the message-log memo in `tearDown()` would extend a hand-maintained list DT-001 already wants to replace.
- **Change `deleteMany()` now.** It is unreleased; after the tag, any change to its return type is a breaking change for consumers. A list of names carries the count (`count()`) and the single name, so one return value serves both screen messages.
- **Escape at the point of output, in one place.** The screen is the only place that turns keys into HTML; escaping there is local and does not change the message layer's behaviour for other callers. A private `escapeKey()` helper holds the escape call and its flags once, so a future message site uses the helper instead of repeating the call, and a later change in the message layer (e.g. central escaping) is adjusted in one method. Its consumers are the three current key placements.
- **Accurate zero-deleted feedback.** Once the writer skips missing names, an empty result no longer implies an empty selection: a selection of settings already deleted elsewhere (another tab, a stale page) also returns `[]`. The screen therefore keeps "No settings were selected." for an empty selection and adds a second wording for the stale case. The cost is one new `t()` string; no committed translation catalogue holds the screen's existing strings, so no catalogue edit is needed.
- **Guard `build()` instead of restructuring the form.** The class shipped in rework-4 with one caller; a guard closes the defect with no change to its public shape.

## Considered Alternatives

| Decision | Chosen Shape | Alternatives Considered | Trade-Off Summary |
|----------|--------------|-------------------------|-------------------|
| Message-log count in tests | `countRecords()` with absolute assertions | (a) Add `createMessageLog()->clearRecordCache()` to `ApplicationTestCase::tearDown()`; (b) solve DT-001 generically | (a) extends the hand-maintained cache list DT-001 wants gone and still leaves `count(getAll())` misleading; (b) is a harness redesign outside a release-cut rework. `countRecords()` is already public, final and memo-free. |
| `deleteMany()` return shape | `list<string>` of names actually deleted, in input order | (a) Keep `int` and add a second method returning names; (b) return a dedicated result object | (a) doubles the API for one caller; (b) adds a class whose only content would be a list. A plain list answers both "how many" and "which". |
| Escaping keys in messages | Private `escapeKey()` helper in `AppSettingsDevelMode` wrapping `htmlspecialchars($key, ENT_QUOTES)`, used at every key placement | (a) Inline `htmlspecialchars()` at each of the three placements; (b) escaping centrally in the UI message layer | (a) repeats the call and its flags three times, so a fourth message site can forget it and a later change must find every copy; (b) changes behaviour for every screen that deliberately passes HTML (this screen's own info message uses `<b>`); out of the blast radius. |
| Zero-deleted message | Two wordings: "No settings were selected." for an empty selection, a new "None of the selected settings exist anymore." when the selection was non-empty but `deleteMany()` returned `[]` | Keep the single existing wording for every zero result | The single wording misreports exactly the stale-selection case this plan's writer change makes visible; the second wording costs one `t()` string and no catalogue edit. |
| `build()` idempotency | Early return when elements are already built | (a) Throw on a second call; (b) build in the constructor and drop `build()` | (a) turns the lazy getters' harmless second call into an error; (b) changes the public shape of a class the screen already uses and removes the fluent build step. |

## Pattern Alignment

- Follows the transaction-guard test pattern of `test_write_requiresTransaction` in `tests/AppFrameworkTests/AppSettings/AppSettingWriterTest.php` for the new `delete()` guard test.
- Follows the per-test `setUp()` transaction plus `cleanUpTables()` pattern of `tests/AppFrameworkTests/AppSettings/AppSettingWriterTest.php`; absolute counts are valid because both tables are emptied there.
- Follows the one-line, module-prefixed entry style of `changelog.md`.
- Follows the named-pattern bullet style of `## Reusable test patterns` in `docs/agents/project-manifest/testing.md`.
- Departure: escaping inside a screen's redirect messages has no precedent in the framework (none found). Justified because these messages embed operator-entered values into HTML, which no other screen's messages were found to do. The escaping lives in one private screen helper rather than a shared utility, since this screen is its only consumer.

## Structural Improvements

| Structure | Observation | Decision | Reason |
|-----------|-------------|----------|--------|
| `tests/AppFrameworkTests/AppSettings/AppSettingsEditFormTest.php`, `AppSettingWriterTest.php` | Message-log counts read the memoised `getAll()` of a shared instance | Promoted to step 2 | Root cause of the rework-4 "leak"; fixes test meaning, not just wording. |
| `tests/AppFrameworkTestClasses/ApplicationTestCase.php` `tearDown()` | Hand-maintained list of collection caches to clear | Rejected | DT-001 owns the general replacement; adding entries extends the list it wants removed. |
| `AppSettingWriterTest::getLastLog()` | Relies on the memo being reset by the preceding write | Rejected | Correct for every current caller (each writes first); changing it adds churn without fixing a defect. |
| `src/classes/Application/AppSettings/AppSettingWriter.php` `deleteMany()` | Returns a count; caller needs the names | Promoted to step 3 | Last moment to change an unreleased return type without a breaking change. |
| `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php` `handle_multiDelete()` | Names `$ids[0]`, which can be a duplicate or unknown ID | Promoted to step 4 | Wrong operator feedback; fixed by using step 3's return value. |
| `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php` redirect messages | Setting keys embedded unescaped into HTML at three placements | Promoted to step 4 | Same lines as the `$ids[0]` fix; one private helper keeps the escape flags in a single place. |
| `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php` zero-deleted info message | Says "No settings were selected." even when the selection named only settings that no longer exist | Promoted to step 4 | Same method as the `$ids[0]` fix; the writer change in step 3 makes the stale case a reachable, misreported outcome. |
| `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php` | Redirect and rendering untestable in CLI | Rejected | An admin-screen test harness is outside this plan's blast radius (rejected in rework-4 as well); covered by the browser check in Human Actions. |
| `src/classes/Application/AppSettings/Admin/AppSettingsEditForm.php` `build()` | Second call duplicates elements | Promoted to step 5 | New class, one caller; cheapest to fix before release. |
| `src/classes/Application/AppSettings/AppSettingWriter.php` `delete()` | Stored-empty-string fallback and transaction guard untested | Promoted to step 6 | New v7.9.0 code path with zero coverage. |
| `src/classes/Application/AppSettings/AppSettingWriter.php` `write()` | Reports "added" for a key whose raw row holds `''`, while `delete()` treats it as existing | Rejected | Pre-existing semantics of `DriverSettings::exists()`; a behaviour change needing its own decision (see Deferred Items). |
| `changelog.md` v7.9.0 | Two near-duplicate `createConnector()` lines | Promoted to step 7 | Release preparation, allowed in the plan. |

## Detailed Steps

1. **Capture the exit-gate baseline (no dependencies; must run before any other step).** From the current working tree of `application-framework` (rework-4 changes included, uncommitted), run `composer test` and `composer analyze`. Save the full output of both to `/Users/smordziol/Webserver/Workspaces/hcp-platform/STABLE/.baselines/connectors-write-requests-rework-5/` (`phpunit.txt`, `phpstan.txt`) — a directory outside every repository, which the run does not clean. Record the totals (tests, assertions, failures, errors, warnings, deprecations, notices, skips, incompletes) in a `summary.md` there. Do not use a worktree on HEAD: it lacks the uncommitted rework-4 changes.

2. **Correct the message-log count assertions (tests only).**
   - `tests/AppFrameworkTests/AppSettings/AppSettingsEditFormTest.php` `test_process_rejectedValueStoresNothing`: drop `$logsBefore`; assert `0 === AppFactory::createMessageLog()->countRecords()` after `process()`.
   - `tests/AppFrameworkTests/AppSettings/AppSettingWriterTest.php`: replace every `count(AppFactory::createMessageLog()->getAll())` and `assertCount(…, …->getAll())` with `countRecords()` and absolute expected values (both tables are emptied in `setUp()`): `test_delete_missingKeyIsNoOp` expects 0; `test_delete_existingKeyReturnsTrue` expects 1 after the write and 2 after the delete; the bulk-delete test (renamed in step 3) expects 2 after the writes and 4 after the delete. `getLastLog()` stays as it is.
   - Verify: run `composer test-file -- tests/AppFrameworkTests/AppSettings/AppSettingsEditFormTest.php` in isolation, and the whole `tests/AppFrameworkTests/AppSettings/` directory in one process. Both must pass.
   - Fallback (no user involvement): if `countRecords()` reports rows after `cleanUpTables()` in the directory run, the memo hypothesis is wrong and rows really leak. Then keep before/after assertions, but computed with `countRecords()`, and record the finding (with the observed counts) as a high-priority item in the run's synthesis.

3. **Return the deleted names from `AppSettingWriter::deleteMany()`.** In `src/classes/Application/AppSettings/AppSettingWriter.php`, change `deleteMany(array $names) : int` to return `array` documented as `@return list<string>` — the names for which `delete()` returned `true`, in input order (a repeated name appears once, because its second `delete()` is a no-op). Update the docblock accordingly. In `tests/AppFrameworkTests/AppSettings/AppSettingWriterTest.php`, rename `test_deleteMany_countsDeleted` to `test_deleteMany_returnsDeletedNames` and assert `assertSame([UNREGISTERED_KEY, UNREGISTERED_KEY . '_2'], $deleted)` for the input with the missing key in the middle; add `test_deleteMany_duplicateNameListedOnce` (input `[key, key]` → `[key]`, one log entry via `countRecords()`).

4. **Use the names and escape keys in the devel screen** (depends on step 3). In `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php`:
   - Add a new private method `escapeKey(string $key) : string` returning `htmlspecialchars($key, ENT_QUOTES)`, with a one-line docblock stating that setting keys are operator input and redirect messages are HTML.
   - `handle_multiDelete()`: `$deleted = (new AppSettingWriter())->deleteMany(array_map('strval', $ids));` single-key message when `count($deleted) === 1`, naming `$this->escapeKey($deleted[0])`; count message for `count($deleted) > 1`, passing `count($deleted)`. `$ids[0]` is no longer read anywhere.
   - Zero-deleted outcome: both success branches exit through `redirectWithSuccessMessage()`, so the zero-deleted message stays the method's fall-through after them. Keep the `<b>No settings deleted:</b>` prefix and choose the wording with an explicit emptiness check on the selection, `$ids === array()` (`getSelectedValues()` returns an `array`): when it is true, keep `t('No settings were selected.')`; otherwise use the new `t('None of the selected settings exist anymore.')`. No translation catalogue changes (none holds this screen's strings).
   - Pass the two add/overwrite messages' `$result->getKey()` through `$this->escapeKey()`. After this step, no setting key reaches a redirect message except through `escapeKey()`, and `escapeKey()` is the screen's only `htmlspecialchars()` call.
   - Run `composer analyze` to confirm the new return type is consistent at the call site.

5. **Make `AppSettingsEditForm::build()` idempotent.** In `src/classes/Application/AppSettings/Admin/AppSettingsEditForm.php`, return `$this` at the start of `build()` when the elements are already built. The guard condition is `$this->keyElement !== null && $this->valueElement !== null` — the two nullable properties are the class's only built-state signal, and both are set together at the end of `build()`. Extend the docblock with "Safe to call more than once: elements are added on the first call only." In `tests/AppFrameworkTests/AppSettings/AppSettingsEditFormTest.php`, add `test_build_isIdempotent`, with three assertions:
   - **Stable instances:** keep the elements returned by `getKeyElement()` / `getValueElement()` after the first `build()`; call `build()` a second time and `getKeyElement()` once more; `assertSame()` both getters against the kept instances.
   - **One element per name:** the formable's container (`getFormableContainer()`, `src/classes/Application/Interfaces/Formable.php`) holds exactly one element named `AppSettingsEditForm::ELEMENT_KEY` and exactly one named `AppSettingsEditForm::ELEMENT_VALUE` (count the matching names over the container's elements).
   - **Rule attached once:** `count($form->getValueElement()->getRules())` after the second `build()` equals the count recorded after the first. `HTML_QuickForm2_Node::getRules()` (`vendor/mistralys/html_quickform2/HTML/QuickForm2/Node.php`) is public, and `AppSettingValueRule::applyTo()` attaches its callback to the value element. An invalid-submission assertion is deliberately not used: `HTML_QuickForm2_Node::validate()` stops at the first error, so a duplicated rule would not change the outcome and the assertion could not fail.

6. **Cover `AppSettingWriter::delete()`'s fallback and guard.** In `tests/AppFrameworkTests/AppSettings/AppSettingWriterTest.php`:
   - `test_delete_storedEmptyStringIsDeleted`: insert a raw row into `AppSettingsFilterCriteria::TABLE_NAME` with `COL_DATA_KEY` = `UNREGISTERED_KEY`, `COL_DATA_VALUE` = `''`, `COL_ROLE` = `Application_Driver::SETTING_ROLE_PERSISTENT` via `DBHelper::insertDynamic()`; assert `DriverSettings::exists()` is false (precondition), `delete()` returns `true`, `DBHelper::recordExists()` is false afterwards, and `countRecords()` on the message log is 1 with a message containing `deleted`. The test deliberately makes no assertion about an `Old value` suffix: `UNREGISTERED_KEY` has no `AppSettingDef`, so `delete()` never appends an old value for it whatever is stored, and such an assertion could not fail. The test covers the raw-row existence fallback only; the old-value path for a stored `''` on a registered logged-type key is not covered by this plan.
   - `test_delete_requiresTransaction`: mirror `test_write_requiresTransaction` — `DBHelper::rollbackTransaction()`, `expectException(DBHelper_Exception::class)`, call `delete()`.

7. **Update the documentation** (after steps 2–6).
   - `changelog.md`, v7.9.0 section: merge the two `Connectors::createConnector()` lines into one ("now caches by canonical resolved class, so a short ID, the full class name and its spelling variants (letter case, leading backslash) share one instance"); reword the `deleteMany()` part of the `AppSettingWriter::delete()` line to "new `deleteMany()` returns the names of the deleted settings"; append to the `AppSettingsEditForm` line that `build()` is idempotent, the screen escapes setting keys in its messages, and a bulk delete of settings that no longer exist is reported as such instead of as an empty selection. Leave the `WIP; UNRELEASED` marker untouched.
   - `docs/agents/project-manifest/testing.md`, `## Reusable test patterns`: add a bullet "**Counting collection rows:** assert row counts with `countRecords()`, never `count(getAll())`. `getAll()` memoises on the shared collection instance from `AppFactory`, and neither the transaction rollback nor `cleanUpTables()` clears that memo, so a count can include rows a previous test loaded. See `AppSettingsEditFormTest::test_process_rejectedValueStoresNothing`."

8. **Exit gate** (depends on steps 1–7). Run `composer test` and `composer analyze` and compare with the baseline from step 1: no new failures or errors; warnings, deprecations, notices, skips and incompletes equal to the baseline; test count higher by the tests added in steps 3, 5 and 6; `phpstan-baseline.neon` unchanged. Record the comparison in the run's synthesis.

## Dependencies

- Step 1 has no dependencies and runs first; step 8 consumes its snapshot.
- Step 4 depends on step 3 (return type).
- Step 2 and step 3 both edit `AppSettingWriterTest.php`; run them in the same session or sequentially to avoid conflicting edits (step 2's renamed-test count applies to the test step 3 renames).
- Step 7 depends on steps 2–6. Step 8 depends on steps 1–7.

## Required Components

- `src/classes/Application/AppSettings/AppSettingWriter.php` (modified)
- `src/classes/Application/AppSettings/Admin/Screens/AppSettingsDevelMode.php` (modified)
- `src/classes/Application/AppSettings/Admin/AppSettingsEditForm.php` (modified)
- `tests/AppFrameworkTests/AppSettings/AppSettingWriterTest.php` (modified)
- `tests/AppFrameworkTests/AppSettings/AppSettingsEditFormTest.php` (modified)
- `changelog.md` (modified)
- `docs/agents/project-manifest/testing.md` (modified)
- `/Users/smordziol/Webserver/Workspaces/hcp-platform/STABLE/.baselines/connectors-write-requests-rework-5/` (new, outside all repositories; baseline output only)

## Assumptions

- The rework-4 working-tree changes stay in place (uncommitted or committed) throughout the run; the baseline in step 1 reflects them.
- No code outside `application-framework` calls `AppSettingWriter::deleteMany()` or `AppSettingsEditForm` (verified by searching the HCP Editor's PHP code in `hcp-editor/assets`, `hcp-editor/api`, `hcp-editor/ajax`, `hcp-editor/tools`, `hcp-editor/tests` and `hcp-editor/cronjobs.php`, excluding `vendor`; the Editor has no `src` directory).
- The local test database is seeded as described in `docs/agents/project-manifest/testing.md`.

## Constraints

- Single repository (`application-framework`); no symlink switch needed.
- No change to `ApplicationTestCase`, `DBHelper_BaseCollection` or the UI message layer.
- `phpstan-baseline.neon` must not change.

## Out of Scope

- A general fix for collection memo caches across tests (DT-001).
- An admin-screen test harness.
- The release itself: WIP marker, tag, and consumer constraint changes (see Human Actions).
- All synthesis items listed under Deferred Items.

## Human Actions

| # | Action | When | Why an agent cannot do it |
|---|--------|------|---------------------------|
| 1 | Check the devel screen in a browser: delete one setting (message names it), delete several (count), add a key containing `<b>` (shown literally, not bold), and delete a setting from a second tab still showing a setting already deleted in the first (message says the selected settings no longer exist) | After the run | Redirects exit in CLI; only a browser session exercises the screen end to end. |
| 2 | Commit the rework-4 and rework-5 changes, finalize the v7.9.0 changelog entry (remove the WIP marker, set the date) and tag v7.9.0 | After the run | Releases and version control are the user's. |
| 3 | Raise the HCP Editor's `application-framework` constraint to v7.9.0 and continue the Editor changes | After the run | Depends on the published release. |
| 4 | Start the Ledger Knowledge Curator in Targeted Reconciliation mode for the two insights listed in Knowledge Base Reconciliation | After the run | Reconciliation must check what actually shipped; it runs once the run is finished. |

## Acceptance Criteria

- AC-01: `test_process_rejectedValueStoresNothing` asserts that the message log holds zero rows via `countRecords()` and passes both in isolation and in a run of the whole `tests/AppFrameworkTests/AppSettings/` directory (or, if rows genuinely remain, the fallback of step 2 is applied and the finding is recorded in the synthesis).
- AC-02: No test in `tests/AppFrameworkTests/AppSettings/` counts message-log rows with `count(…->getAll())`; message-log counts use `countRecords()`.
- AC-03: `AppSettingWriter::deleteMany()` returns a `list<string>` of the names actually deleted, in input order, skipping missing names and listing a repeated name once.
- AC-04: `AppSettingsDevelMode::handle_multiDelete()` names the deleted key taken from `deleteMany()`'s result when one setting was deleted, and reports `count()` of that result when several were.
- AC-05: Every setting key embedded in an `AppSettingsDevelMode` redirect message is passed through the screen's private `escapeKey()` helper, which applies `htmlspecialchars(…, ENT_QUOTES)` and is the screen's only `htmlspecialchars()` call.
- AC-06: Calling `AppSettingsEditForm::build()` more than once leaves exactly one key element and one value element, the getters return the instances created by the first call, and the value element's rule count is unchanged by the second call.
- AC-07: `AppSettingWriter::delete()` on a key whose raw `app_settings` row holds an empty string returns `true`, removes the row and writes one log entry.
- AC-08: `AppSettingWriter::delete()` without an open transaction throws `DBHelper_Exception`.
- AC-09: The v7.9.0 changelog section contains one `Connectors::createConnector()` cache line, describes `deleteMany()` as returning the deleted names, mentions the `build()` idempotency, key escaping and the stale-selection message, and keeps its `WIP; UNRELEASED` marker.
- AC-10: `docs/agents/project-manifest/testing.md` lists the "Counting collection rows" pattern under `## Reusable test patterns`.
- AC-11: Against the step 1 baseline, `composer test` shows no new failures or errors and unchanged warning, deprecation, notice, skip and incomplete counts; `composer analyze` is clean with `phpstan-baseline.neon` unchanged.
- AC-12: When `deleteMany()` returns no names, `AppSettingsDevelMode::handle_multiDelete()` shows "No settings were selected." only for an empty selection, and "None of the selected settings exist anymore." for a non-empty selection.

## Testing Strategy

Unit tests in the existing AppSettings test classes cover every behavioural change in the writer and the form, using the module's transaction-plus-`cleanUpTables()` isolation and `countRecords()` for exact log counts. The devel screen cannot run in CLI, so its three edits (name from the result, escaping through `escapeKey()`, zero-deleted wording) are verified by PHPStan, by code review against AC-04, AC-05 and AC-12, and by the browser check after the run. A full-suite and static-analysis comparison against a baseline captured before any change closes the run.

## Test Plan

- `AppSettingsEditFormTest::test_process_rejectedValueStoresNothing` (modified) — zero message-log rows via `countRecords()`; run in isolation and in the directory — AC-01, AC-02
- `AppSettingWriterTest::test_delete_missingKeyIsNoOp` (modified) — `countRecords()` is 0 after the no-op delete — AC-02
- `AppSettingWriterTest::test_delete_existingKeyReturnsTrue` (modified) — `countRecords()` 1 after write, 2 after delete — AC-02
- `AppSettingWriterTest::test_deleteMany_returnsDeletedNames` (renamed from `test_deleteMany_countsDeleted`) — returns the two existing names in input order, skips the missing one; `countRecords()` 4 — AC-03, AC-02
- `AppSettingWriterTest::test_deleteMany_duplicateNameListedOnce` (new) — `[key, key]` returns `[key]`, one delete log entry — AC-03
- `AppSettingsEditFormTest::test_build_isIdempotent` (new) — repeated `build()` keeps one element per name, stable getter instances, and an unchanged `getRules()` count on the value element — AC-06
- `AppSettingWriterTest::test_delete_storedEmptyStringIsDeleted` (new) — raw `''` row deleted, `true` returned, one `deleted` log entry (no old-value assertion; see step 6) — AC-07
- `AppSettingWriterTest::test_delete_requiresTransaction` (new) — `DBHelper_Exception` without a transaction — AC-08
- `composer analyze` at step 4 and step 8 — `deleteMany()` return type consistent at the screen call site — AC-04
- Code review of `AppSettingsDevelMode` — single-key name from the result, `count()` for several, all three key placements routed through `escapeKey()` and no other `htmlspecialchars()` call in the file, the wording chosen by `$ids === array()` in the fall-through after both redirect branches — AC-04, AC-05, AC-12 (the screen cannot be executed in CLI; browser check in Human Action 1)
- Review of `changelog.md` and `docs/agents/project-manifest/testing.md` against step 7 — AC-09, AC-10
- Full `composer test` and `composer analyze` compared with `/Users/smordziol/Webserver/Workspaces/hcp-platform/STABLE/.baselines/connectors-write-requests-rework-5/` — AC-11

## Documentation Updates

- `changelog.md` — v7.9.0 section: merged `createConnector()` line; `deleteMany()` returns names; `build()` idempotent, key escaping and the stale-selection message in the devel screen (step 7).
- `docs/agents/project-manifest/testing.md` — new "Counting collection rows" bullet under `## Reusable test patterns` (step 7).
- `src/classes/Application/AppSettings/AppSettingWriter.php` — `deleteMany()` docblock (step 3).
- `src/classes/Application/AppSettings/Admin/AppSettingsEditForm.php` — `build()` docblock (step 5).
- No README change: the AppSettings module has no README, and neither `deleteMany()` nor `AppSettingsEditForm` is mentioned in other Markdown docs. CTX regeneration (`.context/`) happens in the release flow.

## Deferred Items

| # | Deferred Item | Origin | Reason Deferred | Notes |
|---|---------------|--------|-----------------|-------|
| 1 | `write()` reports "added" for a key whose raw row holds `''`, while `delete()` treats it as existing | rework-4 synthesis, WP-004 (Reviewer, QA) | Pre-existing semantics of `DriverSettings::exists()`; changing them is a behaviour decision, not a release blocker | Reconsider together with how `DriverSettings` treats empty values. |
| 2 | Enforce `validateValue()` inside `write()` | rework-4 synthesis, WP-004 (Security, low) | Changes the writer's contract (reject or throw); the form gate already covers the only UI path | Reconsider when a second write path uses the writer. |
| 3 | SQL-string assertion for the opted-in tie-breaker `ORDER BY` | rework-4 synthesis, WP-005 (QA, Reviewer, low) | SQL text assertions are brittle; no API impact | Reconsider if the tie-breaker is adopted by more collections. |
| 4 | Tidy TODO stubs and untyped docs in `Application_Messagelogs_FilterCriteria` | rework-4 synthesis, WP-005 (Developer, low) | Cosmetic; no behaviour impact | Fold into the next plan touching the message log. |
| 5 | Adopt `isPrimaryKeyTieBreakerEnabled()` in other date-sorted collections (e.g. changelogs) | rework-4 synthesis, Next Steps | New scope beyond this lineage | Candidate for a separate small plan. |
| 6 | General test-isolation fix for collection memo caches | DT-001, `docs/agents/deferred-topics.md` | Harness redesign; step 2 removes the only symptom found in this lineage | Step 2's finding is evidence for DT-001: the message log is a second affected collection. |
| 7 | Admin-screen test harness (redirect and rendering of `AppSettingsDevelMode`) | rework-4 synthesis, out-of-scope | Outside the blast radius; covered by Human Action 1 | — |

## Risks & Mitigations

| Risk | Mitigation |
|------|------------|
| **The memo hypothesis is wrong and rows really leak** | Step 2's fallback keeps relative assertions with `countRecords()` and records the observed counts as a high-priority synthesis item; no user involvement needed. |
| **A consumer outside the framework relies on `deleteMany()` returning `int`** | None found in `hcp-editor`; the method is unreleased, and the changelog documents the shape before the tag. |
| **Double escaping if `t()` or the message layer escapes later** | Neither escapes today (verified in `Skeleton::redirectWithSuccessMessage()`); the browser check in Human Action 1 would show `&lt;` literally if that changed, and the fix is then confined to `escapeKey()`. |
| **The baseline is taken after a change has started** | Step 1 has no dependencies and is ordered first; step 8 names it as its input. |
| **Concurrent edits to `AppSettingWriterTest.php` in steps 2, 3 and 6** | Dependencies note sequential edits; a single standalone session performs them in order. |

## Recommended Workflow
- **Workflow:** standalone
- **Rationale:** Six small, well-understood changes inside one module of one repository, with the patterns already established by rework-4; a single developer session with self-review and the baseline exit gate suffices.
