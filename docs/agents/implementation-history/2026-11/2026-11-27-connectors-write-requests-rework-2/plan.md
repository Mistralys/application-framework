# Plan

## Plan Audit Cycles
- Audits: 1 (Sonnet 5.5 ×1) — Plan Auditor v1.14.0
- Architectural Reviews: 1 (Sonnet 5.5 ×1) — Plan Architect Reviewer v2.6.0

## Prior Project Context

- **Lineage:** `2026-11-23-connectors-write-requests` (PATCH/DELETE bodies, curl adapter fix) → `2026-11-25-connectors-write-requests-rework-1` (namespace rename + Rector map, TLS on by default, `ProblemDetail`, timing after transport failure). Both COMPLETE; all stages passed. This plan addresses the actionable items of the rework-1 synthesis (`docs/agents/implementation-history/2026-11/2026-11-25-connectors-write-requests-rework-1/synthesis.md`).
- **Strategic vision (mid-term):** improve test coverage, continue namespacing, stricter typing. Steps 1–12 are coverage, a test seam, small hardening fixes, or documentation in the freshly namespaced Connectors module. Step 13 is different in kind: it adds a security-relevant runtime control (the TLS kill switch) that can weaken transport security for every request. It was requested by the user and is deliberately isolated as its own stage so it can be reviewed and audited apart from the seam.
- **Standing rulings:** TLS verification on by default (Breaking-L); hard renames with a Rector map; RFC 9457 support lives in the framework. The Editor's migration and its `ComaErrorResponse`/`PigeonErrorResponse` move stay in the Editor's own plan.
- **Insights used:** `bb6c3a15-f456-41fd-aaef-2f8f7f4237c7` (TLS in the cache hash; no TLS settings seam) is the origin of step 1; `036a47bf-cce0-439f-8c8c-5908d08890e0` (a guard's blind spot is its scan scope) shaped the decision to single-source the class-file count instead of adding a doc guard; `ca436654-083a-4620-a12d-c67e9320ea1e` (Rector leftovers) is already reflected in `tools/rector/README.md` and needs no work.

## Knowledge Base Reconciliation

| Insight ID | Title | What the plan overtakes | Executed by |
|------------|-------|-------------------------|-------------|
| bb6c3a15-f456-41fd-aaef-2f8f7f4237c7 | Connectors: TLS verification state must be part of the request cache hash; BaseRequest has no settings seam for TLS tests | The claim "BaseRequest has no injectable settings provider, so test_tls_appSettingDisabled injects a TLSSettings subclass via reflection … a settings-provider seam is a deferred follow-up" no longer holds: step 1 adds `TLSDefaultsInterface` and `BaseRequest::createTLSSettings()`, and step 2 removes the reflection by passing test defaults to the `RecordingRequest` constructor. The cache-hash and serialized-trust parts stay accurate. | Ledger Knowledge Curator v1.4.2 (Targeted Reconciliation) |

## Summary

Rework of the Connectors write-requests project, addressing the actionable items in the rework-1 synthesis. Most of it is a low-risk hardening pass: an injectable TLS defaults seam so the app-setting fallback is testable without reflection, per-value source reporting for the TLS policy, removal of the dead `requireResponse()`, acceptance of BOM-prefixed problem bodies, and problem-detail caching on `ConnectorException`. It fills the open test gaps (BOM, malformed `problem+json`, short-ID connector creation, the echo endpoint's `body` blanking), documents the reusable patterns rework-1 produced, the escaping duty for `getUserMessage()` and the trust boundary of serialized requests, and reduces the class-file count to a single source. On top of that seam, and as a separately reviewable final stage, it adds a security-relevant feature the user requested: a runtime kill switch (a database-backed app setting) that turns TLS verification off without a deployment, so a rollout of the secure default can be undone immediately. The kill switch is one-way, is wired only in `BaseRequest::createTLSSettings()`, and keeps `TLSSettings` free of any driver or database dependency. Releasing 7.9.0, regenerating `.context/` on `main` and the Editor migration stay outside this plan (see Human Actions and Out of Scope).

## Architectural Context

- **Request layer** — `src/classes/Connectors/Request/BaseRequest.php` (abstract) owns sending, caching, timing and TLS. It builds a private `TLSSettings` inline in its constructor (L136) and applies it in the adapter configuration (L1022–L1033). Precondition helpers `requireResponse()` (dead) and `requireSendAttempted()` sit at L305–L346.
- **TLS policy** — `src/classes/Connectors/Request/TLSSettings.php` holds nullable per-request overrides and falls back to static `AppConfig::isConnectorsTLSVerifyEnabled()` / `AppConfig::getConnectorsTLSCAFile()` (boot constants, fixed after boot). `getSource()` reports only the verify flag's origin. `RequestSerializer` stores overrides only and restores them through the request's setters, onto the settings object the request's own constructor built.
- **Problem details** — `src/classes/Connectors/Response/ProblemDetail.php` (final, immutable, lenient parser). `ConnectorResponse::getProblemDetail()` caches with a resolved flag; `ConnectorException::getProblemDetail()` re-parses on each call.
- **Factory** — `src/classes/Connectors/Connectors.php` resolves short IDs through the `Connectors_Connector_` prefix in `createConnector()` and `connectorExists()`.
- **Test doubles** — `tests/application/assets/classes/TestDriver/Connectors/RecordingRequest.php` (overridable-seam double; no constructor of its own, inherits `BaseRequest::__construct()`), `LegacyNamingConnector.php` (legacy short-ID fixture). Live echo endpoint `tests/application/request-tests/endpoint-echo.php`.
- **App settings** — `src/classes/Application/AppSettings/AppSettingsRegistry.php` registers framework settings inline; `src/classes/Application/Driver/DriverSettings.php` reads the `app_settings` table; `DeeplHelper::isProxyEnabled()` is the precedent for a database setting overriding a boot constant, read at the service level.
- **Docs** — module README `src/classes/Connectors/README.md`; manifest `docs/agents/project-manifest/` (`constraints.md`, `testing.md`, `README.md`, `context-documentation.md`); `AGENTS.md`; `changelog.md` (7.9.0 WIP, Breaking-L).

## Approach / Architecture

1. **TLS defaults seam.** Extract the app-setting fallback behind a new `Connectors\Request\TLSDefaultsInterface` with four methods: `isVerifyEnabled(): bool`, `getCAFile(): string` (`''` = none), `getVerifySource(): string` and `getCAFileSource(): string`. The interface is symmetric: each value reports its own origin, so a later implementation (a kill switch today, a per-connector policy tomorrow) can name itself in the log for either value. The production implementation `Connectors\Request\AppConfigTLSDefaults` delegates to the existing `AppConfig` statics and reports `SOURCE_APP` for both. `TLSSettings` takes an optional third constructor argument `?TLSDefaultsInterface $defaults` (default: `new AppConfigTLSDefaults()`) and reads its fallbacks and fallback sources from it. `TLSSettings` stays a plain value object with no dependency on the application driver or the database. `BaseRequest` builds its settings through a new `protected function createTLSSettings(): TLSSettings`, following the project's overridable protected factory pattern; this factory is the single place where production wiring is decided.
2. **Test injection at construction time.** Because `createTLSSettings()` runs inside `BaseRequest::__construct()`, `RecordingRequest` receives its test defaults through an optional trailing constructor parameter, stores them before calling `parent::__construct()`, and its `createTLSSettings()` override uses them. Nothing is rebuilt after construction and no overrides need copying.
3. **Per-value source reporting.** Rename `TLSSettings::getSource()` to `getVerifySource()` and add `getCAFileSource()`; without a request override each delegates to the defaults. Both are unreleased API in WIP 7.9.0, so the rename costs nothing. The request log line reports both sources.
4. **Dead code.** Delete `BaseRequest::requireResponse()`; `requireSendAttempted()` remains the single "not sent yet" guard.
5. **Problem details.** `ProblemDetail::fromJSON()` strips one leading UTF-8 BOM before the object-notation check (RFC 8259 §8.1 permits ignoring it), in line with the lenient-parse contract. `ConnectorException` caches the resolved problem with a resolved flag, like `ConnectorResponse`, and clears it in `setResponse()` and `setConnectorResponse()`. `getUserMessage()` documents that its text is untrusted remote content.
6. **Coverage.** Add tests for every remaining gap the synthesis lists.
7. **Documentation.** Document the new seam, the sources, the escaping duty and the serialized-request trust boundary in the module README. Record the lenient-parse convention in `constraints.md` and the two guard patterns plus the constructor-time injection variant in `testing.md`. Single-source the class-file count in `constraints.md` and update the 7.9.0 changelog entry.
8. **Runtime kill switch (separate final stage).** `KillSwitchTLSDefaults` decorates any `TLSDefaultsInterface` and reads a boolean app setting from the existing `app_settings` store. When set, verification is off for every request without a request override. It can only disable. It resolves the setting lazily on first use and memoizes it for the lifetime of the instance, which is one request object, so `apply`, the log lines and the hash all see one consistent value and the database is read at most once per request. `BaseRequest::createTLSSettings()` returns `new TLSSettings(null, null, new KillSwitchTLSDefaults(new AppConfigTLSDefaults()))`. The switch is toggled in the existing developer app settings screen and takes effect for every request object created after the change. This stage owns its own tests and its own README and changelog lines, so it can be reviewed, audited and, if needed, rejected without touching the seam.

## Rationale

- The seam replaces a reflection write into a private property, which breaks silently on a rename, with the project's documented factory pattern. It also lets `TLSSettingsTest` cover the fallback branches (app setting off, app CA file set) that boot constants make unreachable today.
- An interface rather than a subclassable `TLSSettings` keeps the fallback logic (`override ?? default`, `''` → `null`, source reporting) in one tested place, while only the value source varies. Its consumers today are `AppConfigTLSDefaults` (production), `KillSwitchTLSDefaults` (production, step 13) and `StaticTLSDefaults` (tests). The anticipated growth is a per-connector TLS policy for the Editor's CoMa and Pigeon connectors, which today hard-code `ssl_verify_*` overrides. That connector-level hook itself is not built here (see Out of Scope).
- The interface is symmetric (`getVerifySource()` and `getCAFileSource()`) because an asymmetric contract would leave the CA origin hard-coded in `TLSSettings` as `SOURCE_APP`. The named growth path — a per-connector policy, or any decorator that substitutes a CA file — could then not report its own origin, and the request log would misattribute it. The cost is one method per implementation, each a one-line return or delegation.
- The kill switch exists because the Editor's production configuration lives in code (`Maileditor\Environments\ProdEnvironment`), so the boot setting cannot be changed without a redeploy. A one-way switch keeps the secure default authoritative: it can undo the rollout but never weaken an environment that already disabled verification by design, nor enable verification where an environment depends on it being off. Its consumer is the 7.9.0 rollout in the Editor; the precedent is the DeepL settings, which override boot constants through the same store.
- The kill switch is wired in `BaseRequest::createTLSSettings()` rather than as the hidden default of `TLSSettings`. This matches the DeepL precedent, which reads the setting at the service level, keeps the value object free of the application driver and the database, and keeps every existing `new TLSSettings()` in tests database-free. The factory is already the designated policy seam, so the production wiring has one named home.
- The kill switch stays a decorator rather than being folded into `AppConfigTLSDefaults`. The decorator lets `TLSKillSwitchTest` vary the inner defaults through `StaticTLSDefaults` (inner enabled, inner disabled), which is how the one-way rule is proven; folded into `AppConfigTLSDefaults`, the inner values would be the boot constants, and the "switch cannot enable" branch would be unreachable in tests — the very problem step 1 solves. It also keeps `AppConfigTLSDefaults` a pure boot-value reader.
- Memoizing the setting per instance keeps `isVerificationEnabled()`, `applyTo()`, the two log lines and `getHashData()` consistent within one request and bounds the database cost to one read per request object, while still taking effect on the next request object.
- Removing `requireResponse()` beats extracting a shared exception factory: with one remaining guard there is nothing left to share.
- Stripping a BOM is the lenient-parse contract applied consistently. The alternative, a test that pins `null` for a valid problem body, would document a defect.
- Caching on the exception is cheap and mirrors `ConnectorResponse`. Its value is consistency (`has` + `get` no longer parses twice), not measured load, and it carries invalidation so the setters cannot return stale data.
- `KillSwitchTLSDefaults::getInner()` exists for one consumer: the wiring test that proves `createTLSSettings()` wraps `AppConfigTLSDefaults`. It is a read-only accessor and adds no behaviour.

## Considered Alternatives

| Decision | Chosen Shape | Alternatives Considered | Trade-Off Summary |
|----------|--------------|-------------------------|-------------------|
| TLS test seam | `TLSDefaultsInterface` injected into `TLSSettings`, plus `BaseRequest::createTLSSettings()` factory | (a) Keep reflection; (b) static global override on `TLSSettings`; (c) only the `BaseRequest` factory, with test subclasses of `TLSSettings` | (a) breaks silently on renames; (b) leaks state between tests; (c) still forces tests to re-implement fallback logic in subclasses. The interface isolates only the value source. |
| Interface shape | Symmetric: values plus `getVerifySource()` and `getCAFileSource()` | (a) Values plus a verify source only, CA source hard-coded in `TLSSettings`; (b) one method returning a small `TLSDefaults` value object | (a) is cheaper by one method but leaves the CA origin unreportable for any implementation other than the boot settings; (b) is extensible but adds a type for four scalars. Symmetric accessors cost one line per implementation. |
| Test injection into `RecordingRequest` | Optional trailing constructor parameter, stored before `parent::__construct()` | (a) Post-construction setter that re-runs the factory and copies overrides; (b) public `BaseRequest::setTLSSettings()` | (a) puts override-copying logic into a test double, where a mistake silently weakens the tests relying on it; (b) grows the production API with a mutator no consumer needs. Constructor injection avoids the ordering problem entirely. |
| Runtime TLS off switch | One-way kill switch as a database app setting, a decorator over the boot-setting defaults, edited in `AppSettingsDevelMode` | (a) Boot setting only (redeploy); (b) two-way database setting overriding the boot setting in both directions; (c) dedicated admin screen with its own right | (a) cannot be undone quickly in the Editor, whose prod config is code; (b) could silently weaken or break environments configured on purpose; (c) is extra UI for a rare emergency action, and the user ruled the devel screen sufficient. |
| Kill-switch wiring | Constructed in `BaseRequest::createTLSSettings()`; `TLSSettings` defaults to plain `AppConfigTLSDefaults` | (a) Hidden default inside the `TLSSettings` constructor; (b) fold the setting read into `AppConfigTLSDefaults` | (a) makes a value object depend on the driver and the database and makes every `new TLSSettings()` in tests reach the DB; (b) removes a class but makes the one-way rule untestable against varying inner values. |
| Kill-switch read frequency | Lazy, memoized per `KillSwitchTLSDefaults` instance (one per request object) | (a) Read on every `isVerifyEnabled()` call; (b) process-wide static cache | (a) reads the DB several times per request and could give `applyTo()` and the hash different answers mid-request; (b) would stop the switch from taking effect in long-running processes. |
| Kill-switch delivery | Isolated final step 13, its own work package with its own tests and docs | (a) Interleaved with the seam (step 3 in the previous draft); (b) dropped in favour of redeploys | (a) forces a reviewer to accept the weakening control together with the seam; (b) contradicts the user's request. |
| Source reporting | `getVerifySource()` + `getCAFileSource()` | Keep `getSource()` and add a combined string such as "verify: request, CA: app" | Separate typed accessors are testable and loggable; a combined string invites parsing. The rename is free because 7.9.0 is unreleased. |
| `requireResponse()` | Delete | Shared private exception factory used by both guards | With no callers, a factory would keep dead API alive to share code with itself. |
| BOM-prefixed problem body | Strip one leading BOM, then parse | Pin current `null` behaviour with a test | RFC 8259 allows ignoring a BOM; returning `null` for a valid problem contradicts the class's lenient contract. |
| Exception problem cache | Resolved-flag cache, invalidated in both setters | Leave uncached; cache without invalidation | Uncached parses twice on `has`+`get`; caching without invalidation returns stale data after `setResponse()`. |
| CA certificate management | Machines' trust store by default; boot setting `APP_CONNECTORS_TLS_CA_FILE` per environment as the exception; stance documented in the README | UI-configurable CA store (database-backed, written to a cache file, merged with the system bundle, own right, expiry checks) | Managed clusters keep the trust store at infrastructure level (OPS), so a UI store would carry a lot of upkeep for a gap no known environment has. `TLSDefaultsInterface` keeps it possible later. |
| Class-file count | One authoritative figure in `constraints.md` "Migration Status"; other docs link to it without repeating the number | Guard test that checks the count in all docs; refresh all five places each release | A guard over prose (insight `036a47bf`) adds upkeep for a non-contract number; manual refresh is what drifted already. |

## Pattern Alignment

- Follows the **overridable protected factory pattern** (`docs/agents/project-manifest/testing.md` §"Reusable test patterns", `BaseAPIMethod::createRequestBodyReader()`) for `BaseRequest::createTLSSettings()`.
- Deliberate variation on that pattern's **injection mechanism**: the documented example injects through a `setXxx()` setter because `createRequestBodyReader()` is called lazily. `createTLSSettings()` is called from the constructor, so a setter would run too late; `RecordingRequest` takes the collaborator as an optional constructor parameter instead. Step 10 records this variant in `testing.md` so the next constructor-time factory follows it.
- Follows the **overridable-seam test double** (`tests/application/assets/classes/TestDriver/Connectors/RecordingRequest.php`) by extending that same fixture instead of adding a new one.
- Follows the **database setting over boot constant** precedent (`src/classes/DeeplHelper/DeeplHelper.php` L111–L119: `exists()` then `getBool()`, read at the service level) for the kill switch, and the **non-throwing log on failure** precedent (`RequestSerializer` → `AppFactory::createLogger()->logError()`) for an unreadable settings store.
- Follows the **resolve-once cache** in `src/classes/Connectors/Response/ConnectorResponse.php` (`problemDetailResolved`) for `ConnectorException` and for the kill switch's memoized setting.
- Follows the **lenient-parse value object** in `src/classes/Connectors/Response/ProblemDetail.php` (return `null`, never throw).
- New classes are namespaced under `Connectors\Request\` (constraints.md "Modern Convention"); `array()` syntax throughout; `composer dump-autoload` after adding files (AGENTS.md §4).

## Structural Improvements

| Structure | Observation | Decision | Reason |
|-----------|-------------|----------|--------|
| `src/classes/Connectors/Request/TLSSettings.php` | Fallback hard-wired to static `AppConfig` calls; untestable branches | Promoted to step 1 | Closes the synthesis's deferred seam item and removes reflection from tests. |
| `src/classes/Connectors/Request/TLSSettings.php` `getSource()` | Reports only the verify origin, not the CA file origin | Promoted to step 1 | Unreleased API; the misleading name would ship in 7.9.0 otherwise. |
| `src/classes/Connectors/Request/BaseRequest.php` constructor | `TLSSettings` built inline, no seam | Promoted to step 1 | Needed by the seam; matches the documented factory pattern; becomes the one place production TLS wiring is decided (step 13). |
| `tests/application/assets/classes/TestDriver/Connectors/RecordingRequest.php` | No way to supply collaborators that the constructor-time factory needs | Promoted to step 2 | Constructor-time injection avoids re-creating settings after construction. |
| `src/classes/Connectors/Request/BaseRequest.php` `requireResponse()` | Dead code duplicating `requireSendAttempted()` | Promoted to step 3 | No callers in the framework or the Editor; 7.9.0 is already Breaking-L. |
| `src/classes/Connectors/Response/ProblemDetail.php` `fromJSON()` | Rejects BOM-prefixed bodies | Promoted to step 4 | Contradicts the lenient contract. |
| `src/classes/Connectors/Connector/ConnectorException.php` `getProblemDetail()` | Re-parses each call, unlike `ConnectorResponse` | Promoted to step 5 | Consistency with the response; `has`+`get` double parse. |
| Class-file count in `AGENTS.md`, manifest `README.md`, `context-documentation.md`, `constraints.md` | Same figure in five places, drifts after each migration | Promoted to step 10 | Documentation already in the blast radius; rework-1 Documentation flagged it. |
| `src/classes/Application/AppSettings/AppSettingsRegistry.php` `registerItems()` | Hand-maintained list of framework settings | Rejected (reshape); one entry added in step 13 | Adding one entry follows the DeepL precedent; turning the list into self-registering modules is a separate refactor outside this plan's blast radius. |
| `src/classes/Connectors/Connectors.php` | Coverage gap only | Rejected (code); tests promoted to step 7 | The code is correct; only the short-ID `createConnector()` path is untested. |
| `src/classes/Connectors/Request/RequestSerializer.php` trust of `tlsVerify`/`tlsCAFile` | Restored without validation | Rejected (code); documented in step 9 | Acceptable while serialized requests stay server-side (Security Auditor, WP-005). A trust-boundary note costs less than signing payloads that never leave the server. |

## Detailed Steps

1. **Add the TLS defaults seam.**
   - New file `src/classes/Connectors/Request/TLSDefaultsInterface.php`: `interface TLSDefaultsInterface` with `isVerifyEnabled(): bool`, `getCAFile(): string` (`''` means no CA file), `getVerifySource(): string` and `getCAFileSource(): string` (human-readable origins of each value, for logging).
   - New file `src/classes/Connectors/Request/AppConfigTLSDefaults.php`: `final class AppConfigTLSDefaults implements TLSDefaultsInterface`, delegating to `AppConfig::isConnectorsTLSVerifyEnabled()` and `AppConfig::getConnectorsTLSCAFile()`; both source methods return `TLSSettings::SOURCE_APP`. No dependency on `Application_Driver` or the database.
   - `src/classes/Connectors/Request/TLSSettings.php`: constructor becomes `__construct(?bool $verify = null, ?string $caFile = null, ?TLSDefaultsInterface $defaults = null)`, storing `$defaults ?? new AppConfigTLSDefaults()`; `isVerificationEnabled()` and `getCAFile()` read their fallbacks from it. Add `getDefaults(): TLSDefaultsInterface`. Rename `getSource()` to `getVerifySource()`: `SOURCE_REQUEST` when the verify override is non-null, else `$defaults->getVerifySource()`. Add `getCAFileSource()`: `SOURCE_REQUEST` when the CA override is non-null, else `$defaults->getCAFileSource()`. Update the class docblock to name the interface instead of `AppConfig` as the fallback and to state that the class has no driver or database dependency. `fromArray()` keeps its signature, since `RequestSerializer` only reads overrides from it.
   - `src/classes/Connectors/Request/BaseRequest.php`: add `protected function createTLSSettings(): TLSSettings` (returns `new TLSSettings()` in this step; step 13 changes its body) with a docblock stating that it is called from the constructor, that it is the single place production TLS wiring is decided, and that overrides should wrap or call `parent::createTLSSettings()`. Call it from the constructor instead of `new TLSSettings()`. The adapter-configuration log line reports `verify: [x] (source: getVerifySource()), CA file: [y] (source: getCAFileSource())`.
   - Run `composer dump-autoload`.
2. **Use the seam in tests.**
   - New file `tests/application/assets/classes/TestDriver/Connectors/StaticTLSDefaults.php`: `TestDriver\Connectors\StaticTLSDefaults implements TLSDefaultsInterface`, with constructor-supplied values; both source methods return `TLSSettings::SOURCE_APP`.
   - `tests/application/assets/classes/TestDriver/Connectors/RecordingRequest.php`: add a constructor `__construct(ConnectorInterface $connector, string $url, array $postData = array(), array $getData = array(), ?string $id = null, ?TLSDefaultsInterface $tlsDefaults = null)` that assigns `$tlsDefaults` to a private property and then calls `parent::__construct($connector, $url, $postData, $getData, $id)`. Override `createTLSSettings()`: when test defaults were given, return `new TLSSettings(null, null, $this->tlsDefaults)`, else `parent::createTLSSettings()`. No setter, no rebuild after construction, no reflection. Document in the class docblock why injection happens at construction time. The existing two-argument call sites (`RequestSendingTest` L384, `ProblemDetailAccessTest` L40) stay unchanged.
   - `tests/AppFrameworkTests/Connectors/RequestSendingTest.php`: give the private helper `createRecordingRequest()` an optional `?TLSDefaultsInterface $tlsDefaults = null` parameter passed through to the constructor. Rewrite `test_tls_appSettingDisabled` (L351–L378) to use `createRecordingRequest(new StubConnector(), new StaticTLSDefaults(false, ''))`; keep its second half (a request override wins over the app setting on the same request object). Remove the `ReflectionProperty` usage and its import, and the `BaseRequest` import if it becomes unused.
   - Add `RequestSendingTest::test_tls_logReportsBothSources`: clear the request's logger (`Application_Logger::clearLog()`, `src/classes/Application/Logger/Logger.php`), send a `RecordingRequest` with a CA file override and no verify override, then assert the `getLog()` entries contain the TLS line naming both sources (`request override` for the CA file, `app setting` for verify). If logging is disabled in the test environment, the test enables it for its own duration and restores the previous state.
   - Run `composer dump-autoload`.
3. **Remove `BaseRequest::requireResponse()`** (`src/classes/Connectors/Request/BaseRequest.php` L305–L322). Verify with a grep across `src/` and `tests/` that no caller remains.
4. **Harden `ProblemDetail`.** In `src/classes/Connectors/Response/ProblemDetail.php` `fromJSON()`, strip one leading UTF-8 BOM (`"\xEF\xBB\xBF"`) after `trim()` and trim again before the `{` check, using a named private constant for the BOM. Extend the class docblock's lenient-parsing paragraph to mention it. Extend the `getUserMessage()` docblock: the text is untrusted remote content and must be escaped by the caller on render.
5. **Cache problem details on `ConnectorException`.** In `src/classes/Connectors/Connector/ConnectorException.php`, add `private ?ProblemDetail $problemDetail = null` and `private bool $problemDetailResolved = false`. `getProblemDetail()` resolves once (raw response first, then connector response, as today). `setResponse()` and `setConnectorResponse()` reset the resolved flag.
6. **Add problem-detail tests.**
   - `tests/AppFrameworkTests/Connectors/ProblemDetailTest.php`: `test_fromJSON_bomPrefixedBody` (BOM + valid problem object parses, with members intact; a BOM + non-object body still returns `null`); `test_fromHTTPResponse_malformedProblemJson` (content type `application/problem+json`, truncated or invalid JSON body → `null`, no exception).
   - `tests/AppFrameworkTests/Connectors/ProblemDetailAccessTest.php`: `test_exceptionGetProblemDetail_isCached` (same instance on repeated calls) and `test_exceptionGetProblemDetail_resetBySetters` (after `setResponse()` with a different problem body, the new problem is returned; same for `setConnectorResponse()` when no raw response is attached).
7. **Add factory legacy-prefix tests** in `tests/AppFrameworkTests/Connectors/GeneralConnectorTest.php`: `test_createConnectorWithLegacyShortID` (`Connectors::createConnector('LegacyNamingConnector')` returns an instance of `Connectors_Connector_LegacyNamingConnector`; a second call returns the same cached instance); `test_createConnectorUnknownShortIDThrows` (an unknown short ID throws, asserting the exception class `ClassHelper::requireResolvedClass()` raises); `test_connectorExistsRejectsNonConnectorClass` (an existing class that does not implement `ConnectorInterface`, e.g. `Connectors\Request\HTTPMethod`, returns `false`).
8. **Add TLS settings tests** in `tests/AppFrameworkTests/Connectors/TLSSettingsTest.php`, replacing the existing `getSource()` assertions (L32, L44, L56) with `getVerifySource()`:
   - `test_defaults_appSettingDisabled` (`StaticTLSDefaults(false, '')`: verification off, `applyTo()` sets both `ssl_verify_*` to `false`);
   - `test_defaults_appCAFile` (`StaticTLSDefaults(true, <existing temp file>)`: `getCAFile()` returns it, `getCAFileSource()` is `SOURCE_APP`, `applyTo()` sets `ssl_cafile`);
   - `test_caFileSource_requestOverride` (CA override → `SOURCE_REQUEST`, independent of `getVerifySource()`);
   - `test_sources_delegateToDefaults` (a `StaticTLSDefaults`-like anonymous implementation returning distinct custom source strings for verify and CA file: without overrides, `getVerifySource()` and `getCAFileSource()` return those strings);
   - `test_defaultsImplementationIsAppConfig` (`new TLSSettings()` → `getDefaults()` is an `AppConfigTLSDefaults`; its values equal the `AppConfig` statics; no database access is needed);
   - `test_hashData_followsDefaults` (two settings without overrides but with different defaults produce different `getHashData()`).
9. **Update `src/classes/Connectors/README.md`** (seam, sources and hardening; the kill-switch subsection is added by step 13).
   - "TLS Verification": describe `TLSDefaultsInterface` (values and per-value sources) and `AppConfigTLSDefaults`, `createTLSSettings()` as the subclass/test seam and the one place production wiring is decided (overrides should wrap or call the parent), `getVerifySource()`/`getCAFileSource()` and the log line. Add a trust-boundary note: serialized requests restore `tlsVerify`/`tlsCAFile` without validation, so serialized payloads must never come from untrusted input.
   - New subsection "Certificate trust in managed environments" under "TLS Verification", recording the stance and the alternatives declined:
     - With no CA file configured, requests verify against the trust store PHP uses (libcurl's bundle, or `curl.cainfo` / `openssl.cafile` in `php.ini`). In managed environments (OPS-run clusters) that store is maintained on the machines and needs no application configuration.
     - Network allow-listing (firewall rules) decides whether a connection is allowed, not whether a certificate is trusted.
     - Through an HTTP proxy, HTTPS is tunnelled, so the end server's certificate is verified. A proxy that inspects TLS traffic needs its CA in the machines' trust store.
     - `APP_CONNECTORS_TLS_CA_FILE` (or the per-request override) is only for environments whose trust store lacks the issuing CA, typically local development. Setting a CA file replaces the trust store for that request rather than adding to it, so the file must contain every CA the connectors need.
     - A diagnostic: `php -r 'var_dump(openssl_get_cert_locations());'` shows the trust store locations PHP uses.
     - Declined: certificate management in the application UI. It would add certificate storage, writing the file, merging with the system bundle, edit rights and expiry checks to cover a gap that belongs to the infrastructure. `TLSDefaultsInterface` is the extension point should a concrete environment ever need it.
   - "Problem Details (RFC 9457)": state that BOM-prefixed bodies are accepted, that the exception caches like the response, and that `getUserMessage()` returns untrusted remote text that must be escaped on render.
   - "Connector Factory": state that short IDs resolve through the `Connectors_Connector_` prefix for both `createConnector()` and `connectorExists()`.
10. **Update the manifest and AGENTS.md.**
    - `docs/agents/project-manifest/constraints.md` "Migration Status": make it the single source for the total class-file count plus the namespaced/legacy split, refreshed from the tree (`src/classes` PHP files and files without a `namespace` declaration; 1,647 / 510 at research time), with a one-line note that it is the only place the number is maintained.
    - `AGENTS.md` (L7, L79, L120), `docs/agents/project-manifest/README.md` (L5), `docs/agents/project-manifest/context-documentation.md` (L9): replace the literal count with a qualitative phrase linking to constraints.md "Migration Status".
    - `docs/agents/project-manifest/constraints.md` "Connectors": add a bullet that parsers for remote documents follow the lenient-parse model (`ProblemDetail`: return `null`, check object notation, tolerate a BOM), and that remote text from them is escaped on render.
    - `docs/agents/project-manifest/testing.md` "Reusable test patterns": add **Namespace-migration guard** (`AppFrameworkTests\Connectors\NamespaceMigrationTest`: map targets exist, sources gone, no duplicate targets, module files namespaced; copy per migration) and **Upstream-contract guard** (`CurlAdapterUpstreamContractTest`: reflection over vendor hooks in the default suite, with a shared hint constant naming the workaround and its README section). Extend the overridable-factory bullet with `BaseRequest::createTLSSettings()` / `RecordingRequest` as a second example and its constructor-time variant: when the production factory is called from the constructor, the fixture takes the collaborator as an optional trailing constructor parameter and stores it before `parent::__construct()`, because a setter would run too late. In "Live-HTTP Tests", add to the `RequestMethodsLiveHTTPTest` row that the binary test also asserts `body` is blanked.
11. **Add the echo-endpoint assertion.** In `tests/AppFrameworkTests/Connectors/RequestMethodsLiveHTTPTest.php` `test_binaryBodyIsDeliveredIntact`, assert `$echoed['body'] === ''` with a message naming the non-UTF-8 rule of `tests/application/request-tests/endpoint-echo.php`.
12. **Update `changelog.md`** v7.9.0 WIP entry: add lines for the TLS defaults seam (`TLSDefaultsInterface`, `createTLSSettings()`), the per-value TLS sources, BOM tolerance in `ProblemDetail`, and problem-detail caching on `ConnectorException`. Add to "Breaking Changes" that the protected `BaseRequest::requireResponse()` (legacy `Connectors_Request::requireResponse()`) was removed, with `requireSendAttempted()` as the replacement. Keep the `WIP; UNRELEASED` marker. Since `getSource()` never shipped, the rename gets no changelog line. (The kill-switch lines are added by step 13.)
13. **Add the runtime TLS kill switch (separate stage).** A database-backed app setting that turns verification off without a deployment. It can only disable, never enable. This step is self-contained: code, registration, tests and its own documentation lines, so it forms its own work package and can be reviewed and security-audited apart from steps 1–12.
    - New file `src/classes/Connectors/Request/KillSwitchTLSDefaults.php`: `final class KillSwitchTLSDefaults implements TLSDefaultsInterface`, a decorator around an inner `TLSDefaultsInterface`. Public constant `APP_SETTING_DISABLE_VERIFICATION = 'connectors_tls_verification_disabled'`. Constructor `__construct(TLSDefaultsInterface $inner, ?DriverSettings $settings = null)`; `getInner(): TLSDefaultsInterface`.
      - Setting resolution is private, lazy and memoized: on the first call that needs it, read `$settings ?? Application_Driver::getInstance()->getSettings()` with `exists()` then `getBool()` (following `DeeplHelper::isProxyEnabled()`, `src/classes/DeeplHelper/DeeplHelper.php` L111–L119), store the result, and never read again for this instance. Since `BaseRequest` builds one instance per request object, the database is read at most once per request and every reader within that request sees the same value.
      - If the driver or its settings cannot be loaded or read (any `Throwable`), the switch counts as off, the memoized value is `false`, and the failure is logged through `AppFactory::createLogger()->logError()` (the `RequestSerializer` precedent). It is never thrown into the request.
      - `isVerifyEnabled()`: `false` when the switch is on, otherwise the inner value. When the inner value is already `false`, the switch changes nothing.
      - `getVerifySource()`: new constant `TLSSettings::SOURCE_KILL_SWITCH = 'runtime kill switch'` when the switch is what disables verification (switch on and inner enabled); otherwise the inner source.
      - `getCAFile()` and `getCAFileSource()`: delegate to the inner defaults unchanged.
    - `src/classes/Connectors/Request/BaseRequest.php` `createTLSSettings()`: return `new TLSSettings(null, null, new KillSwitchTLSDefaults(new AppConfigTLSDefaults()))`. `TLSSettings`'s own default stays `new AppConfigTLSDefaults()`. Precedence for a request is therefore: per-request override, then kill switch, then boot setting. Requests restored by `RequestSerializer` are constructed through the same constructor and therefore get the same wiring.
    - `src/classes/Application/AppSettings/AppSettingsRegistry.php` `registerItems()`: register `KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION` as `AppSettingDef::SETTING_TYPE_BOOLEAN`, next to the DeepL settings, with a description stating it is an emergency override that disables TLS verification for all Connectors requests without a request override, and that it cannot enable verification. The switch is edited through the existing developer screen `Application\AppSettings\Admin\Screens\AppSettingsDevelMode` (user ruling: the devel screen is sufficient).
    - The cache hash needs no change: `TLSSettings::getHashData()` already uses the effective `isVerificationEnabled()`.
    - New file `tests/AppFrameworkTests/Connectors/TLSKillSwitchTest.php` (deletes the app setting in `setUp()` and `tearDown()`; inner defaults are `StaticTLSDefaults` unless stated):
      - `test_switchUnset_followsInner` (inner enabled → enabled, source `SOURCE_APP`);
      - `test_switchOn_disablesVerification` (setting `true` + inner enabled → disabled, source `SOURCE_KILL_SWITCH`; through `TLSSettings`, `applyTo()` sets both `ssl_verify_*` to `false`);
      - `test_switchOn_innerAlreadyDisabled` (source stays the inner source);
      - `test_switchOff_doesNotEnable` (setting `false` + inner disabled → still disabled);
      - `test_switchOn_caFileUnchanged` (CA file and CA source come from the inner defaults);
      - `test_requestOverrideWinsOverSwitch` (switch on, `setVerify(true)` → enabled, source `SOURCE_REQUEST`);
      - `test_hashData_changesWithSwitch` (hash differs with the switch on vs off, using two fresh instances);
      - `test_settingResolvedOncePerInstance` (after the first read, changing the setting does not change that instance's answer; a new instance sees the new value);
      - `test_settingIsRegistered` (`AppSettingsRegistry::getInstance()` holds the setting as a boolean);
      - `test_unavailableSettings_fallBackToInner` (an anonymous `DriverSettings` subclass whose `exists()`/`getBool()` throw → verification follows the inner defaults, no exception);
      - `test_baseRequestWiresKillSwitchOverAppConfig` (a `RecordingRequest` created without test defaults: `getTLSSettings()->getDefaults()` is a `KillSwitchTLSDefaults` whose `getInner()` is an `AppConfigTLSDefaults`);
      - `test_requestHonoursSwitch_endToEnd` (setting `true`, then a new `RecordingRequest` without test defaults is sent: the recorded `ssl_verify_peer`/`ssl_verify_host` are `false` and the request log names `runtime kill switch` as the verify source and contains the disabled-verification warning).
    - `src/classes/Connectors/README.md`: new subsection "Emergency kill switch" under "TLS Verification": the app setting `connectors_tls_verification_disabled`, where to toggle it (`AppSettingsDevelMode`), that it takes effect for every request object created after the change without a deployment (it is read once per request object), that it can only disable, the precedence (request override > kill switch > boot setting), the `runtime kill switch` source in the log plus the per-request warning, that a subclass overriding `createTLSSettings()` must wrap or call the parent to keep the switch, that operators should switch it off once the cause is fixed, and what it does not reach: clients that bypass `BaseRequest` (e.g. the DeepL SDK in `DeeplHelper`, or consumer code building `HTTP_Request2` directly).
    - `changelog.md` v7.9.0 WIP: add a line for the runtime TLS kill switch app setting `connectors_tls_verification_disabled`. In the existing TLS paragraph of "Breaking Changes", add the kill switch as the immediate, deployment-free remedy next to the per-environment and per-request ones.
    - Run `composer dump-autoload`.
14. **Exit gate.** Run `composer dump-autoload`, `composer test` (no new failures against the pre-run baseline), `composer analyze` (clean; `phpstan-baseline.neon` unchanged), and `composer test-group -- live-http` where a web server is available at `APP_URL` (record a skip with its reason otherwise). Do not run `composer build` or commit `.context/` on this feature branch.

## Dependencies

- Step 2 depends on step 1.
- Steps 3, 7 and 11 are independent of each other and of steps 1–2.
- Step 6 depends on steps 4–5.
- Step 8 depends on steps 1–2 (`StaticTLSDefaults`).
- Step 9 depends on steps 1, 4, 5. Step 10 depends on steps 1–2 (testing.md example names and the constructor-time variant). Step 12 depends on steps 1, 3, 4, 5.
- Step 13 depends on steps 1, 2, 8, 9 and 12: it builds on the seam and `StaticTLSDefaults`, and it edits the README and changelog after their main edits land, so no two work packages edit those files concurrently.
- Step 14 depends on all prior steps.
- **Work-package boundary:** step 13 must be its own work package with its own QA, security-audit and code-review stages. It must not be merged with steps 1–2, so the seam can be accepted independently of the weakening control.

## Required Components

- `src/classes/Connectors/Request/TLSDefaultsInterface.php` — **new**
- `src/classes/Connectors/Request/AppConfigTLSDefaults.php` — **new**
- `src/classes/Connectors/Request/KillSwitchTLSDefaults.php` — **new** (step 13)
- `tests/application/assets/classes/TestDriver/Connectors/StaticTLSDefaults.php` — **new**
- `tests/AppFrameworkTests/Connectors/TLSKillSwitchTest.php` — **new** (step 13)
- `src/classes/Connectors/Request/TLSSettings.php`
- `src/classes/Connectors/Request/BaseRequest.php`
- `src/classes/Connectors/Response/ProblemDetail.php`
- `src/classes/Connectors/Connector/ConnectorException.php`
- `src/classes/Application/AppSettings/AppSettingsRegistry.php` (step 13)
- `tests/application/assets/classes/TestDriver/Connectors/RecordingRequest.php`
- `tests/AppFrameworkTests/Connectors/RequestSendingTest.php`
- `tests/AppFrameworkTests/Connectors/TLSSettingsTest.php`
- `tests/AppFrameworkTests/Connectors/ProblemDetailTest.php`
- `tests/AppFrameworkTests/Connectors/ProblemDetailAccessTest.php`
- `tests/AppFrameworkTests/Connectors/GeneralConnectorTest.php`
- `tests/AppFrameworkTests/Connectors/RequestMethodsLiveHTTPTest.php`
- `src/classes/Connectors/README.md`, `docs/agents/project-manifest/constraints.md`, `docs/agents/project-manifest/testing.md`, `docs/agents/project-manifest/README.md`, `docs/agents/project-manifest/context-documentation.md`, `AGENTS.md`, `changelog.md`

## Assumptions

- Work continues on `feature-connectors-write-requests`; 7.9.0 is still unreleased, so API introduced in it (`TLSSettings::getSource()`) may be renamed without a deprecation path.
- No consumer calls `BaseRequest::requireResponse()` (verified for hcp-editor; other consumers are covered by the Breaking-L changelog note).
- No consumer overrides `BaseRequest::__construct()` in a way that skips the parent constructor (the factory, and with it the kill switch, runs there).
- Only application-framework changes; no cross-repository dependency switch is needed.

## Constraints

- `array()` syntax only; `composer dump-autoload` after each new class file.
- `.context/` must not be regenerated into a commit on this branch.
- No new PHPStan baseline entries.
- Serialization format of requests (`RequestSerializer`) stays unchanged.
- `TLSSettings` and `AppConfigTLSDefaults` must not reference `Application_Driver`, `DriverSettings` or the database.

## Out of Scope

- Editor migration: running `tools/rector/connectors-v7.9-rename.php`, fixing bare `use Connectors;` imports and string references, removing `ssl_verify_*` overrides in `BaseComaWriteMethod.php` and `MailsCheckURLs.php` (Editor plan).
- Moving the Editor's `ComaErrorResponse` / `PigeonErrorResponse` onto `ProblemDetail` (Editor plan).
- A connector-level TLS policy hook (per-connector `TLSDefaultsInterface`); the Editor migration plan decides whether it needs one, and the interface introduced here is its extension point.
- Signing or validating serialized request payloads.
- A UI-configurable CA certificate store (declined; rationale documented in the README by step 9).

## Human Actions

| # | Action | When | Why an agent cannot do it |
|---|--------|------|---------------------------|
| 1 | On `main`, run `composer build` and commit the regenerated `.context/` (clears the legacy names in `.context/modules/connectors` and `.context/modules/api`) | After the run | `.context/` is committed on `main` only, as part of the release flow the user runs (AGENTS.md §4). |
| 2 | Finalize the 7.9.0 changelog (remove the WIP marker) and tag 7.9.0 | After the run | Releases and tags are the user's decision. |
| 3 | Ask the Ledger Knowledge Curator to reconcile insight `bb6c3a15-f456-41fd-aaef-2f8f7f4237c7` | After the run | Insight mutation belongs to the Curator, after the shipped change is confirmed. |
| 4 | Before the HCP Editor consumes 7.9.0, confirm with OPS, or with one test request from inside the cluster, that requests to CoMa, Pigeon and DeepL (through the proxy) succeed with TLS verification on and no CA file configured. Include `openssl_get_cert_locations()` output and whether the proxy inspects TLS traffic. | After the run | The cluster's machines, trust store and proxy are OPS-managed; no agent has access to them. |

## Acceptance Criteria

- AC-01: `TLSSettings` reads its fallbacks and fallback sources from an injected `TLSDefaultsInterface` (`isVerifyEnabled()`, `getCAFile()`, `getVerifySource()`, `getCAFileSource()`), defaulting to `AppConfigTLSDefaults`, and `BaseRequest` builds its settings through `protected createTLSSettings()`.
- AC-02: No Connectors test uses reflection to replace `BaseRequest`'s TLS settings; `test_tls_appSettingDisabled` injects `StaticTLSDefaults` through the `RecordingRequest` constructor, and `RecordingRequest` has no post-construction mechanism that rebuilds the settings.
- AC-03: The app-setting-disabled and app-CA-file branches of `TLSSettings` are covered by tests using `StaticTLSDefaults`, including `applyTo()` and `getHashData()`.
- AC-04: `TLSSettings` exposes `getVerifySource()` and `getCAFileSource()`, each reporting its own value's origin (request override, or the defaults' own source), and the request log line contains both.
- AC-05: `BaseRequest::requireResponse()` no longer exists and has no callers.
- AC-06: `ProblemDetail::fromJSON()` parses a problem body prefixed with a UTF-8 BOM, and still returns `null` for non-object bodies.
- AC-07: A malformed JSON body with content type `application/problem+json` yields `null` from `fromHTTPResponse()` without throwing.
- AC-08: `ConnectorException::getProblemDetail()` returns the same instance on repeated calls, and returns the new problem after `setResponse()` or `setConnectorResponse()`.
- AC-09: `Connectors::createConnector()` resolves a legacy short ID through the `Connectors_Connector_` prefix and caches it; unknown short IDs throw; `connectorExists()` rejects a class not implementing `ConnectorInterface`.
- AC-10: The live binary-body test asserts that the echo endpoint blanks `body` for non-UTF-8 payloads.
- AC-11: The module README documents the TLS seam and sources, `createTLSSettings()` as the wiring point, the serialized-request trust boundary, BOM tolerance, exception caching, the escaping duty of `getUserMessage()`, and short-ID resolution.
- AC-12: The class-file count appears as a number only in `constraints.md` "Migration Status", refreshed from the tree; `AGENTS.md`, manifest `README.md` and `context-documentation.md` link to it.
- AC-13: `testing.md` lists the namespace-migration guard and upstream-contract guard patterns and the TLS factory example with its constructor-time injection variant; `constraints.md` records the lenient-parse convention.
- AC-14: `changelog.md` 7.9.0 WIP lists the new seam, sources, BOM tolerance and exception caching, and records the `requireResponse()` removal under Breaking Changes.
- AC-15: `composer test` shows no new failures, `composer analyze` is clean with `phpstan-baseline.neon` unchanged, and the live-http group passes or is recorded as skipped with a reason.
- AC-16: The module README's "Certificate trust in managed environments" subsection states that the machines' trust store is the default, that firewall allow-listing is separate from certificate trust, how proxies affect verification, that a CA file replaces rather than extends the trust store, and when to use the CA file setting. It records UI-managed certificates as declined, with the reason.
- AC-17: Setting the app setting `connectors_tls_verification_disabled` to `true` disables TLS verification for every Connectors request object created afterwards that has no request override, with no deployment. Setting it to `false` or deleting it never enables verification the boot setting disabled. A request override wins over the switch. The setting is registered in `AppSettingsRegistry`, so it appears in `AppSettingsDevelMode`.
- AC-18: With the kill switch on, the request log names `runtime kill switch` as the verify source and emits the disabled-verification warning. If the settings store is unavailable, verification follows the boot setting, the failure is logged, and the request does not fail.
- AC-19: The module README documents the kill switch (setting name, where to toggle, one-way semantics, per-request-object read, precedence, logging, the `createTLSSettings()` override caveat, clients it does not reach), and the changelog lists it.
- AC-20: The kill switch is wired only in `BaseRequest::createTLSSettings()`; `TLSSettings` and `AppConfigTLSDefaults` contain no reference to `Application_Driver`, `DriverSettings` or the database; and `KillSwitchTLSDefaults` reads the setting at most once per instance.

## Testing Strategy

Unit tests in the default suite cover every code change: the TLS seam through `StaticTLSDefaults` and the constructor-injected `RecordingRequest`, `ProblemDetail` parsing, exception caching, the factory, and — in a separate test file owned by the kill-switch stage — the one-way switch, its memoization, its failure handling and its production wiring end to end through `RecordingRequest`. The only live-HTTP change is one added assertion in the existing echo test. Static analysis and the full suite form the exit gate, measured against the pre-run baseline. Documentation ACs are verified by review against the listed sections; AC-20's "no reference" clause is verified by a grep during review.

## Test Plan

- `tests/AppFrameworkTests/Connectors/RequestSendingTest.php` `test_tls_appSettingDisabled` (rewritten) — `StaticTLSDefaults(false, '')` passed to the `RecordingRequest` constructor disables `ssl_verify_*`; a request override on the same object wins; no reflection — AC-01, AC-02
- `RequestSendingTest::test_tls_logReportsBothSources` (new) — the request log contains both the verify and the CA file source after `getData()` on a `RecordingRequest` — AC-04
- `tests/AppFrameworkTests/Connectors/TLSSettingsTest.php` `test_defaults_appSettingDisabled` — `StaticTLSDefaults(false, '')` disables verification in `applyTo()` — AC-03
- `TLSSettingsTest::test_defaults_appCAFile` — app CA file is returned, sourced as app, applied as `ssl_cafile` — AC-03, AC-04
- `TLSSettingsTest::test_caFileSource_requestOverride` — CA override reports `SOURCE_REQUEST` independently of verify source — AC-04
- `TLSSettingsTest::test_sources_delegateToDefaults` — custom verify and CA sources from the defaults are reported unchanged — AC-01, AC-04
- `TLSSettingsTest::test_defaultsImplementationIsAppConfig` — `new TLSSettings()` defaults to `AppConfigTLSDefaults` with the `AppConfig` values, no DB — AC-01, AC-20
- `TLSSettingsTest::test_hashData_followsDefaults` — differing defaults change the hash — AC-03
- `TLSSettingsTest` existing tests updated to `getVerifySource()` — AC-04
- Grep check in step 3 plus `composer analyze` — no `requireResponse` references remain — AC-05
- `tests/AppFrameworkTests/Connectors/ProblemDetailTest.php` `test_fromJSON_bomPrefixedBody` — AC-06
- `ProblemDetailTest::test_fromHTTPResponse_malformedProblemJson` — AC-07
- `tests/AppFrameworkTests/Connectors/ProblemDetailAccessTest.php` `test_exceptionGetProblemDetail_isCached`, `test_exceptionGetProblemDetail_resetBySetters` — AC-08
- `tests/AppFrameworkTests/Connectors/GeneralConnectorTest.php` `test_createConnectorWithLegacyShortID`, `test_createConnectorUnknownShortIDThrows`, `test_connectorExistsRejectsNonConnectorClass` — AC-09
- `tests/AppFrameworkTests/Connectors/RequestMethodsLiveHTTPTest.php` `test_binaryBodyIsDeliveredIntact` (extended) — `body` is `''` — AC-10
- `tests/AppFrameworkTests/Connectors/TLSKillSwitchTest.php` `test_switchUnset_followsInner`, `test_switchOn_disablesVerification`, `test_switchOn_innerAlreadyDisabled`, `test_switchOff_doesNotEnable`, `test_switchOn_caFileUnchanged`, `test_requestOverrideWinsOverSwitch`, `test_hashData_changesWithSwitch`, `test_settingIsRegistered` — AC-17
- `TLSKillSwitchTest::test_settingResolvedOncePerInstance` — one read per instance; a new instance sees the change — AC-17, AC-20
- `TLSKillSwitchTest::test_baseRequestWiresKillSwitchOverAppConfig` — production wiring lives in `createTLSSettings()` — AC-20
- `TLSKillSwitchTest::test_requestHonoursSwitch_endToEnd` — switch on disables `ssl_verify_*` on a real request object and logs the `runtime kill switch` source and warning — AC-17, AC-18
- `TLSKillSwitchTest::test_switchOn_disablesVerification` (source assertion), `test_unavailableSettings_fallBackToInner` — AC-18
- Review grep: `TLSSettings.php` and `AppConfigTLSDefaults.php` contain no `Application_Driver`/`DriverSettings` reference — AC-20
- Documentation review of `src/classes/Connectors/README.md`, `constraints.md`, `testing.md`, `AGENTS.md`, manifest `README.md`, `context-documentation.md`, `changelog.md` — AC-11, AC-12, AC-13, AC-14, AC-16
- Documentation review of the README kill-switch subsection and changelog lines added by step 13 — AC-19
- Exit gate: `composer test`, `composer analyze`, `composer test-group -- live-http` — AC-15

## Documentation Updates

- `src/classes/Connectors/README.md` — TLS seam and sources, `createTLSSettings()` as the wiring point, serialized trust boundary, certificate trust in managed environments (with the declined UI store), ProblemDetail BOM/caching/escaping, factory short-ID resolution (step 9); "Emergency kill switch" subsection (step 13).
- `docs/agents/project-manifest/constraints.md` — single-source class-file count in "Migration Status"; lenient-parse bullet in "Connectors" (step 10; AGENTS.md §2: new coding convention → constraints.md).
- `docs/agents/project-manifest/testing.md` — two guard patterns, TLS factory example with the constructor-time injection variant, live-HTTP row update (step 10; AGENTS.md §2: testing infrastructure → testing.md).
- `AGENTS.md`, `docs/agents/project-manifest/README.md`, `docs/agents/project-manifest/context-documentation.md` — count replaced by a link (step 10).
- `changelog.md` — 7.9.0 WIP lines and Breaking Changes note (step 12); kill-switch line and Breaking Changes remedy (step 13).
- New class files → `composer dump-autoload` (AGENTS.md §2). `.context/` regeneration is Human Action 1, not a run step.

## Deferred Items

| # | Deferred Item | Origin | Reason Deferred | Notes |
|---|---------------|--------|-----------------|-------|
| 1 | Regenerate `.context/modules/connectors` and `.context/modules/api` | Synthesis "Deferred & Follow-Up Items" (WP-002) | Must happen on `main` in the release flow; recorded as Human Action 1 | — |
| 2 | Tag 7.9.0 and remove the changelog WIP marker | Synthesis (WP-002, WP-010) | Release is a human action; recorded as Human Action 2 | — |
| 3 | Structural detection of a `CURLOPT_POSTFIELDS` conflict in the default suite | Synthesis Code Insights (QA, WP-010) | Not detectable by reflection; the live-http group already covers it and testing.md mandates running it after every `pear/http_request2` update | Reconsider if CI gains a web server for live-http. |
| 4 | Editor migration and `ssl_verify_*` override removal | Synthesis (WP-005, WP-002) | Marked out of scope; belongs to the Editor's plan | Must land before the Editor consumes 7.9.0. |
| 5 | Editor `ComaErrorResponse`/`PigeonErrorResponse` onto `ProblemDetail` | Synthesis (WP-006) | Marked out of scope; Editor plan | — |

## Risks & Mitigations

| Risk | Mitigation |
|------|------------|
| **Factory called from the constructor before a subclass could inject anything** | `RecordingRequest` takes its test defaults as a constructor parameter stored before `parent::__construct()`; nothing is rebuilt afterwards. `test_tls_appSettingDisabled` asserts both the injected default and that a request override still wins. |
| **A consumer subclass overrides `createTLSSettings()` and silently drops the kill switch** | The factory docblock and the README state that overrides should wrap or call the parent; `test_baseRequestWiresKillSwitchOverAppConfig` pins the framework's own wiring. |
| **A long-lived request object keeps a stale switch value** | The value is memoized per request object by design, so one request is internally consistent; the README states that the switch applies to request objects created after the change. Requests are created per call in the framework and the Editor. |
| **Renaming `getSource()` breaks an unknown consumer** | Never released (WIP 7.9.0); grep confirmed no Editor usage. |
| **BOM stripping changes detection for some response** | Only a leading BOM is removed, and the object-notation and standard-member rules still apply; `test_fromJSON_bomPrefixedBody` pins that a BOM + non-object body stays `null`. |
| **Stale cached problem on the exception** | Both setters reset the resolved flag; `test_exceptionGetProblemDetail_resetBySetters` covers both. |
| **Class-file count drifts again** | Only one place keeps the number; the others link to it. |
| **Kill switch left on after an incident** | Every affected request logs the `runtime kill switch` source and the disabled-verification warning; the README tells operators to switch it off once the cause is fixed. |
| **Settings store unreadable (no driver, DB error)** | The switch counts as off, so verification follows the boot setting (fails secure); the failure is logged, not thrown; covered by `test_unavailableSettings_fallBackToInner`. |
| **Kill switch accepted together with the seam without its own scrutiny** | Step 13 is a separate work package with its own QA, security-audit and review stages (see Dependencies). |
| **Operator expects the switch to cover every outbound call** | The README lists what it does not reach: the DeepL SDK and consumer code that builds `HTTP_Request2` directly (in the Editor, `BaseComaWriteMethod` and `MailsCheckURLs` until its migration). |
| **Live-http unavailable in the run environment** | AC-15 accepts a recorded skip with a reason; the changed assertion is a single line in an existing test. |

## Recommended Workflow

- **Workflow:** ledger
- **Rationale:** The plan has 14 steps across distinct concerns (a TLS seam, exception and parser behaviour, test coverage, manifest documentation, and a security-relevant runtime kill switch that must be its own work package with a dedicated security-audit and review stage).
