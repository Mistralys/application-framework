# Connectors - Overview
_SOURCE: Connectors Overview_
# Connectors Overview
```
// Structure of documents
└── src/
    └── classes/
        └── Connectors/
            └── README.md

```
###  Path: `/src/classes/Connectors/README.md`

```md
# Module: Connectors - Connect to External APIs over HTTP

## Purpose

The Connectors module contains classes that can be used to access
external systems over HTTP. They support the typical HTTP methods
GET, HEAD, POST, PUT, PATCH and DELETE.

## Working Principle

The system is designed as a scaffold to create a connector class
for each external system to connect to. For example, if the 
application has a `Countries` service and a `Products` service
that it connects to, each of these gets its own connector class.

## Class Naming Convention

The connector implementations can be stored within the application 
in the corresponding module folders. The convention is to call
this folder `Connectors`. 

The connector class should use namespaces and be called 
`{SERVICE}Connector`, so for example, `ProductsConnector`.

**Legacy short IDs:** `Connectors::createConnector()` and
`Connectors::connectorExists()` also accept a short connector ID, which
is resolved to a class named `Connectors_Connector_{ID}`. This lookup
prefix is kept on purpose, to serve consumer classes that the framework
does not own; it is the only place where the underscore naming survives.

### Extending the Connector class

All connectors must extend the abstract base connector class:

```php
use Connectors\Connector\BaseConnector;

class MyConnector extends BaseConnector
{
    public const string SERVICE_URL = 'https://mistralys.eu/example-service';

    protected function init() 
    {
    }

    protected function checkRequirements() : void
    {
        
    }

    public function getURL() : string
    {
        return self::SERVICE_URL; 
    }
}
```

### Manual Requests

Within a connector class, JSON endpoints can be called manually by
configuring a request instance.

**When to use:** Ideal for very simple requests, but the method-based
requests should be preferred because they encapsulate each method's logic.

```php
use Connectors\Connector\BaseConnector;
use Connectors\Connector\ConnectorException;

class MyConnector extends BaseConnector
{
    public const string SERVICE_URL = 'https://mistralys.eu/example-service';
    public const int ERROR_FAILED_TO_LOAD_DATA = 42;

    public function getData() : array 
    {
        $data = $this->fetchResponse($this->createURLRequest(self::SERVICE_URL));
        if(is_array($data)) {
            return $data;
        }
        
        throw new ConnectorException(
            $this,
            'Failed to load data.',
            'Developer information',
            self::ERROR_FAILED_TO_LOAD_DATA
        );
    }
}
```

### Method-Based Requests

Each service endpoint gets its own connector method class, encapsulating
the logic, which has multiple advantages, including a more readable file
structure, better code maintenance and more. This is the standard way
of setting up connectors.

There are abstract base classes or each HTTP method:

- [DELETE](/src/classes/Connectors/Connector/Method/BaseDeleteMethod.php) (`Connectors\Connector\Method\BaseDeleteMethod`)
- [GET](/src/classes/Connectors/Connector/Method/BaseGetMethod.php) (`Connectors\Connector\Method\BaseGetMethod`)
- [HEAD](/src/classes/Connectors/Connector/Method/BaseHeadMethod.php) (`Connectors\Connector\Method\BaseHeadMethod`)
- [POST](/src/classes/Connectors/Connector/Method/BasePostMethod.php) (`Connectors\Connector\Method\BasePostMethod`)
- [PUT](/src/classes/Connectors/Connector/Method/BasePutMethod.php) (`Connectors\Connector\Method\BasePutMethod`)
- [PATCH](/src/classes/Connectors/Connector/Method/BasePatchMethod.php) (`Connectors\Connector\Method\BasePatchMethod`)

```php
use Connectors\Connector\Method\BaseGetMethod;
use Connectors\Response\ConnectorResponse;

class GetProductsMethod extends BaseGetMethod
{
    public const string REQUEST_METHOD_NAME = 'GetProducts';

    public function getID(): string
    {
        return self::REQUEST_METHOD_NAME;
    }

    public function fetchProducts() : ConnectorResponse
    {
        return $this->createMethodRequest('products/get-all')->getData();
    }
}
```


## Request Bodies

`POST`, `PUT`, `PATCH` and `DELETE` requests may carry a request
body; `GET` requests never do. Whether a method allows a body is
defined centrally in `Connectors\Request\HTTPMethod::allowsBody()`,
and `Connectors\Request\BaseRequest::createRequest()` consults it when building
the outgoing `HTTP_Request2` instance.

To send a JSON body, use `setBodyJSON()`, which also sets the
`Content-Type` header to `application/json`:

```php
$request
    ->makePATCH()
    ->setBodyJSON(array('name' => 'New name'));
```

Form data on `PUT`, `PATCH` and `DELETE` requests is sent URL-encoded
(`application/x-www-form-urlencoded`). Combining form data with any other
content type (e.g. after `makeMultipart()`) throws a `ConnectorException` with
`BaseRequest::ERROR_FORM_DATA_CONTENT_TYPE_MISMATCH` (`339012`); use `setBody()`
to send other encodings.

For a vendor-specific media type, call `setContentType()` after
`setBodyJSON()` or `setBody()` to override the header:

```php
$request
    ->makePATCH()
    ->setBodyJSON($data)
    ->setContentType('application/vnd.acme.v2+json');
```

## Expected Response Codes

Each HTTP method has a default list of response codes considered
successful, defined centrally in `Connectors\Request\HTTPMethod::getDefaultSuccessCodes()`.
A response carrying any other code is turned into a `ConnectorException`
(`Connectors\Request\BaseRequest::ERROR_REQUEST_FAILED`), with the HTTP response
attached via `ConnectorException::getResponse()`.

There are four levels of precedence, from the most specific to the
most general:

1. A per-request override set with `setExpectedResponseCodes()`.
2. A method-class override, set via the `getExpectedResponseCodes()`
   hook in `BaseConnectorMethod` and applied automatically to the
   request returned by `createRequest()`/`createMethodRequest()`.
3. A request-class override, set in the `$codesByMethod` property
   (see `Connectors\Request\BaseRequest::getCodesByMethod()`).
4. The registry's own defaults.

```php
// Per-request override: replaces every other level for this request only.
$request->setExpectedResponseCodes(201);

// A later call always wins over a method class's hook.
$request->setExpectedResponseCodes(201, 202);

// Reverts to whatever the method class / registry would otherwise provide -
// never back to a value set by the method class's getExpectedResponseCodes() hook.
$request->resetExpectedResponseCodes();

// Retrieves the effective list, after all precedence levels are resolved.
$request->getExpectedResponseCodes();
```

A method class opts into its own expected codes by overriding the
protected hook:

```php
use Connectors\Connector\Method\BasePostMethod;

class CreateProductMethod extends BasePostMethod
{
    protected function getExpectedResponseCodes() : array
    {
        return array(201);
    }
}
```

`setExpectedResponseCodes()` requires at least one code: spreading an
empty array into it raises an `ArgumentCountError` rather than silently
leaving the looser defaults in place.

For method requests, an empty body is accepted without the JSON envelope
check on `HEAD` requests and on the content-free statuses 204, 205 and 304
(`ConnectorResponse::CONTENT_FREE_STATUSES`).

The effective expected response codes are part of the data used to
compute a request's cache hash (`Connectors\Request\BaseRequest::getCacheHash()`),
so changing them for an otherwise identical request is treated as a
different request for caching purposes. Query data and form data are
hashed as separate entries, so a form field cannot mask a query parameter
of the same name. Credentials set with `useAuth()` are part of the hash as well.

A failed cache write (e.g. a response that cannot be JSON-encoded because of
non-UTF-8 header values, or an unwritable folder) is logged and treated as a
cache miss; it never fails the request itself. Cache files live in the
application's temp folder (`storage/temp`) and hold the serialized request
(form data, headers, body), so requests carrying secrets should not enable
caching unless `storage/` is not web-served.

A cache hit is restored against the requesting instance
(`ConnectorResponse::unserialize($serialized, $request)`): `getRequest()`
returns that instance, its current status policy (including a subclass's
`$codesByMethod`) decides validity, and the stored `request` payload is ignored.
Without the request argument, the request is rebuilt from the payload.

## Simulation Mode

When a connector is in simulation mode (`BaseConnector::setSimulation()`),
`Connectors\Request\BaseRequest::getData()` does not reach the network by default: it
returns a simulated response instead, built from the first code in
`getExpectedResponseCodes()` (see `Connectors\Request\BaseRequest::simulateResponse()`).
A connector method can still send a live request while simulating by
checking `isLiveRequestsEnabled()` itself and skipping the call entirely -
this is a method-level decision, since the same connector's read methods
and write methods often need different behavior while simulating.

A single request can be forced to go out live, regardless of the
connector's simulation state, with `setLiveInSimulation()`. This selects
live over simulated only: if caching is enabled on the request, a valid
cache entry stored by an identical live request is still returned. A write
that must always reach the remote API must not enable caching.

```php
$request = $this->createMethodRequest('products/create', $data);
$request->setLiveInSimulation();

$response = $request->getData();
```

`Connectors\Request\BaseRequest::isLiveRequest()` reports the effective state: `true`
either because `setLiveInSimulation()` was used, or because the connector
itself already has live requests enabled (outside simulation, or via the
`live-requests=yes` request parameter while simulating).

## Transport Failures

A failure in the HTTP transport layer itself - an unreachable host, a
connection timeout, or a malformed response - is converted into a
`ConnectorException` with the code `Connectors\Request\BaseRequest::ERROR_TRANSPORT_FAILURE`.
The original PEAR exception (`HTTP_Request2_ConnectionException` or
`HTTP_Request2_MessageException`) is available as `getPrevious()`, and the
request that failed is attached via `getRequest()`:

```php
use Connectors\Request\BaseRequest;

try {
    $response = $request->getData();
} catch (ConnectorException $e) {
    if ($e->getCode() === BaseRequest::ERROR_TRANSPORT_FAILURE) {
        // The request never reached, or never got a usable response from, the remote API.
    }
}
```

The time spent before the failure is still available afterwards via
`getTimeTaken()`, and is also part of the exception's developer info.
Accessors that need an actual response (such as the response itself)
still throw `ERROR_NO_REQUEST_SENT_YET` after a transport failure.

Only the two transport-level exceptions above are wrapped. A
`HTTP_Request2_LogicException` or `HTTP_Request2_NotImplementedException`
indicates a misuse of the `HTTP_Request2` API rather than a connector
failure, and propagates unchanged - as does any other throwable.

## HTTP Adapters

Requests are sent via one of two `HTTP_Request2` transport adapters,
selected with `useCURL()` (the default) or `useSockets()`:

```php
$request->useCURL();
$request->useSockets();
```

curl is the default, via the framework's own `Connectors\Request\Adapter\CurlAdapter`
- not the stock PEAR `HTTP_Request2_Adapter_Curl` - which fixes two transport
defects present in the upstream adapter that affect every body-carrying
method besides `POST`: a `PATCH` (or `DELETE`, or any other custom-verb)
request with a body would otherwise hang and eventually time out, and a
`PUT` request with a body would otherwise send both `Transfer-Encoding: chunked`
and a `Content-Length` header, which is invalid per RFC 9112 §6.3. See
`CurlAdapter`'s class docblock for the full root-cause analysis. The
socket adapter (`HTTP_Request2_Adapter_Socket`) was never affected by
either defect, and remains available as an alternative transport.

**Redirects:** PUT and POST use native cURL modes, so libcurl's own redirect
handling applies: a 303 switches POST to GET. A PUT with a body cannot follow a
redirect with the curl adapter, because libcurl cannot rewind the upload body;
it fails as a transport error (`ERROR_TRANSPORT_FAILURE`). Custom verbs (PATCH,
DELETE, ...) keep their verb on a redirect, exactly like the stock adapter.

### Keeping the curl workaround effective

`CurlAdapter` depends on three upstream members of `pear/http_request2`: the
protected `createCurlHandle()` hook of `HTTP_Request2_Adapter_Curl`, and the
protected `contentLength` and `request` properties. The Composer constraint
(`^v2.5.1`) lets a routine `composer update` bring in a newer release, which
can go two ways:

- **Upstream fixes the defects with the same cURL options:** the override
  re-sets identical values and stays harmless.
- **Upstream switches custom-method bodies to `CURLOPT_POSTFIELDS`:** the
  forced upload mode (`CURLOPT_UPLOAD`) then conflicts with it. Only the
  live request matrix detects this.

Protection is two-fold. `CurlAdapterUpstreamContractTest` (default suite, no
network) fails if a renamed or removed upstream member would silently disable
the override. The process rule: run `composer test-group -- live-http` after
every `pear/http_request2` update, before committing the lock file.

Retirement criterion: `CurlAdapter` can be retired once
`RequestMethodsLiveHTTPTest` passes with the stock adapter, by temporarily
pointing `ADAPTER_CLASSES[ADAPTER_CURL]` at `HTTP_Request2_Adapter_Curl`.

## Writes With a Vendor Media Type

Combining a `BasePatchMethod` subclass with a JSON body, a vendor-specific
media type, and a narrowed set of expected response codes covers a typical
write endpoint:

```php
use Connectors\Connector\Method\BasePatchMethod;
use Connectors\Response\ConnectorResponse;

class UpdateProductMethod extends BasePatchMethod
{
    public const string REQUEST_METHOD_NAME = 'UpdateProduct';

    public function getID(): string
    {
        return self::REQUEST_METHOD_NAME;
    }

    protected function getExpectedResponseCodes() : array
    {
        return array(200);
    }

    public function updateProduct(string $id, array $data) : ConnectorResponse
    {
        $request = $this->createRequest('products/' . $id);

        $request
            ->setBodyJSON($data)
            ->setContentType('application/vnd.acme.v2+json');

        return $this->executeRequest($request);
    }
}
```

## Connector Factory

The `Connectors\Connectors` class acts as a factory for connector classes.

```php
use Connectors\Connectors;

$connector = Connectors::createConnector(MyConnector::class);

// Constructor arguments are passed variadically, after the class name
$connectorWithArgs = Connectors::createConnector(MyConnector::class, 'argument1', 42);
```

Short connector IDs (e.g. `Connectors::createConnector('Foo')`) resolve through
the `Connectors_Connector_` class name prefix, for both `createConnector()` and
`connectorExists()`. The instance cache is keyed on the resolved class, so a short
ID and the full class name (with the same constructor arguments) share one cached
instance. Spelling variants of a class name (letter case, leading backslash) share
it too.

### Checking if a connector exists

```php
use Connectors\Connectors;

Connectors::connectorExists()
```

## Problem Details (RFC 9457)

`Connectors\Response\ProblemDetail` is an immutable value object for
[RFC 9457](https://www.rfc-editor.org/rfc/rfc9457) problem documents.

**Detection rules:** a response with the media type `application/problem+json`
accepts any JSON object. For other media types (e.g. plain `application/json`,
as sent by CoMa and Pigeon), the JSON object must have a non-empty string
`type` or `title` member, and the status must be an error status (400 and
above). Anything else is not a problem and yields `null`.
Bodies prefixed with a UTF-8 BOM are accepted.

`ConnectorException::getProblemDetail()` caches its result like the response
does; attaching a response with `setResponse()` or `setConnectorResponse()`
resets the cache.

**Escaping:** `getUserMessage()` returns untrusted remote text. Escape it on
render (e.g. into HTML).

**Access:**

```php
// From a response, when handling the status yourself
$problem = $response->getProblemDetail(); // ?ProblemDetail, parsed once and cached
$response->hasProblemDetail();

// From the exception thrown by getData() on an unexpected status (code 339002)
try {
    $request->getData();
} catch (ConnectorException $e) {
    if ($e->hasProblemDetail() && $e->getProblemDetail()->hasProblemType('unknown-template')) {
        echo $e->getProblemDetail()->getUserMessage();
    }
}
```

The exception resolves the problem from its attached raw response first, then
from its attached `ConnectorResponse`. `hasProblemType($slug)` matches the full
type or the part after the last `:` or `/`; `getUserMessage()` combines title
and detail.

## Developer Info: Redaction and Escaping

`ConnectorException::getDeveloperInfo()` describes the failed request and
response: URL, status, headers, bodies and form variables.

**Redaction:** the values of the headers listed in
`ConnectorException::REDACTED_HEADERS` (`authorization`, `proxy-authorization`,
`cookie`, `set-cookie`, `x-api-key`) are replaced with `[redacted]`, for request
and response headers alike. Names are matched case-insensitively. The header
name stays visible; all other headers keep their values. A consumer with an
additional credential header must extend this list in the constant.

**Escaping:** outside the CLI the result is HTML (lines joined with `<br>`), and
every interpolated value (URL, status message, header names and values, bodies,
form keys and values) is escaped with `htmlspecialchars()`. In the CLI the
output is plain text and unescaped.

**Limitations:**

- Only header values are redacted. Secrets inside bodies, form (POST)
  variables or URL query strings are shown as-is.
- The free-text developer info inherited from the parent exception is
  appended to the HTML variant without escaping; do not put untrusted
  text into it.

## TLS Verification

Requests verify the server's TLS certificate and host name by default
(Breaking change since v7.10.0; previously verification was always off).
The policy is handled by `Connectors\Request\TLSSettings`, which falls back
to a `TLSDefaultsInterface` for every value without a per-request override.
The production implementation is `AppConfigTLSDefaults` (reads the app
settings below). The interface reports an origin for each value separately.

**App settings** (in `config-local.php` or via the config class):

```php
$config->setConnectorsTLSVerify(false);              // Disable verification globally
$config->setConnectorsTLSCAFile('/path/to/ca.pem');  // Custom CA bundle
```

**Per-request override**, in either direction:

```php
$request->setTLSVerification(false); // Overrides the app setting
$request->resetTLSVerification();    // Back to the app setting
$request->setTLSCAFile('/path/to/ca.pem');
$request->resetTLSCAFile();
```

One flag controls both peer and host verification. A configured CA file that
does not exist or is not readable fails building the request with a
`ConnectorException` with code `339010`
(`BaseRequest::ERROR_TLS_CA_FILE_NOT_FOUND`). The effective policy is part of
the request cache hash and is serialized as per-request overrides only.

**Wiring point:** `BaseRequest::createTLSSettings()` is the single place where
the production TLS wiring is decided, and the seam for subclasses and tests.
Overrides should wrap or call the parent implementation.

**Sources:** `getVerifySource()` and `getCAFileSource()` on `TLSSettings` report
whether each effective value comes from the request override or from the
defaults; both appear in the request log line ("TLS verification: ...").

**Trust boundary:** serialized requests carry the per-request TLS overrides
(`verify`, `caFile`). Only restore serialized requests from a trusted store,
since a tampered payload could disable verification or point to another CA file.

`TLSSettings::fromArray()` deliberately does not validate or sign these values on
restore. The premise is that **restored requests are never re-sent**: the only
unserialize path is `RequestCache::fetchResponse()`, which reads the cached response
and never executes the restored request. A bound read (the cache's normal path) does
not even use the stored request: it binds the response to the live request. The
supporting facts:

- Serialized requests exist as cache files only, written by the application into
  its own storage.
- Tampering requires write access to that storage, a far worse compromise than
  a TLS downgrade.
- A missing CA file still fails with error code `339010`, but only when
  verification is enabled: with verification disabled the CA file is neither
  checked nor applied.

Any change that re-sends a restored request must revisit this decision first.

Preferred fix for servers with a private CA: configure the CA file rather than
disabling verification.

### Emergency kill switch

The app setting `connectors_tls_verification_disabled` (boolean) turns TLS
verification off for Connectors requests at runtime, without a deployment.
It exists for applications whose configuration lives in code, where the boot
setting cannot be changed without a redeploy.

- **Where to toggle:** the application's `AppSettingsDevelMode` admin screen.
- **When it takes effect:** for every request object created after the change.
  The setting is read once per request object (lazily, on first use) and
  memoized, so one request never sees two different answers.
- **One-way:** it can only disable verification. Off, unset or deleted, the
  boot setting (`APP_CONNECTORS_TLS_VERIFY`) decides; it never enables
  verification where the boot setting disables it.
- **Audit trail:** every change made through `AppSettingsDevelMode` is recorded
  in the message log (category "Application settings") with the user and, for
  boolean, integer and float settings, the old and new value. Enabling the
  switch is logged as a warning, because its definition is registered with
  `warnWhenEnabled`. Non-boolean values are rejected: only `true` or `false`
  is accepted. Re-saving an unchanged value is logged as such ("rewritten, value
  unchanged"), and deleting a setting that does not exist logs nothing.
- **Broken CA path:** because the CA file is ignored while verification is
  disabled, the kill switch also recovers from a missing or unreadable CA file.
- **Precedence:** request override > kill switch > boot setting.
- **Visibility:** the request log names `runtime kill switch` as the source of
  the verification flag, and the usual per-request "verification is DISABLED"
  warning is logged. The source is only reported as the kill switch when it is
  what disables verification (the boot setting was enabled).
- **Fail-secure:** if the settings store cannot be read, the switch counts as
  off, the failure is logged as an error and the request proceeds.
- **Wiring:** `BaseRequest::createTLSSettings()` wraps `AppConfigTLSDefaults`
  in `KillSwitchTLSDefaults`. Subclasses overriding `createTLSSettings()` must
  wrap or call the parent, otherwise the switch does not apply to them.
- **Switch it off again** once the cause (certificate, CA bundle) is fixed.
- **Not reached:** clients that bypass `BaseRequest`, such as the DeepL SDK in
  `DeeplHelper`, and consumer code that builds `HTTP_Request2` directly.

### Certificate trust in managed environments

**Default: the machine's trust store.** Without a CA file, verification uses
the trust store that PHP and libcurl use on the machine (the system or libcurl
CA bundle, as set by `curl.cainfo` / `openssl.cafile`). In OPS-run clusters,
that store is maintained on the machines themselves, so certificate trust is an
infrastructure concern and normally needs no application configuration.

**Firewall allow-listing is not certificate trust.** Network allow-listing
decides whether a connection may be opened at all. It says nothing about
whether the server certificate is trusted. A host that is reachable can still
fail verification.

**Proxies.** HTTPS requests are tunnelled through an HTTP proxy, so the
certificate verified is the one of the end server, not the proxy's. A
TLS-inspecting proxy (one that re-signs traffic) presents its own certificate;
its CA must be installed in the machines' trust store, otherwise verification
fails.

**CA file: only where the issuing CA is missing.** Use
`APP_CONNECTORS_TLS_CA_FILE` (or `setTLSCAFile()` for a single request) only
for environments whose trust store lacks the issuing CA. A CA file *replaces*
the trust store for that request; it does not add to it, so it must contain
every CA the target server's chain needs.

To find out which locations PHP uses for the trust store:

```bash
php -r 'var_dump(openssl_get_cert_locations());'
```

**Declined: certificate management in the application UI.** A UI-managed CA
store would need database storage, writing the bundle to a file, merging it
with the system bundle, an edit right of its own, and expiry checks. That is
considerable upkeep for a gap that belongs to the infrastructure, and no known
environment has it. Environments with special needs can supply their own
policy through `TLSDefaultsInterface` (see `createTLSSettings()` above).

## Request Cache Identity

`BaseRequest::getCacheHash()` identifies a request for the response cache.
Which properties take part is extracted at build time: every concrete request
class carries the generated constants `CACHE_HASH_OWNER` and
`CACHE_HASH_PROPERTIES` between the `/* START CACHE HASH PROPERTIES */` and
`/* END CACHE HASH PROPERTIES */` markers, written by `composer build`
(`composer generate-request-cache-keys` runs just this step). Nothing is
reflected at runtime and nothing has to be registered by hand:

- **Included by default:** every non-static property declared anywhere in
  the request's class chain, including private properties of parent classes.
  A forgotten property in a subclass causes a cache miss, never a wrong hit.
- **Build step:** after adding, removing or excluding a property in a request class,
  run `composer build`. The generator inserts the marker block into a new class
  itself; commit the result. Only the block between the markers is rewritten.
  Abstract classes get no block. A drift test guards the framework's own classes.
  Applications generate their own classes by calling
  `Application\Composer\ComposerScripts::doGenerateRequestCacheKeys()` from their
  build script with their class folders, and should add the same drift test.
- **Fails hard when missing:** hashing a class without a block of its own (not built yet,
  or an anonymous class) throws `Connectors\ConnectorsException` with code `339014`
  (`RequestCacheIdentity::ERROR_CACHE_KEYS_MISSING`), instead of silently reusing the
  list of its parent class. Anonymous requests only fail if their cache is enabled.
- **Opt-out:** mark a property with `#[ExcludeFromCacheHash]` for runtime state
  (timers, responses, caches) or for objects that cannot be hashed. A property
  redeclared in a subclass stays excluded if any declaration carries the attribute.
  Trait-contributed and static properties are always skipped.
- **Values:** scalars, null and arrays are used as they are. Enums contribute their
  class and case. Objects implementing `CacheHashSourceInterface` contribute the
  data they return (`TLSSettings` returns the effective policy, including the app
  setting and kill switch state).
- **Unhashable objects:** any other object, also inside an array, makes the hash
  computation throw `Connectors\ConnectorsException` with code `339013`
  (`RequestCacheIdentity::ERROR_UNHASHABLE_PROPERTY`). Either mark the property
  with `#[ExcludeFromCacheHash]` or implement `CacheHashSourceInterface`.
- **Derived facts:** whether the request is live, the connector class, the effective
  expected response codes and the result of the optional `_getHashData()` hook are
  appended to the property data.

## Configuring a Proxy Server

All requests can optionally use a proxy server, which can be 
configured using a dedicated proxy configuration class.

```php
$proxy = new \Connectors\ProxyConfiguration(
    'host',
    8000,
    'username',
    'secret'
);
```

## Media Types

`\Connectors\MediaType::essence()` reduces a `Content-Type` header value
to its essence: lowercase, trimmed `type/subtype` without parameters. It
returns an empty string for empty input. The request and problem detail
classes use it, so they agree on how media types are compared.

```php
\Connectors\MediaType::essence('Application/JSON; charset=UTF-8'); // 'application/json'
```

## Migrating from legacy class names

Since v7.10.0, all former `Connectors_*` classes live in the `Connectors`
namespace. A Rector config and class map to migrate consuming projects
are shipped in [`tools/rector/`](/tools/rector/README.md).

```