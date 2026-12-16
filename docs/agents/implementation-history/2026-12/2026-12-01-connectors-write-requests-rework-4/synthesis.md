# Synthesis: Connectors Write Requests - Rework 4

### Outcome Summary

The remedial rework closed all seven work packages in the application framework. It removed the PHPStan CAS constant redefinition warning, made the connector factory cache key canonical, added the missing TLS negative test, and tightened AppSettingWriter (integer range check, honest unchanged-write wording, no-op delete of missing keys, deleteMany). It also gave the message log a stable order through an opt-in primary-key tie-breaker in DBHelper, made AppSettingDef properties private (a breaking change documented under v7.9.0 WIP), and extracted the devel screen's edit form into a tested AppSettingsEditForm. The exit gate passed with no new failures against a worktree baseline; known limitations are a non-idempotent form build and unproven necessity of the tie-breaker in the same-date tests.

### Metrics

- Work packages: 7 of 7 COMPLETE; all pipeline stages PASS (no rework cycles, revision 0 everywhere).
- Code review: 0 blocking issues in every WP. Security audits (WP-004, WP-005, WP-007): 0 issues, sign-off PASS.
- Tests (QA): WP-002 Connectors 159 OK; WP-003 40 OK; WP-004 28 OK; WP-005 235 OK (DBHelper 86, Messagelogs 4, Media 145); WP-006 24 OK.
- Exit gate (WP-007): baseline from a temporary worktree on HEAD 99884b24 was 1757 tests OK. Post-change is 1778 tests OK (21 new), with identical warnings (3), deprecations (3), notices (72), skips (3) and incompletes (2). `composer analyze` is clean with `phpstan-baseline.neon` unchanged, and the "already defined" warning is gone. The live-http group ran and passed.
- Mutation checks by QA: WP-002 (ReflectionClass line) and WP-007 (isFormValid gate) both caught by the new tests.
- Failures, blockers and security concerns: none.

### Strategic Recommendations

- Load-last, `defined()`-guarded stub file for optional user-owned config constants (WP-001); changing the `.dist` file cannot repair existing local copies.
- Test-only subclass exposing protected static state (`InspectableConnectors`) instead of adding production API (WP-002).
- Opt-in hook in a shared base class (`isPrimaryKeyTieBreakerEnabled()`) lifts duplicated logic without changing the SQL of every collection; any date-sorted collection can adopt it (WP-005).
- Extract the form, validation gate and write out of admin screens into a testable class: screens end in `Application::redirect()`, which exits in CLI and so cannot be tested (WP-007).
- Take exit-gate baselines from a temporary worktree on the base commit, not from a run taken mid-plan (WP-007).

### Code Insights

**Developer**
- WP-005: Media ORDER BY changed only in identifier quoting (`media`.`media_id`). `Application_Messagelogs_FilterCriteria` still has TODO stubs in `_registerStatementValues()` and `_registerJoins()` and untyped `selectCategory()`/`selectType()` docs.
- WP-004: asserting on "changed." matches "unchanged."; the test asserts on "] changed" instead.
- WP-007: `AppSettingsEditForm` getters lazily call `build()`, and a second `build()` would duplicate elements. Message-log rows leaked across tests despite `cleanUpTables` in an open transaction (4 rows in a directory run, 0 in isolation), so the rejection test compares before and after counts (medium). Running `composer dump-autoload` in a worktree with a symlinked vendor rewrote the main checkout's autoload paths, which had to be regenerated.

**QA**
- WP-002: the spelling-variants test depends on calling the canonical spelling first (case-sensitive classmap autoloader).
- WP-004: no test covers `delete()` on a key stored as an empty string (the `recordExists()` fallback case) or the transaction-required guard for `delete()`.
- WP-005: the same-date tests may pass even without the hook if MySQL returns ties in primary-key order; a SQL-string assertion on the opted-in ORDER BY would be stronger.
- WP-007: `handle_multiDelete` names `$ids[0]` for a count of 1, which can mismatch with duplicate or unknown IDs; the cleanUpTables leak (medium); the `build()` double-call case is unguarded.

**Reviewer**
- WP-004: `write()` reports "added" for a stored empty string while `delete()` handles it (pre-existing asymmetry).
- WP-007: consider a build-once guard and having `deleteMany()` return the deleted keys.

**Security Auditor**
- WP-004: `validateValue()` is not enforced inside `write()` (low hardening).
- WP-007: unescaped key in redirect messages, pre-existing and reachable only with the devel right (low).

**Release Engineer**
- `changelog.md` carries two near-duplicate `Connectors::createConnector()` cache lines.
- Breaking change: `AppSettingDef` properties are private against released 7.8.0.

### Deferred & Follow-Up Items

- **Deferred** (WP-007, QA and Developer, medium): investigate why message-log rows leak across tests despite `cleanUpTables` inside an open transaction. Once fixed, tighten `test_process_rejectedValueStoresNothing` to assert zero.
- **Deferred** (WP-007, Reviewer and QA, low): make `AppSettingsEditForm::build()` idempotent, and have `deleteMany()` return the deleted keys so `handle_multiDelete` names the right key.
- **Deferred** (WP-004, QA and Reviewer, low): add tests for `delete()` of an empty-string-stored key and for the transaction guard of `delete()`; the `write()` "added" versus `delete()` asymmetry for stored empty strings.
- **Deferred** (WP-005, QA and Reviewer, low): add a SQL-string assertion for the opted-in tie-breaker ORDER BY.
- **Deferred** (WP-004, Security, low): consider enforcing `validateValue()` inside `write()`.
- **Deferred** (WP-007, Security, low): escape the setting key in devel-screen redirect messages.
- **Deferred** (WP-005, Developer, low): tidy the TODO stubs and untyped docs in `Application_Messagelogs_FilterCriteria`.
- **Deferred** (WP-007, Release Engineer, low): merge the two near-duplicate createConnector changelog lines when the v7.9.0 entry is finalized.
- **Out-of-scope** (WP-007, plan Human Action 1): the screen's redirect and rendering remain untested; a browser check is a manual step. A general admin-screen test harness was rejected as out of the plan's blast radius.
- **Out-of-scope** (Release Engineer, human action): finalize the v7.9.0 changelog entry and tag the release; CTX regeneration (`composer build`, `.context/`) happens in the release flow on main.

### Next Steps

- The user finalizes the v7.9.0 changelog (WIP marker, duplicate lines) and tags the release.
- The Planner can seed a small hardening cycle from the deferred list: the test-harness cleanUpTables leak first, then the `build()` idempotency and `deleteMany()` returning keys, then the extra writer and tie-breaker test guards.
- Consider adopting `isPrimaryKeyTieBreakerEnabled()` in other date-sorted collections (e.g. changelogs).
