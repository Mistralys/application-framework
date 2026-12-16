# Plan

## Plan Audit Cycles
- Audits: 2 (Sonnet 5.5 ×2) — Plan Auditor v1.15.0
- Architectural Reviews: 1 (Sonnet 5.5 ×1) — Plan Architect Reviewer v2.7.0

## Prior Project Context

- This branch (`feature-connectors-write-requests`, PR #111) is the result of the
  `connectors-write-requests` plan and its reworks 1–5. The rework lineage was closed at rework-5
  by user ruling, so these PR review fixes are a standalone plan rather than rework-6.
- Insight `97f39643`: the TLS kill switch is a lazy, memoized, fail-secure decorator wired only in
  `BaseRequest::createTLSSettings()`. This plan keeps all three properties and only removes a
  redundant read.
- Insight `b4dd7505`: counting test doubles must be named classes; Loggable caches its logging
  state per instance. Both apply to the kill switch and cache tests below.
- Insight `3a74217c` / `db178e9a`: message-log tests must query fresh and must not assume an empty
  table. The ordering tests this plan fixes break that rule.
- Platform validation stance ("shit in, shit out"): validate once, at the layer where it is
  meaningful, and never mirror it. For app settings, that layer is the form, the writer's sole
  consumer (user ruling, 2026-12-15).

## Knowledge Base Reconciliation

| Insight ID | Title | What the plan overtakes | Executed by |
|------------|-------|-------------------------|-------------|
| bb6c3a15-f456-41fd-aaef-2f8f7f4237c7 | Connectors: TLS verification state must be part of the request cache hash; BaseRequest has no settings seam for TLS tests | "Serialized request payloads are trusted for these fields": after step 6, a cache hit binds the cached response to the live request, so the serialized TLS fields are no longer used on the cache read path. | Ledger Knowledge Curator v1.4.2 (Targeted Reconciliation) |
| 51cc26d9-18b3-41c1-934f-0b27c18f6b66 | App-setting audit logging: AppSettingWriter covers only the devel screen; log semantics and untested screen wiring | Describes `AppSettingWriter` as the "validated" write path. After step 1 the writer documents that it does not enforce validation: callers validate through `validateValue()` first, as `AppSettingsEditForm` does. (The entry's "rewriting is logged as changed" quirk was already fixed in rework-5.) | Ledger Knowledge Curator v1.4.2 (Targeted Reconciliation) |

## Summary

Fix the open findings from GitHub Copilot's review of PR #111
(Mistralys/application-framework, `feature-connectors-write-requests`). There were 18 review
threads. Eight were already fixed and resolved in commits `9f6a5873` and `64e83771`. One (writing
the value `'0'`, thread r4931665069) was also fixed in `9f6a5873`, but its thread was never
resolved, so it needs no code. Nine findings are still open. Each was weighed against the
framework's own philosophy, not only against its validity:

- A 303 redirect keeps a write verb. Fixed for PUT and POST, where the framework's own adapter
  caused it. Custom verbs keep stock PEAR behaviour, which is documented.
- Two cache-key and cache-restore defects can skip a write or turn a cached success into an
  error. Fixed.
- The documentation of `setLiveInSimulation()` promises more than the cache delivers. Fixed in
  the documentation.
- `AppSettingWriter` documents itself as validating but does not. Fixed in the documentation: the
  form, its sole consumer, is the validation layer, and a second check in the writer would be
  validation in depth for no gain.
- The kill switch reads the database twice per request. Fixed.
- The problem-detail parser rejects integer-keyed objects. Fixed.
- The message-log ordering tests are not isolated. Fixed.
- There are no handshake-level TLS certificate tests. Declined: they would test PHP, libcurl and
  OpenSSL rather than framework code, and the framework's own TLS wiring is already tested.

This plan ships the fixes on the same unreleased v7.10.0 branch.

## Architectural Context

- **App settings:** `src/classes/Application/AppSettings/AppSettingWriter.php` is the audited write
  path (new in v7.10.0). Its sole consumer is
  `src/classes/Application/AppSettings/Admin/AppSettingsEditForm.php`, which validates beforehand
  through `src/classes/Application/AppSettings/Admin/AppSettingValueRule.php`, calling the writer's
  `validateValue()`. Storage goes through `src/classes/Application/Driver/DriverSettings.php` to
  `src/classes/Application/Driver/Storage/DB.php`.
- **TLS:** `src/classes/Connectors/Request/TLSSettings.php` applies `ssl_verify_peer`,
  `ssl_verify_host` and `ssl_cafile` to `HTTP_Request2`. Its defaults come from
  `src/classes/Connectors/Request/KillSwitchTLSDefaults.php`, which decorates
  `src/classes/Connectors/Request/AppConfigTLSDefaults.php`. A new instance is created per request in
  `BaseRequest::createTLSSettings()`. The settings reaching the `HTTP_Request2` config are tested in
  `tests/AppFrameworkTests/Connectors/TLSSettingsTest.php` and
  `tests/AppFrameworkTests/Connectors/RequestSendingTest.php` (L403–L417).
- **Request cache:** `src/classes/Connectors/Request/BaseRequest.php` follows this flow:
  1. `getData()` checks `RequestCache::isValid()` and returns the cached response first.
  2. Otherwise it simulates or sends live, then calls `RequestCache::storeResponse()`.

  The cache key is `getCacheHash()`, an md5 over `getHashData()`. Restoring goes
  `RequestCache::fetchResponse()` → `ConnectorResponse::unserialize()` →
  `src/classes/Connectors/Response/ResponseSerializer.php` → `RequestSerializer::unserialize()`.
  `RequestSerializer::unserialize()` rebuilds a plain `MethodRequest` or `URLRequest`.
- **Transport:** `src/classes/Connectors/Request/Adapter/CurlAdapter.php` subclasses PEAR's cURL
  adapter to fix body delivery for non-POST methods. Stock PEAR
  (`vendor/pear/http_request2/HTTP/Request2/Adapter/Curl.php`, `createCurlHandle()` method switch)
  uses native modes for GET, POST, HEAD and PUT (`CURLOPT_UPLOAD`), and `CURLOPT_CUSTOMREQUEST` for
  every other verb. The framework subclass additionally sets `CURLOPT_CUSTOMREQUEST` for PUT and
  for empty-body POST, which is what makes those two keep their verb on a 303. The adapter's
  retirement criterion is that `RequestMethodsLiveHTTPTest` passes with the stock adapter.
  `BaseRequest` always enables `follow_redirects` (L1068).
- **Problem details:** `src/classes/Connectors/Response/ProblemDetail.php`, `fromJSON()`.
- **Tests:** `tests/AppFrameworkTests/Connectors/` (default suite, plus the `live-http` group
  against `tests/application/request-tests/endpoint-echo.php`), `tests/AppFrameworkTests/AppSettings/`
  and `tests/AppFrameworkTests/Application/MessagelogsTest.php`.

## Approach / Architecture

The fixes fall into four groups:

1. **App settings and kill switch (steps 1–2).**
   - The writer's docblocks stop claiming enforcement. They state that callers validate through
     `validateValue()` first, and that the form does so.
   - The kill switch resolves with a single `getBool()` read.
2. **Request cache correctness (steps 5–7).**
   - The hash separates query data from form data.
   - A cache hit binds the cached HTTP response to the request that asked for it, instead of a
     lossy reconstruction. The current request's status policy (including a subclass's
     `$codesByMethod`) then decides validity. The hash already includes the effective expected
     codes, so a hit only happens under an equal policy.
   - `setLiveInSimulation()` is documented as "live instead of simulated", with caching still
     applying when explicitly enabled. See Considered Alternatives.
3. **Transport (step 8).**
   - `CurlAdapter` gives PUT (`CURLOPT_UPLOAD`) and POST (`CURLOPT_POST`) back their native cURL
     modes, so libcurl's RFC-correct redirect handling applies to them again. That undoes the
     regression the subclass itself introduced. For POST this means leaving every POST, empty or
     not, to the base adapter, which already delivers an empty body correctly.
   - Custom verbs (PATCH, DELETE, …) keep `CURLOPT_CUSTOMREQUEST`, exactly as stock PEAR does, and
     therefore keep their verb on a 303. This is documented, not changed.
4. **Small correctness fixes (steps 3–4).** `ProblemDetail` drops its wrong post-decode list
   check, and the message-log tests restrict themselves to their own rows.

## Rationale

- **Validation stays in the form.** The form is the writer's sole consumer and already validates
  every value through the writer's own `validateValue()`, so the rules live in one place. A second
  check inside `write()` would be validation in depth: it runs twice on the only real path and
  guards only against developer code that bypasses the documented contract. The Copilot finding
  is that the class promises something it does not do; correcting the promise resolves it.
- **Binding cached responses to the current request.** This removes a whole class of
  reconstruction losses (subclass type, `$codesByMethod`, any future subclass state) instead of
  serializing more fields. The live request is always in hand when the cache is read.
- **Native cURL modes for PUT and POST only.** The adapter exists to work around upstream
  defects, and its retirement criterion is "the live tests pass with the stock adapter". Fixing
  what the subclass broke keeps that criterion reachable. Adding redirect behaviour stock PEAR does
  not have (`CURLFOLLOW_OBEYCODE` for custom verbs) would make it unreachable, depends on the
  libcurl version, and serves no current consumer: none of the APIs the framework's consumers write
  to (CoMa, Pigeon, MailForge) answer a write with a 303.
- **No handshake-level TLS tests.** What the framework owns is turning `TLSSettings` into the
  `ssl_verify_*` and `ssl_cafile` config of `HTTP_Request2`, and that is tested. Whether PEAR,
  libcurl and OpenSSL then reject a bad certificate is their behaviour. Testing it would need
  certificate generation, a `proc_open` server and a stderr handshake protocol in the default
  suite: a large, flake-prone maintenance surface that tests no framework code.

## Considered Alternatives

| Decision | Chosen Shape | Alternatives Considered | Trade-Off Summary |
|----------|--------------|-------------------------|-------------------|
| Validation in `write()` (r4932204842) | Correct the docblocks: callers validate via `validateValue()`; the form does. | Throw a new `AppSettingsException` from `write()` on invalid values. Return an error string. | The form is the sole consumer and already validates with the same rules. Enforcing again in the writer is validation in depth, which the platform stance rejects (user ruling, 2026-12-15). A `bool` return already means "existed before", so an error return is out. |
| Forced-live vs. cache (r4932204632) | Narrow the `setLiveInSimulation()` guarantee: it selects live over simulated. An explicitly enabled cache still answers from entries stored by identical *live* requests. | (a) Bypass cache reads when `liveInSimulation` is set. (b) Forbid caching for non-safe methods. | The hash already separates simulated from live entries, so a hit can only replay a real live response, which is what `setCacheEnabled()` promises. (a) makes one flag silently override another. (b) breaks `MethodRequest` read calls, which use POST. |
| Cached response vs. subclass policy (r4932205058) | `RequestCache::fetchResponse()` passes its owning request into `ResponseSerializer::unserialize()`, which binds to it. | Serialize the request class name and re-instantiate the subclass. Persist the resolved `$codesByMethod` list. | Re-instantiating needs constructor knowledge and fails for anonymous or test classes. Persisting resolved codes contradicts the serializer's "overrides only" rule. Binding uses the exact policy in force and needs no new payload fields. |
| Cache hash data (r4932204736) | Hash `getGetData()` and `getPostData()` as separate entries. | Hash `buildURL()` plus `getPostData()`. | Separate arrays are explicit and do not depend on URL encoding details. Both work, and this one matches the existing per-field hash entries. |
| 303 handling (r4932204500) | Native modes for PUT and POST; custom verbs keep stock PEAR behaviour, documented. | `CURLFOLLOW_OBEYCODE` for custom verbs (libcurl ≥ 8.13). Disable `follow_redirects` for write methods. Implement redirect following in PHP. | The chosen shape fixes exactly what the subclass broke and keeps the retirement criterion reachable. `CURLFOLLOW_OBEYCODE` adds behaviour the stock adapter lacks, so the adapter could never retire, and no consumer needs it. Disabling redirects changes behaviour for every consumer. A PHP redirect loop duplicates libcurl. |
| TLS certificate coverage (r4932205185) | Decline; rely on the existing config-level tests of the framework's TLS wiring. | Loopback `tls://` server with generated certificates. Public test hosts (badssl.com). | Both alternatives test PHP, libcurl and OpenSSL rather than framework code. The loopback server adds substantial test infrastructure to the default suite; public hosts make the suite network-dependent. |

## Pattern Alignment

- Follows the commented `getHashData()` entries in `src/classes/Connectors/Request/BaseRequest.php`
  (L1456–L1481): every hash change gets a comment explaining the collision it prevents.
- Follows the request-test endpoint convention of `tests/application/request-tests/endpoint-echo.php`
  (docblock naming the consuming test) for the new redirect endpoint.
- Follows the `live-http` group convention (`docs/agents/project-manifest/testing.md` L402–L441)
  for the redirect test, which needs the test web server.
- Follows the `CurlAdapter` docblock's own contract: it only corrects upstream defects, and its
  retirement criterion stays reachable.
- No departures.

## Structural Improvements

| Structure | Observation | Decision | Reason |
|-----------|-------------|----------|--------|
| `src/classes/Application/AppSettings/AppSettingWriter.php` | The class docblock calls the writer the path that "validates typed values", but validation lives in the form | Promoted to step 1 (docblock correction) | The docblock is the defect; enforcing in the writer was rejected as validation in depth |
| `tests/AppFrameworkTests/Connectors/TLSKillSwitchTest.php` (`CountingDriverSettings`) | Counts `exists()` instead of the real store read, so it cannot detect a double read | Promoted to step 2 | The double must count `get()` to observe the finding at all |
| `src/classes/Connectors/Request/RequestCache.php` / `ResponseSerializer.php` | Cache read reconstructs a lossy request copy although the live request is in hand | Promoted to step 6 | Root cause of r4932205058; fixing it removes the whole class of losses |
| `src/classes/Connectors/Request/BaseRequest.php` (`getHashData()`) | Hashes the merged `getPayload()` view | Promoted to step 5 | Direct cause of r4932204736 |
| `src/classes/Connectors/Request/Adapter/CurlAdapter.php` | One branch handles PUT, empty POST and custom verbs alike, overriding native modes stock PEAR uses; the empty-POST override corrects no recorded defect | Promoted to step 8 | Direct cause of r4932204500 for PUT and POST; dropping the empty-POST override also shrinks the adapter toward its retirement |
| `src/classes/Connectors/Response/ProblemDetail.php` | Post-decode list check duplicates the `{` check and is wrong | Promoted to step 3 | Direct cause of r4932205307 |
| `tests/AppFrameworkTests/Application/MessagelogsTest.php` (helper) | `UPDATE … WHERE category` touches foreign rows | Promoted to step 4 | Same helper as the finding |
| `src/classes/Connectors/Request/RequestSerializer.php` (`unserialize()` still rebuilds plain classes) | Public no-request path still loses subclass state | Rejected | After step 6 the cache no longer uses it. Making it subclass-aware would need constructor knowledge for no current consumer. |

## Detailed Steps

1. **Correct the `AppSettingWriter` validation contract** (r4932204842). Documentation only, no
   behaviour change.
   - Class docblock: replace "validates typed values, stores or deletes the setting…" with wording
     that the writer stores or deletes the setting and logs the change, and that it does not
     validate: callers validate first through `validateValue()`, as `AppSettingsEditForm` does.
   - `write()` docblock: state that the value must already have passed `validateValue()`, and that
     an unvalidated value is stored as given.
   - `validateValue()` docblock: state that it is the single home of the typed-value rules, called
     by the form before writing.
   - `AppSettingsEditForm` needs no change.
2. **Single store read in the TLS kill switch** (r4932204949).
   - In `KillSwitchTLSDefaults::resolveSwitch()`, replace the `exists()`/`getBool()` pair with
     `return $settings->getBool(self::APP_SETTING_DISABLE_VERIFICATION);`. Keep the memoization and
     the fail-secure catch.
   - In `tests/AppFrameworkTests/Connectors/TLSKillSwitchTest.php`, rework `CountingDriverSettings`
     so it overrides and counts `get()`, delegating to the real settings. Drop the `exists()` and
     `getBool()` overrides so the inherited methods route through the counted `get()`. Rename
     `existsCalls` to `readCalls`.
   - `test_settingResolvedOncePerInstance` asserts `readCalls === 1`.
   - `test_unavailableSettings_fallBackToInner` keeps its own anonymous throwing `DriverSettings`
     double (L154–L185), separate from `CountingDriverSettings`. Retarget that throwing double so it
     overrides `getBool()` instead of `exists()` and throws from it; `CountingDriverSettings` never
     throws.
3. **Accept integer-keyed problem documents** (r4932205307). In `ProblemDetail::fromJSON()`, remove
   the `if($data !== array() && array_is_list($data))` guard. Update the comment above the `{`
   check to state that it alone excludes JSON arrays.
4. **Isolate the message-log ordering tests** (r4932205408). In
   `tests/AppFrameworkTests/Application/MessagelogsTest.php`:
   - `createEntriesWithIdenticalDate()` updates only the created rows
     (`WHERE log_id IN (…)` over the returned IDs).
   - Both `test_sameDateOrderedByIDDescending` and `test_sameDateOrderedByIDAscending` call
     `$criteria->selectCategory('tie-category')` before `getIDs()`.
5. **Separate query and form data in the cache hash** (r4932204736). In
   `BaseRequest::getHashData()`, replace `$this->getPayload()` with two entries,
   `$this->getGetData()` and `$this->getPostData()`. Add a comment naming the masking collision it
   prevents.
6. **Bind cached responses to the requesting instance** (r4932205058).
   - Add an optional `?BaseRequest $request = null` parameter to `ResponseSerializer::unserialize()`
     and `ConnectorResponse::unserialize()`. When given, `ResponseSerializer` skips
     `BaseRequest::unserialize()` and builds the `ConnectorResponse` against that request. The
     status is then validated against the current effective policy, including `$codesByMethod`.
   - Keep the fork a single thin branch at the point where the request is resolved
     (`ResponseSerializer.php` L57–L61): use the given request, otherwise deserialize `KEY_REQUEST`
     and return `null` on failure as today. Everything after it — the log prefix, the logged URL,
     the `HTTP_Request2_Response` effective URL and the `ConnectorResponse` — keeps reading the one
     resolved `$request`, so on a bound read none of them touches the deserialized request. No
     second, interleaved code path.
   - The no-request form keeps its current behaviour.
   - `RequestCache::fetchResponse()` passes `$this->request`.
   - Document the parameter in both docblocks and in the README cache section (step 9). Both state
     that the stored `KEY_REQUEST` payload is ignored on a bound read.
7. **Narrow the forced-live guarantee** (r4932204632).
   - Rewrite the `BaseRequest::setLiveInSimulation()` docblock: it makes the request go out live
     instead of simulated. When caching is enabled on the request, a valid cache entry stored by an
     identical live request is still returned, so a write that must always reach the remote API
     must not enable caching.
   - Mirror this in `isLiveRequest()`'s docblock, where relevant, and in the README "Simulation
     Mode" section (step 9). The README states explicitly that a write which must always reach the
     remote API must not enable caching.
8. **Restore native redirect semantics for PUT and POST in `CurlAdapter`** (r4932204500).
   - **Verify the two transport assumptions first** (see Assumptions and Risks), because they
     decide whether this step needs its documented fallback. Before writing the adapter docblock,
     create `endpoint-redirect.php` (below) and the two live tests (`test_redirect303SwitchesToGet`,
     `test_emptyPostBodyIsDelivered`), apply the PUT and POST adapter changes, and run the
     `live-http` group. Settle both questions from that run: does a native-mode PUT turn into GET on
     a 303, and does the stock adapter deliver an empty-body POST with `Content-Length: 0`
     and no chunked encoding. Where either deviates, apply the fallback
     from Risks & Mitigations; never add redirect handling.

   Background for the POST change: the subclass's original empty-POST override corrected no
   recorded defect. Commit `af310db3`, which introduced `CurlAdapter`, documents only two defects
   (custom verbs with a body hang; PUT sends chunked plus `Content-Length`). Empty-body POST fell
   into the override only because the `$handledByBase` condition requires `contentLength > 0`. The
   stock adapter already handles it: `calculateRequestLength()`
   (`vendor/pear/http_request2/HTTP/Request2/Adapter.php` L123–L131) sets `content-length: 0` for
   POST, and because `BaseRequest` always enables `follow_redirects`, `workaroundPhpBug47204()`
   (`vendor/pear/http_request2/HTTP/Request2/Adapter/Curl.php` L429–L452) unsets that header and
   sets `CURLOPT_POSTFIELDS` to the empty body, so cURL announces `Content-Length: 0` itself in
   native `CURLOPT_POST` mode. The override's only effect on POST was the `CURLOPT_CUSTOMREQUEST`
   that keeps the verb on a 303.

   Restructure `CurlAdapter::createCurlHandle()`:
   - GET, HEAD and **all** POST requests (with or without a body) are left to the base adapter.
     The `$handledByBase` condition drops its `contentLength > 0` clause for POST. No extra
     `curl_setopt()` call is added for empty-body POST.
   - **PUT:** keep the base adapter's native `CURLOPT_UPLOAD`. Only add `CURLOPT_INFILESIZE`, which
     still fixes the chunked/`Content-Length` defect. Never set `CURLOPT_CUSTOMREQUEST`.
   - **Any other verb** (PATCH, DELETE, custom): unchanged — `CURLOPT_UPLOAD`,
     `CURLOPT_CUSTOMREQUEST` and `CURLOPT_INFILESIZE`. Like stock PEAR, these keep their verb when
     following a redirect.
   - Update the class docblock:
     - The defect list keeps exactly the two upstream defects. The paragraph naming the cases
       "corrected here" lists PUT (missing `CURLOPT_INFILESIZE` only) and custom verbs (upload
       mode, verb and length); POST in every form, GET and HEAD are left to the base adapter.
     - A redirect paragraph states that PUT and POST follow libcurl's native redirect handling (a
       303 switches to GET), while custom verbs keep their verb on any redirect, matching the stock
       adapter. Adding redirect behaviour beyond the stock adapter is deliberately out of scope, so
       the retirement criterion stays reachable.
     - Update the inline comment above `$handledByBase` to match: POST is sent by the base adapter
       through `CURLOPT_POSTFIELDS` in both cases, which announces its own content length,
       including `0`.
   - Add a new endpoint, `tests/application/request-tests/endpoint-redirect.php`. It answers with
     the `status` query parameter (default 303) and a `Location` header pointing at
     `endpoint-echo.php`. Its docblock names the consuming test.
9. **Documentation.** Apply every entry under Documentation Updates, then run `composer build-docs`.

## Dependencies

- Steps 1–8 are independent of each other, except that steps 5, 6 and 7 all edit
  `src/classes/Connectors/Request/BaseRequest.php` (different methods) and should be sequenced
  5 → 6 → 7 to avoid merge friction.
- Step 9 depends on steps 1–8.

## Required Components

- `src/classes/Application/AppSettings/AppSettingWriter.php` (modified, docblocks only)
- `src/classes/Connectors/Request/KillSwitchTLSDefaults.php` (modified)
- `src/classes/Connectors/Response/ProblemDetail.php` (modified)
- `src/classes/Connectors/Request/BaseRequest.php` (modified)
- `src/classes/Connectors/Request/RequestCache.php` (modified)
- `src/classes/Connectors/Response/ResponseSerializer.php` (modified)
- `src/classes/Connectors/Response/ConnectorResponse.php` (modified)
- `src/classes/Connectors/Request/Adapter/CurlAdapter.php` (modified)
- `tests/application/request-tests/endpoint-redirect.php` (**new**)
- Modified tests: `tests/AppFrameworkTests/Connectors/TLSKillSwitchTest.php`,
  `tests/AppFrameworkTests/Connectors/ProblemDetailTest.php`,
  `tests/AppFrameworkTests/Application/MessagelogsTest.php`,
  `tests/AppFrameworkTests/Connectors/RequestTest.php`,
  `tests/AppFrameworkTests/Connectors/RequestSendingTest.php`,
  `tests/AppFrameworkTests/Connectors/RequestMethodsLiveHTTPTest.php`

## Assumptions

- The branch head is `64e83771` or a descendant containing it. The eight resolved fixes stay as
  verified.
- libcurl switches a native-mode PUT or POST to GET when following a 303. The live test proves
  this; if it does not hold for PUT, the test documents the deviation in the adapter docblock
  instead of adding custom redirect handling.
- The stock cURL adapter sends an empty-body POST correctly on its own (native `CURLOPT_POST`,
  `CURLOPT_POSTFIELDS => ''` via `workaroundPhpBug47204()`, `Content-Length: 0`). Code
  reading supports this; `test_emptyPostBodyIsDelivered` proves it. If it does not hold, the
  fallback in Risks & Mitigations applies.
- `HTTP_Request2`'s socket adapter switches POST and PUT to GET on a 303. The live test proves
  this; if it does not hold, the test documents the deviation for the socket adapter instead of
  changing PEAR.
- Changing the cache hash (step 5) invalidates existing cache entries once. That is acceptable,
  because this release already changed the hash inputs.

## Constraints

- No release: v7.10.0 stays untagged.
- The kill switch stays lazy, memoized, fail-secure and wired only in `BaseRequest::createTLSSettings()`.
- `RequestSerializer` keeps persisting overrides only.
- `CurlAdapter` only corrects upstream defects. `CurlAdapterUpstreamContractTest` and the adapter's
  retirement criterion must keep passing and stay accurate: no live test may assert behaviour the
  stock adapter cannot provide.
- Test doubles that expose counters are named classes (PHPStan).

## Out of Scope

- Enforcing validation inside `AppSettingWriter::write()` — the form, its sole consumer, already
  validates with the same rules; a second check is validation in depth (user ruling, 2026-12-15).
- 303 → GET for custom verbs (PATCH, DELETE) via `CURLFOLLOW_OBEYCODE` — adds behaviour the stock
  adapter lacks, which makes the adapter's retirement criterion unreachable; it depends on
  libcurl ≥ 8.13 and no consumer's API answers a write with a 303.
- Handshake-level TLS certificate tests (loopback TLS server) — they test PHP, libcurl and
  OpenSSL rather than framework code; the framework's TLS wiring is already tested at config level.
  Residual gap, recorded deliberately: the socket adapter reports a certificate failure with a
  message indistinguishable from an unreachable server, so a regression below the
  `HTTP_Request2` config would not be diagnosable from that error. A cheap later option, if the
  gap ever matters, is a test asserting the effective `CURLOPT_SSL_VERIFY*`/`CURLOPT_CAINFO`
  options on the handle `CurlAdapter` creates — still config-level, but one layer closer to the
  transport. Not added here: no consumer has hit the gap, and the existing tests already cover
  the framework-owned mapping.
- Making `RequestSerializer::unserialize()` subclass-aware — after step 6 no caller needs it (see
  Structural Improvements).
- A PHP-level redirect implementation — it duplicates libcurl.
- Changing which redirects are followed (`follow_redirects`, `strict_redirects` for 301/302 POST) —
  not raised by the review and a behaviour change for every consumer.
- Routing other `AppSettingsFilterCriteria::addSetting()` callers through the writer — unaudited by
  design (insight `51cc26d9`) and outside the review's findings.

## Human Actions

| # | Action | When | Why an agent cannot do it |
|---|--------|------|---------------------------|
| 1 | Push the fixes to `feature-connectors-write-requests` and resolve the ten open Copilot threads on PR #111. Thread r4931665069 (`'0'` values) needs only resolving: the fix shipped in `9f6a5873`. Reply with the rationale where the fix differs from Copilot's suggestion: r4932204632 (narrowed contract, step 7), r4932204842 (the form is the validation layer; docblock corrected), r4932204500 (PUT/POST fixed; custom verbs keep stock PEAR behaviour), r4932205185 (declined: tests third-party TLS, framework wiring already covered). | After the run | Pushing and PR conversation management belong to the user; agents never run Git write commands |
| 2 | Re-request the Copilot review on PR #111 | After the run | Review requests are a PR-owner action |

## Acceptance Criteria

- AC-01: The `AppSettingWriter` class and `write()` docblocks state that the writer does not validate and that callers validate through `validateValue()` first; no docblock in the class claims the writer validates. `write()` behaviour is unchanged.
- AC-02: Resolving the TLS kill switch performs exactly one settings store read per `KillSwitchTLSDefaults` instance, and remains fail-secure when the read throws.
- AC-03: `ProblemDetail::fromJSON('{"0":"a","1":"b"}', null, false)` returns a problem detail. JSON arrays, scalars and the existing non-problem bodies still return `null`.
- AC-04: The message-log ordering tests pass regardless of pre-existing rows in the message-log table.
- AC-05: Two requests that differ only in a query parameter masked by a form field of the same name produce different cache hashes.
- AC-06: A cached response is restored against the requesting instance. A request subclass whose `$codesByMethod` accepts a non-default code (e.g. 226 for PATCH) receives its cached response as a success, and `getRequest()` returns that instance.
- AC-07: `ResponseSerializer::unserialize()` and `ConnectorResponse::unserialize()` keep working without a request argument.
- AC-08: The `setLiveInSimulation()` docblock and the Connectors README state that an enabled cache still answers forced-live requests from entries of identical live requests. A test pins that behaviour.
- AC-09: Through both the curl and the socket adapter, POST and PUT requests that receive a 303 follow it with GET and an empty body. The `CurlAdapter` docblock and the README state that custom verbs keep their verb on a redirect, as with the stock adapter.
- AC-10: The existing body-delivery live tests still pass, including empty-body POST: no chunked encoding, and a correct `Content-Length`.
- AC-11: `composer test`, `composer test-group -- live-http` and PHPStan pass with no new baseline entries.
- AC-12: The changelog, Connectors README, testing manifest and generated `.context/` docs reflect the changes.

## Testing Strategy

Every behavioural fix gets a regression test that fails on the current branch head and passes
after the fix. Unit-level tests use the existing `RecordingRequest` transport seam and counting
doubles. The 303 behaviour is proven over real sockets against the test web server (`live-http`
group). Step 1 changes documentation only and needs no test. The full default suite, the
`live-http` group and PHPStan run at the end.

## Test Plan

- `tests/AppFrameworkTests/Connectors/TLSKillSwitchTest.php`:
  - `test_settingResolvedOncePerInstance` asserts `readCalls === 1`, counted at `get()` — AC-02
  - `test_unavailableSettings_fallBackToInner`: its separate throwing double throws from
    `getBool()`, and the switch still falls back securely — AC-02
- `tests/AppFrameworkTests/Connectors/ProblemDetailTest.php`:
  - new `test_fromJSON_integerKeyedObject`: `{"0":"a","1":"b"}` with
    `$requireStandardMember = false` returns a problem detail with both members retained. This
    input returns `null` on the current head; an object that also carries `title` does not
    exercise the defect — AC-03
  - existing `provideNonProblemBodies()` cases still return `null` — AC-03
- `tests/AppFrameworkTests/Application/MessagelogsTest.php`:
  - both ordering tests pass with an extra unrelated message-log row inserted before
    `createEntriesWithIdenticalDate()` inside the transaction — AC-04
- `tests/AppFrameworkTests/Connectors/RequestTest.php`:
  - new `test_cacheHash_separatesQueryAndFormData`: query `id=1`/form `id=3` vs. query
    `id=2`/form `id=3` give different hashes — AC-05
- `tests/AppFrameworkTests/Connectors/RequestSendingTest.php`:
  - new `test_cachedResponse_usesRequestingSubclassPolicy`: a named `RecordingRequest` subclass
    with `$codesByMethod = [PATCH => [226]]` and the cache enabled. The first `getData()` stores a
    canned 226. A second identical instance gets a non-error response from the cache, the
    transport is not invoked, and `getRequest()` is the second instance — AC-06
  - new `test_responseUnserialize_withoutRequest_stillRestores` — AC-07
  - new `test_liveInSimulation_cacheStillAnswersFromLiveEntry`: pins the narrowed contract from
    step 7 — AC-08
- `tests/AppFrameworkTests/Connectors/RequestMethodsLiveHTTPTest.php`:
  - new `test_redirect303SwitchesToGet`, a matrix of {curl, socket} × {POST, PUT} against
    `endpoint-redirect.php`: the echoed method is GET with an empty body — AC-09
  - new `test_emptyPostBodyIsDelivered` (curl and socket): an empty-body POST against
    `endpoint-echo.php` echoes method POST, an empty body, `contentLength` `'0'` (present, not the
    `''` the endpoint reports for an absent header) and an empty `transferEncoding`. A duplicated
    header is not observable through the endpoint's `$_SERVER` view; the request completing with
    these values is the oracle. It confirms that the base adapter handles empty POST once the
    override is gone — AC-10
  - existing `test_bodyIsDeliveredIntact` and `test_binaryBodyIsDeliveredIntact` stay green — AC-10
- `tests/AppFrameworkTests/Connectors/CurlAdapterUpstreamContractTest.php`: unchanged, stays green — AC-11
- Full run: `composer test`, `composer test-group -- live-http`, PHPStan — AC-11
- AC-01 and AC-12 are documentation criteria, verified by review of the changed docblocks and docs.

## Documentation Updates

- `changelog.md` (v7.10.0 section), add bullets:
  - "Connectors: 303 redirects of PUT and POST requests are followed with GET."
  - "Connectors: Cache keys separate query and form data; cached responses are validated against
    the requesting instance's response codes."
  - "Connectors: The TLS kill switch reads the setting once per request."
  - "Connectors: Problem documents with numeric member names are recognized."

  — AC-12
- `src/classes/Connectors/README.md`:
  - "Simulation Mode": the narrowed `setLiveInSimulation()` contract and its cache interaction,
    including the explicit rule that a write which must always reach the remote API must not
    enable caching.
  - Cache sections (around L208–L211 and L449–L470): hash inputs now list query and form data
    separately, and a cache hit is restored against the requesting instance; the stored
    `KEY_REQUEST` payload is ignored on such a bound read.
  - "Keeping the curl workaround effective" paragraph: PUT and POST use native cURL modes and
    follow 303 with GET; custom verbs keep their verb on redirects, as with the stock adapter.

  — AC-12
- `src/classes/Application/AppSettings/AppSettingWriter.php` docblocks — see step 1 — AC-01
- `docs/agents/project-manifest/testing.md`:
  - Live-HTTP table: add `test_redirect303SwitchesToGet` and `test_emptyPostBodyIsDelivered` to the
    `RequestMethodsLiveHTTPTest` row, and `endpoint-redirect.php` to the endpoint list.

  — AC-12
- `.context/` — regenerate with `composer build-docs` (never committed from this feature branch) — AC-12

## Risks & Mitigations

| Risk | Mitigation |
|------|------------|
| **Without the override, the stock adapter does not deliver an empty-body POST correctly (no `Content-Length: 0`, chunked encoding, or a hang)** | `test_emptyPostBodyIsDelivered` asserts the echoed method, empty body and headers through both adapters, and runs before the docblock is written. Code reading predicts a pass (see step 8 background). If it fails, add the smallest native-mode correction inside `createCurlHandle()` for empty-body POST only, for example `CURLOPT_POSTFIELDS => ''` — never `CURLOPT_CUSTOMREQUEST` — and record the observed defect in the docblock's defect list, so the list stays accurate. |
| **A native-mode PUT does not switch to GET on a 303 in libcurl** | The live test shows it. If so, the PUT case is documented in the adapter docblock as keeping its verb, and the test asserts the documented behaviour; no custom redirect handling is added. |
| **Binding cached responses to the current request changes `getRequest()` identity for cache hits** | This is the intended behaviour (AC-06). The no-request path is unchanged (AC-07). The README documents it. |
| **A developer calls `AppSettingWriter::write()` directly with an unvalidated value** | Accepted. The docblocks state the contract; the form is the only consumer and validates. Responsibility rests with the caller. Revisit trigger: the writer is the one audited write path, so a second consumer of `write()` is the point to reconsider enforcing validation there. |
| **The nullable-request fork in `ResponseSerializer::unserialize()` grows into two interleaved paths** | Step 6 confines the fork to the single point where the request is resolved; everything downstream reads one `$request`. `test_cachedResponse_usesRequestingSubclassPolicy` and `test_responseUnserialize_withoutRequest_stillRestores` cover both sides of the fork. |

## Recommended Workflow
- **Workflow:** standalone
- **Rationale:** With the TLS test infrastructure and the writer exception removed, what remains is a set of small, independent fixes inside one module and well-understood patterns, each with a direct regression test; one developer session with self-review suffices.
