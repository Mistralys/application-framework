# Application Framework Changelog

## v7.10.0 - **WIP; UNRELEASED** (Breaking-L)

- Tooling: PHPStan analysis now uses a native baseline file instead of a generated result dump.
- Connectors: Request bodies are now sent for PATCH and DELETE requests as well as PUT and POST.
- Connectors: Expected response codes can now be overridden per request and per method class.
- Connectors: Live requests in simulation can be forced per-request with `setLiveInSimulation()`.
- Connectors: Transport failures are now surfaced as `ConnectorException`.
- Connectors: `getTimeTaken()` is now readable after a transport failure, and the failure's developer info includes the elapsed time.
- Connectors: The legacy `Connectors_*` classes were moved into the `Connectors` namespace; a Rector config migrates consuming code.
- Connectors: `PATCH` support and `BasePatchMethod`.
- App settings: Changes made through the `AppSettingsDevelMode` screen are now validated against the registered type and recorded in the message log via the new `AppSettingWriter` and `AppSettingValueRule`.
- App settings: `AppSettingDef` and `AppSettingsRegistry::addSetting()` / `addSettingBool()` accept an optional `warnWhenEnabled` flag; the TLS kill switch uses it.
- Connectors: `Connectors::createConnector()` now caches by canonical resolved class, so a short ID, the full class name and its spelling variants (letter case, leading backslash) share one instance.
- App settings: `AppSettingWriter` now rejects integer values outside the PHP integer range.
- App settings: `AppSettingWriter` logs re-saving an unchanged value as "rewritten, value unchanged".
- App settings: `AppSettingWriter::delete()` is a no-op for a missing key and returns `bool`; new `deleteMany()` returns the names of the deleted settings.
- App settings: The `AppSettingsDevelMode` edit form now lives in the testable `AppSettingsEditForm` (with `AppSettingsEditResult`); the screen delegates to it and to `deleteMany()`, escapes setting keys in its messages, and reports a bulk delete of settings that no longer exist as such instead of as an empty selection; `build()` is idempotent.
- DBHelper: New opt-in `isPrimaryKeyTieBreakerEnabled()` hook on `DBHelper_BaseFilterCriteria` appends the primary key to the `ORDER BY`; the media collection and the message log use it (stable message-log order).
- Connectors: `HEAD` support: `HTTPMethod::HEAD`, `makeHEAD()`/`isHEAD()` and `BaseHeadMethod`.
- Connectors: The curl adapter now delivers bodies for `PATCH`, `DELETE` and other custom methods, and no longer sends chunked `PUT`s with a `Content-Length` header.
- Connectors: TLS verification is now enabled by default, controlled by the new `TLSSettings` class, the `APP_CONNECTORS_TLS_VERIFY` / `APP_CONNECTORS_TLS_CA_FILE` settings, and per-request overrides (`setTLSVerification()`, `setTLSCAFile()`).
- Connectors: TLS fallbacks are now supplied by an injectable `TLSDefaultsInterface` (default `AppConfigTLSDefaults`), and `BaseRequest::createTLSSettings()` is the overridable factory.
- Connectors: `TLSSettings` now reports the origin of each value separately via `getVerifySource()` and `getCAFileSource()`.
- Connectors: Problem details (RFC 9457) are now accessible via `getProblemDetail()` / `hasProblemDetail()` on `ConnectorResponse` and `ConnectorException`.
- Connectors: `ConnectorException::getProblemDetail()` now resolves once and caches the result, like `ConnectorResponse`.
- Connectors: `ProblemDetail` now accepts response bodies prefixed with a UTF-8 BOM.
- Connectors: New app setting `connectors_tls_verification_disabled`, a one-way runtime kill switch that disables TLS verification for requests without an override (see the Connectors README).
- Connectors: The request cache key now also covers the configured body and the effective expected response codes.
- Connectors: Request serialization now keeps the configured body, expected response codes, and - for method requests - the API method name and `methodVar`.

### Breaking Changes

Connectors now verify TLS certificates and host names by default. Requests to servers with
self-signed, internal-CA or otherwise invalid certificates now fail where they previously
succeeded. Remedies: disable verification per environment with `setConnectorsTLSVerify(false)`
(app setting `APP_CONNECTORS_TLS_VERIFY`), per request with `setTLSVerification(false)`, or, immediately
and without a deployment, with the runtime app setting `connectors_tls_verification_disabled`.
The preferred fix is to provide the CA bundle via `setConnectorsTLSCAFile()` or
`setTLSCAFile()`; a configured CA file that is missing fails with code `339010`.

The protected `BaseRequest::requireResponse()` (legacy `Connectors_Request::requireResponse()`) was removed as dead code. Use `requireSendAttempted()` instead.

The legacy `Connectors_*` classes were renamed and moved into the `Connectors` namespace, with no
compatibility aliases. Consuming code must switch to the new names; `Connectors\Connectors` keeps its
short name. The `Connectors_Connector_{ID}` lookup used for short connector IDs is unchanged. A Rector
config applies the whole map in one run:

```
vendor/bin/rector process <paths> --config vendor/mistralys/application_framework/tools/rector/connectors-v7.9-rename.php
```

| Legacy class | New class |
|---|---|
| `Connectors` | `Connectors\Connectors` |
| `Connectors_Request` | `Connectors\Request\BaseRequest` |
| `Connectors_Request_Method` | `Connectors\Request\MethodRequest` |
| `Connectors_Request_URL` | `Connectors\Request\URLRequest` |
| `Connectors_Request_Cache` | `Connectors\Request\RequestCache` |
| `Connectors_Response` | `Connectors\Response\ConnectorResponse` |
| `Connectors_ResponseCode` | `Connectors\Response\ResponseCode` |
| `Connectors_Connector_Method_Get` | `Connectors\Connector\Method\BaseGetMethod` |
| `Connectors_Connector_Method_Post` | `Connectors\Connector\Method\BasePostMethod` |
| `Connectors_Connector_Method_Put` | `Connectors\Connector\Method\BasePutMethod` |
| `Connectors_Connector_Method_Delete` | `Connectors\Connector\Method\BaseDeleteMethod` |

The request cache hash now also covers the effective TLS settings (verification and CA file),
so cache entries keyed by the previous hash miss once.

The request cache hash (`BaseRequest::getCacheHash()`) now also covers the configured body
and the effective expected response codes, in addition to the data it already covered. Any cache
entry keyed by the old hash is treated as a cache miss once, since its cached entry no longer
matches the new key.

The `composer analyze-save` script has been removed; use `composer analyze-baseline` instead to
generate the PHPStan baseline file.

A cached method request (`MethodRequest`) serialized with an older version of this
framework has its real API method name restored as the raw HTTP method name instead - a
pre-existing bug. Such a cache entry is now discarded on restore (returning `null`) rather than
restored with the wrong method name, so it is re-fetched once instead of silently calling the
wrong endpoint.

A configured `DELETE` request body is now sent. Previously, `BaseRequest` only forwarded a
body and POST data for `PUT` and `POST`; any body configured on a `DELETE` request was silently
dropped. A connector relying on that behavior to configure, but not actually send, a `DELETE` body
will now send it.

`BaseGetMethod::getValidResponseCodes()` is removed. It was untyped, unused by
any part of the framework, and superseded by the new `getExpectedResponseCodes()` hook on
`BaseConnectorMethod`.

The `AppSettingDef` properties (`$name`, `$type`, `$description`) are now private, and the new
`$warnWhenEnabled` is private from the start. Code reading them directly must use `getName()`,
`getType()`, `getDescription()` and `isWarnWhenEnabled()`.

A transport-level failure while sending a request (`HTTP_Request2_ConnectionException` or
`HTTP_Request2_MessageException`) is now wrapped and re-thrown as `ConnectorException` with code
`339009`, instead of propagating as the raw PEAR exception. Code that specifically caught either
PEAR exception type around `BaseRequest::getData()` must now catch `ConnectorException`
and check `getCode() === BaseRequest::ERROR_TRANSPORT_FAILURE` instead.

`BaseRequest::ADAPTER_CLASSES[BaseRequest::ADAPTER_CURL]` now resolves to the
framework's own `Connectors\Request\Adapter\CurlAdapter`, instead of the stock PEAR
`HTTP_Request2_Adapter_Curl`. Code relying on the stock class specifically (e.g. via
`instanceof HTTP_Request2_Adapter_Curl` checks) should account for the subclass; `CurlAdapter`
remains a drop-in `HTTP_Request2_Adapter_Curl` for every other purpose.

## v7.9.1 - Security Advisory Fix & Repository Sync (Breaking-XS)

**v7.9.0 could not be installed because of open security advisories; this release fixes that.**
The mail, HTTP, Markdown and YAML libraries are upgraded. Consuming applications must now define
the clipboard.js package themselves; the new Composer repository sync makes that migration easy.

- Dependencies: Upgraded PHPMailer, resolving its security advisories; no code changes needed.
- Dependencies: Upgraded Guzzle and CommonMark, resolving their security advisories.
- Dependencies: Upgraded Symfony YAML and the security advisories package.
- Dependencies: Removed abandoned Composer installer packages; clipboard.js is now defined inline.
- Composer: Added the repository sync, which reports and fixes repository drift in consumers.
- Composer: `build-docs` no longer rewrites generated docs for timestamp-only changes.
- Skills: Improved the `release-check` skill.

### Breaking Changes

Composer does not read repositories from dependencies, so consuming applications must define
`zenorocha/clipboardjs` as an inline package in their own `composer.json`, like the framework does.
A VCS-only definition still pulls in the removed extender and its installer plugin. Copy the
definition from the framework's `composer.json`, or use the new repository sync (see the Composer
module README) to do it, then run `composer update`.

## v7.9.0 - System Mail Overhaul (Breaking-S)

**System mails now actually deliver their subject and body, as HTML with a plain-text alternative.**
Send failures are reported with a dedicated error and written to the log. Mails can be limited to
one recipient or sent as plain text only, and a new developer screen lets you test them.

- SystemMails: Fixed subject and body never reaching the sent mail.
- SystemMails: Mails now carry an HTML body and a plain-text alternative.
- SystemMails: Send failures throw a dedicated exception (159601 to 159608) and are logged.
- SystemMails: Added an opt-in plain-text-only mode for callers without an HTML layer.
- SystemMails: Added restricting a mail to one configured recipient.
- SystemMails: Sending goes through a replaceable transport.
- SystemMails: Subject and preheader are plain text, collapsed to one line and escaped.
- SystemMails: Preformatted content, button labels and button URLs are escaped.
- SystemMails: Button URLs must be https, http or mailto, otherwise error 159608 is thrown.
- SystemMails: Plain-text paragraphs keep their line breaks.
- SystemMails: Error messages are locale-independent English.
- SystemMails: Added a text escaping helper; removed an unused accessor.
- Deployment: The error mail is built even if the failure happened before the driver was available.
- Deployment: Mail failures are also written to the PHP error log.
- ErrorLog: Fixed error logging failing on traces with invalid UTF-8 call arguments.
- Config: Added a system email recipients setting, returning an empty list when undefined.
- Developer tools: Added the System mail test screen.
- Mail: Removed the unused legacy mailer class.
- Docs: Added the System Mails module documentation.

### Breaking Changes

System mails must now be created through the system mailer, and sending throws an exception on
failure instead of returning silently. Creating the underlying mailer also throws when there are no
recipients. Custom mail content blocks must implement the new plain-text rendering method. Button
labels are now plain text, and button URLs other than https, http and mailto are rejected. The
unused legacy mailer class is removed.

## v7.8.1 - CAS Fixed Service URL

**CAS logins now send one fixed service URL, the application root, so only that URL needs registering.**
Users still return to the page they originally requested, and background requests no longer
overwrite that stored return page. Login errors are also logged with their message.

- CAS: The service URL sent to the CAS server is now fixed to the application root; register it.
- Session: Background requests no longer overwrite the stored return page.
- CAS: Users are still returned to the page they originally requested.
- CAS: Errors during login are now logged with their message.
- Session: Added an overridable check for authentication callback requests.
- Session: Control characters are stripped from the return URI in log output.
- Docs: Added a Session & Authentication document to the project manifest.

## v7.8.0 - Conditional API Parameter Rule

- API: Added a rule rejecting a parameter unless another has an allowed value (error 183602).

## v7.7.0 - Regenerated Cache Artefacts & Example Pagination (Breaking-XS)

**Generated cache artefacts — the API method index, admin screen sitemap, and offline-events index —
are now regenerated in place instead of being deleted on cache clear.** Changelog entries are now
attributed to the transaction's actual owner rather than the session user, and a namespace mismatch
on the API cache location has been corrected. Paginated API methods can also register an example-mode
page size, so their example responses stay internally consistent with the list they queried.

- Cache: Generated artefacts registered as cache locations are regenerated in place, never deleted.
- Cache: Admin screen sitemap and offline-events indexes also regenerate in place.
- Cache: The admin cache screen follows the same rule.
- Cache: Regeneration failures are reported after all locations are processed; Composer warns instead of failing.
- Changelog: Committed entries are now attributed to the transaction's actual owner instead of the session user.
- AdminScreenIndex: Fixed indexing leaving the active locale switched afterwards.
- API: The method index survives `composer clear-caches` and `dump-autoload`.
- API: Paginated methods can register an example page size; examples report the page they queried.
- API: Corrected the method index cache location's namespace to match its actual location.
- Docs: The media module's relations to the API, API parameters and DBHelper modules are now declared in both directions, so module builds no longer report asymmetric relations.

### Breaking Changes

`PaginatedAPIInterface::registerPaginationParams()` gained an optional third parameter. This only
matters for implementers that do not use `PaginatedAPITrait`, which already accounts for it.

The API method index cache location's namespace moved from `Application\AppFactory` to
`Application\API\Collection`. Anyone referencing `Application\AppFactory\APICacheLocation` directly
must update to `Application\API\Collection\APICacheLocation`.

## v7.6.0 - Media Document APIs & Removed-Parameter Declaration (Breaking-XS)

**Media documents can now be added, fetched, listed, updated and deleted through the API.**
File content travels as base64 inside a JSON request body, with the upload validated before anything
is stored. Served media files are now hardened against inline-script attacks, and oversized API
requests are rejected cleanly with HTTP 413. API methods can also declare a request parameter as
removed, and callers still sending it get a clear error naming its replacement.

- Media: Added API methods to add, get, list, update and delete media documents.
- Media: Uploads are validated by document type, and failures leave files and records consistent.
- Media: Updates require an actual change and reject a file replacement that changes the extension.
- Media: Dry runs never write or delete anything; delete returns the document's pre-deletion state.
- Media: Served files now send hardening headers, and SVGs are sandboxed against inline scripts.
- Media: Fixed the thumbnail maximum size default; document types must now declare it.
- API: Methods can declare removed parameters; sending one is rejected with a dedicated error code.
- API: Removed parameters are also detected inside JSON request bodies.
- API: Registered parameters of JSON-body methods now resolve from the body, then the query string.
- API: Added a base64 file parameter with a configurable size limit (default 10 MiB).
- API: Oversized requests answer with HTTP 413, respect the server upload limit and are logged.
- API: Added pagination (limit, offset, total count) for list methods.
- API: Unknown record IDs now answer with HTTP 404.
- API: Error responses now expose the HTTP status code they were sent with.
- API: Development-mode error responses truncate long values from the echoed request body.
- API: Callback validation of parameters now passes extra arguments to the callback.
- Docs: Documented removed-parameter declaration and the rule to declare, not hand-write, guards.

### Breaking Changes

The thumbnail maximum size method on media documents no longer has a default implementation, because
the old default returned wrong values. Custom media document classes that use the shared document
trait must now implement it. Built-in document types are unaffected.

## v7.5.3 - Revisionable Settings Form Fixes (Breaking-XS)

**Settings forms for revisionable records now show the record's actual values when editing, and can be saved.**
Fields such as the label and custom values like an alias are now pre-filled. Saving these forms previously 
failed outright. Settings can now declare how their value is applied on save.

- Revisionable: Edit forms now pre-fill the record's label and custom values.
- Formable: Fixed saving settings forms for revisionable records failing.
- Formable: Added apply callbacks, letting a setting control how its value is saved.

### Breaking Changes

Form values for revisionable records now include the label and custom values in addition to the
revision data. On a name collision the label wins over custom values, which win over revision data.
If your code expects only revision data, account for the extra entries. Settings managers for
revisionable records must now register an apply callback for each saved setting, otherwise saving still fails.

## v7.5.2 - API Error Handling & Key Usage Fix

**Fixed a bug causing every key-authenticated API call to fail when usage tracking ran outside a transaction.**
Unexpected failures inside API methods now return a stable JSON error instead of leaking the
framework's HTML error page, and error responses no longer expose raw request data outside
development environments. Exception details also now include the underlying MySQL error code.

- API: Fixed key-authenticated API calls failing when usage tracking ran outside a transaction.
- API: Unexpected method failures now return a stable JSON error instead of an HTML page.
- API: Error responses no longer expose raw request data outside development environments.
- DBHelper: Exception details now include the MySQL error code alongside the SQL error message.
- Docs: Documented the new API error-handling and error-response redaction behavior.

## v7.5.1 - API Key Method Grant Management (Breaking-S)

**Invalid API keys now return a distinct unauthorized error instead of a generic bad-request error.**
Validation errors are now structured for easier programmatic handling. Administrators can
manage per-method API key grants and review right-to-method mappings from two new screens.

- API: Invalid API keys now return HTTP 401 instead of a generic error.
- API: Added a structured `validationErrors` array to error responses for programmatic access.
- API: Added a Methods Selection screen for managing API key method grants.
- API: Added a Rights Overview screen showing which methods each right grants access to.
- API: Added a permission guard preventing unauthorized users from saving method grants.
- API: Method index cache is now versioned and validates declared rights at build time.
- Docs: Documented the new HTTP 401 response and validation error format in the API docs.
- Tests: Documented that rights-gated API methods aren't supported by the success-assertion helper.

### Breaking Changes

Classes implementing `APIKeyMethodInterface` via `APIKeyMethodTrait` must now explicitly
implement `getRequiredRight()` — the trait no longer provides a default `null` implementation.
Return a right name to require authorization, or `null` to opt out. The method index JSON
schema is now versioned (v2); stale index files are rebuilt automatically on first access.

## v7.5.0 - API Method Authorization Enforcement (Breaking-XS)

**API keys are now authorized per-method and per-right, returning HTTP 403 when denied.**
Methods can require a specific right via `getRequiredRight()`, documented in the API README.

- API: Enforced method-level grant checks for API keys, returning 403 when unauthorized.
- API: Added optional per-method required-right check before execution.
- API: Documented the new `ERROR_METHOD_NOT_GRANTED` and `ERROR_INSUFFICIENT_RIGHTS` error codes.
- Docs: Documented the HTTP 403 authorization responses in the API READMEs.

### Breaking Changes

`APIKeyMethodInterface` gained a new `getRequiredRight()` method. Classes using the
`APIKeyMethodTrait` are unaffected, since it provides a default `null` implementation.
Direct interface implementers must add this method.

## v7.4.0 - BigSelection Multi-Select

**The BigSelection widget now supports multi-select mode with checkable items.**

- BigSelection: Added multi-selection capability with checkable items.
- Docs: Added three appinterface examples for checkable, mixed, and preselected states.

---

Older versions are archived in [docs/changelog-history](docs/changelog-history).
Most recent archive: [v7.3](docs/changelog-history/v7/changelog-v7.3.md).
