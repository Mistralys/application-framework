# Synthesis: Connectors Write Requests - Rework 5

### Outcome Summary

Closed the six deferred rework-4 items of the Connectors write-requests lineage ahead of the v7.9.0 release. Message-log test counts now use countRecords(), the unreleased deleteMany() returns the names it deleted, the devel screen escapes setting keys and reports stale selections, AppSettingsEditForm::build() is idempotent, and delete() has coverage for its fallback and guard. The exit gate showed no regressions against the baseline. One misleading constant (AppSettingsFilterCriteria::COL_ROLE) was found and left for follow-up, and the devel screen's escaping has no automated test.

### Metrics

All 6 work packages completed with every pipeline stage passing (0 missing stages).

| Measure | Baseline (WP-001) | After (WP-006) |
|---|---|---|
| Tests | 1778 | 1782 (+4 as planned) |
| Assertions | 5274 | 5292 |
| Failures / errors | 0 / 0 | 0 / 0 |
| Warnings / deprecations / notices | 3 / 3 / 72 | 3 / 3 / 72 |
| Skipped / incomplete | 3 / 2 | 3 / 2 |
| PHPStan errors | 0 (2286 files) | 0 (2286 files) |

- phpstan-baseline.neon unchanged.
- Security audit (WP-004): 0 issues; stored-XSS vector via setting keys closed.
- Code review: 0 blocking findings across all WPs.
- No failed metrics, blockers or security concerns.

### Strategic Recommendations

- The rework-4 "leak" was a stale getAll() memo on the shared AppFactory message-log instance, not leaked rows. Use countRecords() with absolute values for row counts; this is now documented in testing.md ("Counting collection rows").
- Changing an unreleased API (deleteMany()) before the tag costs one changelog line, not a breaking-change entry. Prefer such fixes before the release cut.
- Escaping at the point of output in one private helper (escapeKey) keeps flags in one place without changing message-layer behaviour for other screens.

### Code Insights

**Developer**
- WP-003: wrapped deleteMany() in count() in AppSettingsDevelMode as a temporary shim until WP-004 (decision).
- WP-006: the raw-row insert uses Application_Driver_Storage_DB::COL_ROLE (data_role), because AppSettingsFilterCriteria::COL_ROLE ('role') names a non-existent column (medium; debt).

**QA**
- WP-004: AppSettingsDevelMode redirect/escaping logic has no automated test because redirects exit in CLI; consider extracting message building into a testable method (low, coverage-gap).
- WP-006: old-value path for a stored '' on a registered logged-type key is deliberately uncovered per plan (low).
- WP-006: confirmed the misleading COL_ROLE constant (medium).

**Reviewer**
- WP-002: absolute countRecords() assertions plus the testing.md rationale form a durable reusable pattern (gold nugget).
- WP-006: COL_ROLE constant is wrong; fix or remove in a follow-up (medium).

**Release Engineer**
- WP-003/004/005: no version change; stays at v7.9.0 WIP (last tag 7.8.0). Tagging remains a user action.

**Documentation**
- WP-006: flagged the same COL_ROLE constant (low, doc-stale).

### Deferred & Follow-Up Items

- **Deferred** (WP-006, Developer/QA/Reviewer/Documentation, medium): Fix or remove AppSettingsFilterCriteria::COL_ROLE = 'role' (real column is data_role). Out of scope for this plan.
- **Deferred** (WP-004, QA, low): No automated test for AppSettingsDevelMode escaping and redirect messages; consider extracting message building into a testable method.
- **Out-of-scope** (WP-006, plan, low): Old-value path for a stored '' on a registered logged-type key is not covered by tests.
- **Out-of-scope** (WP-002, plan): Generic solution for DT-001 (hand-maintained cache list in the test harness) was rejected for this rework.
- **Human action** (WP-004, plan): Browser check of the devel screen messages (the screen cannot run in CLI).
- **Out-of-scope** (WP-003/004/005): CTX regeneration is left to the release flow on main; tagging v7.9.0 is a user action.

### Next Steps

- Perform the browser check of the AppSettingsDevelMode screen (single delete, bulk delete, stale selection, keys with HTML characters).
- Fix or remove the AppSettingsFilterCriteria::COL_ROLE constant.
- Tag and publish v7.9.0 after the browser check; the rework-4 and rework-5 changes are still uncommitted.
- Consider a testable seam for the devel screen's message building.
