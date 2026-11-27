# Plan

## Plan Audit Cycles
- Audits: 2 (Sonnet 5.5 ×2) — Plan Auditor v1.14.0
- Architectural Reviews: 1 (Sonnet 5.5 ×1) — Plan Architect Reviewer v2.6.0

## Prior Project Context

- **Parent project.** `2026-11-23-connectors-write-requests` is COMPLETE, with 8/8 work packages done and a green exit gate. Its work is still uncommitted, and v7.9.0 is untagged (`VERSION` = `7.9.0`, latest tag `7.8.0`). This rework therefore extends the same unreleased v7.9.0 changelog entry.
- **What the user asked for (2026-11-24).** Address the synthesis, and in the same pass also take on every deferred item with long-term value, since this part of the framework is open anyway.
- **User rulings (2026-11-24):**
  1. TLS verification is on by default, documented as a **Breaking-L** change.
  2. The legacy Connectors classes are renamed outright into namespaces. Consumers migrate with a shipped Rector map. There are no deprecated shims and no `class_alias()`.
  3. A framework RFC 9457 problem-detail type, reachable from both the response object and `ConnectorException`. Moving the Editor's parsers onto it stays in the Editor's own plan.
- **Repository vision.** This rework serves two mid-term goals: "refactor more modules to use namespaces" (the whole Connectors module becomes namespaced) and "improve test coverage" (all four deferred QA gaps are closed).
- **Framework-gap stance.** The HCP Editor bypasses the framework for TLS: `hcp-editor/assets/classes/Coma/Connector/BaseComaWriteMethod.php` L62–L63 sets its own `ssl_verify_*`. It also keeps two copies of a problem-detail parser (`ComaErrorResponse`, `PigeonErrorResponse`). Both are closed at the source here, as the user prefers.
- **Knowledge base.**
  - Insight `4151d814` (PEAR `setAdapter()` class-name mangling) names `Connectors_Request::configureAdapter()`, which this plan renames. See Knowledge Base Reconciliation.
  - Insight `06fb83c1` (PHPUnit 13 `@dataProvider`) prompted a repo-wide check. No docblock data providers remain, so there is nothing to migrate.
  - Insight `7d13934f` ("shit in, shit out") shapes the lenient problem-detail parsing.
- **Post-execution design review (2026-11-26).** The architectural review (`design-review.md`) ran after this plan had been executed and committed. Its findings are integrated here as recorded decisions. They change no step that already shipped. The code-level follow-ups they raise are listed in Deferred Items 9–11: caching the problem detail on `ConnectorException` is already carried by `docs/agents/plans/2026-11-25-connectors-write-requests-rework-2/`, and documenting and testing the cache-hit timing case is a candidate for it.

## Knowledge Base Reconciliation

| Insight ID | Title | What the plan overtakes | Executed by |
|------------|-------|-------------------------|-------------|
| 4151d814-2e48-45ef-af4c-d3d93cdbf248 | PEAR `HTTP_Request2::setAdapter()` mangles an unautoloaded, underscore-free adapter class-name string into a bogus FQCN | The insight places the fix in `Connectors_Request::configureAdapter()` and names the adapter `Connectors\Request\CurlAdapter`. After this plan, the method lives in `Connectors\Request\BaseRequest::configureAdapter()`, and the adapter's actual FQCN is `Connectors\Request\Adapter\CurlAdapter`, which was already the case before this plan. The technical claim itself still holds. | Ledger Knowledge Curator v1.4.2 (Targeted Reconciliation) |

## Summary

This rework addresses the actionable items of `docs/agents/implementation-history/2026-11/2026-11-23-connectors-write-requests/synthesis.md` (planned while it still sat under `docs/agents/plans/`). It also promotes the parent plan's long-term deferred and out-of-scope items into funded steps. There are five parts:

1. **Namespaces.** The 11 remaining legacy Connectors classes become namespaced classes under a hard rename. A Rector class map ships with the framework so consumers such as the HCP Editor can migrate mechanically.
2. **TLS verification.** The hardcoded `ssl_verify_peer = false` / `ssl_verify_host = false` is replaced by a dedicated TLS settings object. It reads two new app settings (verification on by default, optional CA bundle) and accepts per-request overrides. This is a Breaking-L change.
3. **Problem details.** A framework `ProblemDetail` value object implements RFC 9457 parsing, exposed through `getProblemDetail()` on both the connector response and `ConnectorException`.
4. **Failure-path timing.** The request time recorded on a transport failure becomes readable. Today `getTimeTaken()` throws whenever no response exists.
5. **QA gaps.** The synthesis's four deferred QA coverage gaps are closed. A default-suite guard is also added, so a `pear/http_request2` update cannot silently disable the `CurlAdapter` workaround.

The changelog's v7.9.0 entry is raised to Breaking-L and rewritten to use the new class names. It also gains migration instructions.

## Architectural Context

- **Connectors module** (`src/classes/Connectors/`). It mixes legacy and namespaced classes.
  - Legacy: the manager `Connectors` (`Connectors.php`); the request hierarchy `Connectors_Request` (abstract, `Request.php`, 1301 lines), `Connectors_Request_Method` and `Connectors_Request_URL`; the cache `Connectors_Request_Cache`; the response `Connectors_Response`; the status list `Connectors_ResponseCode` (a `BasicEnum`); and the four method bases `Connectors_Connector_Method_{Get,Post,Put,Delete}`.
  - Namespaced: connectors and their method base (`Connectors\Connector\*`), `BasePatchMethod`, the method registry `Connectors\Request\HTTPMethod`, the serializers, the curl adapter `Connectors\Request\Adapter\CurlAdapter`, headers, and response errors.
- **Request flow.** `getData()` → `createRequest()` → `configureAdapter()` → `sendLive()` → the `executeHTTPRequest()` seam. A non-expected status raises `ConnectorException` `339002` with the raw `HTTP_Request2_Response` attached. A transport failure raises `339009`. The cache key is `getHashData()`: payload, method, headers, URL, body and effective expected codes.
- **Serialization.** `RequestSerializer` persists a request *type* string (`URL`/`Method`), never a class name. `ResponseSerializer` and `Connectors_Request_Cache` go through it, so a class rename does not invalidate stored cache entries.
- **App settings.** Boot constants follow a four-part pattern:
  - a constant name in `src/classes/Application/ConfigSettings/BaseConfigRegistry.php`;
  - a default in `src/classes/Application/Bootstrap/Bootstrap.php` `registerConfigSettings()`;
  - a setter in `src/classes/Application/ConfigSettings/SetAppConfigSettingTrait.php`;
  - a getter in `src/classes/Application/ConfigSettings/AppConfig.php`.

  The dev screen `src/classes/Application/Environments/Admin/Screens/AppConfigMode.php` shows them in sections.
- **Test seams.**
  - `tests/application/assets/classes/TestDriver/Connectors/RecordingRequest.php` overrides `executeHTTPRequest()` and records the configured `HTTP_Request2`.
  - The live-HTTP group (`#[Group('live-http')]`, excluded by `phpunit.xml`) targets `tests/application/request-tests/endpoint-echo.php` over plain HTTP.
- **Tooling.**
  - Classmap autoloading: `composer dump-autoload` after every file move.
  - PHPStan runs against an empty committed baseline (`composer analyze`, `phpstan-baseline.neon`).
  - Rector is a dev dependency with a framework-only root `rector.php`.

## Approach / Architecture

### 1. Namespace migration (hard rename)

Class map (single source of truth):

| Legacy class | New FQCN | New file |
|---|---|---|
| `Connectors` | `Connectors\Connectors` | `src/classes/Connectors/Connectors.php` (unchanged path) |
| `Connectors_Request` | `Connectors\Request\BaseRequest` | `src/classes/Connectors/Request/BaseRequest.php` |
| `Connectors_Request_Method` | `Connectors\Request\MethodRequest` | `src/classes/Connectors/Request/MethodRequest.php` |
| `Connectors_Request_URL` | `Connectors\Request\URLRequest` | `src/classes/Connectors/Request/URLRequest.php` |
| `Connectors_Request_Cache` | `Connectors\Request\RequestCache` | `src/classes/Connectors/Request/RequestCache.php` |
| `Connectors_Response` | `Connectors\Response\ConnectorResponse` | `src/classes/Connectors/Response/ConnectorResponse.php` |
| `Connectors_ResponseCode` | `Connectors\Response\ResponseCode` | `src/classes/Connectors/Response/ResponseCode.php` |
| `Connectors_Connector_Method_Get` | `Connectors\Connector\Method\BaseGetMethod` | `src/classes/Connectors/Connector/Method/BaseGetMethod.php` |
| `Connectors_Connector_Method_Post` | `Connectors\Connector\Method\BasePostMethod` | `src/classes/Connectors/Connector/Method/BasePostMethod.php` |
| `Connectors_Connector_Method_Put` | `Connectors\Connector\Method\BasePutMethod` | `src/classes/Connectors/Connector/Method/BasePutMethod.php` |
| `Connectors_Connector_Method_Delete` | `Connectors\Connector\Method\BaseDeleteMethod` | `src/classes/Connectors/Connector/Method/BaseDeleteMethod.php` |

- **New** `tools/rector/connectors-v7.9-class-map.php` returns this map as `array<string,string>` (legacy → new). It is the one place the mapping is written down.
- **New** `tools/rector/connectors-v7.9-rename.php` is a Rector config that loads the map into `RenameClassRector`. It is used twice:
  - The framework runs it once over its own `src/` and `tests/` to perform the rename (step 2).
  - Consumers run it from the installed package: `vendor/bin/rector process <paths> --config vendor/mistralys/application_framework/tools/rector/connectors-v7.9-rename.php`.
- A guard test asserts five things: every map target exists, no map source exists, every PHP file under `src/classes/Connectors/` declares a namespace, the map covers no class twice, and the Rector config loads the map.
- The lookup prefix `'Connectors_Connector_'` in `Connectors::createConnector()` and `connectorExists()` stays. It resolves *consumer* connector classes by short ID (the Editor still has `Connectors_Connector_Redis` etc.). It is not a framework class name.

### 2. TLS verification

- **New app settings:**
  - `BaseConfigRegistry::CONNECTORS_TLS_VERIFY = 'APP_CONNECTORS_TLS_VERIFY'` (bool, default `true`).
  - `BaseConfigRegistry::CONNECTORS_TLS_CA_FILE = 'APP_CONNECTORS_TLS_CA_FILE'` (string, default `''` = the system CA store).
  - Setters `setConnectorsTLSVerify(bool)` and `setConnectorsTLSCAFile(string)`. Getters `AppConfig::isConnectorsTLSVerifyEnabled()` and `AppConfig::getConnectorsTLSCAFile()`. A "Connectors" section on the App config dev screen.
- **New** `Connectors\Request\TLSSettings` (`src/classes/Connectors/Request/TLSSettings.php`) owns the request's TLS policy:
  - Per-request overrides, both nullable: `?bool $verify` and `?string $caFile`. `null` falls back to the app setting.
  - `isVerificationEnabled()` and `getCAFile(): ?string` return the effective values. `getSource()` reports whether they come from the request or the app.
  - `applyTo(HTTP_Request2 $request, ConnectorInterface $connector): void` sets `ssl_verify_peer`, `ssl_verify_host` and `ssl_cafile`. Before applying, it checks that an effective CA file exists and is readable; otherwise it throws `ConnectorException` with new code `BaseRequest::ERROR_TLS_CA_FILE_NOT_FOUND = 339010`. The `$connector` parameter exists only for that exception: `ConnectorException` takes the connector as its first constructor argument, and `TLSSettings` holds no reference to the request or its connector.
  - `getHashData(): array` feeds the cache key.
  - `toArray()`/`fromArray()` serve the serializer.
- **`BaseRequest` API:**
  - `setTLSVerification(bool $enabled): self` and `resetTLSVerification(): self`.
  - `setTLSCAFile(string $path): self` and `resetTLSCAFile(): self`.
  - `getTLSSettings(): TLSSettings`.
- **`configureAdapter()`** keeps adapter and redirect handling and delegates TLS to `TLSSettings::applyTo()`. It logs the effective policy and its source, and logs a distinct line whenever verification is disabled.
- **Cache hash** includes `TLSSettings::getHashData()`, the effective verification flag and CA file. A response fetched without verification is never served from cache to a request that requires it. This follows the synthesis's rule "hash every input that gates whether a cached response was valid".
- **`RequestSerializer`** persists the two overrides (`tlsVerify`, `tlsCAFile`). Legacy payloads restore with `null` overrides, i.e. the app default.
- **Policy scope: two layers, no connector layer.** The policy has an app-wide layer (the two settings) and a per-request layer (the overrides). A connector-level default, where a connector declares its host's TLS policy once for every request it creates, is deliberately not added. The Editor is today's only consumer with TLS overrides, and none of them is host-specific:
  - `hcp-editor/assets/classes/Coma/Connector/BaseComaWriteMethod.php` L62–L63 turns verification off entirely for CoMa writes.
  - `hcp-editor/assets/classes/Maileditor/AjaxMethods/MailsCheckURLs.php` L44–L45 does the same, but on a raw `HTTP_Request2` for arbitrary mail URLs, outside the Connectors module.

  CoMa and Pigeon are inter-service calls inside an OPS-managed cluster, where certificate trust comes from the machines' system CA store. With verification on and the system store as the default, the expected Editor migration therefore just drops its overrides, with no per-host CA. If an environment does need a private CA, `APP_CONNECTORS_TLS_CA_FILE` covers it per environment. A connector-level hook has no consumer until the Editor's migration shows that its hosts need different policies. See Considered Alternatives and Deferred Items.

### 3. RFC 9457 problem details

- **New** `Connectors\Response\ProblemDetail` (`src/classes/Connectors/Response/ProblemDetail.php`), an immutable value object.
  - Constants: `MEDIA_TYPE = 'application/problem+json'`, `KEY_TYPE`, `KEY_TITLE`, `KEY_STATUS`, `KEY_DETAIL`, `KEY_INSTANCE`, `TYPE_ABOUT_BLANK = 'about:blank'`.
  - Factories:
    - `fromArray(array $data, ?int $httpStatus = null): self`.
    - `fromJSON(string $body, ?int $httpStatus = null, bool $requireStandardMember = true): ?self` returns `null` for non-JSON, non-object JSON, or (when `$requireStandardMember`) an object with no valid `type`/`title` member.
    - `fromHTTPResponse(HTTP_Request2_Response $response): ?self`. When the `Content-Type` media type is `application/problem+json`, any JSON object is accepted. Otherwise the lenient rule applies: a JSON object with a valid string `type` or `title`. This covers services that send problem bodies as plain `application/json`; the CoMa and Pigeon parsers in the Editor accept any JSON today.
  - Accessors:
    - `getType()` returns `about:blank` when absent, per RFC 9457 §3.1.1.
    - `getTitle()`, `getDetail()`, `getInstance()` return `''` when absent.
    - `getStatus(): ?int` returns the member, else the HTTP status passed in.
    - `getExtensions(): array<string,mixed>` returns the non-standard members. `getExtension(string $name): mixed` and `hasExtension(string $name): bool` read single members.
    - `toArray()` returns the full document.
  - Behaviour:
    - Members with the wrong JSON type are ignored, as RFC 9457 §3.1 requires.
    - `hasProblemType(string $slug): bool` matches the full type exactly, or as the suffix after the last `:` or `/` (URN and URI forms). An empty slug never matches. This generalises `ComaErrorResponse::hasProblemType()`.
    - `getUserMessage(): string` follows the same title/detail rule as `ComaErrorResponse::getUserMessage()`.
- **`ConnectorResponse::getProblemDetail(): ?ProblemDetail` and `hasProblemDetail(): bool`** are lazily computed from `getResult()` and cached on the instance.
- **`ConnectorException::getProblemDetail(): ?ProblemDetail` and `hasProblemDetail(): bool`** read from the attached `HTTP_Request2_Response`, falling back to the attached `ConnectorResponse`. They return `null` when neither is attached.

### 4. Failure-path timing

- `BaseRequest` tracks whether a send was attempted (new `private bool $sendAttempted`). It is set in `handleRequestCompleted()`, together with `$timeTaken`, and nowhere else.
- `getTimeTaken()` now requires a completed attempt instead of a response. It still throws `339005` before any send. `requireResponse()` stays for the accessors that genuinely need a response.
- **Cache hits.** `getData()` returns a cached response before `handleRequestCompleted()` runs, so a cache hit records no attempt. `getTimeTaken()` then throws `339005`, just as it did before this plan, because a cache hit never set the request's response either. No time was spent on the wire, so there is no value to report. The shipped docblock and tests do not yet state or pin this case (Deferred Items).
- **Why a flag rather than `?float $timeTaken`.** A nullable `$timeTaken` (null = not sent) would remove the second field. The flag is kept for two reasons:
  - `$timeTaken` is a `protected float` that subclasses can read, so changing its type would be a subclass-visible break with no consumer asking for it. The flag is `private`.
  - The two fields only change together, in one method (`handleRequestCompleted()`), so they cannot disagree in practice.

  See Considered Alternatives.
- The `339009` developer info also states the elapsed time.

### 5. QA coverage

- `HTTPMethodTest` covers the unknown-method fallback of `getDefaultSuccessCodes()`.
- `RequestTest` turns `test_setHTTPMethod_unsupported` into a data provider with an empty string, lowercase `patch`/`get`, and an unknown verb.
- `RequestSendingTest` asserts `getTimeTaken()` after a transport failure.
- The echo endpoint gains a lossless `bodyBase64` field, and the live matrix gains a binary-body case (bytes `0x00–0xFF` plus multi-byte UTF-8) per adapter and write method.

## Rationale

- **Hard rename over shims.** Framework code creates the requests and responses that consumers receive. A legacy subclass kept in `_deprecated/` could not satisfy a consumer type hint such as `Connectors_Response $r` when the framework returns a `ConnectorResponse`, so shims would break at runtime in exactly the places they are meant to protect. v7.9.0 is already a breaking release. A Rector map makes the consumer migration a single command, and the map doubles as the framework's own migration tool.
- **`Connectors\Connectors` keeps its short name.** Consumer call sites stay `Connectors::createConnector(...)` after adding a `use` import. The class follows the module-named-manager precedent `DeeplHelper\DeeplHelper`.
- **`Base*` names for the abstract method classes** align them with the existing `BasePatchMethod`, so all five HTTP-method bases read the same way.
- **`TLSSettings` as a dedicated class.** It has three consumers today (`configureAdapter()`, `getHashData()`, `RequestSerializer`). It also has a named growth path: client certificates (`ssl_local_cert`/`ssl_passphrase`, which `HTTP_Request2` already supports) and `ssl_capath`. Keeping it out of the 1300-line request class stops that class from absorbing a fourth concern.
- **One verification flag covers both peer and host.** Disabling only host-name checking is a rare, foot-gun configuration. A single flag keeps the secure default unambiguous.
- **CA file validated at request build time.** A missing CA bundle is a configuration error that can be detected mechanically. Failing with a named code beats an opaque curl TLS error at send time.
- **Problem detail as a value object plus two accessors.** Callers reach it from wherever they hold the failure: the exception on the default `getData()` path, or the response when they handle status themselves. A subclass of the response, like `PigeonErrorResponse`, would force the framework to choose the response class before parsing. The lenient fallback for plain `application/json` keeps the type usable for CoMa and Pigeon without asserting their content type.
- **Timing fix rather than a test-only workaround.** The synthesis's elapsed-time gap is not only a missing test: the value is recorded but cannot be read. Testing it through reflection would lock in an unobservable state.

## Considered Alternatives

| Decision | Chosen Shape | Alternatives Considered | Trade-Off Summary |
|----------|--------------|-------------------------|-------------------|
| Legacy name compatibility | Hard rename plus shipped Rector map | (a) `_deprecated/` subclasses; (b) `class_alias()` file loaded via Composer `files` | (a) breaks type hints on framework-created objects. (b) has no precedent in the repo, loads classes eagerly on every request and needs PHPStan bootstrap work. User ruling: hard rename. |
| Location of the class map | `tools/rector/connectors-v7.9-class-map.php`, consumed by a Rector config in the same folder | Inline the map in the Rector config; ship a PHP class `Connectors\Migration\ClassMap` | A plain file is readable by both the Rector config and the guard test without putting a migration-only class into the runtime classmap. |
| Manager class name | `Connectors\Connectors` | `Connectors\ConnectorsManager`, `Connectors\ConnectorFactory` | Keeping the short name leaves every consumer call site unchanged beyond the import, following the `DeeplHelper\DeeplHelper` precedent. |
| Response class name | `Connectors\Response\ConnectorResponse` | `Connectors\Response\Response`, `Connectors\Response` (class at module root) | `Response\Response` is ambiguous beside `HTTP_Request2_Response`. A class and namespace both named `Connectors\Response` would be confusing. |
| TLS default | Verification on | Off by default, opt-in | User ruling: secure by default, Breaking-L. |
| TLS policy layers | App settings plus a per-request override | (a) An extra connector-level default (an overridable hook on `BaseConnector`/`BaseConnectorMethod` that pre-configures the `TLSSettings` of each request it creates); (b) per-request only, with no app settings | (a) would let a connector declare its host's CA once, but it has no consumer: the Editor's only overrides turn verification off wholesale and are not host-specific, and its cluster gets trust from the system CA store (Approach §2). It stays an additive extension for later (Deferred Items). (b) would force every consumer call site to change. |
| TLS policy holder | Dedicated `TLSSettings` class | Properties and inline logic in `BaseRequest::configureAdapter()` | Three consumers plus a named growth path (client certificates) justify the class, and it keeps the request class from growing. |
| TLS granularity | One flag for peer and host | Separate `verifyPeer` / `verifyHost` settings | A separate host flag invites the insecure half-measure and has no consumer. |
| TLS in cache hash | Included | Excluded, since it is not part of the wire request | A response cached by an unverified request must not satisfy a verifying one. This follows the synthesis's cache-validity rule. |
| Problem-detail detection | `application/problem+json` always; plain JSON only with a valid `type`/`title` | Media type only; any JSON object | Media type only would miss services that label problems `application/json`. Any JSON object would turn ordinary error payloads into empty problems. |
| Problem-detail access | Value object plus `getProblemDetail()` on response and exception | Response subclass (`PigeonErrorResponse` style); exception-only accessor | A subclass forces the response type before parsing. Exception-only misses callers who handle status themselves. |
| Elapsed time on failure | `getTimeTaken()` readable after any completed attempt | Assert via reflection in the test only | Reflection would test a value no caller can read. |
| Send-attempt state | `private bool $sendAttempted` beside the existing `protected float $timeTaken` | Make `$timeTaken` a `?float` (null = not sent) and drop the flag | The nullable removes a second field, but it retypes a protected property that subclasses can read, and the log lines that format the value would need null handling. Both fields are written only in `handleRequestCompleted()`, so they cannot drift apart. Either shape leaves a cache hit as "not sent" (Approach §4). |
| Binary body echo | Add a `bodyBase64` field to the echo endpoint | Make the endpoint echo raw bytes for a query flag | Base64 keeps the endpoint's single JSON contract and is lossless. |

## Pattern Alignment

- **Follows** the namespaced `Base*` naming for abstract bases (`src/classes/Connectors/Connector/BaseConnector.php`, `src/classes/Connectors/Connector/Method/BasePatchMethod.php`).
- **Follows** area-prefixed collaborator names inside `Request/` and `Response/` (`src/classes/Connectors/Request/RequestSerializer.php`, `src/classes/Connectors/Response/ResponseSerializer.php`).
- **Follows** the module-named manager class (`src/classes/DeeplHelper/DeeplHelper.php`).
- **Follows** the four-part app-setting pattern (`BaseConfigRegistry` / `Bootstrap::registerConfigSettings()` / `SetAppConfigSettingTrait` / `AppConfig`), as used by `API_MAX_FILE_CONTENT_SIZE`, and the App config screen sections (`src/classes/Application/Environments/Admin/Screens/AppConfigMode.php`).
- **Follows** nullable per-request overrides with a reset method (`setExpectedResponseCodes()`/`resetExpectedResponseCodes()` in `src/classes/Connectors/Request/BaseRequest.php`, formerly `src/classes/Connectors/Request.php`).
- **Follows** `3390xx` request error codes (the `ERROR_*` constants in `src/classes/Connectors/Request/BaseRequest.php`, formerly `src/classes/Connectors/Request.php` L35–L40) for the new `339010`.
- **Follows** the recording-double test seam (`tests/application/assets/classes/TestDriver/Connectors/RecordingRequest.php`) and the `live-http` group convention (`docs/agents/project-manifest/testing.md` L403).
- **Departs** from the `_deprecated/` convention for retired classes (`src/classes/_deprecated/`). This is justified in Rationale: shims cannot preserve type compatibility for framework-created instances, and the user ruled for a hard rename.
- **New pattern:** a shipped consumer migration set under `tools/rector/`. No precedent exists. It is justified by the ~50 Editor files that reference the renamed classes, and it is named per version (`connectors-v7.9-*`) so later namespace migrations can add their own map beside it.

## Structural Improvements

The Structure column names the pre-move paths observed at planning time. Step 2 moves `Request.php` to `Request/BaseRequest.php` and `Response.php`/`ResponseCode.php` into `Response/`.

| Structure | Observation | Decision | Reason |
|-----------|-------------|----------|--------|
| `src/classes/Connectors/Request.php`, `Response.php`, `ResponseCode.php` | Request and response classes sit at the module root, apart from their collaborators. Every file mixes legacy and namespaced imports. | Promoted to steps 1–3 | This is the namespace migration the user asked for. Moving the files into `Request/` and `Response/` completes the module's folder structure. |
| `src/classes/Connectors/Connector/Method/{Get,Post,Put,Delete}.php` | Legacy names next to the namespaced `BasePatchMethod` | Promoted to step 2 | One naming scheme for all five HTTP-method bases. |
| `src/classes/Connectors/Request.php` `configureAdapter()` | Mixes adapter choice, redirects and a hardcoded TLS policy | Promoted to steps 5–6 | TLS moves to `TLSSettings`. Adapter and redirect handling stay. |
| `src/classes/Connectors/Request.php` `getTimeTaken()` / `requireResponse()` | Failure-path timing is recorded but unreadable | Promoted to step 4 | Needed to close the synthesis's QA gap meaningfully. |
| `tests/application/request-tests/endpoint-echo.php` | Echo format cannot carry arbitrary bytes | Promoted to step 10 | Lossless `bodyBase64` field, added without changing the existing fields. |
| `src/classes/Connectors/Connectors.php` L60, L92 (`'Connectors_Connector_'` prefix lookup) | Legacy naming convention for *consumer* connectors resolved by short ID | Rejected | It serves consumer classes the framework does not own (the Editor's `Connectors_Connector_Redis`, …). Removing it is a separate consumer-facing break with no benefit to this plan. The README documents it as the legacy short-ID path. |
| `src/classes/Connectors/Request/Adapter/CurlAdapter.php` | Depends on PEAR-internal protected members (`createCurlHandle()`, `$contentLength`, `$request`) with no default-suite guard. Only the excluded `live-http` group would notice an upstream change. | Promoted to step 11 | A renamed hook would silently bring back the hang. The constraint stays `^v2.5.1` (user decision), so the guard and the documented rule are the protection. |
| `src/classes/Connectors/module-context.yaml` | Core-architecture document sources the module root and excludes `Request/` and `Response/` | Promoted to step 13 | File moves change which CTX document each class lands in. The source lists must be checked so no class drops out. |
| `src/classes/Connectors/Response/ResponseCode` (`BasicEnum`) | A status list parallel to `HTTPMethod::getDefaultSuccessCodes()` integers | Rejected | It is only moved and renamed. Converting it to a native enum would change every `Connectors_ResponseCode::HTTP_*` constant read into a `->value` read for consumers, a second break with no consumer asking for it. |

## Detailed Steps

1. **Create the class map and the consumer Rector config (new).**
   - Add `tools/rector/connectors-v7.9-class-map.php`, returning the 11-entry legacy → new map from Approach §1 as `array<string,string>`, with a docblock naming the framework version.
   - Add `tools/rector/connectors-v7.9-rename.php`, a `RectorConfig::configure()` that applies `RenameClassRector` with that map. It takes paths from the command line, so it must not hardcode `withPaths()`. Its docblock carries the consumer invocation.
   - Add `tools/rector/README.md` explaining the folder's purpose (one map plus one config per migration) and the invocation. It must state that the consuming project needs its own `rector/rector` install, because the framework lists Rector only under `require-dev` (`composer.json` L127) and so does not install it for consumers.

2. **Rename the classes in the framework.**
   - Move the files to their new paths (table in Approach §1). Give each moved class its namespace and new name. Change the abstract method bases to `BaseGetMethod`/`BasePostMethod`/`BasePutMethod`/`BaseDeleteMethod`.
   - Run `vendor/bin/rector process src/classes src/themes tests --config tools/rector/connectors-v7.9-rename.php` to rewrite every reference, including PHPDoc types.
   - Then fix what Rector leaves behind:
     - plain string mentions of the legacy names in log messages and docblock prose (grep `Connectors_Request`, `Connectors_Response`, `Connectors_ResponseCode`, `Connectors_Connector_Method_`, `Connectors_Request_`);
     - any `use` import that has become redundant.
   - Keep the `'Connectors_Connector_'` consumer lookup prefix in `Connectors.php`.
   - Run `composer dump-autoload`.
   - The framework's root `rector.php` is unchanged.

3. **Add the namespace guard test (new).** Add `tests/AppFrameworkTests/Connectors/NamespaceMigrationTest.php`. It loads `tools/rector/connectors-v7.9-class-map.php` and asserts:
   - every target `class_exists()`;
   - no source `class_exists()`;
   - the map has no duplicate targets;
   - every `*.php` file under `src/classes/Connectors/` (recursive, `AppUtils\FileHelper`) declares a `namespace Connectors` or sub-namespace;
   - `tools/rector/connectors-v7.9-rename.php` exists, returns a `RectorConfigBuilder`, references the class map file by name, and applies to a fresh `RectorConfig` without error.

4. **Make failure-path timing readable.**
   - In `Connectors\Request\BaseRequest`, add `private bool $sendAttempted = false`, set in `handleRequestCompleted()` next to `$timeTaken`. Leave `$timeTaken` as `protected float` (Approach §4).
   - Add `requireSendAttempted()`, which throws `339005` with the existing message when no attempt was made. Switch `getTimeTaken()` from `requireResponse()` to it.
   - Extend the `339009` developer info in `sendLive()` with the elapsed time (`Time taken: [%s] seconds.`).

5. **Add the TLS app settings.**
   - `BaseConfigRegistry`: add the constants `CONNECTORS_TLS_VERIFY = 'APP_CONNECTORS_TLS_VERIFY'` and `CONNECTORS_TLS_CA_FILE = 'APP_CONNECTORS_TLS_CA_FILE'`, with `@see` docblocks.
   - `Bootstrap::registerConfigSettings()`: register them with defaults `true` and `''`.
   - `SetAppConfigSettingTrait`: add the setters `setConnectorsTLSVerify(bool $enabled)` and `setConnectorsTLSCAFile(string $path)`.
   - `AppConfig`: add the getters `isConnectorsTLSVerifyEnabled(): bool` and `getConnectorsTLSCAFile(): string`.
   - `AppConfigMode`: add a `Connectors` section with `addConstantBool()` for verification (enabled/disabled) and `addConstant()` for the CA file.

6. **Implement `TLSSettings` and wire it into the request.**
   - Create `src/classes/Connectors/Request/TLSSettings.php`, as specified in Approach §2.
   - In `BaseRequest`:
     - add the `ERROR_TLS_CA_FILE_NOT_FOUND = 339010` constant;
     - add a `TLSSettings` instance created in the constructor;
     - add the public methods `setTLSVerification()`, `resetTLSVerification()`, `setTLSCAFile()`, `resetTLSCAFile()` and `getTLSSettings()`;
     - in `configureAdapter()`, replace the two hardcoded `ssl_verify_*` lines with `$this->tlsSettings->applyTo($req, $this->connector)` and policy logging;
     - append `$this->tlsSettings->getHashData()` to `getHashData()`, with a comment linking it to the cache-validity rule.
   - In `RequestSerializer`, add the keys `KEY_TLS_VERIFY = 'tlsVerify'` and `KEY_TLS_CA_FILE = 'tlsCAFile'`. Serialize the overrides, and restore them when present (absent means `null`).
   - Run `composer dump-autoload`.

7. **Implement `ProblemDetail` (new).** Create `src/classes/Connectors/Response/ProblemDetail.php` as specified in Approach §3. Use `AppUtils\ConvertHelper::json2array()` with `JSONConverterException` caught → `null`, and `AppUtils\ArrayDataCollection` for typed member reads. Parse the media type from `Content-Type` case-insensitively, ignoring parameters such as `; charset=utf-8`. Run `composer dump-autoload`.

8. **Expose problem details on the response and the exception.**
   - `ConnectorResponse`: add `getProblemDetail(): ?ProblemDetail` (lazy, cached in a `private ?ProblemDetail $problemDetail` plus a `private bool $problemDetailResolved` flag) and `hasProblemDetail(): bool`.
   - `ConnectorException`: add the same two methods, resolving from `getResponse()` first, then `getConnectorResponse()?->getProblemDetail()`.

9. **Close the unit-level QA gaps.**
   - `HTTPMethodTest`: add `test_getDefaultSuccessCodes_unknownMethod`, asserting `array(200)` for `''`, `'patch'` and `'FOO'`.
   - `RequestTest`: convert `test_setHTTPMethod_unsupported` to a `#[DataProvider]` over `''`, `'patch'`, `'get'` and `'FOO'`, each expecting `339008`.
   - `RequestSendingTest`: add `test_getData_transportException_recordsTimeTaken`, asserting `getTimeTaken() >= 0.0` and no `339005` after the wrapped `339009`. Also add `test_getTimeTaken_beforeSend_throws` (`339005`).

10. **Close the binary-body live gap.**
    - In `tests/application/request-tests/endpoint-echo.php`, add `'bodyBase64' => base64_encode($raw)`, reading `php://input` once into `$raw`. Existing fields are unchanged.
    - In `RequestMethodsLiveHTTPTest`, add `test_binaryBodyIsDeliveredIntact(string $adapter, string $method)` over the same `{curl, socket} × {POST, PUT, PATCH, DELETE}` provider. The body is all bytes `0x00–0xFF` followed by a multi-byte UTF-8 string, sent with `Content-Type: application/octet-stream`. The test asserts `base64_decode(bodyBase64)` is identical, `contentLength === strlen($body)`, and `transferEncoding !== 'chunked'`.

11. **Guard the `CurlAdapter` workaround against upstream changes.** `Connectors\Request\Adapter\CurlAdapter` works by overriding PEAR's protected `createCurlHandle()` and reading the inherited protected `$contentLength` (declared on `HTTP_Request2_Adapter`). If a future `pear/http_request2` release renames or removes either, the override stops running and nothing errors: the two body-delivery defects return. The constraint `^v2.5.1` stays as it is (user decision, 2026-11-24), so such a release can arrive through a routine `composer update`. The guard therefore has two parts:
    - **Structural guard (new test, default suite).** Add `tests/AppFrameworkTests/Connectors/CurlAdapterUpstreamContractTest.php`. Using `ReflectionClass(HTTP_Request2_Adapter_Curl::class)`, it asserts:
      - `createCurlHandle` exists, is `protected` and takes no required parameters;
      - `CurlAdapter::createCurlHandle` is declared by `CurlAdapter`, so the override is really in place;
      - `contentLength` exists as a `protected` property of the class or a parent;
      - `request` exists as a `protected` property, since the override reads `$this->request->getMethod()`.

      Each failure message names the workaround and points to the README "HTTP Adapters" section, so whoever bumped the dependency knows what to re-check. The test needs no network or web server.
    - **Process rule (documentation).** After any update of `pear/http_request2`, run `composer test-group -- live-http` before committing the lock file. Once `RequestMethodsLiveHTTPTest` passes with the stock `HTTP_Request2_Adapter_Curl` (by temporarily pointing `ADAPTER_CLASSES[ADAPTER_CURL]` at it), `CurlAdapter` can be retired. Retiring it is a deliberate change, not something done automatically. The rule goes into the Connectors README "HTTP Adapters" section, `docs/agents/project-manifest/testing.md` (live-HTTP section) and the `CurlAdapter` class docblock (see Documentation Updates, step 13).
    - This also records the answer to "does the workaround survive an upstream fix?". If upstream arms `CURLOPT_UPLOAD`/`CURLOPT_INFILESIZE` itself, our override re-sets identical values and stays harmless. If upstream instead switches custom-method bodies to `CURLOPT_POSTFIELDS`, our forced upload mode would conflict. Only the live-HTTP matrix detects that, which is why the process rule exists.

12. **Add tests for TLS, problem details and the serializer** (see the Test Plan for each case):
    - new `TLSSettingsTest`;
    - TLS application in `RequestSendingTest` via `RecordingRequest::getRecordedRequest()->getConfig()`;
    - the cache hash in `RequestTest`;
    - round-trip and legacy payload in `RequestSerializerTest`;
    - new `ProblemDetailTest`;
    - new `ProblemDetailAccessTest`.

13. **Update the module and manifest documentation** (see Documentation Updates). This covers the README, `module-context.yaml` source lists, `constraints.md`, `testing.md` and `AGENTS.md`. Do not commit `.context/`. Running `composer build-docs` locally to check that the CTX config resolves is allowed; its output is left for the release cut on `main`.

14. **Rewrite the v7.9.0 changelog entry.**
    - Change the header to `## v7.9.0 - **WIP; UNRELEASED** (Breaking-L)`.
    - Replace every legacy class name already in the entry with its new name.
    - Add feature lines for the namespace move, TLS settings, problem details and failure-path timing.
    - Add three `### Breaking Changes` paragraphs:
      - **TLS verification is now on by default.** This is the Breaking-L item, so it goes first. State what fails (requests to hosts with self-signed or private-CA certificates), how to restore the old behaviour per environment (`setConnectorsTLSVerify(false)`) or per request (`setTLSVerification(false)`), and the preferred fix (`setConnectorsTLSCAFile()`).
      - **The class renames.** Include the full map and the Rector command.
      - **The cache key** now also covers TLS settings, so cached entries miss once.

15. **Run the exit gate.**
    - `composer test` (default suite), the `live-http` group (`composer test-group -- live-http`), and `composer analyze` with `phpstan-baseline.neon` unchanged and empty.
    - A grep over `src/`, `tests/`, `README.md` files and `docs/agents/project-manifest/` must find no legacy class name. The only allowed hits are the map file, the `'Connectors_Connector_'` lookup prefix and its README explanation, and the changelog's rename table.

## Dependencies

- Step 2 depends on step 1, which provides the map and config.
- Step 3 depends on step 2.
- Steps 4, 5 and 7 depend on step 2, because they edit the renamed files.
- Step 6 depends on steps 2 and 5.
- Step 8 depends on steps 2 and 7.
- Step 9 depends on steps 2 and 4.
- Step 10 depends on step 2.
- Step 11 depends on step 2.
- Step 12 depends on steps 6 and 8.
- Steps 13 and 14 depend on steps 2–8 and 11 (they document the final names, APIs and the adapter rule).
- Step 15 depends on all previous steps.
- External: none. `pear/http_request2` already supports `ssl_cafile` (`vendor/pear/http_request2/HTTP/Request2.php` L160). `rector/rector` is already a dev dependency.

## Required Components

- **New:**
  - `tools/rector/connectors-v7.9-class-map.php`
  - `tools/rector/connectors-v7.9-rename.php`
  - `tools/rector/README.md`
  - `src/classes/Connectors/Request/TLSSettings.php`
  - `src/classes/Connectors/Response/ProblemDetail.php`
  - `tests/AppFrameworkTests/Connectors/NamespaceMigrationTest.php`
  - `tests/AppFrameworkTests/Connectors/TLSSettingsTest.php`
  - `tests/AppFrameworkTests/Connectors/ProblemDetailTest.php`
  - `tests/AppFrameworkTests/Connectors/ProblemDetailAccessTest.php`
  - `tests/AppFrameworkTests/Connectors/CurlAdapterUpstreamContractTest.php`
- **Moved and renamed:**
  - `src/classes/Connectors/Request.php` → `Request/BaseRequest.php`
  - `Request/Method.php` → `Request/MethodRequest.php`
  - `Request/URL.php` → `Request/URLRequest.php`
  - `Request/Cache.php` → `Request/RequestCache.php`
  - `Response.php` → `Response/ConnectorResponse.php`
  - `ResponseCode.php` → `Response/ResponseCode.php`
  - `Connector/Method/{Get,Post,Put,Delete}.php` → `Connector/Method/Base{Get,Post,Put,Delete}Method.php`
- **Modified:**
  - `src/classes/Connectors/Connectors.php`
  - `src/classes/Connectors/Connector/ConnectorException.php`
  - `src/classes/Connectors/Request/RequestSerializer.php`
  - every file Rector rewrites in step 2 (run over `src/classes`, `src/themes` and `tests`), plus the string and prose leftovers that step's grep pass finds
  - `src/classes/Application/ConfigSettings/BaseConfigRegistry.php`
  - `src/classes/Application/ConfigSettings/SetAppConfigSettingTrait.php`
  - `src/classes/Application/ConfigSettings/AppConfig.php`
  - `src/classes/Application/Bootstrap/Bootstrap.php`
  - `src/classes/Application/Environments/Admin/Screens/AppConfigMode.php`
  - `tests/application/request-tests/endpoint-echo.php`
  - `src/classes/Connectors/Request/Adapter/CurlAdapter.php` (docblock only)
  - `tests/application/assets/classes/TestDriver/Connectors/RecordingRequest.php` (via Rector)
  - `tests/AppFrameworkTests/Connectors/{HTTPMethodTest,RequestTest,RequestSendingTest,RequestSerializerTest,RequestMethodsLiveHTTPTest}.php`
  - the documentation files listed under Documentation Updates

## Assumptions

- v7.9.0 stays unreleased until this rework lands. The rework extends that entry and does not open v7.10.0.
- The local live-HTTP target (`TESTS_BASE_URL`, `http://127.0.0.1/...`) remains plain HTTP. TLS behaviour is asserted on the configured `HTTP_Request2` instance, not over the wire.
- A local web server already serves `tests/application` at the `TESTS_BASE_URL` configured in `tests/application/config/test-ui-config.php` (`docs/agents/project-manifest/testing.md`, "Live-HTTP Tests"), as it did for the parent plan's green live-HTTP gate. Steps 10 and 15 and AC-17/AC-19 rely on it. If it is unreachable during the run, the exit gate reports the `live-http` group as failed; it is never skipped or marked passed.
- Rector's `RenameClassRector` rewrites class references in code and PHPDoc. Plain string literals and prose are fixed by hand in step 2.

## Constraints

- `array()` syntax only. Run `composer dump-autoload` after every class file add or move (AGENTS.md §4).
- Do not commit `.context/` from this branch (AGENTS.md §4).
- The PHPStan baseline stays empty. No new errors may be baselined.
- No git write commands by the planner; version control stays with the user.

## Out of Scope

- **HCP Editor migration.** Running the Rector map, adopting `ProblemDetail` in place of `ComaErrorResponse`/`PigeonErrorResponse`, removing its own `ssl_verify_*` overrides in `BaseComaWriteMethod`/`MailsCheckURLs`, and configuring per-environment TLS settings all belong in the Editor plan that upgrades to v7.9.0 (`hcp-editor/docs/agents/plans/2026-11-19-coma-comtype-rename-move/` or its successor).
- **Removing the `'Connectors_Connector_'` short-ID lookup prefix** (Structural Improvements, rejected).
- **Converting `ResponseCode` to a native PHP enum** (Structural Improvements, rejected).
- **`HEAD`/`OPTIONS` support.** There is still no consumer. It remains a one-row addition to `HTTPMethod`.
- **Client-certificate (mTLS) support.** `TLSSettings` is shaped for it, but no consumer needs it yet.
- **Rewriting historical plan and synthesis documents** that mention the retired PHPStan convention or legacy class names. They are records of completed work.
- **The stale PHPStan section in `.context/framework-core-system-overview.md` and the full CTX regeneration.** Both are handled by the release cut on `main`.
- **Migrating PHPUnit docblock annotations.** Verified that none affect behaviour: no `@dataProvider` remains, and the 8 `@covers` are labels.

## Human Actions

| # | Action | When | Why an agent cannot do it |
|---|--------|------|---------------------------|
| 1 | Review the branch, commit it, and run the release cut on `main`: CTX regeneration (`composer build`), commit `.context/`, tag `7.9.0` | After the run | Releases, tags and `main` commits are the user's |
| 2 | For each application consuming the framework, decide per environment whether its upstream hosts present publicly trusted certificates, or provide the internal CA bundle path (`setConnectorsTLSCAFile()`) | After the run | Requires knowledge of each environment's certificate infrastructure |
| 3 | Optionally report the two PEAR curl adapter defects upstream (carried over from the parent plan) | After the run | External account and upstream communication |

## Acceptance Criteria

- AC-01: No class under `src/classes/Connectors/` is legacy-named. Every file there declares a namespace under `Connectors`, and the 11 classes in the map exist only under their new FQCNs.
- AC-02: `tools/rector/connectors-v7.9-class-map.php` and `tools/rector/connectors-v7.9-rename.php` exist. The config, run with explicit paths, rewrites legacy references to the new FQCNs.
- AC-03: No legacy Connectors class name remains in `src/`, `tests/`, module READMEs or `docs/agents/project-manifest/`. The only exceptions are the map, the `'Connectors_Connector_'` consumer lookup prefix and its README note, and the changelog's rename table.
- AC-04: By default (no setting, no override), a request is built with `ssl_verify_peer = true`, `ssl_verify_host = true` and no `ssl_cafile`.
- AC-05: `setConnectorsTLSVerify(false)` disables verification for all requests. `setTLSVerification()` on a request overrides the app setting in either direction, and `resetTLSVerification()` restores it.
- AC-06: A configured CA file (app or request) is passed as `ssl_cafile`. A configured CA file that does not exist or is not readable fails the request build with `ConnectorException` `339010`.
- AC-07: The cache hash differs between otherwise identical requests that differ in effective TLS verification or CA file.
- AC-08: Request serialization round-trips the TLS overrides. A payload without them restores with no overrides.
- AC-09: The App config dev screen shows the two Connectors TLS settings.
- AC-10: `ProblemDetail::fromHTTPResponse()` parses `application/problem+json` bodies, including with media-type parameters. It parses plain JSON bodies that have a valid `type` or `title`. It returns `null` for non-JSON bodies, non-object JSON, and plain JSON without a standard member.
- AC-11: `ProblemDetail` applies RFC 9457 defaults and rules: `type` defaults to `about:blank`; wrongly typed members are ignored; `getStatus()` falls back to the HTTP status; extension members are exposed separately.
- AC-12: `ProblemDetail::hasProblemType()` matches exact types and URN/URI suffixes, and never matches an empty slug. `getUserMessage()` follows the title/detail rules.
- AC-13: `ConnectorResponse::getProblemDetail()` and `ConnectorException::getProblemDetail()` return the parsed problem for a problem response, and `null` otherwise. The exception variant returns the problem for a `339002` failure raised by `getData()`.
- AC-14: After a transport failure (`339009`), `getTimeTaken()` returns the elapsed time instead of throwing. Before any send, it still throws `339005`.
- AC-15: `HTTPMethod::getDefaultSuccessCodes()` returns `array(200)` for unknown, empty and lowercase methods, covered by a test.
- AC-16: `setHTTPMethod()` rejects `''`, lowercase methods and unknown verbs with `339008`, covered by a data-provider test.
- AC-17: Binary bodies (all byte values plus multi-byte UTF-8) arrive byte-identical for `POST`/`PUT`/`PATCH`/`DELETE` on both adapters, with an exact `Content-Length` and no chunked encoding.
- AC-18: The `changelog.md` v7.9.0 entry is labelled `Breaking-L` and uses only the new class names. Its Breaking Changes section documents the TLS default (first), the class renames with the full map and Rector command, and the cache-key change.
- AC-19: The default test suite, the `live-http` group and `composer analyze` pass, with `phpstan-baseline.neon` still empty.
- AC-20: A default-suite test fails when `HTTP_Request2_Adapter_Curl` no longer offers the protected `createCurlHandle()` hook or the protected `$contentLength`/`$request` properties that `CurlAdapter` relies on, or when `CurlAdapter` no longer overrides that hook. The README, `testing.md` and the `CurlAdapter` docblock document the rule to run the `live-http` group after every `pear/http_request2` update, and when the adapter can be retired.

## Testing Strategy

- **Unit level.** `TLSSettings`, `ProblemDetail` and the namespace guard are pure and tested directly. Request behaviour (TLS application, timing, problem access through `getData()`) is tested through the `RecordingRequest` seam, which records the configured `HTTP_Request2` and returns canned responses or throws transport exceptions.
- **Live level.** The existing `live-http` group gains the binary-body matrix against the echo endpoint. TLS is not tested live because the local target is plain HTTP.
- **Static level.** `composer analyze` against the empty baseline catches broken references left by the rename. The step-15 grep gate catches prose and string leftovers.
- **Regression.** The existing Connectors, API, Ajax and Media API tests that use the Connectors classes run unchanged except for the Rector-rewritten names.

## Test Plan

- `tests/AppFrameworkTests/Connectors/NamespaceMigrationTest.php::test_mapTargetsExist` — every new FQCN in the map exists — AC-01, AC-02
- `NamespaceMigrationTest::test_mapSourcesNoLongerExist` — no legacy class in the map is loadable — AC-01
- `NamespaceMigrationTest::test_mapHasNoDuplicateTargets` — the map is one-to-one — AC-02
- `NamespaceMigrationTest::test_allModuleFilesAreNamespaced` — every PHP file under `src/classes/Connectors/` declares a `Connectors` namespace — AC-01
- Step 15 grep gate (exit-gate command recorded in the WP) — no stray legacy names — AC-03
- `NamespaceMigrationTest::test_rectorConfigLoadsMap` — the Rector config file returns a `RectorConfigBuilder`, references the map file, and applies to a `RectorConfig` without error (step 3) — AC-02
- `tests/AppFrameworkTests/Connectors/TLSSettingsTest.php::test_defaults_verifyEnabledNoCAFile` — effective verify `true`, CA file `null`, source "app" — AC-04
- `TLSSettingsTest::test_requestOverride_disablesAndReenables` — the override wins in both directions, and reset returns to the app value — AC-05
- `TLSSettingsTest::test_caFile_missing_throws339010` — a non-existent path throws on `applyTo()` — AC-06
- `TLSSettingsTest::test_caFile_existing_appliedAsSslCafile` — a temp file is passed through as `ssl_cafile` — AC-06
- `TLSSettingsTest::test_hashData_differsByVerifyAndCAFile` — AC-07
- `TLSSettingsTest::test_toArrayFromArray_roundTrip` — AC-08
- `tests/AppFrameworkTests/Connectors/RequestSendingTest.php::test_tls_defaultConfigApplied` — the recorded `HTTP_Request2` has `ssl_verify_peer`/`ssl_verify_host` `true` — AC-04
- `RequestSendingTest::test_tls_requestOverrideApplied` — after `setTLSVerification(false)`, both are `false` — AC-05
- `RequestSendingTest::test_tls_appSettingDisabled` — with the boot setting `false` (set and restored in the test), both are `false` — AC-05
- `tests/AppFrameworkTests/Connectors/RequestTest.php::test_getCacheHash_differsByTLSVerification` — AC-07
- `tests/AppFrameworkTests/Connectors/RequestSerializerTest.php::test_urlRequest_roundTripsTLSOverrides` — AC-08
- `RequestSerializerTest::test_urlRequest_legacyPayloadRestoresWithDefaults` (extended) — no TLS overrides after restore — AC-08
- Code-review check (no automated test: rendering a dev admin screen needs a full UI request, and the existing sections such as `addDeepL()` have no screen test either) — `AppConfigMode::addConnectors()` exists, is called from `renderSettingsList()`, and uses `addConstantBool()`/`addConstant()` with the two registry constants — AC-09
- `tests/AppFrameworkTests/Connectors/ProblemDetailTest.php::test_fromHTTPResponse_problemJsonMediaType` — includes `; charset=utf-8` and an object with only extension members — AC-10
- `ProblemDetailTest::test_fromHTTPResponse_plainJsonWithTitle` — AC-10
- `ProblemDetailTest::test_fromHTTPResponse_returnsNull` — data provider: HTML body, JSON array, JSON scalar, plain JSON without `type`/`title` — AC-10
- `ProblemDetailTest::test_defaultsAndTypeRules` — `about:blank` default, a non-string `title` ignored, a non-int `status` ignored, the status fallback — AC-11
- `ProblemDetailTest::test_extensions` — non-standard members are exposed and standard members excluded — AC-11
- `ProblemDetailTest::test_hasProblemType` — data provider: exact, URN suffix, URI path suffix, a partial non-match, an empty slug — AC-12
- `ProblemDetailTest::test_getUserMessage` — data provider covering the four title/detail cases — AC-12
- `tests/AppFrameworkTests/Connectors/ProblemDetailAccessTest.php::test_responseGetProblemDetail` — a `ConnectorResponse` built from a canned problem response returns it, and a non-problem response returns `null` — AC-13
- `ProblemDetailAccessTest::test_exceptionGetProblemDetail_fromGetData` — `RecordingRequest` returns a canned 409 problem with expected codes `201`. The caught `339002` exposes the problem — AC-13
- `ProblemDetailAccessTest::test_exceptionWithoutResponse_returnsNull` — AC-13
- `RequestSendingTest::test_getData_transportException_recordsTimeTaken` — AC-14
- `RequestSendingTest::test_getTimeTaken_beforeSend_throws` — AC-14
- `tests/AppFrameworkTests/Connectors/HTTPMethodTest.php::test_getDefaultSuccessCodes_unknownMethod` — AC-15
- `tests/AppFrameworkTests/Connectors/RequestTest.php::test_setHTTPMethod_unsupported` (data provider) — AC-16
- `tests/AppFrameworkTests/Connectors/RequestMethodsLiveHTTPTest.php::test_binaryBodyIsDeliveredIntact` — AC-17
- Changelog review in the documentation stage (WP acceptance check) — AC-18
- `tests/AppFrameworkTests/Connectors/CurlAdapterUpstreamContractTest.php::test_baseAdapterOffersCreateCurlHandleHook` — the method exists, is protected and takes no required parameters — AC-20
- `CurlAdapterUpstreamContractTest::test_curlAdapterOverridesHook` — `ReflectionMethod(CurlAdapter::class, 'createCurlHandle')->getDeclaringClass()` is `CurlAdapter` — AC-20
- `CurlAdapterUpstreamContractTest::test_baseAdapterOffersContentLengthAndRequest` — both are protected properties reachable from the subclass — AC-20
- Documentation review in the documentation stage: the post-update live-HTTP rule and the retirement criterion appear in the README, `testing.md` and the `CurlAdapter` docblock — AC-20
- Exit gate in step 15 — AC-19

## Documentation Updates

- `changelog.md` — the v7.9.0 header becomes `Breaking-L`. Existing lines are switched to the new class names. New feature lines are added. Three new Breaking Changes paragraphs are added: TLS first, then renames with the map and Rector command, then the cache key (step 14).
- `src/classes/Connectors/README.md`:
  - All examples move to the new class names.
  - The Class Naming Convention section notes the `Connectors_Connector_{ID}` short-ID lookup as the legacy consumer path.
  - New sections: "TLS Verification" (app settings, per-request override, CA bundle, error `339010`, Breaking-L note) and "Problem Details (RFC 9457)" (`ProblemDetail`, detection rules, access from response and exception, `hasProblemType()`, `getUserMessage()`).
  - "Transport Failures" mentions `getTimeTaken()` after a failure.
  - "HTTP Adapters" gains a "Keeping the curl workaround effective" paragraph. It explains how the override behaves if upstream fixes the defects (harmless if PEAR sets the same options; a conflict if PEAR moves to `CURLOPT_POSTFIELDS`), points to the guard test, states the rule to run the `live-http` group after every `pear/http_request2` update, and says when `CurlAdapter` can be retired.
  - A short "Migrating from legacy class names" pointer to `tools/rector/`.
- `src/classes/Connectors/module-context.yaml` — check the "Core Architecture" and "Request & Response Architecture" source lists against the new file locations so every class appears in exactly one document. Update the module description keywords to mention TLS and problem details.
- `tools/rector/README.md` (new) — purpose and invocation of the migration sets, and the prerequisite that consumers install `rector/rector` themselves (it is only a framework `require-dev`).
- `docs/agents/project-manifest/constraints.md`:
  - The Connectors section names `Connectors\Request\BaseRequest`/`MethodRequest`/`URLRequest`, and adds rules: "never set `ssl_verify_*` directly — use `TLSSettings` via the request or app settings" and "parse RFC 9457 errors with `ProblemDetail`, never a per-connector copy".
  - Refresh the two "Namespace Migration (Ongoing)" → "Migration Status" bullets: the namespaced file count and percentage (`~N files use namespaces (P%)`) and the legacy file count and percentage (`~N files still use the legacy convention (P%)`). Recount after step 2: the rename moves 11 files from legacy to namespaced. Use the same figures for the `AGENTS.md` §5 Codebase Size row below.
- `docs/agents/project-manifest/testing.md`:
  - The live-HTTP table adds `test_binaryBodyIsDeliveredIntact` and the echo endpoint's `bodyBase64` field.
  - The overridable-seam paragraph names `Connectors\Request\BaseRequest::executeHTTPRequest()`.
  - The live-HTTP section gains the rule: run `composer test-group -- live-http` after every `pear/http_request2` update. It also lists `CurlAdapterUpstreamContractTest` as the default-suite guard (step 11).
- `src/classes/Connectors/Request/Adapter/CurlAdapter.php` (class docblock) — names the upstream hooks it depends on, the guard test, the post-update live-HTTP rule, and the retirement criterion (the live matrix passes with the stock adapter) (step 11).
- `AGENTS.md` — §5 Codebase Size row (`1,645+ class files, ~N% namespaced, ~N% legacy naming`): both percentages refreshed to match `constraints.md`. §2 maintenance rules gain the row "Legacy class renamed to a namespace → add the mapping to a `tools/rector/` set".

## Deferred Items

| # | Deferred Item | Origin | Reason Deferred | Notes |
|---|---------------|--------|-----------------|-------|
| 1 | Full CTX regeneration, including the stale PHPStan section in `.context/framework-core-system-overview.md` | Synthesis, Deferred (WP-001, project-level) | `.context/` is committed only on `main` during the release cut (AGENTS.md §4) | Human Action 1 covers it. |
| 2 | Historical plan/synthesis docs referencing the retired PHPStan convention | Synthesis, Out-of-scope (WP-001) | Historical records of completed work | Not to be rewritten. |
| 3 | Git tag and release publication of v7.9.0 | Synthesis, Deferred / Human Action | Releases are the user's | Human Action 1. |
| 4 | Migrating the HCP Editor onto the renamed classes, `ProblemDetail` and framework TLS | Synthesis, Next Steps | Belongs in the Editor's own plan (user ruling) | Run `tools/rector/connectors-v7.9-rename.php` first. Then retire `ComaErrorResponse`/`PigeonErrorResponse` and the Editor's `ssl_verify_*` overrides. |
| 5 | Applying the `HTTPMethod`-style single-registry pattern to other duplicated-list areas of the framework | Synthesis, Strategic Recommendations / Next Steps | Outside this plan's blast radius. No concrete duplicated list identified in the touched code (the `ResponseCode` enum conversion is rejected in Structural Improvements) | Reconsider when a plan touches a module with parallel lists. |
| 6 | Repo-wide PHPUnit docblock annotation migration | Synthesis, Next Steps | Verified unnecessary: no `@dataProvider` remains, and the 8 `@covers` are labels | Close. |
| 7 | `HEAD`/`OPTIONS` support | Parent plan, Out of Scope | No consumer | One-row addition to `HTTPMethod` when needed. |
| 8 | Client-certificate (mTLS) support | Emerges from this plan's TLS design | No consumer | Extend `TLSSettings` with `ssl_local_cert`/`ssl_passphrase`. |
| 9 | Connector-level TLS default (an overridable hook through which a connector pre-configures the `TLSSettings` of the requests it creates) | Design review, Decision 1 | No consumer: the Editor's overrides switch verification off wholesale rather than per host (Approach §2) | Reconsider if the Editor's 7.9.0 migration finds hosts that need different policies. The TLS defaults seam planned in `2026-11-25-connectors-write-requests-rework-2` (`TLSDefaultsInterface`) is the extension point. Additive, no break. |
| 10 | `ConnectorException::getProblemDetail()` should reuse a cached result instead of re-parsing on each call | Design review, Decision 10 (implementation caution) | Raised after this plan shipped. Step 8 implemented a re-parse | Carried by `2026-11-25-connectors-write-requests-rework-2`, Approach §5, which caches with a resolved flag and clears the cache in the setters. |
| 11 | State and pin the cache-hit timing behaviour: the `getTimeTaken()` docblock names the cache-hit case, and a `RequestSendingTest` case asserts `339005` after a `getData()` answered from the cache | Design review, Decision 2 ("say what a cache hit leaves in the state") | Raised after this plan shipped. The behaviour is settled (Approach §4) but neither documented nor tested | Small addition. Candidate for `2026-11-25-connectors-write-requests-rework-2`, which already edits `BaseRequest` and `RequestSendingTest`. |

## Risks & Mitigations

| Risk | Mitigation |
|------|------------|
| **TLS-on default breaks consumers talking to self-signed or private-CA hosts after upgrade** | Breaking-L changelog entry placed first, with three remedies (CA bundle, per-environment off, per-request off). Human Action 2 asks each consumer to decide per environment. The Editor's own plan carries its migration. |
| **Rector misses string or prose references** | Step 2's manual grep pass, the step 15 grep gate (AC-03) and `composer analyze` against an empty baseline. |
| **Moving files into `Request/`/`Response/` drops classes from CTX docs** | Step 13 checks `module-context.yaml` source lists. A local `composer build-docs` check is allowed but not committed. |
| **Existing cache entries become unreachable** | The serializer stores type strings, not class names (verified), so renames are safe. The TLS hash change causes one cache miss per entry, documented as a breaking note. |
| **A CA-file check in simulation mode fails tests or simulated runs unexpectedly** | The default CA file is empty, so validation only triggers when a path is configured. A wrong path is a configuration error that should surface early. |
| **Lenient problem detection misreads an ordinary JSON error payload as a problem** | Requires a valid string `type` or `title`. Callers still check `getStatus()`/`hasProblemType()`. The rule is documented in the README. |
| **Changes collide with the parent plan's uncommitted work in the same files** | This plan builds on the current working tree as its baseline and touches the same branch. No step reverts parent-plan changes. |
| **A `pear/http_request2` update silently disables or conflicts with the `CurlAdapter` workaround (the `^v2.5.1` constraint is kept, so updates arrive through routine `composer update`)** | The structural guard test in the default suite catches a renamed or removed hook. The documented rule (live-HTTP group after every update) catches a behavioural conflict, such as upstream switching to `CURLOPT_POSTFIELDS` (step 11). |
| **Binary body test is flaky on the socket adapter** | Same matrix and endpoint as the already-green text-body test. Only the payload and the lossless echo field differ. |

## Recommended Workflow
- **Workflow:** ledger
- **Rationale:** The rework spans five distinct concerns: a module-wide namespace migration with consumer tooling, a security-relevant Breaking-L TLS default, a new public error-parsing API, a timing fix, and QA coverage. These benefit from formal QA, security audit and review stages, and from sequencing behind the rename step.
