# Synthesis: Connectors Write Requests - Rework 2

### Outcome Summary

The Connectors write-requests module was reworked: TLS defaults became injectable through a new interface with per-value source reporting, dead code was removed, problem-detail parsing became BOM-tolerant and cached on the exception, and test and documentation gaps were closed. A one-way runtime kill switch (app setting connectors_tls_verification_disabled) was added as an isolated final work package that can disable TLS verification without a deployment. All 9 work packages passed every stage with no security findings above Low; the exit gate passed (1732 tests, PHPStan clean, baseline unchanged, live-http passed).

### Metrics

| WP | Title | Stages passed | Tests (QA) |
|---|---|---|---|
| WP-001 | TLS defaults seam | 6/6 | 132 pass |
| WP-002 | RecordingRequest constructor injection | 4/4 | 133 pass |
| WP-003 | Remove dead requireResponse() | 5/5 | 132 pass |
| WP-004 | ProblemDetail BOM tolerance | 6/6 | 132 pass |
| WP-005 | ConnectorException caching | 5/5 | 132 pass |
| WP-006 | Coverage gaps (short-ID factory, body blanking) | 4/4 | 151 pass (incl. live-http) |
| WP-007 | README certificate trust | 1/1 | n/a |
| WP-008 | Manifest docs single-source count | 1/1 | n/a |
| WP-009 | Runtime TLS kill switch and exit gate | 6/6 | 1732 pass, 0 fail |

- Exit gate: full `composer test` 1732 tests, 0 failures (only pre-existing warnings/notices); `composer analyze` clean; `phpstan-baseline.neon` unchanged; live-http group passed (31 tests); `composer build` not run, `.context/` untouched.
- Security audits (WP-001, WP-004, WP-009): 0 Critical/High/Medium issues.
- Code reviews: 0 Blocking, 0 Fix-Forward, 0 Documentation-Forward across all WPs.
- Failed metrics / blockers: none.

### Strategic Recommendations

- Constructor-time collaborator injection for a factory invoked from a parent constructor (property set before `parent::__construct()`, documented rationale) avoids both reflection and test-double mutators; reusable for other test doubles (Reviewer gold nugget, WP-002).
- Decorator with lazy, memoized, fail-secure resolution keeps weakening controls one-way, testable and out of value objects (WP-009). Wiring only in `BaseRequest::createTLSSettings()` keeps `TLSSettings` and `AppConfigTLSDefaults` free of driver/database references.
- Isolating the weakening control in its own WP with security-audit and code-review stages made it reviewable independently of the seam.
- A single authoritative place for volatile figures (class-file count in constraints.md "Migration Status") stops documentation drift (WP-008).

### Code Insights

**Developer**
- WP-001: StaticTLSDefaults is non-final so tests can subclass it to vary source strings.
- WP-002: The ReflectionProperty import was kept because `getPostParams()` still uses it for postParams; log test enables logging before creating the request because Loggable caches the logging state per instance.
- WP-005: Tests use a getProblemType() helper because PHPStan treats repeated getters as pure.
- WP-009: Logging inside the catch is itself guarded by a Throwable catch; the counting settings double is a named class (PHPStan rejects property access on anonymous subclasses); the end-to-end source assertion is conditional on the boot setting enabling verification.

**QA**
- WP-002: test_tls_logReportsBothSources is coupled to the log message format.
- WP-004: BOM-only, double-BOM and BOM+whitespace edges are untested.
- WP-005: Cached null result is not asserted.
- WP-006: No test for short ID vs fully qualified legacy class name instances.
- WP-001: createTLSSettings() override path and log line lacked a dedicated test (later covered by WP-002/WP-009).

**Security Auditor**
- WP-001: Low hardening observation on the `fromArray` override trust boundary.
- WP-009: Low observations: no audit trail for toggling the setting (A09); a createTLSSettings() override can bypass the switch (documented).

**Release Engineer**
- WIP v7.9.0 over tag 7.8.0 kept; tagging and removing the WIP marker are human actions.

**Documentation**
- WP-001: constraints.md TLS bullet does not mention the defaults seam; consider a pointer now that WP-009 landed.

### Deferred & Follow-Up Items

| Source | Agent | Item | Type / Priority |
|---|---|---|---|
| WP-009 | Security Auditor | Audit trail (log/event) when `connectors_tls_verification_disabled` is toggled | deferred, low |
| WP-001 | Security Auditor | Hardening of the `TLSSettings::fromArray` override trust boundary on serialized requests | deferred, low |
| WP-001 | Documentation | Add pointer to the defaults seam / kill switch in constraints.md TLS bullet | deferred, low |
| WP-004 | QA | Data-provider test for BOM edge cases (BOM-only, double BOM, BOM+whitespace) | deferred, low |
| WP-005 | QA | Assert cached null result is not re-parsed | deferred, low |
| WP-006 | QA | Test short ID vs fully qualified class name instance behaviour | deferred, low |
| WP-002 | QA/Reviewer | Log-format-coupled assertion may need updating if the log message changes | follow-up, low |
| WP-009 | Release Engineer | Tag 7.9.0 and remove WIP marker; regenerate `.context/` in the release flow on main | human action |
| WP-009 | Implementation | Kill switch does not reach clients bypassing BaseRequest (DeepL SDK, direct HTTP_Request2 in hcp-editor); out-of-scope, documented in README | out-of-scope |

### Next Steps

- Release: tag 7.9.0, remove the WIP marker, regenerate CTX on main.
- Decide on the audit trail for kill switch toggling and the constraints.md pointer.
- Optionally add the low-priority QA edge-case tests listed above.
- Consider whether hcp-editor code that disables `ssl_verify_*` itself should move to the Connectors TLS settings.
