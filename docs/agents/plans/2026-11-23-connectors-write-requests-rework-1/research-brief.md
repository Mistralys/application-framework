# Research Brief

## Scope Sketch

- Connectors namespace migration: `src/classes/Connectors/`, with consumers in `src/classes/Application/`, `src/themes/default/templates/api/`, `tests/`. Modification (file moves and class renames).
- Consumer migration tooling: `tools/rector/`. New code.
- TLS verification: `src/classes/Connectors/Request.php` (`configureAdapter()`), `src/classes/Application/ConfigSettings/`, `src/classes/Application/Bootstrap/Bootstrap.php`, `src/classes/Application/Environments/Admin/Screens/AppConfigMode.php`. Modification plus new code.
- RFC 9457 problem details: `src/classes/Connectors/Response/`, `src/classes/Connectors/Response.php`, `src/classes/Connectors/Connector/ConnectorException.php`. New code plus integration.
- Request timing on transport failure: `src/classes/Connectors/Request.php`. Modification.
- Deferred QA coverage gaps: `tests/AppFrameworkTests/Connectors/`. Modification.
- CurlAdapter upstream guard: `src/classes/Connectors/Request/Adapter/CurlAdapter.php`, `tests/AppFrameworkTests/Connectors/`. New test and docblock modification.
- Documentation and changelog: `changelog.md`, `src/classes/Connectors/README.md`, `src/classes/Connectors/module-context.yaml`, `docs/agents/project-manifest/constraints.md`, `docs/agents/project-manifest/testing.md`, `AGENTS.md`. Modification.

## Area: Release state and the parent plan

### Verified References
- `docs/agents/plans/2026-11-23-connectors-write-requests/synthesis.md`: the parent synthesis. Its deferred items are four QA coverage gaps, the CTX regeneration, the stale `.context` PHPStan section, historical docs, and the git tag.
- `docs/agents/plans/2026-11-23-connectors-write-requests/plan.md` (L311–L324, L425–L430): the parent plan's Out of Scope and Deferred Items. TLS verification in `configureAdapter()` is deferred item 1. A framework RFC 9457 problem-detail type is deferred item 2. Converting the legacy Connectors classes to namespaces is out of scope. `HEAD`/`OPTIONS` support is also out of scope.
- `changelog.md` (L1–L60): `## v7.9.0 - **WIP; UNRELEASED** (Breaking-XS)`, holding the parent plan's entries and a `### Breaking Changes` section. Several breaking notes name legacy classes, for example `Connectors_Request::getCacheHash()`, `Connectors_Request_Method`, `Connectors_Connector_Method_Get::getValidResponseCodes()`, `Connectors_Request::ERROR_TRANSPORT_FAILURE` and `Connectors_Request::ADAPTER_CLASSES`.
- `VERSION`: `7.9.0`. `git tag` shows `7.8.0` as the latest tag. The parent plan's work is uncommitted in the working tree, so v7.9.0 is unreleased.
- Breaking-size vocabulary in use: `Breaking-XS`, `-S`, `-M`, `-L`, `-XL`, `-XXL` (`changelog.md`, `docs/changelog-history/**`). For example, `docs/changelog-history/v5/changelog-v5.12.md` L65 has `## v5.12.0 - API Update (Breaking-L)`.

### Constraints
- The user rules that the TLS default change is documented as **Breaking-L**. That raises the v7.9.0 header from `Breaking-XS` to `Breaking-L`.
- `.context/` is committed on `main` only (AGENTS.md §1, §4). The working tree already has modified `.context/` files from the parent plan's partial regenerations. This plan must not add to that.

## Area: Connectors legacy classes (namespace migration)

### Verified References
Legacy (non-namespaced) classes in `src/classes/Connectors/`:
- `Connectors.php` L23: `class Connectors` (manager; `createConnector()`, `createStubConnector()`, `connectorExists()`). L60 and L92 resolve string IDs through the prefix `'Connectors_Connector_' . $typeOrClass`.
- `Request.php` L31: `abstract class Connectors_Request implements Application_Interfaces_Loggable` (1301 lines). Error codes L35–L40: `339001`, `339002`, `339005`, `339006`, `339008`, `339009`.
- `Request/Method.php` L23: `class Connectors_Request_Method extends Connectors_Request`.
- `Request/URL.php` L17: `class Connectors_Request_URL extends Connectors_Request`.
- `Request/Cache.php` L21: `class Connectors_Request_Cache implements Application_Interfaces_Loggable`.
- `Response.php` L28: `class Connectors_Response implements Application_Interfaces_Loggable`.
- `ResponseCode.php` L17: `class Connectors_ResponseCode extends BasicEnum`.
- `Connector/Method/Get.php`, `Post.php`, `Put.php`, `Delete.php` L19: `abstract class Connectors_Connector_Method_{Get|Post|Put|Delete} extends BaseConnectorMethod`.

Namespaced classes already present: `Connectors\ConnectorsException`, `Connectors\ProxyConfiguration`, `Connectors\Connector\{BaseConnector, BaseConnectorMethod, ConnectorException, ConnectorInterface, StubConnector}`, `Connectors\Connector\Method\BasePatchMethod`, `Connectors\Connector\Stub\Method\StubFailureMethod`, `Connectors\Headers\{HTTPHeader, HTTPHeadersBasket}`, `Connectors\Request\{HTTPMethod, RequestSerializer}`, `Connectors\Request\Adapter\CurlAdapter`, `Connectors\Response\{ResponseError, ResponseEndpointError, ResponseSerializer}`.

Framework files referencing the legacy names (grep over `src/` and `tests/`):
- `src/classes/Application/API/Connector/AppAPIConnector.php`, `src/classes/Application/API/Connector/AppAPIMethod.php`, `src/classes/Application/API/ErrorResponse.php`, `src/classes/Application/Application.php`, `src/classes/Application/ErrorLog/Admin/Screens/ListSubmode.php`, `src/themes/default/templates/api/APIMethodDetailTmpl.php`.
- Every Connectors class file listed above.
- `tests/AppFrameworkTestClasses/Traits/ConnectorTestInterface.php`, `tests/AppFrameworkTestClasses/Traits/ConnectorTestTrait.php`, `tests/AppFrameworkTests/API/ErrorResponseTest.php`, `tests/AppFrameworkTests/API/RequestBodyCeilingTest.php`, `tests/AppFrameworkTests/Ajax/AjaxRequestTest.php`, all of `tests/AppFrameworkTests/Connectors/*.php`, `tests/AppFrameworkTests/Media/API/{Delete,Get,Update}MediaDocumentAPITest.php`, `tests/AppFrameworkTests/Media/API/MediaDocumentParamsContainerTest.php`, `tests/application/assets/classes/TestDriver/Connectors/InternalAjax/GetTestJSONMethod.php`, `tests/application/assets/classes/TestDriver/Connectors/RecordingRequest.php`.

Serialization:
- `Request/RequestSerializer.php` L36–L50: the payload stores a request *type* string (`REQUEST_TYPE_URL = 'URL'`, `REQUEST_TYPE_METHOD = 'Method'`), not a class name. `resolveRequestType()` (L88) maps by `instanceof`. `unserialize()` instantiates the classes directly (L171, L184).
- `Response/ResponseSerializer.php` L56 and L86: restores through `Connectors_Request::unserialize()` and `new Connectors_Response()`.
- `Request/Cache.php` L124 and L141: stores `$response->serialize()` and restores via `Connectors_Response::unserialize()`.
- Conclusion: no class name is persisted, so renaming the classes does not invalidate stored cache entries.

Consumers outside this repository:
- `hcp-editor` pins `"mistralys/application_framework": "7.8.0"` (`hcp-editor/composer.json` L142).
- It references the legacy names in roughly 50 files: `Connectors_Request_URL` (17), `Connectors_Response` (21), `Connectors_Request` (10), `Connectors_Connector_Method_Get` (12), `_Post` (5), `_Put` (3), `_Delete` (3), `Connectors::` (7).
- It also has its own legacy-named connectors (`Connectors_Connector_Redis`, `Connectors_Connector_PushNotifications`, `Connectors_Connector_Pigeon_Print_*`), passed by `::class` to `Connectors::createConnector()`.
- `hcp-override-inventory` and `mailforge` have no references.

### Established Patterns
- Namespaced class naming within the module: abstract bases are `Base*` (`Connectors\Connector\BaseConnector`, `BaseConnectorMethod`, `Connector\Method\BasePatchMethod`). Collaborators are prefixed with their area (`RequestSerializer`, `ResponseSerializer`, `ResponseError`). — `src/classes/Connectors/Connector/`, `src/classes/Connectors/Request/`, `src/classes/Connectors/Response/`.
- A manager class with the same name as its module namespace: `class DeeplHelper` in `src/classes/DeeplHelper/DeeplHelper.php` L35.
- Deprecated legacy classes live in `src/classes/_deprecated/` (28 files, e.g. `_deprecated/Screens/Area.php`: `@deprecated Use {@see BaseArea} instead.`). No `class_alias()` usage exists in `src/`.
- Classmap autoloading: every added or moved class file requires `composer dump-autoload` (AGENTS.md §2, §4).
- Rector is a dev dependency (`composer.json` L127 `"rector/rector": ">=2.3"`). The root `rector.php` configures only the framework's own modernisation rules over `src/classes` and `tests`. `vendor/rector/rector/rules/Renaming/Rector/Name/RenameClassRector.php` exists. `tools/` holds `include`, `menu.php`, `seed-insert.php`, `seed-truncate.php`, `setup-local.php`. No Rector set for consumers exists yet.

### Structural Observations
- `src/classes/Connectors/Request.php` and `Response.php` sit at the module root while their collaborators live in `Request/` and `Response/` folders. Mixed legacy and namespaced naming means imports such as `use Connectors_Request;` sit beside `use Connectors\Request\HTTPMethod;` in every file of the module.
- `src/classes/Connectors/ResponseCode.php` is a response-domain class living outside `Response/`.
- `Connectors.php` L60 and L92 still resolve string IDs through the legacy prefix `Connectors_Connector_`. The Editor's own legacy connector classes are passed as `::class`, which the `class_exists()` branch handles first.
- `src/classes/Connectors/module-context.yaml` "Core Architecture" document sources `./` and `./Connector` and excludes `Request/` and `Response/`. Moving `Request.php`, `Response.php` and `ResponseCode.php` into those folders moves them to the request/response document.

### Constraints
- AGENTS.md §4: "Legacy (non-namespaced) class encountered — do not refactor unless explicitly asked". The user explicitly asked for this conversion (2026-11-24).
- User ruling (2026-11-24): hard rename. No `_deprecated/` subclasses, no `class_alias()`. Consumers migrate with a shipped Rector map.
- `array()` syntax only (AGENTS.md §4).

## Area: TLS verification

### Verified References
- `src/classes/Connectors/Request.php` L947–L967, `configureAdapter(HTTP_Request2 $req)`: instantiates the adapter from `ADAPTER_CLASSES` (L820–L823), then hardcodes `follow_redirects` `true`, and `ssl_verify_peer` and `ssl_verify_host` both `false`.
- `src/classes/Connectors/Request.php` L859–L945, `createRequest()`: calls `configureAdapter()`. It applies the proxy config only outside the development environment (L930) and stores `$this->request`.
- `vendor/pear/http_request2/HTTP/Request2.php` L151–L163: config defaults `'ssl_verify_peer' => true`, `'ssl_verify_host' => true`, `'ssl_cafile' => null`, `'ssl_capath' => null`, `'ssl_local_cert' => null`, `'ssl_passphrase' => null`.
- Config-setting pattern, as followed by `API_MAX_FILE_CONTENT_SIZE`:
  - `src/classes/Application/ConfigSettings/BaseConfigRegistry.php` declares the constant name, e.g. `API_MAX_FILE_CONTENT_SIZE = 'APP_API_MAX_FILE_CONTENT_SIZE'`.
  - `src/classes/Application/Bootstrap/Bootstrap.php` L255–L275, `registerConfigSettings()`: `self::registerOptionalSetting(BaseConfigRegistry::API_MAX_FILE_CONTENT_SIZE, 10485760);`.
  - `src/classes/Application/ConfigSettings/SetAppConfigSettingTrait.php` L137: `setAPIMaxFileContentSize(int $bytes) : self` → `setBootDefine(...)`.
  - `src/classes/Application/ConfigSettings/AppConfig.php` L193: `getAPIMaxFileContentSize() : int` → `boot_constant(...)`.
- `src/classes/Application/Environments/Admin/Screens/AppConfigMode.php` L104–L215: the dev "App config" screen renders sections (`addLDAP()`, `addDeepL()`, …) via `addConstant()` and `addConstantBool()`.
- `src/classes/Connectors/Request.php` L1255–L1297, `getCacheHash()`/`getHashData()`: hashes payload, method, headers, URL, configured body and effective expected codes. The comment explains that a cached response is returned without re-validation.
- `src/classes/Connectors/Request/RequestSerializer.php` L36–L50: persisted keys include `body`, `expectedCodes`, `methodName`, `methodVar`. Legacy payloads restore with defaults (`test_urlRequest_legacyPayloadRestoresWithDefaults`).

Consumers that disable verification themselves (out of this repo):
- `hcp-editor/assets/classes/Coma/Connector/BaseComaWriteMethod.php` L62–L63.
- `hcp-editor/assets/classes/Maileditor/AjaxMethods/MailsCheckURLs.php` L44–L45.

### Established Patterns
- App settings are boot constants with a registry constant, a Bootstrap default, a trait setter and an `AppConfig` getter. — `src/classes/Application/ConfigSettings/`.
- Per-request overrides on `Connectors_Request` are fluent setters returning `$this`, with `null` meaning "no override" (`setExpectedResponseCodes()`/`resetExpectedResponseCodes()`, `$expectedResponseCodes = null`). — `src/classes/Connectors/Request.php` L983 onwards.
- Error codes for request-level failures are `3390xx` constants on the request class. — `Request.php` L35–L40.

### Structural Observations
- `configureAdapter()` mixes three concerns: adapter choice, redirect policy and TLS policy. TLS is the only one that needs app-level configuration, request overrides, validation and future growth (client certificates via `ssl_local_cert`/`ssl_passphrase`, `ssl_capath`).

### Constraints
- User ruling (2026-11-24): verification on by default. Documented as Breaking-L.
- The live-HTTP suite targets `APP_URL . '/request-tests/endpoint-echo.php'` (`RequestMethodsLiveHTTPTest` L76), which is plain HTTP. TLS behaviour cannot be proven over the wire there. It is asserted on the configured `HTTP_Request2` instead.

## Area: RFC 9457 problem details

### Verified References
- `hcp-editor/assets/classes/Coma/Connector/ComaErrorResponse.php`: a value object (status code plus `ArrayDataCollection`). It has:
  - `KEY_TYPE`, `KEY_TITLE`, `KEY_DETAIL`.
  - `fromResponseBody(int, string): ?self`, which returns `null` for non-JSON bodies.
  - `getErrorType()`, `getErrorTitle()`, `getErrorDetail()`.
  - `getUserMessage()`: title/detail combination rules (both blank `''`; title blank → detail; detail blank or equal → title; otherwise `title: detail`).
  - `hasProblemType(string $slug)`: a URN-suffix match `str_ends_with($type, ':' . $slug)`, where an empty slug never matches.
  - Problem-type slug constants specific to CoMa.
- `hcp-editor/assets/classes/Pigeon/Connector/PigeonErrorResponse.php`: extends `Connectors_Response`, with the same three keys and getters. It is built by `PigeonConnector::checkErrorResponse(ConnectorException $e)` (L88–L110) from `$e->getResponse()` body JSON.
- `src/classes/Connectors/Connector/ConnectorException.php`:
  - L46–L95: `setRequest()`/`getRequest(): ?Connectors_Request`, `setResponse(HTTP_Request2_Response)`/`getResponse(): ?HTTP_Request2_Response`, `setConnectorResponse()`/`getConnectorResponse(): ?Connectors_Response`.
  - L100–L156, `getDeveloperInfo()`: already includes the response status, headers and body.
- `src/classes/Connectors/Response.php`: constructor `(Connectors_Request $request, HTTP_Request2_Response $result)` (L70), `getStatusCode()`, `getHeader(string)`, `getBody()`, `getResult(): HTTP_Request2_Response`. It extracts framework-format data (`state`/`data`, L182). A problem body is not that format.
- `src/classes/Connectors/Request.php` ~L790–L811: a non-expected status raises `ConnectorException` `339002` with `setResponse($response)` and `setRequest($this)`.
- `src/classes/Connectors/Response/`: `ResponseError`, `ResponseEndpointError`, `ResponseSerializer` are already namespaced here.

### Established Patterns
- Value objects over `AppUtils\ArrayDataCollection` for loosely typed JSON. — `ComaErrorResponse`, `PigeonErrorResponse`.
- `AppUtils\ConvertHelper::json2array()` throws `JSONConverterException` on invalid JSON. Callers catch it and return `null`. — `ComaErrorResponse::fromResponseBody()`, `PigeonConnector::checkErrorResponse()`.

### Structural Observations
- New code only in the framework. The two Editor parsers are duplicates of one another. Migrating them belongs to the Editor's own plan (user ruling, 2026-11-24).

### Constraints
- "Shit in, shit out" (insight `7d13934f`): parse leniently, validate only what is mechanically checkable, return `null` rather than throw for unparseable bodies.

## Area: Request timing on transport failure

### Verified References
- `src/classes/Connectors/Request.php` L650–L697, `sendLive()`: on `HTTP_Request2_ConnectionException|HTTP_Request2_MessageException` it calls `handleRequestCompleted()` "since getData() never reaches its own call", then throws `ConnectorException` `339009`.
- `src/classes/Connectors/Request.php` L727–L739: `handleRequestStarted()` sets `$timeStart`. `handleRequestCompleted()` sets `$timeTaken`.
- `src/classes/Connectors/Request.php` L279–L295 and L301–L306: `getTimeTaken()` calls `requireResponse()`, which throws `339005` when `$this->response` is unset. That is always the case after a transport failure, so the time recorded on that path cannot be read.

### Structural Observations
- `src/classes/Connectors/Request.php`: the failure-path timing is recorded but unobservable through the public API. The synthesis's deferred QA item ("no test asserts elapsed time on the failure path") cannot be closed with a test alone.

## Area: Deferred QA coverage

### Verified References
- `tests/AppFrameworkTests/Connectors/HTTPMethodTest.php`: has `test_allowsBody_unknownMethod()` and `test_getDefaultSuccessCodes(string, array)` (data provider). There is no unknown-method case for `getDefaultSuccessCodes()`.
- `tests/AppFrameworkTests/Connectors/RequestTest.php`: `test_setHTTPMethod_unsupported()`, a single case.
- `tests/AppFrameworkTests/Connectors/RequestSendingTest.php`: `test_getData_transportException_wrappedAsConnectorException(string $exceptionClass)`. It uses `TestDriver\Connectors\RecordingRequest`.
- `tests/application/assets/classes/TestDriver/Connectors/RecordingRequest.php`: extends `Connectors_Request_URL`. It has `setCannedResponse()`, `setExceptionToThrow()`, `getRecordedRequest(): ?HTTP_Request2`, and records the `HTTP_Request2` passed to `executeHTTPRequest()`.
- `tests/AppFrameworkTests/Connectors/RequestMethodsLiveHTTPTest.php`: `test_bodyIsDeliveredIntact(string $adapter, string $method)` covers `{curl, socket} × {POST, PUT, PATCH, DELETE}` with JSON text bodies.
- `tests/application/request-tests/endpoint-echo.php`: echoes `method`, `contentType`, `contentLength`, `transferEncoding` and `body` (raw `php://input`) as JSON via `JSONConverter::var2json()`. Binary bytes would not survive JSON encoding without base64.
- PHPUnit 13 attributes are in use (`#[DataProvider]`, `#[Group('live-http')]`). No docblock `@dataProvider` remains in `tests/` (grep: 0 files). The 8 `@covers` docblocks found are acceptance-criteria labels or no-ops in `UI/StringableTest.php`, `Composer/ModulesOverview/ModuleJsonExportGeneratorTest.php` and `Application/CASLoggingTest.php`, outside this plan's area.

### Structural Observations
- `tests/application/request-tests/endpoint-echo.php`: the echo format cannot carry arbitrary bytes, so a binary-body test needs a lossless echo field.

## Area: CurlAdapter upstream dependency

### Verified References
- `src/classes/Connectors/Request/Adapter/CurlAdapter.php` (L51–L89): `class CurlAdapter extends HTTP_Request2_Adapter_Curl`.
  - It overrides `protected function createCurlHandle()`: it calls the parent, then for every method except `GET`, `HEAD` and `POST` with `$this->contentLength > 0`, it sets `CURLOPT_UPLOAD => true`, `CURLOPT_CUSTOMREQUEST => $method` and `CURLOPT_INFILESIZE => $this->contentLength`.
  - It reads `$this->request->getMethod()`.
  - Its docblock documents both defects against `HTTP_Request2_Adapter_Curl` v2.8.0.
- `vendor/pear/http_request2/HTTP/Request2/Adapter/Curl.php`:
  - L36: `class HTTP_Request2_Adapter_Curl extends HTTP_Request2_Adapter`.
  - L241: `protected function createCurlHandle()`.
  - L304–L319: the method switch only sets `CURLOPT_UPLOAD` for `PUT` and `CURLOPT_CUSTOMREQUEST` for anything else, never `CURLOPT_INFILESIZE`.
  - L419–L455, `workaroundPhpBug47204()`: non-`POST` bodies go through `CURLOPT_READFUNCTION` (L437). `POST` may use `CURLOPT_POSTFIELDS` (L453).
- `vendor/pear/http_request2/HTTP/Request2/Adapter.php` (L66, L81): `protected $request;` and `protected $contentLength;` are declared on the abstract parent `HTTP_Request2_Adapter`.
- `composer.json` L94: `"pear/http_request2": "^v2.5.1"`. `composer.lock` resolves v2.8.0. The user decided on 2026-11-24 that the constraint stays.
- `phpunit.xml`: excludes the `live-http` group from the default suite. `RequestMethodsLiveHTTPTest` (body-delivery matrix) is the only test that exercises the defects end to end.

### Structural Observations
- `CurlAdapter` depends on PEAR-internal protected members, and nothing in the default suite guards that dependency. A renamed hook would silently disable the override.
- An upstream fix that sets the same three options leaves the override harmless, because it sets identical values. An upstream fix that switches custom-method bodies to `CURLOPT_POSTFIELDS` would conflict with the forced upload mode, and only the live matrix would detect it.

## Area: Documentation

### Verified References
- `src/classes/Connectors/README.md`: 339 lines. Sections include Class Naming Convention (L16), Manual Requests (L52), Method-Based Requests (L86), Request Bodies, Expected Response Codes, Simulation Mode, Transport Failures (L228), HTTP Adapters (L252), Writes With a Vendor Media Type (L273), Connector Factory (L309), Configuring a Proxy Server (L326). Code examples use `Connectors_Connector_Method_Get`/`_Post`.
- `docs/agents/project-manifest/constraints.md`:
  - L17–L56: Namespace Migration stats (~1,031 namespaced / ~514 legacy).
  - L602–L619: a Connectors section naming `Connectors_Request`, `Connectors_Request_Method` and `Connectors_Request_URL`.
- `docs/agents/project-manifest/testing.md`:
  - L403–L431: the live-HTTP group table.
  - L441: the overridable-seam pattern naming `Connectors_Request::executeHTTPRequest()`.
- `AGENTS.md` §5: codebase size and namespaced percentage. §2: maintenance rules (class rename → `composer dump-autoload`; module restructure → `module-context.yaml` + `composer build`).
- `docs/agents/deferred-topics.md`: a durable register of known compromises (DT-001 …).

## Strategic Context

- Repository vision (mid-term): improve test coverage, **refactor more modules to use namespaces**, PHPStan level increase and stricter typing. This rework directly advances the namespace goal for the Connectors module.
- Prior project `2026-11-23-connectors-write-requests` (COMPLETE): its synthesis items and deferred items are the input of this rework.
- Insight `4151d814-2e48-45ef-af4c-d3d93cdbf248` (PEAR `setAdapter()` mangles class names): it cites `Connectors_Request::configureAdapter()`. The rename moves that method to `Connectors\Request\BaseRequest::configureAdapter()`.
- Insight `06fb83c1-382c-4277-afcb-23d58108d325` (PHPUnit 13 `@dataProvider`): verified that no docblock data providers remain. Nothing to migrate, and this plan does not overtake the insight.
- Insight `7d13934f-9d72-4156-9616-15741f3e8f94` ("shit in, shit out"): informs lenient problem-detail parsing.
- Planner memory `close-framework-gaps-at-source`: the Editor bypasses the framework for TLS (`BaseComaWriteMethod`) and problem parsing. This plan closes those gaps in the framework, and the Editor migrates in its own plan.
