
# Plan

## Plan Audit Cycles
- Audits: 1 (Sonnet 5.5 ×1) — Plan Auditor v1.15.0
- Architectural Reviews: none — Plan Architect Reviewer v2.7.0

## Prior Project Context

- `2026-12-15-connectors-pr111-review-fixes` (archived) answered the first two Copilot rounds on PR #111 and set the triage stance this plan follows: a genuine finding is weighed against framework philosophy before it becomes a fix; validation lives once; the curl adapter stays retirable; third-party behaviour (libcurl, OpenSSL) is not tested; the fix that removes or narrows code wins over the one that adds machinery.
- The Connectors write-requests lineage ended at rework-5; review fixes go into standalone `connectors-pr111-review-fixes` plans against the unreleased v7.10.0.
- Insight `97f39643-897a-4851-aa66-fee01fe4e813` records the TLS kill switch as the operator's no-deploy escape hatch; step 3 closes a path where it could not escape.

## Summary

Copilot's third review of PR #111 (review `6356317615`, against `59cd2a6f`) left eight new comments. Six are genuine defects in code this PR introduced or touches and are fixed here, each with the smallest shape that removes the defect: request credentials join the cache hash; PUT/PATCH/DELETE form data rejects a content type it cannot honour; a disabled TLS verification no longer trips over a broken CA file path; 205 and 304 join 204 as content-free statuses for method requests; plain-JSON problem detection is limited to error statuses; and a failure to write the cache entry no longer fails a request that already succeeded. Two comments are declined: moving cache files out of the web-served temp folder (pre-existing, framework-wide storage topic — addressed by a README warning instead) and the `methodVar` value `'0'` (unrealistic input).

## Architectural Context

- `src/classes/Connectors/Request/BaseRequest.php` — builds the `HTTP_Request2` (`createRequest()`), encodes non-POST form data (`applyFormDataAsBody()`, guarded by `requireNoBodyConflict()`), and defines request identity for caching (`getHashData()`, a hand-maintained list with a comment per entry). Error codes `339001`–`339011` live here.
- `src/classes/Connectors/Request/TLSSettings.php` — `applyTo()` maps the effective TLS policy onto `ssl_verify_peer`/`ssl_verify_host`/`ssl_cafile`; the runtime kill switch feeds `isVerificationEnabled()`.
- `src/classes/Connectors/Request/RequestCache.php` — atomic write in `storeResponse()`; `fetchResponse()` already treats a corrupt entry as a miss.
- `src/classes/Connectors/Response/ResponseSerializer.php` — JSON-encodes status, raw body, response headers and the serialized request via `ConvertHelper::var2json()`, which throws on invalid UTF-8.
- `src/classes/Connectors/Response/ConnectorResponse.php` — skips the `MethodRequest` JSON envelope check for bodyless responses (`isBodylessResponse()`).
- `src/classes/Connectors/Response/ProblemDetail.php` — `fromHTTPResponse()` accepts any `application/problem+json` object and, for other media types, any JSON object with a `type` or `title`.
- `src/classes/Connectors/README.md` — module documentation; `changelog.md` holds the unreleased v7.10.0 entry.

## Approach / Architecture

Six local corrections, each inside the method that owns the behaviour, no new classes:

1. **Cache identity:** `getHashData()` gains `$this->auth`, with the same style of explanatory comment as its siblings.
2. **Form-data media type:** `applyFormDataAsBody()` checks a caller-set `Content-Type` before encoding. Only an absent header or `application/x-www-form-urlencoded` (media type compared case-insensitively, parameters ignored) is accepted; anything else throws `ConnectorException` with the new `BaseRequest::ERROR_FORM_DATA_CONTENT_TYPE_MISMATCH` (`339012`), mirroring `requireNoBodyConflict()`.
3. **TLS:** `TLSSettings::applyTo()` returns right after setting the verify flags when verification is disabled — the CA file is neither checked nor applied.
4. **Bodyless statuses:** a named constant on `ConnectorResponse` lists the content-free statuses (204, 205, 304); `isBodylessResponse()` checks membership instead of the 204 literal.
5. **Problem detection:** `ProblemDetail::fromHTTPResponse()` returns `null` for a non-`application/problem+json` response whose status is below 400, before decoding. Explicit problem documents keep working for any status; `fromJSON()` and `fromArray()` are unchanged.
6. **Cache store:** `RequestCache::storeResponse()` treats serialization and file-write failures as a skipped cache write — logged, temp file removed, request result returned unchanged — matching how `fetchResponse()` already treats a corrupt entry as a miss.

## Rationale

- Each finding is fixed where the behaviour is decided, so no second layer learns about it.
- Step 2 rejects rather than encodes multipart: `makeMultipart()` has no consumer in the framework, its tests or the HCP Editor, and a loud error keeps a silent wrong body from reaching a server, which is the case the platform's "validate only where meaningful" stance explicitly covers.
- Step 6 fixes the class of defect, not the instance Copilot named. Base64-encoding header values would leave the raw response body, request headers and form data — all JSON-encoded verbatim — able to fail the same way. Since the cache is an optimisation, a failed write should cost a cache miss, never the request.
- Step 5 matches RFC 9457's intent (problem details describe errors) and the reason the fallback exists (Spring services sending problem documents as `application/json` on 4xx/5xx).

## Considered Alternatives

| Decision | Chosen Shape | Alternatives Considered | Trade-Off Summary |
|----------|--------------|-------------------------|-------------------|
| Non-UTF-8 header values in the cache | Cache write failure becomes a logged miss | Base64-encode header values (Copilot); base64 the whole payload | Encoding per field fixes headers only and adds a legacy-read branch per field; a non-fatal write covers every field and future ones with one catch. |
| Form data with a non-urlencoded content type | Reject with `339012` | Build a multipart body via `HTTP_Request2_MultipartBody` | Multipart for PUT has no consumer, needs boundary synchronisation with `makeMultipart()`'s fixed boundary, and would be new transport behaviour to maintain; rejecting is one guard in an existing pattern. |
| Cache files in web-served `storage/temp` | Decline; document that cache files hold the request payload | Move connector cache to a new private storage location; ship an `.htaccess` deny | The location predates the PR, the framework has no non-web storage concept, and `storage/` exposure is a deployment concern across all modules — a framework-wide topic, not a PR fix. |
| Problem detection on success statuses | Plain JSON only for status ≥ 400 | Drop the plain-JSON fallback entirely | The fallback is needed for Spring services; restricting by status removes the false positive and keeps the use case. |
| Bodyless statuses | Named constant `[204, 205, 304]` | Extend the inline condition with two more literals | The constant names the rule ("content-free statuses") so the next status is one array entry, not another `||`. |

## Pattern Alignment

- Follows the loud-rejection pattern of `requireNoBodyConflict()` in `src/classes/Connectors/Request/BaseRequest.php` for step 2, including a dedicated error code in the `339xxx` range per `docs/agents/project-manifest/constraints.md`.
- Follows the commented-entry pattern of `BaseRequest::getHashData()` for step 1.
- Follows `RequestCache::fetchResponse()`'s "cache trouble is a miss" handling for step 6.
- No departures.

## Structural Improvements

| Structure | Observation | Decision | Reason |
|-----------|-------------|----------|--------|
| `src/classes/Connectors/Request/BaseRequest.php` `getHashData()` | Hand-maintained list of identity fields; three review rounds found omissions | Rejected | Deriving identity automatically would need a refactor of all request state into a typed value object — a post-release topic, not a PR fix. The per-entry comments plus step 1's test keep it reviewable. |
| `src/classes/Connectors/Response/ConnectorResponse.php` `isBodylessResponse()` | Status literal encodes "content-free statuses" incompletely | Promoted to step 4 | One constant replaces the literal and names the rule. |
| `src/classes/Connectors/Request/RequestCache.php` `storeResponse()` | Write failures propagate after a successful send, unlike the read side | Promoted to step 6 | Aligns the write path with the read path's existing tolerance. |
| `src/classes/Application/Application.php` temp folder | Web-reachable by design (`getTempFolderURL()`), used for connector cache files | Rejected | Framework-wide storage exposure; out of this PR's blast radius (see Out of Scope). |

## Detailed Steps

1. **Include credentials in the cache hash** — `src/classes/Connectors/Request/BaseRequest.php`, `getHashData()`: add `$this->auth` as an entry, with a comment stating that requests differing only in `useAuth()` credentials must not share a cache entry (response headers and bodies may be user-specific). (Comment 4933570889.)
2. **Reject form data under an incompatible content type** — `src/classes/Connectors/Request/BaseRequest.php`:
   - Add `public const int ERROR_FORM_DATA_CONTENT_TYPE_MISMATCH = 339012;`.
   - In `applyFormDataAsBody()`, before `setBody()`: read the request's `content-type` header; when present and its media type (part before `;`, trimmed, lowercased) is not `application/x-www-form-urlencoded`, throw `ConnectorException` with the new code. Message: form data for PUT/PATCH/DELETE is sent URL-encoded; developer details name the method and the conflicting content type, and point to `setBody()` for other encodings.
   - Update the method docblock with the `@throws`. (Comment 4933570546.)
3. **Skip the CA file when verification is disabled** — `src/classes/Connectors/Request/TLSSettings.php`, `applyTo()`: after setting `ssl_verify_peer`/`ssl_verify_host`, return when `$verify` is `false`, with a comment that the kill switch and `setTLSVerification(false)` must recover from a broken CA path. Update the `@throws` docblock to say 339010 only occurs with verification enabled. `getHashData()` stays as is. (Comment 4933570712.)
4. **Treat 205 and 304 as content-free** — `src/classes/Connectors/Response/ConnectorResponse.php`: add a constant listing `204, 205, 304` (RFC 9110 content-free statuses); `isBodylessResponse()` checks `in_array($result->getStatus(), …, true)` instead of `=== 204`; update the comment at the envelope-check call site ("A successful HEAD or 204 response…") to name the constant. (Comment 4933570832.)
5. **Limit plain-JSON problem detection to error statuses** — `src/classes/Connectors/Response/ProblemDetail.php`, `fromHTTPResponse()`: when the media type is not `application/problem+json` and `$response->getStatus() < 400`, return `null` without decoding. Update its docblock. (Comment 4933570932.)
6. **Make cache write failures non-fatal** — `src/classes/Connectors/Request/RequestCache.php`, `storeResponse()`: wrap serialization and the temp-file write in a `try` catching `AppUtils\ConvertHelper\JSONConverter\JSONConverterException` and `AppUtils\FileHelper_Exception`; on failure, log `Store response | Skipped, could not write the cache entry: {message}`, remove the temp file if present, and return. Remove the `@throws FileHelper_Exception` tag and state in the docblock that a failed write is a cache miss. (Comment 4933571007.)
7. **Documentation** — see Documentation Updates.
8. **Verify** — run `composer test` and `composer analyze` (PHPStan, no new baseline entries). Regenerate the module docs with `composer build-docs` but do not commit `.context/` from the feature branch (per `AGENTS.md`).

## Dependencies

- Steps 1–6 are independent of each other.
- Step 7 follows steps 1–6; step 8 runs last.

## Required Components

- `src/classes/Connectors/Request/BaseRequest.php` (modified)
- `src/classes/Connectors/Request/TLSSettings.php` (modified)
- `src/classes/Connectors/Request/RequestCache.php` (modified)
- `src/classes/Connectors/Response/ConnectorResponse.php` (modified)
- `src/classes/Connectors/Response/ProblemDetail.php` (modified)
- `tests/AppFrameworkTests/Connectors/RequestSendingTest.php` (modified)
- `tests/AppFrameworkTests/Connectors/TLSSettingsTest.php` (modified)
- `tests/AppFrameworkTests/Connectors/ProblemDetailTest.php` (modified)
- `src/classes/Connectors/README.md`, `changelog.md` (modified)

## Assumptions

- The branch is at `59cd2a6f` or a descendant with no further Connectors changes.
- `HTTP_Request2_Response::parseHeaderLine()` accepts raw non-UTF-8 bytes in a header *value*, so the step 6 test can craft a Latin-1 header without a live endpoint. Read from `vendor/pear/http_request2/HTTP/Request2/Response.php` (L269): the value group `(.+)` has no `u` modifier and accepts any byte; only the header name excludes `\x7f`–`\xff`. Not yet executed: the AC-06 test must first assert that the crafted header comes back from `getHeader('x-label')` as the raw `caf\xE9` bytes, so a wrong assumption fails loudly instead of letting the test pass vacuously.

## Constraints

- No adapter changes; `CurlAdapter` stays retirable.
- No new error code outside the `339xxx` range; `339012` is the next free number.
- `.context/` is not committed from the feature branch.

## Out of Scope

- Moving connector cache files out of `storage/temp` or shipping a web-server deny rule (comment 4933570466) — the location predates the PR, form data and headers were already persisted there, the framework has no private storage concept, and `storage/` exposure is a deployment topic across every module. Step 7 adds a README warning instead.
- Defaulting `methodVar` only when absent during deserialization (comment 4933570641) — a query parameter named `0` is not a realistic method variable, and `setMethodVar()` has no consumer beyond a test using `'action'`.
- Multipart encoding for PUT/PATCH/DELETE form data — no consumer exists; step 2 rejects the combination loudly instead.
- Restructuring `getHashData()` into a derived request identity — a refactor of all request state, unrelated to fixing the PR's omissions.

## Human Actions

| # | Action | When | Why an agent cannot do it |
|---|--------|------|---------------------------|
| 1 | Push the branch and reply to / resolve the eight Copilot threads of review `6356317615`, including the two declined ones with the reasons from Out of Scope | After the run | Pushing and answering review threads are the user's actions on the shared repository. |

## Acceptance Criteria

- AC-01: Two otherwise identical requests with different `useAuth()` credentials have different cache hashes; identical credentials give identical hashes.
- AC-02: A PUT, PATCH or DELETE request with form data and a `Content-Type` other than `application/x-www-form-urlencoded` (e.g. after `makeMultipart()`) throws `ConnectorException` with code `339012`; no content type, or `application/x-www-form-urlencoded; charset=UTF-8`, still sends the URL-encoded body.
- AC-03: With verification disabled, a missing CA file neither throws `339010` nor sets `ssl_cafile`; with verification enabled, the existing `339010` behaviour is unchanged.
- AC-04: A `MethodRequest` that accepts 205 or 304 succeeds on an empty body; HEAD and 204 keep succeeding.
- AC-05: `ProblemDetail::fromHTTPResponse()` returns `null` for a `200 application/json` body `{"title":"Widget","id":5}`, still parses the same body on a 4xx status, and still parses `application/problem+json` regardless of status.
- AC-06: A cache-enabled request whose response carries a non-UTF-8 header value returns its response without an exception and leaves no cache file or temp file behind.
- AC-07: The README documents the 339012 rejection, the CA-file behaviour under disabled verification, the status-limited problem fallback, the non-fatal cache write, the content-free statuses (204, 205, 304) accepted without a body for method requests, and that cache files in the temp folder hold the request payload (form data, headers, body); the v7.10.0 changelog entry carries the corresponding bullets.
- AC-08: `composer test` and `composer analyze` pass with no new PHPStan baseline entries.

## Testing Strategy

Unit-level tests in the existing Connectors test classes, using crafted `HTTP_Request2_Response` instances and the existing recording request doubles; no live HTTP endpoint is needed. Then the full suite and PHPStan.

## Test Plan

- `RequestSendingTest::test_cacheHash_differsByAuthCredentials` — different `useAuth()` credentials → different hashes; same credentials → same hash — AC-01.
- `RequestSendingTest::test_postData_incompatibleContentType_rejected` (data provider over PUT, PATCH, DELETE) — `makeMultipart()` plus form data throws code `339012` — AC-02.
- `RequestSendingTest::test_postData_urlencodedContentTypeWithCharset_sent` — explicit `application/x-www-form-urlencoded; charset=UTF-8` still sends the encoded body — AC-02.
- `TLSSettingsTest::test_caFile_missing_ignoredWhenVerificationDisabled` — verification off + missing CA file: no exception, no `ssl_cafile` config — AC-03.
- `TLSSettingsTest::test_caFile_missing_throws339010` (existing) — unchanged, guards the enabled path — AC-03.
- `RequestSendingTest::test_methodRequest_headAndNoContentSucceedWithoutBody` (extended, or a sibling with a data provider over 204/205/304) — accepted empty 205 and 304 are not errors — AC-04.
- AC-05 tests use `ProblemDetailTest`'s existing private helper `createResponse(int $status, string $contentType, string $body)` (L21–L28), which already sets the content type and body; no helper change is needed there.
- `ProblemDetailTest::test_fromHTTPResponse_plainJsonOnSuccess_returnsNull` — `200 application/json` with `title` → `null` — AC-05.
- `ProblemDetailTest::test_fromHTTPResponse_plainJsonWithTitle` (existing, uses 409 and 404) — unchanged; 4xx plain JSON with `title` parsed — AC-05.
- `ProblemDetailTest::test_fromHTTPResponse_problemJsonOnSuccessStatus` — `application/problem+json` on 200 still parsed — AC-05.
- `RequestSendingTest::test_cacheStore_nonUtf8Header_skipsCacheWrite` — cache-enabled `storeResponse()` with a crafted response carrying `X-Label: caf\xE9`: no exception, no cache file, no `.tmp` file — AC-06. `createCraftedResponse(int $status)` (L600–L607) stays unchanged; the test adds the header on the returned instance the way `RequestSendingTest` L228–L230 already adds an `ETag`: `$http->parseHeaderLine("X-Label: caf\xE9"); $http->parseHeaderLine('');`. Before exercising the cache, it asserts `$http->getHeader('x-label') === "caf\xE9"` to confirm the `parseHeaderLine()` assumption (see Assumptions).
- Full suite `composer test` and `composer analyze` — AC-08.

## Documentation Updates

- `src/classes/Connectors/README.md`, "Request Bodies" — form data for PUT/PATCH/DELETE is sent URL-encoded; any other content type with form data throws `339012`; use `setBody()` for other encodings.
- `src/classes/Connectors/README.md`, cache paragraph under "Expected Response Codes" (L205–L220) — `useAuth()` credentials are part of the cache hash; a failed cache write is logged and treated as a miss; cache files live in the application's temp folder (`storage/temp`) and hold the serialized request (form data, headers, body), so requests carrying secrets should not enable caching unless `storage/` is not web-served.
- `src/classes/Connectors/README.md`, "Problem Details (RFC 9457)" — the plain-JSON fallback applies to error statuses (≥ 400) only.
- `src/classes/Connectors/README.md`, "TLS Verification" trust-boundary list (L493) and "Emergency kill switch" — the CA file is only checked and applied when verification is enabled, so the kill switch also recovers from a broken CA path.
- `src/classes/Connectors/README.md`, "Expected Response Codes", new paragraph between L207 (end of the `setExpectedResponseCodes()` paragraph) and L209 (start of the cache-hash paragraph) — for method requests, an empty body is accepted without the JSON envelope check on HEAD and on the content-free statuses 204, 205 and 304, naming the `ConnectorResponse` constant from step 4.
- `changelog.md`, v7.10.0 entry — append bullets in the existing style, e.g. "Connectors: Cache keys include `useAuth()` credentials; a failed cache write no longer fails the request.", "Connectors: Form data with a non-URL-encoded content type is rejected for PUT, PATCH and DELETE.", "Connectors: A broken CA file path no longer blocks disabled TLS verification.", "Connectors: 205 and 304 responses succeed without a body for method requests; plain-JSON problem details are only detected on error statuses."
- `.context/` — regenerate via `composer build-docs`; not committed on the feature branch.

## Risks & Mitigations

| Risk | Mitigation |
|------|------------|
| **A consumer relies on plain-JSON problem detection for a 2xx response** | Unreleased behaviour (v7.10.0 not tagged); the Editor's consumers read problem details from exceptions, which only exist for unexpected (error) statuses. |
| **Swallowing cache write errors hides a misconfigured storage folder** | The failure is logged with its message; the read side already behaves this way; the request result itself is correct. |
| **The 339012 guard breaks an existing caller setting a JSON content type with form data** | Such a caller already sent a URL-encoded body labelled as JSON — a silent defect; no consumer of the combination exists in the framework or the Editor. |
| **Adding `$auth` invalidates existing cache entries** | Hash changes produce misses only; entries expire by their duration. |

## Recommended Workflow
- **Workflow:** standalone
- **Rationale:** Six small, independent corrections in one module with established patterns and existing test classes, matching the previous review-fix round that ran standalone.
