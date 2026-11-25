# Synthesis: Connectors Write Requests - Rework 1

### Outcome Summary

The 11 remaining legacy Connectors classes were moved into the Connectors namespace with a hard rename, and a Rector class map and config were shipped in tools/rector/ so consumers can migrate with one command. TLS certificate verification is now on by default through two new app settings and a TLSSettings object, an immutable RFC 9457 ProblemDetail type is exposed on responses and exceptions, and request timing is readable after transport failures. The four deferred QA gaps are closed and a CurlAdapter upstream guard test was added. All 10 work packages passed every stage, with one QA rework on WP-005. Generated .context docs still show legacy names, and the Editor migration and the 7.9.0 tag are left for later.

### Metrics

- Work packages: 10 of 10 COMPLETE, all active stages PASS (10/10 with all stages passed, 0 missing).
- Rework: one cycle, on WP-005. QA failed because three required `test_tls_*` tests were missing. They were added and QA passed on the second run.
- Exit gate (WP-010): `composer test` 1706 tests OK, live-http 31 tests OK, `composer analyze` clean with `phpstan-baseline.neon` unchanged and empty. No new failures against the HEAD-worktree baseline.
- Per-WP test counts reported by QA: WP-002 841 (Connectors, Ajax, Media/API, API suites), WP-003 101, WP-004 102, WP-005 116, WP-006 101 (ProblemDetailTest 19), WP-007 116, WP-008 101, WP-009 31 (live-http), WP-010 1737 across the combined runs.
- Security audits (WP-004, WP-005, WP-006, WP-007): 0 issues each, with no Critical, High or Medium findings.
- Code review: 0 blocking issues across all WPs.
- Coverage percentages were not recorded in the ledger.

### Strategic Recommendations

- **Namespace-migration guard pattern (WP-002, Reviewer).** `NamespaceMigrationTest` checks that map targets exist, sources are gone, there are no duplicate targets and all module files are namespaced. It is reusable for any future legacy-to-namespace rename.
- **Upstream-contract guard (WP-010, Reviewer).** A reflection-based default-suite test, with a shared hint constant naming the workaround and the README section, protects subclass workarounds against silent vendor renames. It also fits other vendor workarounds.
- **Lenient-parse value object (WP-006, Reviewer).** Parsers for remote documents should return null instead of throwing and should check the object notation before decoding. `ProblemDetail` is the model.
- **Rector class-map convention.** One map file plus one config per migration, named per version, is the documented convention in `tools/rector/`. The Rector config was also used by the framework on itself.
- **Secure by default with per-environment remedies.** TLS verification is on by default, and the TLS state is part of the cache hash, so an unverified cached response cannot satisfy a verifying request.

### Code Insights

**Developer**
- WP-001: Rector does not rewrite the bare `use Connectors;` import (short name unchanged) or string-literal class references.
- WP-002: `RenameClassRector` without `importNames` leaves `use Legacy;` lines and writes inline FQNs, so a scripted cleanup pass was needed. BaseConnector keeps the `'Connectors_Connector_%s_Method_%s'` legacy lookup string for consumer classes the framework does not own.
- WP-003: `requireResponse()` now has no callers, and its exception construction duplicates `requireSendAttempted()`.
- WP-005: There is no injectable settings seam on `BaseRequest`, so `test_tls_appSettingDisabled` injects a `TLSSettings` subclass by reflection and the real boot-constant path is not covered end to end.
- WP-007: `ConnectorException::getProblemDetail()` re-parses on each call; only `ConnectorResponse` caches.
- WP-009: The echo endpoint blanks `body` for non-UTF-8 payloads; `bodyBase64` is the lossless field.

**QA**
- WP-002: No test targets `createConnector()`/`connectorExists()` short-ID resolution through the `'Connectors_Connector_'` prefix beyond existing coverage.
- WP-004: The setter round-trip is untested because boot defines cannot change after boot.
- WP-006: A UTF-8 BOM-prefixed problem body returns null and is untested.
- WP-007: There is no test for malformed JSON under a `problem+json` content type.
- WP-009: No test asserts that `body` is blanked for non-UTF-8 payloads.
- WP-010: The guard tests are structural only; a `CURLOPT_POSTFIELDS` conflict is only detectable through the live-http group.

**Reviewer**
- WP-003: Possible shared exception factory, or removal of the unused `requireResponse()`.
- WP-005: `getSource()` reflects only the verify policy, not the CA file origin.
- WP-008: Fix applied: the shadowed loop variable in `RequestTest::test_setHTTPMethod_unsupported` was renamed.

**Security Auditor**
- WP-005: Serialized payloads are trusted for `tlsVerify`/`tlsCAFile`, which is fine while server-side only.
- WP-007: `ProblemDetail::getUserMessage()` returns untrusted remote text that callers must escape on render.

**Documentation**
- WP-010: The class-file count is duplicated across several documents and drifts after each namespace migration; consider referencing constraints.md as a single source.

### Deferred & Follow-Up Items

- **Deferred** (WP-002, Developer, Reviewer, Release Engineer, Documentation): regenerate `.context/modules/connectors` and `.context/modules/api` with `composer build`, because they still show legacy class names. This is left to the release flow on main.
- **Out-of-scope** (WP-005 and WP-002 notes): the Editor's migration (running the Rector map over about 50 files, and its own `Connectors_Connector_*` classes) and the removal of its `ssl_verify_*` overrides in `BaseComaWriteMethod.php` and `MailsCheckURLs.php`. The Editor must migrate before consuming 7.9.0.
- **Out-of-scope** (WP-006 note): moving the Editor's `ComaErrorResponse` and `PigeonErrorResponse` onto `ProblemDetail`.
- **Deferred** (Release Engineer, WP-002 and WP-010): tagging 7.9.0 and removing the WIP marker from the changelog is a human action at release time.
- **Deferred, low priority** (WP-005, Developer, Reviewer): add a settings-provider seam to `BaseRequest` so the real AppConfig TLS path can be tested end to end.
- **Deferred, low priority** (WP-003, Developer, Reviewer): remove the unused `requireResponse()` or extract a shared exception factory.
- **Deferred, low priority** (WP-007, Developer, QA, Reviewer): cache `ConnectorException::getProblemDetail()` if it becomes hot, and add a malformed-JSON `problem+json` test.
- **Deferred, low priority** (WP-006, QA): add a test for BOM-prefixed problem bodies.
- **Deferred, low priority** (WP-002, QA): add a dedicated test for `createConnector()`/`connectorExists()` resolution through the legacy prefix.
- **Deferred, low priority** (WP-010, Documentation): reduce duplication of the class-file count across AGENTS.md, project-manifest README.md and context-documentation.md.

### Next Steps

- Run `composer build` at release time to regenerate the CTX documentation, then tag 7.9.0 and finalize the changelog entry.
- Plan the Editor migration: apply `tools/rector/connectors-v7.9-rename.php`, fix the bare `use Connectors;` imports and string references by hand, and decide the TLS stance per environment (CA file preferred over disabling verification).
- Consider moving the Editor's `ComaErrorResponse` and `PigeonErrorResponse` onto `ProblemDetail`.
- Pick up the low-priority test and seam items above in a small hardening plan.
