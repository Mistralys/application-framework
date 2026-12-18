# Application Framework Changelog

## v7.11.0 - **WIP; UNRELEASED** - API Search Bricks (Breaking-XS)

**API list methods can now share one documented, length-limited `search` parameter.**
Two bricks cover the framework's two search implementations: the criteria search and the quick lookup.
Each documents exactly the syntax that runs. Media search gets a length limit, which can reject
search texts that were accepted before.

- API: Added the criteria search brick (`SearchAPIInterface`/`SearchAPITrait`).
- API: Added the lookup search brick (`LookupSearchAPIInterface`/`LookupSearchAPITrait`) with the shared `SearchParamSupport`.
- API: Added `getSearchSyntaxDescription()` to the filter criteria and lookup item base classes.
- Filter Criteria: Fixed the phrase handling in the search text.
- Filter Criteria: A quoted phrase followed or preceded by text (`"aa bb"xx`) no longer leaks a placeholder into the search terms.
- Filter Criteria: `setSearch('')` now clears an existing search (behaviour change); previously an empty text was ignored.
- Filter Criteria: `setLimit()` now stores the page size in `$limit` and the start in `$offset` (internals fix, the generated `LIMIT` clause is unchanged). Subclasses reading these properties must swap them.
- Filter Criteria: The search text now matches `%` and `\` literally, as it already did for `_`.
- API: Added `applyCountedPagination()` to the pagination brick: count, response keys and limit in one order-safe step.
- API: Added the sort brick (`SortableAPIInterface`/`SortableAPITrait`) with the `sortBy` and `sortDir` parameters.
- Filter Criteria: Added `setOrderTieBreaker()` for a deterministic order when paging non-unique sort keys.
- API: A malformed `setDescription()` format string now throws an `APIParameterException` (`ERROR_INVALID_DESCRIPTION_FORMAT`) naming the parameter, instead of a bare `ValueError`. Output of valid descriptions is unchanged.
- API: Added `appendDescription()` to the API parameters: appends literal text, without `sprintf()` formatting.
- API: The sort brick now rejects non-string option names with the sort configuration exception.
- Media: The media search now rejects search texts longer than 500 characters.
- Error Details: Added `ExceptionRenderer::describeChain()`, a compact plain-text exception chain formatter; `clear-caches` uses it so a chained `init()` failure is no longer hidden.

### Breaking Changes

The media search API rejects a search text over 500 characters with a parameter validation error
instead of running it.

## v7.10.0 - Connector TLS Verification & Namespace Move (Breaking-L)

**Connectors now verify TLS certificates by default, so requests to servers with invalid certificates fail.**
The legacy connector classes moved into a namespace, and a Rector config migrates consuming code.
Connectors also gained PATCH and HEAD support, per-request expected response codes, and transport
failures that surface as exceptions. App settings changes are now validated and logged.

- Connectors: TLS verification is now on by default, with global and per-request overrides.
- Connectors: Added a runtime setting that disables TLS verification without a deployment.
- Connectors: Moved the legacy `Connectors_*` classes into a namespace, with a Rector migration config.
- Connectors: Added PATCH and HEAD request support.
- Connectors: Request bodies are now sent for PATCH, DELETE and custom methods; PUT is no longer chunked.
- Connectors: Transport failures now surface as `ConnectorException`, with the elapsed time available.
- Connectors: Expected response codes can now be overridden per request and per method class.
- Connectors: Problem details (RFC 9457) are available on responses and exceptions, BOM-prefixed bodies included.
- Connectors: `ConnectorException::getDeveloperInfo()` redacts credential header values (`REDACTED_HEADERS`) and HTML-escapes all values outside the CLI.
- Connectors: Live requests in simulation can now be forced per request.
- Connectors: Request cache keys and serialization now cover body, expected codes and TLS settings.
- Connectors: Form data is now sent as the body of PUT, PATCH and DELETE requests; combining it with an explicit body throws.
- Connectors: Cache keys separate simulated from live requests; cached payloads keep binary bodies and HEAD response headers.
- Connectors: Bodyless HEAD and 204 responses succeed for method requests; any transport-level failure is wrapped in `ConnectorException`.
- Connectors: Cache keys include `useAuth()` credentials; a failed cache write no longer fails the request.
- Connectors: Form data with a non-URL-encoded content type is rejected for PUT, PATCH and DELETE.
- Connectors: A broken CA file path no longer blocks disabled TLS verification.
- Connectors: 205 and 304 responses succeed without a body for method requests; plain-JSON problem details are only detected on error statuses.
- App settings: The value `0` is stored and read correctly, and audit log messages are HTML-escaped.
- Connectors: Connector instances are now shared across short IDs, class names and spelling variants.
- Connectors: TLS defaults are now injectable and report the origin of each value.
- Connectors: The request cache key now covers all request properties (`#[ExcludeFromCacheHash]` opts out); proxy, timeout and adapter are now part of the key, so entries miss once. The property list is generated into each request class by `composer build` (`generate-request-cache-keys`), with no runtime reflection; a class without a generated list throws `339014` when hashed.
- App settings: Changes in the devel-mode screen are now validated against the setting type and logged.
- App settings: Settings can now warn when enabled; used by the TLS kill switch.
- App settings: Out-of-range integers are rejected, and unchanged re-saves are logged as such.
- App settings: Deleting a missing setting is harmless, and a bulk delete is now available.
- App settings: `AppSettingRecord::getRole()` now returns the stored role; `COL_ROLE` pointed at a nonexistent column.
- DBHelper: Added an opt-in primary key tie-breaker for sorting; the message log order is now stable.
- Tooling: PHPStan analysis now uses a native baseline file.
- Connectors: 303 redirects of POST requests are followed with GET; PUT keeps native cURL mode and fails as a transport error on a redirect.
- Connectors: Cache keys separate query and form data; cached responses are validated against the requesting instance's response codes.
- Connectors: The TLS kill switch reads the setting once per request.
- Connectors: Problem documents with numeric member names are recognized.

### Breaking Changes

Connectors now verify TLS certificates by default, and the legacy `Connectors_*` classes moved into
the `Connectors` namespace without aliases. A Rector config migrates consuming code. See the
[upgrade guide](docs/upgrade-guides/upgrade-v7.10.0.md) for remedies, the class map and other
changes to adapt to.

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
