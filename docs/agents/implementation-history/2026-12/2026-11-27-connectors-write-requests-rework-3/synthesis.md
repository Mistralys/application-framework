# Synthesis: Connectors Write Requests - Rework 3

### Outcome Summary

Every change made through the developer app settings screen is now recorded in the persisted message log with user and old/new values for boolean, integer and float settings, and boolean and numeric values are validated, so a mistyped TLS kill-switch value is rejected and enabling the switch is logged as a warning. The Connectors method registry gained HEAD, the connector factory shares one instance per resolved class, and the TLS log line is single-sourced in TLSSettings with the trust-boundary reasoning documented. All five work packages passed every stage; the full suite (1757 tests), PHPStan and the live-http group were green, but the devel screen itself was verified by source inspection only.

### Metrics

| WP | Title | Stages passed | Tests | Security issues |
|---|---|---|---|---|
| WP-001 | Add HEAD to the Connectors method registry | 5/5 | Connectors 150 OK; live-http 33 OK | n/a |
| WP-002 | Connector factory caches by resolved class | 5/5 | Connectors 150 OK | n/a |
| WP-003 | Single-source TLS log text, document trust boundary | 5/5 | Connectors 150 OK | 0 |
| WP-004 | Audited and validated app-setting writes | 6/6 | Full suite 1752 OK | 0 |
| WP-005 | ProblemDetail test gaps and exit gate | 4/4 | Full suite 1757 OK; live-http 33 OK | n/a |

- Exit gate: composer test 1757 tests, 0 failures; composer analyze clean with phpstan-baseline.neon unchanged; live-http group OK. No baseline worktree was needed because the gate had zero failures.
- Failed pipelines: none. Blockers: none. Security findings: none above Low.
- Coverage percentage was not recorded.

### Strategic Recommendations

- Declarative opt-in flags on registry definitions (`warnWhenEnabled` on `AppSettingDef`) keep generic services such as `AppSettingWriter` free of setting-specific constants. Reuse for other behaviours that depend on a single setting.
- Single-source log and message text on the owning value object (`TLSSettings::describe()` plus the warning constant) so tests assert through the same accessors and the format is pinned once.
- Echo endpoints that report received request facts in `X-Echo-*` headers make bodyless verbs (HEAD, and later OPTIONS) verifiable in live tests.
- Placing audit and validation in a testable service with a separate form-binding class makes the "rejected value is not stored" guarantee testable at the rule level, and lets a future API or CLI write path reuse it.
- Trust-boundary decision for `TLSSettings::fromArray` rests on the premise that restored requests are never re-sent. Any change that re-sends a restored request must revisit it (recorded in the Connectors README).

### Code Insights

**Developer**
- WP-001 (low): `tests/application/config/test-cas-config.php` double-define of `TESTS_CAS_FIELD_*` prints PHPStan warnings; will be an error in PHP 9. Guard with `defined()` or `require_once`.
- WP-003 (low): `bool2string()` is a global function; a `use function` import breaks at runtime and in PHPStan, so call it unqualified.
- WP-004 (medium decision): message-log wording is plain English (not translated) as it is an audit record; writing the same value again is logged as "changed".
- WP-004 (low decision/debt): deleting a non-existent key is still logged as a deletion. Messagelogs default sort is date only, so same-second entries have no stable order. Other callers of `AppSettingsFilterCriteria::addSetting/deleteSetting` remain unaudited by design.
- WP-005 (low decision): the cachesNull test starts from an empty problem+json body so it fails without caching.

**QA**
- WP-002 (low coverage-gap): no test that an unknown ID leaves the cache empty or that different constructor arguments yield distinct instances.
- WP-003 (low coverage-gap): no negative assertion that the disabled-verification warning is absent when verification is on.
- WP-004 (medium coverage-gap): `AppSettingsDevelMode` (validation gate, write/delete wiring, added/overwritten message) has no automated test and was not browser-tested.
- WP-004 (low edge-case): integer validation accepts arbitrarily long digit strings; float accepts forms like `1e3`; unchanged-value and missing-key log behaviour untested.

**Reviewer**
- WP-001 (low): the TESTS_CAS_FIELD_* warning noted as maintainability debt.
- WP-002 (low): FQCN spelling variants (leading backslash, case) could still split the factory cache.
- WP-004 (low): `AppSettingDef` public properties could be made private with the getters as a later cleanup; consider a screen-level test.

**Release Engineer**
- All WPs join the existing v7.9.0 WIP changelog entry (last tag 7.8.0); no version field in composer.json.

**Documentation**
- WP-001 (low doc-stale): generated `module-glossary.md` and `modules-overview.md` omit HEAD until `composer build` runs at release.

### Deferred & Follow-Up Items

| Source | Agent | Item | Type / Priority |
|---|---|---|---|
| WP-001 | Release Engineer | Human action: migrate the Editor's `MailsCheckURLs` to use HEAD (stays in hcp-editor) | out-of-scope, planned follow-up |
| WP-001/WP-004 | Release Engineer | Human actions at release: run `composer build` to regenerate `modules-overview.md` and `module-glossary.md`, finalize the WIP changelog marker, tag 7.9.0 | deferred, low |
| WP-001 | Developer/QA/Reviewer | Fix `TESTS_CAS_FIELD_*` double-define warning in `tests/application/config/test-cas-config.php` | deferred, low |
| WP-002 | QA | Tests for empty cache on unknown ID and distinct instances per constructor arguments | deferred, low |
| WP-002 | Reviewer | Normalize FQCN spelling variants (leading backslash, case) in the factory cache key | deferred, low |
| WP-003 | QA/Reviewer | Add negative assertion for the disabled-verification warning when verification is on | deferred, low |
| WP-004 | QA/Reviewer | Screen-level test for `AppSettingsDevelMode` (gate, write/delete wiring); manual browser check of the screen | deferred, medium |
| WP-004 | QA | Integer overflow and float exponent handling in `validateValue()` | deferred, low |
| WP-004 | Developer | Stable ordering for message-log entries created in the same second | deferred, low |
| WP-004 | Developer | Other callers of `AppSettingsFilterCriteria::addSetting/deleteSetting` remain unaudited | out-of-scope (by design) |
| WP-004 | Reviewer | Make `AppSettingDef` public properties private | deferred, low |
| WP-001 | Planner (plan) | `OPTIONS` method has no consumer and stays out | out-of-scope |
| WP-004 | Planner (plan) | Knowledge Base Reconciliation row (insight 97f39643) is run by the Ledger Knowledge Curator | deferred |

### Next Steps

- Run the release flow: `composer build`, finalize the v7.9.0 changelog, tag 7.9.0.
- Migrate the Editor's `MailsCheckURLs` to the new HEAD support in hcp-editor.
- Manually verify the devel app settings screen in a browser (invalid boolean rejected and not stored, kill-switch enable logged as a warning), or add a screen-level test.
- Clear the low-priority test-coverage and `TESTS_CAS_FIELD_*` debt in a small cleanup plan.
- Have the Ledger Knowledge Curator run the pending reconciliation of insight 97f39643.
