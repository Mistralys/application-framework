# Connectors - Request & Response Architecture
_SOURCE: HTTP request, response, and header class signatures_
# HTTP request, response, and header class signatures
```
// Structure of documents
└── src/
    └── classes/
        └── Connectors/
            └── Headers/
                ├── HTTPHeader.php
                ├── HTTPHeadersBasket.php
            └── Request/
                ├── Adapter/
                │   ├── CurlAdapter.php
                ├── AppConfigTLSDefaults.php
                ├── Attributes/
                │   ├── ExcludeFromCacheHash.php
                ├── BaseRequest.php
                ├── CacheHashSourceInterface.php
                ├── HTTPMethod.php
                ├── KillSwitchTLSDefaults.php
                ├── MethodRequest.php
                ├── RequestCache.php
                ├── RequestCacheIdentity.php
                ├── RequestSerializer.php
                ├── TLSDefaultsInterface.php
                ├── TLSSettings.php
                ├── URLRequest.php
            └── Response/
                └── ConnectorResponse.php
                └── ProblemDetail.php
                └── ResponseCode.php
                └── ResponseEndpointError.php
                └── ResponseError.php
                └── ResponseSerializer.php

```
###  Path: `/src/classes/Connectors/Headers/HTTPHeader.php`

```php
namespace Connectors\Headers;

use AppUtils\Interfaces\StringPrimaryRecordInterface as StringPrimaryRecordInterface;

/**
 * Holds information about a single HTTP header.
 *
 * @package Connectors
 * @subpackage Headers
 */
class HTTPHeader implements StringPrimaryRecordInterface
{
	public function getID(): string
	{
		/* ... */
	}


	public function getName(): string
	{
		/* ... */
	}


	public function getValue(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Headers/HTTPHeadersBasket.php`

```php
namespace Connectors\Headers;

use AppUtils\Baskets\GenericStringPrimaryBasket as GenericStringPrimaryBasket;

/**
 * Utility class used to store HTTPHeader objects for use
 * in connector requests.
 *
 * @package Connectors
 * @subpackage Headers
 *
 * @method HTTPHeader[] getAll()
 * @method HTTPHeader getByID(string $id)
 */
class HTTPHeadersBasket extends GenericStringPrimaryBasket
{
	public function addHeader(string $name, string $value): void
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Request/Adapter/CurlAdapter.php`

```php
namespace Connectors\Request\Adapter;

use HTTP_Request2 as HTTP_Request2;
use HTTP_Request2_Adapter_Curl as HTTP_Request2_Adapter_Curl;

/**
 * Framework subclass of PEAR's stock cURL adapter, fixing two
 * transport defects present in `HTTP_Request2_Adapter_Curl`
 * v2.8.0 (the latest release at the time of writing) that affect
 * every body-carrying method other than `POST`:
 *
 * 1. A `PATCH` (or `DELETE`, or any other custom-verb) request
 *    with a body hangs: the base adapter announces a `Content-Length`
 *    header via {@see \HTTP_Request2_Adapter::calculateRequestLength()},
 *    but never arms cURL's upload machinery (`CURLOPT_UPLOAD`) for
 *    any method besides `POST` and `PUT`, so the body is never
 *    actually sent. The remote server waits for bytes that never
 *    arrive and the client eventually times out with an
 *    `HTTP_Request2_MessageException`.
 * 2. A `PUT` request with a body sends both `Transfer-Encoding: chunked`
 *    and a `Content-Length` header, which is invalid per RFC 9112
 *    §6.3: `CURLOPT_UPLOAD` is set for `PUT`, but `CURLOPT_INFILESIZE`
 *    is never set, so cURL falls back to chunked transfer encoding
 *    while the base adapter's own `Content-Length` header is still
 *    present on the wire.
 *
 * The fix for defect 1 arms cURL's generic "upload" mode
 * (`CURLOPT_UPLOAD`) with the correct verb and a known body length,
 * for every custom verb. The fix for defect 2 only adds the missing
 * `CURLOPT_INFILESIZE` to the base adapter's native `PUT` upload mode.
 * `GET`, `HEAD` and `POST` in every form (with or without a body) are
 * left to the base adapter: it sends `POST` via `CURLOPT_POSTFIELDS`,
 * which announces its own content length, including `0`.
 *
 * Redirects: `PUT` and `POST` keep cURL's native modes, so libcurl's
 * own redirect handling applies. A 303 switches `POST` to `GET`. A `PUT`
 * with a body cannot follow a redirect at all: libcurl has no way to
 * rewind the upload body and fails with "necessary data rewind was not
 * possible", surfacing as a transport failure (verified by
 * `RequestMethodsLiveHTTPTest::test_redirect303SwitchesToGet()`).
 * Custom verbs are sent with `CURLOPT_CUSTOMREQUEST` and keep their
 * verb on any redirect, exactly like the stock adapter. Adding redirect
 * behaviour beyond the stock adapter is deliberately out of scope, so the
 * retirement criterion below stays reachable.
 *
 * Upstream hooks depended on: the protected `createCurlHandle()` method
 * of `HTTP_Request2_Adapter_Curl` and the protected `contentLength` and
 * `request` properties. The default-suite guard test
 * `CurlAdapterUpstreamContractTest` fails if any of them disappears.
 *
 * Rule: run `composer test-group -- live-http` after every
 * `pear/http_request2` update, before committing the lock file.
 *
 * Retirement criterion: this adapter can be removed once
 * `RequestMethodsLiveHTTPTest` passes with the stock adapter, by
 * temporarily pointing `ADAPTER_CLASSES[ADAPTER_CURL]` at it. See the
 * "Keeping the curl workaround effective" paragraph in the Connectors README.
 *
 * @package Connectors
 * @subpackage Request
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class CurlAdapter extends HTTP_Request2_Adapter_Curl
{
}


```
###  Path: `/src/classes/Connectors/Request/AppConfigTLSDefaults.php`

```php
namespace Connectors\Request;

use Application\ConfigSettings\AppConfig as AppConfig;

/**
 * Production TLS defaults, read from the application configuration
 * ({@see AppConfig::isConnectorsTLSVerifyEnabled()} and
 * {@see AppConfig::getConnectorsTLSCAFile()}).
 *
 * @package Connectors
 * @subpackage Request
 */
final class AppConfigTLSDefaults implements TLSDefaultsInterface
{
	public function isVerifyEnabled(): bool
	{
		/* ... */
	}


	public function getCAFile(): string
	{
		/* ... */
	}


	public function getVerifySource(): string
	{
		/* ... */
	}


	public function getCAFileSource(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Request/Attributes/ExcludeFromCacheHash.php`

```php
namespace Connectors\Request\Attributes;

use Attribute as Attribute;

/**
 * Marks a request property as not being part of the request's cache
 * identity. All other non-static properties of a request, across its
 * whole class chain, are included in the cache hash by default.
 *
 * Use it for runtime state that does not describe the request (timers,
 * responses, caches), and for object-typed properties that cannot be
 * hashed. For the latter, implementing {@see \Connectors\Request\CacheHashSourceInterface}
 * on the object is the alternative.
 *
 * @package Connectors
 * @subpackage Request
 * @see \Connectors\Request\RequestCacheIdentity
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class ExcludeFromCacheHash
{
}


```
###  Path: `/src/classes/Connectors/Request/BaseRequest.php`

```php
namespace Connectors\Request;

use AppUtils\ArrayDataCollection as ArrayDataCollection;
use AppUtils\ConvertHelper as ConvertHelper;
use AppUtils\ConvertHelper\JSONConverter as JSONConverter;
use AppUtils\ConvertHelper\JSONConverter\JSONConverterException as JSONConverterException;
use AppUtils\FileHelper_Exception as FileHelper_Exception;
use Application\Application as Application;
use Application\Exception\UnexpectedInstanceException as UnexpectedInstanceException;
use Application_Exception as Application_Exception;
use Application_Interfaces_Loggable as Application_Interfaces_Loggable;
use Application_Traits_Loggable as Application_Traits_Loggable;
use Connectors\Connector\ConnectorException as ConnectorException;
use Connectors\Connector\ConnectorInterface as ConnectorInterface;
use Connectors\ConnectorsException as ConnectorsException;
use Connectors\MediaType as MediaType;
use Connectors\Request\Adapter\CurlAdapter as CurlAdapter;
use Connectors\Request\Attributes\ExcludeFromCacheHash as ExcludeFromCacheHash;
use Connectors\Response\ConnectorResponse as ConnectorResponse;
use HTTP_Request2 as HTTP_Request2;
use HTTP_Request2_Adapter_Socket as HTTP_Request2_Adapter_Socket;
use HTTP_Request2_ConnectionException as HTTP_Request2_ConnectionException;
use HTTP_Request2_Exception as HTTP_Request2_Exception;
use HTTP_Request2_LogicException as HTTP_Request2_LogicException;
use HTTP_Request2_MessageException as HTTP_Request2_MessageException;
use HTTP_Request2_NotImplementedException as HTTP_Request2_NotImplementedException;
use HTTP_Request2_Response as HTTP_Request2_Response;

/**
 * Handles all information for a request to send to a
 * remote API service.
 *
 * @package Connectors
 * @subpackage Request
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseRequest implements Application_Interfaces_Loggable
{
	use Application_Traits_Loggable;

	public const ERROR_INVALID_AUTH_SCHEME = 339001;
	public const ERROR_REQUEST_FAILED = 339002;
	public const ERROR_NO_REQUEST_SENT_YET = 339005;
	public const ERROR_INVALID_DATA_VALUE = 339006;
	public const ERROR_INVALID_METHOD = 339008;
	public const ERROR_TRANSPORT_FAILURE = 339009;
	public const ERROR_TLS_CA_FILE_NOT_FOUND = 339010;
	public const ERROR_POST_DATA_AND_BODY_CONFLICT = 339011;
	public const ERROR_FORM_DATA_CONTENT_TYPE_MISMATCH = 339012;
	public const AUTH_SCHEME_BASIC = 'Basic';
	public const AUTH_SCHEME_DIGEST = 'Digest';
	public const ADAPTER_CURL = 'curl';
	public const ADAPTER_SOCKETS = 'socket';

	/** @var array<string,string> */
	public const ADAPTER_CLASSES = array(
	        self::ADAPTER_CURL => CurlAdapter::class,
	        self::ADAPTER_SOCKETS => HTTP_Request2_Adapter_Socket::class
	    );

	/**
	 * @return string
	 *
	 * @throws ConnectorException
	 * @throws JSONConverterException
	 */
	public function serialize(): string
	{
		/* ... */
	}


	/**
	 * Restores a request instance from a serialized package
	 * created with {@see BaseRequest::serialize()}.
	 *
	 * LIMITATIONS: Proxy and authentication data are not
	 * persisted, so if used, the request object will not be
	 * directly usable.
	 *
	 * @param string $json
	 * @return BaseRequest|NULL Can be null if the data is invalid, or obsolete.
	 *
	 * @throws Application_Exception
	 * @throws ConnectorException
	 * @throws JSONConverterException
	 * @throws UnexpectedInstanceException
	 */
	public static function unserialize(string $json): ?BaseRequest
	{
		/* ... */
	}


	/**
	 * Unique request ID.
	 *
	 * @return string
	 */
	public function getID(): string
	{
		/* ... */
	}


	/**
	 * Tells the request to use authentication in the requested URL.
	 *
	 * @param string $user
	 * @param string $password
	 * @return $this
	 */
	public function useAuth(string $user, string $password): self
	{
		/* ... */
	}


	/**
	 * Tells the request to use a proxy server.
	 *
	 * @param string $host
	 * @param string $port
	 * @param string $user
	 * @param string $password
	 * @param string $authScheme
	 * @return $this
	 * @throws ConnectorException
	 */
	public function useProxy(
		string $host,
		string $port,
		string $user,
		string $password,
		string $authScheme = HTTP_Request2::AUTH_DIGEST,
	): self
	{
		/* ... */
	}


	/**
	 * The base URL as specified as target URL for the request. Can contain
	 * parameters if they were included.
	 *
	 * @return string
	 */
	public function getBaseURL(): string
	{
		/* ... */
	}


	/**
	 * Retrieves the full request URL including all GET request parameters.
	 *
	 * @return string
	 * @throws ConnectorException
	 */
	public function getRequestURL(): string
	{
		/* ... */
	}


	/**
	 * Gets the request instance (available after sending a request).
	 * @return HTTP_Request2|NULL
	 */
	public function getRequest(): ?HTTP_Request2
	{
		/* ... */
	}


	/**
	 * Time taken by the request in seconds. Also available after a
	 * transport failure.
	 *
	 * @return float
	 * @throws ConnectorException If no send has been attempted yet.
	 */
	public function getTimeTaken(): float
	{
		/* ... */
	}


	/**
	 * Sets the method to use to send the request.
	 *
	 * @param string $method One of the methods in {@see HTTPMethod::getAll()}.
	 * @return $this
	 * @throws ConnectorException
	 *
	 * @see HTTPMethod
	 */
	public function setHTTPMethod(string $method): self
	{
		/* ... */
	}


	/**
	 * @return $this
	 * @throws Application_Exception
	 */
	public function makeGET(): self
	{
		/* ... */
	}


	/**
	 * @return $this
	 * @throws ConnectorException
	 */
	public function makeHEAD(): self
	{
		/* ... */
	}


	/**
	 * @return $this
	 * @throws ConnectorException
	 */
	public function makePOST(): self
	{
		/* ... */
	}


	/**
	 * @return $this
	 * @throws ConnectorException
	 */
	public function makePUT(): self
	{
		/* ... */
	}


	/**
	 * @return $this
	 * @throws ConnectorException
	 */
	public function makePATCH(): self
	{
		/* ... */
	}


	/**
	 * @return $this
	 * @throws ConnectorException
	 */
	public function makeDELETE(): self
	{
		/* ... */
	}


	public function isPOST(): bool
	{
		/* ... */
	}


	public function isPUT(): bool
	{
		/* ... */
	}


	public function isGET(): bool
	{
		/* ... */
	}


	public function isHEAD(): bool
	{
		/* ... */
	}


	public function isPATCH(): bool
	{
		/* ... */
	}


	public function isDELETE(): bool
	{
		/* ... */
	}


	public function isHTTPMethod(string $method): bool
	{
		/* ... */
	}


	public function getPayload(): array
	{
		/* ... */
	}


	public function getHTTPMethod(): string
	{
		/* ... */
	}


	/**
	 * Sets the timeout for the request in seconds.
	 * Set to 0 for no limit.
	 *
	 * @param int $seconds
	 * @return $this
	 */
	public function setTimeout(int $seconds): self
	{
		/* ... */
	}


	/**
	 * Sets the body of the request to send.
	 *
	 * @param string $content
	 * @return $this
	 */
	public function setBody(string $content): self
	{
		/* ... */
	}


	/**
	 * Sets the body of the request from a JSON string or a data array.
	 * Automatically sets the matching content type.
	 *
	 * @param string|array<string|int,mixed>|ArrayDataCollection $json
	 * @return $this
	 */
	public function setBodyJSON(string|array|ArrayDataCollection $json): self
	{
		/* ... */
	}


	/**
	 * @param string $mime
	 * @return $this
	 */
	public function setContentType(string $mime): self
	{
		/* ... */
	}


	/**
	 * Sets the `Authorization` request header.
	 *
	 * @param string $scheme The auth scheme to use, e.g. {@see self::AUTH_SCHEME_BASIC} or {@see self::AUTH_SCHEME_DIGEST}.
	 * @param string $value The value matching the selected auth scheme.
	 * @return $this
	 */
	public function setAuthorization(string $scheme, string $value): self
	{
		/* ... */
	}


	/**
	 * Gives the request the <code>multipart/form-data</code>
	 * content type for file uploads.
	 *
	 * @return $this
	 */
	public function makeMultipart(): self
	{
		/* ... */
	}


	/**
	 * @return array<string,string>
	 */
	public function getHeaders(): array
	{
		/* ... */
	}


	/**
	 * Retrieves the string that is used to separate mime boundaries.
	 *
	 * @return string
	 */
	public function getBoundary(): string
	{
		/* ... */
	}


	/**
	 * Sets an HTTP header to send with the request. Overwrites
	 * existing headers.
	 *
	 * @param string $name
	 * @param string $value
	 * @return $this
	 */
	public function setHeader(string $name, string $value): self
	{
		/* ... */
	}


	public function getCache(): RequestCache
	{
		/* ... */
	}


	/**
	 * Marks this request to be sent live even if the connector is
	 * in simulation mode and live requests are not otherwise enabled
	 * via the `live-requests` request parameter (see
	 * {@see \Connectors\Connector\ConnectorInterface::isLiveRequestsEnabled()}).
	 *
	 * Use this to send a single write request live as part of an
	 * otherwise simulated workflow. It selects live over simulated
	 * only: when caching is enabled on the request, a valid cache entry
	 * stored by an identical live request is still returned instead of
	 * sending. A write that must always reach the remote API must
	 * therefore not enable caching.
	 *
	 * @param bool $enabled
	 * @return $this
	 */
	public function setLiveInSimulation(bool $enabled = true): self
	{
		/* ... */
	}


	/**
	 * Whether this request must be sent live, either because
	 * {@see self::setLiveInSimulation()} was used, or because the
	 * connector itself has live requests enabled. Note that an enabled
	 * cache can still answer a live request from an entry stored by an
	 * identical live request, see {@see self::setLiveInSimulation()}.
	 *
	 * @return bool
	 */
	public function isLiveRequest(): bool
	{
		/* ... */
	}


	/**
	 * Requests data from a SPIN API method.
	 *
	 * @return ConnectorResponse
	 *
	 * @throws ConnectorException
	 * @throws HTTP_Request2_LogicException
	 * @throws HTTP_Request2_NotImplementedException
	 * @throws FileHelper_Exception
	 */
	public function getData(): ConnectorResponse
	{
		/* ... */
	}


	/**
	 * @return $this
	 */
	public function useCURL(): self
	{
		/* ... */
	}


	/**
	 * @return $this
	 */
	public function useSockets(): self
	{
		/* ... */
	}


	/**
	 * @param string $adapter
	 * @return $this
	 */
	public function setAdapter(string $adapter): self
	{
		/* ... */
	}


	/**
	 * Overrides the application's TLS verification setting for this
	 * request, in either direction. Controls peer and host verification.
	 *
	 * @param bool $enabled
	 * @return $this
	 */
	public function setTLSVerification(bool $enabled): self
	{
		/* ... */
	}


	/**
	 * Clears the override set via {@see self::setTLSVerification()},
	 * restoring the application setting.
	 *
	 * @return $this
	 */
	public function resetTLSVerification(): self
	{
		/* ... */
	}


	/**
	 * Overrides the application's CA file for this request. The file
	 * is validated when the request is built; a missing or unreadable
	 * file fails with {@see self::ERROR_TLS_CA_FILE_NOT_FOUND}.
	 *
	 * @param string $path
	 * @return $this
	 */
	public function setTLSCAFile(string $path): self
	{
		/* ... */
	}


	/**
	 * Clears the override set via {@see self::setTLSCAFile()}.
	 *
	 * @return $this
	 */
	public function resetTLSCAFile(): self
	{
		/* ... */
	}


	public function getTLSSettings(): TLSSettings
	{
		/* ... */
	}


	/**
	 * Overrides the expected response codes for this request only,
	 * replacing whatever the method class's {@see self::$codesByMethod}
	 * or {@see HTTPMethod::getDefaultSuccessCodes()} would otherwise
	 * provide.
	 *
	 * At least one code must be given: spreading an empty array into
	 * this method raises an {@see ArgumentCountError} rather than
	 * silently doing nothing, since an accidental no-op here would
	 * leave the looser defaults in place, which is the very outcome
	 * this method exists to prevent.
	 *
	 * Use {@see self::resetExpectedResponseCodes()} to go back to
	 * the defaults.
	 *
	 * @param int $code
	 * @param int ...$moreCodes
	 * @return $this
	 */
	public function setExpectedResponseCodes(int $code, int ...$moreCodes): self
	{
		/* ... */
	}


	/**
	 * Clears a per-request override set with {@see self::setExpectedResponseCodes()},
	 * falling back to the method class's {@see self::$codesByMethod} override or the
	 * registry's defaults, whichever applies.
	 *
	 * @return $this
	 */
	public function resetExpectedResponseCodes(): self
	{
		/* ... */
	}


	/**
	 * Retrieves the effective list of HTTP response codes considered
	 * successful for this request. Precedence, from highest to lowest:
	 *
	 * 1. A per-request override set via {@see self::setExpectedResponseCodes()}.
	 * 2. A method-class override set in {@see self::$codesByMethod}.
	 * 3. The registry's own defaults, {@see HTTPMethod::getDefaultSuccessCodes()}.
	 *
	 * @return int[]
	 */
	public function getExpectedResponseCodes(): array
	{
		/* ... */
	}


	/**
	 * Retrieves the per-request override set via {@see self::setExpectedResponseCodes()},
	 * if any. Unlike {@see self::getExpectedResponseCodes()}, which always returns an
	 * effective list by falling back to the method class or registry defaults, this
	 * returns `null` when no explicit override is active on this request - which is
	 * what {@see \Connectors\Request\RequestSerializer} needs to persist and restore
	 * only the explicit override, rather than baking the resolved defaults into the
	 * serialized payload.
	 *
	 * @return int[]|NULL
	 */
	public function getExpectedResponseCodesOverride(): ?array
	{
		/* ... */
	}


	/**
	 * Checks whether the specified response code is
	 * valid for the currently configured HTTP request
	 * method.
	 *
	 * @param int $code
	 * @return boolean
	 */
	public function isValidResponseCode(int $code): bool
	{
		/* ... */
	}


	/**
	 * Retrieves the list of HTTP response codes considered successful
	 * for the specified request method. An override set in
	 * {@see self::$codesByMethod} always takes precedence; otherwise
	 * the registry's own defaults are used.
	 *
	 * NOTE: This does not take a per-request override set via
	 * {@see self::setExpectedResponseCodes()} into account - use
	 * {@see self::getExpectedResponseCodes()} for the effective list.
	 *
	 * @param string $method
	 * @return int[]
	 *
	 * @see HTTPMethod::getDefaultSuccessCodes()
	 */
	public function getCodesByMethod(string $method): array
	{
		/* ... */
	}


	public function getConnector(): ConnectorInterface
	{
		/* ... */
	}


	public function getLogIdentifier(): string
	{
		/* ... */
	}


	/**
	 * @param string $name
	 * @param mixed $value
	 * @return $this
	 * @throws ConnectorException
	 */
	public function setPOSTData(string $name, mixed $value): self
	{
		/* ... */
	}


	/**
	 * @param array<int|string,mixed>|ArrayDataCollection $params
	 * @return $this
	 * @throws ConnectorException
	 */
	public function setPOSTParams(array|ArrayDataCollection $params): self
	{
		/* ... */
	}


	/**
	 * @return array<string,string>
	 */
	public function getGetData(): array
	{
		/* ... */
	}


	/**
	 * Retrieves the data to be sent via post, if any.
	 * @return array<string,string>
	 */
	public function getPostData(): array
	{
		/* ... */
	}


	/**
	 * Sets/adds a GET parameter value.
	 *
	 * @param string $name
	 * @param mixed $value
	 * @return $this
	 * @throws ConnectorException
	 */
	public function setGETData(string $name, mixed $value): self
	{
		/* ... */
	}


	public function getBody(): string
	{
		/* ... */
	}


	/**
	 * Retrieves the body configured via {@see self::setBody()} or
	 * {@see self::setBodyJSON()}, regardless of whether the request
	 * has been sent yet. Unlike {@see self::getBody()}, which only
	 * returns the body of the actually sent {@see HTTP_Request2}
	 * instance (empty until the request is sent), this reflects the
	 * request's own configuration at any point.
	 *
	 * @return string
	 */
	public function getConfiguredBody(): string
	{
		/* ... */
	}


	/**
	 * Enables or disabled the caching of the request for
	 * the specified duration. If enabled, the request will
	 * not be sent but the cached data used instead, as long
	 * as its age does not exceed the duration.
	 *
	 * @param bool $enabled
	 * @param int $durationSeconds
	 * @return $this
	 */
	public function setCacheEnabled(bool $enabled = true, int $durationSeconds = 0): self
	{
		/* ... */
	}


	public function getCacheHash(): string
	{
		/* ... */
	}


	/**
	 * @return int Timeout duration in seconds.
	 */
	public function getTimeout(): int
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Request/CacheHashSourceInterface.php`

```php
namespace Connectors\Request;

/**
 * Implemented by objects held in request properties that know which of
 * their data identifies a request: the cache identity uses the returned
 * data instead of rejecting the object as unhashable.
 *
 * @package Connectors
 * @subpackage Request
 * @see RequestCacheIdentity
 */
interface CacheHashSourceInterface
{
	/**
	 * @return array<int|string,mixed> Hashable data: scalars, null and arrays of those.
	 */
	public function getHashData(): array;
}


```
###  Path: `/src/classes/Connectors/Request/HTTPMethod.php`

```php
namespace Connectors\Request;

use Connectors\Response\ResponseCode as ResponseCode;

/**
 * Central registry of the HTTP methods supported by the Connectors
 * module's request classes.
 *
 * This is the single source of truth for which methods are allowed,
 * whether they carry a request body, and which response codes count
 * as a success for each of them. Adding a new method is a single
 * change here, instead of three separate, easy-to-desynchronize
 * lists spread across {@see BaseRequest}.
 *
 * `OPTIONS` is not supported yet, but is an anticipated future
 * addition to this registry.
 *
 * @package Connectors
 * @subpackage Request
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class HTTPMethod
{
	public const GET = 'GET';
	public const HEAD = 'HEAD';
	public const POST = 'POST';
	public const PUT = 'PUT';

	/**
	 * PEAR's `HTTP_Request2` class has no constant for this method,
	 * so it is defined here instead.
	 */
	public const PATCH = 'PATCH';
	public const DELETE = 'DELETE';

	/**
	 * Retrieves the list of all HTTP methods supported by the
	 * Connectors module.
	 *
	 * @return string[]
	 */
	public static function getAll(): array
	{
		/* ... */
	}


	/**
	 * Checks whether the specified HTTP method is supported by
	 * the Connectors module.
	 *
	 * @param string $method
	 * @return bool
	 */
	public static function isSupported(string $method): bool
	{
		/* ... */
	}


	/**
	 * Checks whether the specified HTTP method may carry a
	 * request body.
	 *
	 * @param string $method
	 * @return bool
	 */
	public static function allowsBody(string $method): bool
	{
		/* ... */
	}


	/**
	 * Retrieves the default list of HTTP response codes that are
	 * considered successful for the specified HTTP method.
	 *
	 * @param string $method
	 * @return int[]
	 */
	public static function getDefaultSuccessCodes(string $method): array
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Request/KillSwitchTLSDefaults.php`

```php
namespace Connectors\Request;

use Application\AppFactory as AppFactory;
use Application\Driver\DriverSettings as DriverSettings;
use Application_Driver as Application_Driver;
use Throwable as Throwable;

/**
 * Decorator over another {@see TLSDefaultsInterface} that adds a runtime,
 * one-way emergency kill switch: when the app setting
 * {@see self::APP_SETTING_DISABLE_VERIFICATION} is on, TLS verification
 * is disabled for all requests without a per-request override.
 *
 * The switch can never enable verification: with the setting off or unset,
 * the inner defaults decide. The setting is resolved lazily and memoized
 * per instance, so the settings store is read at most once per instance
 * and all answers of one request object stay consistent.
 *
 * If the settings cannot be loaded or read, the switch counts as off and
 * the failure is logged; no exception is ever thrown from here.
 *
 * @package Connectors
 * @subpackage Request
 */
final class KillSwitchTLSDefaults implements TLSDefaultsInterface
{
	public const APP_SETTING_DISABLE_VERIFICATION = 'connectors_tls_verification_disabled';

	public function getInner(): TLSDefaultsInterface
	{
		/* ... */
	}


	public function isVerifyEnabled(): bool
	{
		/* ... */
	}


	public function getCAFile(): string
	{
		/* ... */
	}


	public function getVerifySource(): string
	{
		/* ... */
	}


	public function getCAFileSource(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Request/MethodRequest.php`

```php
namespace Connectors\Request;

use Application_Exception as Application_Exception;
use Application_Localization as Application_Localization;
use Connectors\Connector\ConnectorException as ConnectorException;
use Connectors\Connector\ConnectorInterface as ConnectorInterface;
use Connectors\Headers\HTTPHeadersBasket as HTTPHeadersBasket;
use Connectors\Response\ConnectorResponse as ConnectorResponse;

/**
 * Method request: handles requests to a specific
 * API endpoint method.
 *
 * @package Connectors
 * @subpackage Request
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class MethodRequest extends BaseRequest
{
	/**
	 * Generated by `composer build` - do not edit. Marks the class that the
	 * property list belongs to, so a subclass without its own list is detected.
	 *
	 * @see \Connectors\Request\RequestCacheIdentity
	 */
	public const CACHE_HASH_OWNER = self::class;

	/**
	 * Generated by `composer build` - do not edit. The properties that make up
	 * the request's cache identity. Exclude a property with `#[ExcludeFromCacheHash]`.
	 *
	 * @var string[]
	 */
	public const CACHE_HASH_PROPERTIES = [
		'Connectors\Request\BaseRequest::HTTPMethod',
		'Connectors\Request\BaseRequest::adapter',
		'Connectors\Request\BaseRequest::auth',
		'Connectors\Request\BaseRequest::body',
		'Connectors\Request\BaseRequest::getData',
		'Connectors\Request\BaseRequest::headers',
		'Connectors\Request\BaseRequest::liveInSimulation',
		'Connectors\Request\BaseRequest::postData',
		'Connectors\Request\BaseRequest::proxyConfig',
		'Connectors\Request\BaseRequest::timeoutSeconds',
		'Connectors\Request\BaseRequest::tlsSettings',
		'Connectors\Request\BaseRequest::url',
		'Connectors\Request\MethodRequest::method',
		'Connectors\Request\MethodRequest::methodVar',
	];

	/**
	 * @return string
	 */
	public function getMethod(): string
	{
		/* ... */
	}


	/**
	 * @param string $varName
	 * @return $this
	 */
	public function setMethodVar(string $varName): self
	{
		/* ... */
	}


	/**
	 * @return string
	 */
	public function getMethodVar(): string
	{
		/* ... */
	}


	public function getData(): ConnectorResponse
	{
		/* ... */
	}


	public function setHeaders(?HTTPHeadersBasket $headers): self
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Request/RequestCache.php`

```php
namespace Connectors\Request;

use AppUtils\ConvertHelper\JSONConverter\JSONConverterException as JSONConverterException;
use AppUtils\FileHelper as FileHelper;
use AppUtils\FileHelper_Exception as FileHelper_Exception;
use Application\Application as Application;
use Application_Interfaces_Loggable as Application_Interfaces_Loggable;
use Application_Traits_Loggable as Application_Traits_Loggable;
use Connectors\Response\ConnectorResponse as ConnectorResponse;

/**
 * Handles caching information for a request.
 *
 * @package Connectors
 * @subpackage Request
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class RequestCache implements Application_Interfaces_Loggable
{
	use Application_Traits_Loggable;

	public function getLogIdentifier(): string
	{
		/* ... */
	}


	public function isEnabled(): bool
	{
		/* ... */
	}


	public function isValid(): bool
	{
		/* ... */
	}


	public function getCacheFile(): string
	{
		/* ... */
	}


	/**
	 * @param bool $enabled
	 * @param int $durationSeconds
	 * @return $this
	 */
	public function setEnabled(bool $enabled, int $durationSeconds = 0): self
	{
		/* ... */
	}


	/**
	 * Stores the response in the cache.
	 *
	 * Uses an atomic write strategy: the serialized data is
	 * first written to a temporary file, then renamed to the
	 * target path. On POSIX systems, {@see rename()} is atomic,
	 * which prevents concurrent readers from seeing partial writes.
	 *
	 * The cache is an optimization: a response that cannot be serialized
	 * (e.g. non-UTF-8 header values) or written is logged and skipped,
	 * which costs a cache miss but never fails the request.
	 *
	 * @param ConnectorResponse $response
	 * @return $this
	 */
	public function storeResponse(ConnectorResponse $response): self
	{
		/* ... */
	}


	public function fetchResponse(): ?ConnectorResponse
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Request/RequestCacheIdentity.php`

```php
namespace Connectors\Request;

use Application\Composer\RequestCacheKeys\RequestCacheKeysGenerator as RequestCacheKeysGenerator;
use Application\Composer\RequestCacheKeys\RequestCachePropertyResolver as RequestCachePropertyResolver;
use Closure as Closure;
use Connectors\ConnectorsException as ConnectorsException;
use Connectors\Request\Attributes\ExcludeFromCacheHash as ExcludeFromCacheHash;
use UnitEnum as UnitEnum;

/**
 * Collects the cache identity of a request.
 *
 * Which properties take part is decided at build time: every concrete
 * request class carries the generated constant {@see self::CONSTANT_PROPERTIES}
 * listing its hashed properties, written by the {@see RequestCacheKeysGenerator}
 * (see the {@see RequestCachePropertyResolver} for the rules). Every property
 * of the class chain is listed unless marked with {@see ExcludeFromCacheHash},
 * so a property that is forgotten in a subclass causes a cache miss instead of
 * a wrong cache hit. No reflection is used at runtime.
 *
 * A class that has no generated constants of its own - it was added or changed
 * without running `composer build` - cannot be hashed and throws
 * {@see self::ERROR_CACHE_KEYS_MISSING}. This includes anonymous classes.
 *
 * Property values can be scalars, null, arrays, enums and objects
 * implementing {@see CacheHashSourceInterface}. Any other object (also
 * inside an array) cannot be hashed reliably and throws
 * {@see self::ERROR_UNHASHABLE_PROPERTY}.
 *
 * @package Connectors
 * @subpackage Request
 */
class RequestCacheIdentity
{
	public const ERROR_UNHASHABLE_PROPERTY = 339013;
	public const ERROR_CACHE_KEYS_MISSING = 339014;

	/**
	 * Name of the generated constant that holds the name of the class
	 * it was generated for. Constants are inherited, so this tells apart
	 * a class's own constants from those of its parent class.
	 */
	public const CONSTANT_OWNER = 'CACHE_HASH_OWNER';

	/**
	 * Name of the generated constant that holds the hashed properties
	 * in the format `Declaring\Class::propertyName`.
	 */
	public const CONSTANT_PROPERTIES = 'CACHE_HASH_PROPERTIES';

	/**
	 * @param object $request
	 * @param array<string,mixed> $derivedFacts Facts derived from request methods that are
	 *        appended to the property data, keyed by name.
	 * @return array<string,mixed>
	 * @throws ConnectorsException {@see self::ERROR_UNHASHABLE_PROPERTY}, {@see self::ERROR_CACHE_KEYS_MISSING}
	 */
	public static function collect(object $request, array $derivedFacts = []): array
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Request/RequestSerializer.php`

```php
namespace Connectors\Request;

use AppUtils\ArrayDataCollection as ArrayDataCollection;
use AppUtils\ConvertHelper\JSONConverter as JSONConverter;
use AppUtils\ConvertHelper\JSONConverter\JSONConverterException as JSONConverterException;
use Application\AppFactory as AppFactory;
use Application\Exception\UnexpectedInstanceException as UnexpectedInstanceException;
use Application_Exception as Application_Exception;
use Connectors\Connector\ConnectorException as ConnectorException;
use Connectors\Connectors as Connectors;
use Mistralys\AppFramework\Helpers\JSONUnserializer as JSONUnserializer;

/**
 * Utility class that handles serializing and unserializing
 * a connector request instance.
 *
 * @package Connectors
 * @subpackage Request
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class RequestSerializer
{
	public const ERROR_UNKNOWN_REQUEST_TYPE = 124101;
	public const KEY_CONNECTOR_ID = 'connectorID';
	public const KEY_URL = 'url';
	public const KEY_ID = 'id';
	public const KEY_POST_DATA = 'postData';
	public const KEY_GET_DATA = 'getData';
	public const KEY_HEADERS = 'headers';
	public const KEY_TIMEOUT = 'timeout';
	public const KEY_HTTP_METHOD = 'HTTPMethod';
	public const REQUEST_TYPE_URL = 'URL';
	public const KEY_REQUEST_TYPE = 'requestType';
	public const REQUEST_TYPE_METHOD = 'Method';
	public const KEY_BODY = 'body';

	/**
	 * Base64-encoded body, as bodies can hold arbitrary bytes that
	 * JSON cannot represent. {@see self::KEY_BODY} is only read for
	 * legacy payloads that stored the body as plain text.
	 */
	public const KEY_BODY_ENCODED = 'bodyEncoded';
	public const KEY_EXPECTED_CODES = 'expectedCodes';
	public const KEY_METHOD_NAME = 'methodName';
	public const KEY_METHOD_VAR = 'methodVar';
	public const KEY_TLS_VERIFY = 'tlsVerify';
	public const KEY_TLS_CA_FILE = 'tlsCAFile';

	/**
	 * @param BaseRequest $request
	 * @return string
	 *
	 * @throws ConnectorException
	 * @throws JSONConverterException
	 */
	public static function serialize(BaseRequest $request): string
	{
		/* ... */
	}


	public static function resolveRequestType(BaseRequest $request): string
	{
		/* ... */
	}


	/**
	 * @param string $json
	 * @return BaseRequest|NULL
	 *
	 * @throws JSONConverterException
	 * @throws UnexpectedInstanceException
	 * @throws Application_Exception
	 * @throws ConnectorException
	 */
	public static function unserialize(string $json): ?BaseRequest
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Request/TLSDefaultsInterface.php`

```php
namespace Connectors\Request;

/**
 * Supplies the fallback TLS policy that a {@see TLSSettings} instance
 * uses for every value that has no per-request override, together with
 * a human-readable origin for each value.
 *
 * The production implementation is {@see AppConfigTLSDefaults}.
 *
 * @package Connectors
 * @subpackage Request
 */
interface TLSDefaultsInterface
{
	/**
	 * Whether TLS verification is enabled by default.
	 * @return bool
	 */
	public function isVerifyEnabled(): bool;


	/**
	 * The default CA file path, or an empty string for none.
	 * @return string
	 */
	public function getCAFile(): string;


	/**
	 * Human-readable origin of the default verification flag.
	 * @return string
	 */
	public function getVerifySource(): string;


	/**
	 * Human-readable origin of the default CA file.
	 * @return string
	 */
	public function getCAFileSource(): string;
}


```
###  Path: `/src/classes/Connectors/Request/TLSSettings.php`

```php
namespace Connectors\Request;

use Connectors\Connector\ConnectorException as ConnectorException;
use Connectors\Connector\ConnectorInterface as ConnectorInterface;
use HTTP_Request2 as HTTP_Request2;

/**
 * Holds the TLS verification policy of a single connector request.
 *
 * Both values are nullable per-request overrides: `null` means
 * "fall back to the defaults", supplied by a {@see TLSDefaultsInterface}
 * (by default {@see AppConfigTLSDefaults}, which reads the application
 * configuration). This class has no driver or database dependency.
 * One flag controls both peer and host verification, since verifying
 * only one of them is an insecure half-measure.
 *
 * @package Connectors
 * @subpackage Request
 */
class TLSSettings implements CacheHashSourceInterface
{
	public const SOURCE_REQUEST = 'request override';
	public const SOURCE_APP = 'app setting';
	public const SOURCE_KILL_SWITCH = 'runtime kill switch';

	/** Log warning written when verification is turned off for a request. */
	public const WARNING_VERIFICATION_DISABLED = 'WARNING: TLS verification is DISABLED for this request. The server certificate is not validated.';
	public const KEY_VERIFY = 'verify';
	public const KEY_CA_FILE = 'caFile';

	public function getDefaults(): TLSDefaultsInterface
	{
		/* ... */
	}


	public function setVerify(?bool $verify): self
	{
		/* ... */
	}


	public function setCAFile(?string $caFile): self
	{
		/* ... */
	}


	/**
	 * The per-request verification override, if any.
	 * @return bool|null
	 */
	public function getVerifyOverride(): ?bool
	{
		/* ... */
	}


	/**
	 * The per-request CA file override, if any.
	 * @return string|null
	 */
	public function getCAFileOverride(): ?string
	{
		/* ... */
	}


	public function isVerificationEnabled(): bool
	{
		/* ... */
	}


	/**
	 * The effective CA file path, or `null` if none is configured.
	 * @return string|null
	 */
	public function getCAFile(): ?string
	{
		/* ... */
	}


	/**
	 * Human-readable origin of the effective verification flag.
	 * @return string
	 */
	public function getVerifySource(): string
	{
		/* ... */
	}


	/**
	 * Human-readable origin of the effective CA file.
	 * @return string
	 */
	public function getCAFileSource(): string
	{
		/* ... */
	}


	/**
	 * Human-readable description of the effective policy, including
	 * the origin of each value. Used for the request log.
	 *
	 * @return string
	 */
	public function describe(): string
	{
		/* ... */
	}


	/**
	 * Applies the effective policy to the request's configuration.
	 *
	 * @param HTTP_Request2 $request
	 * @param ConnectorInterface $connector Used for the exception context.
	 * @return void
	 *
	 * @throws ConnectorException {@see BaseRequest::ERROR_TLS_CA_FILE_NOT_FOUND}
	 *         (only with verification enabled)
	 */
	public function applyTo(HTTP_Request2 $request, ConnectorInterface $connector): void
	{
		/* ... */
	}


	/**
	 * Data relevant for the request cache hash: the effective values,
	 * including the app setting and kill switch state.
	 *
	 * @return array<string,mixed>
	 */
	public function getHashData(): array
	{
		/* ... */
	}


	/**
	 * Only the per-request overrides are serialized, never the
	 * effective values, so app setting changes still apply on restore.
	 *
	 * @return array{verify:bool|null,caFile:string|null}
	 */
	public function toArray(): array
	{
		/* ... */
	}


	/**
	 * @param array<string,mixed> $data
	 * @return TLSSettings
	 */
	public static function fromArray(array $data): TLSSettings
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Request/URLRequest.php`

```php
namespace Connectors\Request;

/**
 * Handles a URL-based API request.
 *
 * @package Connectors
 * @subpackage Request
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class URLRequest extends BaseRequest
{
	/**
	 * Generated by `composer build` - do not edit. Marks the class that the
	 * property list belongs to, so a subclass without its own list is detected.
	 *
	 * @see \Connectors\Request\RequestCacheIdentity
	 */
	public const CACHE_HASH_OWNER = self::class;

	/**
	 * Generated by `composer build` - do not edit. The properties that make up
	 * the request's cache identity. Exclude a property with `#[ExcludeFromCacheHash]`.
	 *
	 * @var string[]
	 */
	public const CACHE_HASH_PROPERTIES = [
		'Connectors\Request\BaseRequest::HTTPMethod',
		'Connectors\Request\BaseRequest::adapter',
		'Connectors\Request\BaseRequest::auth',
		'Connectors\Request\BaseRequest::body',
		'Connectors\Request\BaseRequest::getData',
		'Connectors\Request\BaseRequest::headers',
		'Connectors\Request\BaseRequest::liveInSimulation',
		'Connectors\Request\BaseRequest::postData',
		'Connectors\Request\BaseRequest::proxyConfig',
		'Connectors\Request\BaseRequest::timeoutSeconds',
		'Connectors\Request\BaseRequest::tlsSettings',
		'Connectors\Request\BaseRequest::url',
	];
}


```
###  Path: `/src/classes/Connectors/Response/ConnectorResponse.php`

```php
namespace Connectors\Response;

use AppUtils\ArrayDataCollection as ArrayDataCollection;
use AppUtils\ThrowableInfo as ThrowableInfo;
use Application_Interfaces_Loggable as Application_Interfaces_Loggable;
use Application_Traits_Loggable as Application_Traits_Loggable;
use Connectors\Connector\ConnectorException as ConnectorException;
use Connectors\Connector\ConnectorInterface as ConnectorInterface;
use Connectors\Request\BaseRequest as BaseRequest;
use Connectors\Request\MethodRequest as MethodRequest;
use HTTP_Request2 as HTTP_Request2;
use HTTP_Request2_Response as HTTP_Request2_Response;
use JsonException as JsonException;

/**
 * Information on a single response of a connector request.
 * Allows accessing information on the state of the request,
 * including detailed failure information, if any.
 *
 * @package Connectors
 * @subpackage Response
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class ConnectorResponse implements Application_Interfaces_Loggable
{
	use Application_Traits_Loggable;

	/**
	 * HTTP statuses that never carry content (RFC 9110): a method
	 * request accepts them with an empty body.
	 */
	public const CONTENT_FREE_STATUSES = [204, 205, 304];
	public const ERROR_INVALID_SERIALIZED_DATA = 80001;
	public const ERROR_DATA_SET_IS_MISSING = 80002;
	public const STATE_ERROR = 'error';
	public const STATE_SUCCESS = 'success';
	public const JSON_PLACEHOLDER_START = '{RESPONSE}';
	public const JSON_PLACEHOLDER_END = '{/RESPONSE}';
	public const KEY_STATE = 'state';
	public const KEY_DETAILS = 'details';
	public const KEY_MESSAGE = 'message';
	public const KEY_DATA = 'data';
	public const KEY_CODE = 'code';
	public const KEY_EXCEPTION = 'exception';
	public const RETURNCODE_JSON_NOT_PARSEABLE = 400001;
	public const RETURNCODE_UNEXPECTED_FORMAT = 400002;
	public const RETURNCODE_ERROR_RESPONSE = 400003;
	public const RETURNCODE_WRONG_STATUSCODE = 400004;

	/**
	 * If the endpoint sent exception details in the response payload,
	 * it can be accessed here.
	 *
	 * NOTE: This is available even if the response is considered valid,
	 * and exception details are present.
	 *
	 * @return ThrowableInfo|null
	 * @deprecated Use {@see ConnectorResponse::getError()} and {@see ResponseEndpointError::getEndpointError()} instead.
	 */
	public function getEndpointException(): ?ThrowableInfo
	{
		/* ... */
	}


	public function getResponseState(): string
	{
		/* ... */
	}


	/**
	 * @return ResponseError|null
	 * @deprecated Use {@see ConnectorResponse::getError()} and {@see ResponseEndpointError::getEndpointError()} instead.
	 */
	public function getEndpointError(): ?ResponseError
	{
		/* ... */
	}


	public function getRequest(): BaseRequest
	{
		/* ... */
	}


	public function getStatusCode(): int
	{
		/* ... */
	}


	public function getStatusMessage(): string
	{
		/* ... */
	}


	/**
	 * Retrieves the raw JSON from the remote API request.
	 * @return string
	 */
	public function getRawJSON(): string
	{
		/* ... */
	}


	public function getTimeTaken(): float
	{
		/* ... */
	}


	public function isError(): bool
	{
		/* ... */
	}


	public function isLooseData(): bool
	{
		/* ... */
	}


	public function getHeader(string $name): string
	{
		/* ... */
	}


	/**
	 * There are two types of errors:
	 *
	 * 1. The response does not match the expectations. This can be an
	 *    HTTP response code not in the expected list, or the format
	 *    could not be recognized for example. The error will be an
	 *    instance of {@see ResponseError}.
	 *
	 * 2. The endpoint explicitly returned an error message. The error
	 *    object will be an instance of {@see ResponseEndpointError},
	 *    which offers additional error details as provided by the
	 *    endpoint. This can include exception details.
	 *
	 * @return ResponseError|null
	 */
	public function getError(): ?ResponseError
	{
		/* ... */
	}


	/**
	 * @return string
	 * @deprecated Use getError()->getMessage() instead.
	 */
	public function getErrorMessage(): string
	{
		/* ... */
	}


	/**
	 * @return int
	 * @deprecated Use getError()->getCode() instead.
	 */
	public function getErrorCode(): int
	{
		/* ... */
	}


	/**
	 * @return string
	 * @deprecated Use getError()->getDetails() instead.
	 */
	public function getErrorDetails(): string
	{
		/* ... */
	}


	/**
	 * @return array<int|string,mixed>
	 * @deprecated Use getError()->getCode() instead.
	 */
	public function getErrorData(): array
	{
		/* ... */
	}


	/**
	 * Retrieves the full URL that has been requested. If any parameters
	 * were sent via GET or POST, they are included as well. Recommended
	 * to be used for verification purposes only.
	 *
	 * @return string
	 * @see BaseRequest::getBaseURL()
	 */
	public function getURL(): string
	{
		/* ... */
	}


	public function getResult(): HTTP_Request2_Response
	{
		/* ... */
	}


	/**
	 * The RFC 9457 problem details contained in the response, if any.
	 * Parsed on first access, then cached.
	 *
	 * @return ProblemDetail|null
	 */
	public function getProblemDetail(): ?ProblemDetail
	{
		/* ... */
	}


	public function hasProblemDetail(): bool
	{
		/* ... */
	}


	public function getMethod(): string
	{
		/* ... */
	}


	/**
	 * Retrieves the decoded JSON data returned
	 * by the endpoint, if any.
	 *
	 * @return array<int|string,mixed>
	 */
	public function getData(): array
	{
		/* ... */
	}


	public function requireData(): array
	{
		/* ... */
	}


	/**
	 * Throws an exception for the response error.
	 *
	 * @param string $message
	 * @param int $code
	 * @throws ConnectorException
	 */
	public function throwException(string $message = '', int $code = 0): void
	{
		/* ... */
	}


	public function createException(string $message = '', int $code = 0): ConnectorException
	{
		/* ... */
	}


	public function getBody(): string
	{
		/* ... */
	}


	public function serialize(): string
	{
		/* ... */
	}


	/**
	 * @param string $serialized
	 * @param BaseRequest|null $request Optional request to bind the response
	 *        to, ignoring the stored request payload. See {@see ResponseSerializer::unserialize()}.
	 * @return ConnectorResponse|null
	 */
	public static function unserialize(string $serialized, ?BaseRequest $request = null): ?ConnectorResponse
	{
		/* ... */
	}


	public function getLogIdentifier(): string
	{
		/* ... */
	}


	/**
	 * @param string|int $code
	 * @return bool
	 */
	public function hasErrorCode($code): bool
	{
		/* ... */
	}


	/**
	 * Retrieves all error codes available in the response,
	 * including exception codes.
	 *
	 * @return string[]
	 */
	public function getErrorCodes(): array
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Response/ProblemDetail.php`

```php
namespace Connectors\Response;

use AppUtils\ArrayDataCollection as ArrayDataCollection;
use AppUtils\ConvertHelper as ConvertHelper;
use AppUtils\ConvertHelper\JSONConverter\JSONConverterException as JSONConverterException;
use Connectors\MediaType as MediaType;
use HTTP_Request2_Response as HTTP_Request2_Response;

/**
 * Immutable value object for an RFC 9457 "problem details" document.
 *
 * Parsing is lenient: input that cannot be interpreted as a problem
 * yields `null` from the JSON and HTTP factories instead of an
 * exception, so callers can fall back to a general error message.
 * A body prefixed with a UTF-8 byte order mark is tolerated.
 *
 * Responses with the media type {@see self::MEDIA_TYPE} accept any JSON
 * object. For other media types (services such as CoMa and Pigeon send
 * problem bodies as plain `application/json`), the JSON object must
 * have a valid string `type` or `title` member to be treated as a problem.
 *
 * @package Connectors
 * @subpackage Response
 */
final class ProblemDetail
{
	public const MEDIA_TYPE = 'application/problem+json';
	public const KEY_TYPE = 'type';
	public const KEY_TITLE = 'title';
	public const KEY_STATUS = 'status';
	public const KEY_DETAIL = 'detail';
	public const KEY_INSTANCE = 'instance';
	public const TYPE_ABOUT_BLANK = 'about:blank';

	/**
	 * Creates an instance from an already decoded problem document.
	 * No validation is done: wrongly typed members are ignored by
	 * the accessors.
	 *
	 * @param array<string,mixed> $data
	 * @param int|null $httpStatus The HTTP status to fall back to if the document has no valid `status` member.
	 * @return self
	 */
	public static function fromArray(array $data, ?int $httpStatus = null): self
	{
		/* ... */
	}


	/**
	 * Attempts to create an instance from a JSON string.
	 *
	 * @param string $body
	 * @param int|null $httpStatus The HTTP status to fall back to if the document has no valid `status` member.
	 * @param bool $requireStandardMember Whether the JSON object must have a valid string `type` or `title`.
	 * @return self|null `null` if the body is not a JSON object, or lacks the required standard member.
	 */
	public static function fromJSON(string $body, ?int $httpStatus = null, bool $requireStandardMember = true): ?self
	{
		/* ... */
	}


	/**
	 * Attempts to create an instance from an HTTP response, using its
	 * status as fallback for the `status` member.
	 *
	 * An `application/problem+json` document is parsed for any status.
	 * Plain JSON is only considered a problem document for error
	 * statuses (400 and above), so a successful payload that happens
	 * to have a `title` member is never mistaken for one.
	 *
	 * @param HTTP_Request2_Response $response
	 * @return self|null `null` if the response does not contain a problem document.
	 */
	public static function fromHTTPResponse(HTTP_Request2_Response $response): ?self
	{
		/* ... */
	}


	/**
	 * The problem type URI, or {@see self::TYPE_ABOUT_BLANK} if absent.
	 */
	public function getType(): string
	{
		/* ... */
	}


	public function getTitle(): string
	{
		/* ... */
	}


	public function getDetail(): string
	{
		/* ... */
	}


	public function getInstance(): string
	{
		/* ... */
	}


	/**
	 * The `status` member, or else the HTTP status the instance
	 * was created with.
	 */
	public function getStatus(): ?int
	{
		/* ... */
	}


	/**
	 * All members that are not one of the standard problem members.
	 *
	 * @return array<string,mixed>
	 */
	public function getExtensions(): array
	{
		/* ... */
	}


	public function hasExtension(string $name): bool
	{
		/* ... */
	}


	public function getExtension(string $name): mixed
	{
		/* ... */
	}


	/**
	 * The complete problem document: the standard members that are
	 * present, plus the extension members.
	 *
	 * @return array<string,mixed>
	 */
	public function toArray(): array
	{
		/* ... */
	}


	/**
	 * Whether the problem type matches the slug: either the full type
	 * exactly, or the part after the last `:` or `/`.
	 *
	 * Example: the slug `unknown-template` matches
	 * `urn:problem:vnd.ionos.coma:unknown-template`.
	 *
	 * @param string $slug An empty slug never matches.
	 */
	public function hasProblemType(string $slug): bool
	{
		/* ... */
	}


	/**
	 * A single user-facing message built from title and detail:
	 *
	 * - Both blank: `''`.
	 * - Title blank, detail present: the trimmed detail alone.
	 * - Detail blank, or equal to the (trimmed) title: the trimmed title alone.
	 * - Both present and different: `'{title}: {detail}'`.
	 *
	 * The text is untrusted remote content: the caller must escape it
	 * when rendering it, e.g. into HTML.
	 */
	public function getUserMessage(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Response/ResponseCode.php`

```php
namespace Connectors\Response;

use BasicEnum as BasicEnum;

/**
 * List of known HTTP status codes.
 *
 * @package Connectors
 * @subpackage Response
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class ResponseCode extends BasicEnum
{
	public const HTTP_CONTINUE = 100;
	public const HTTP_SWITCHING_PROTOCOLS = 101;
	public const HTTP_PROCESSING = 102;
	public const HTTP_EARLY_HINTS = 103;
	public const HTTP_OK = 200;
	public const HTTP_CREATED = 201;
	public const HTTP_ACCEPTED = 202;
	public const HTTP_NON_AUTHORITATIVE_INFORMATION = 203;
	public const HTTP_NO_CONTENT = 204;
	public const HTTP_RESET_CONTENT = 205;
	public const HTTP_PARTIAL_CONTENT = 206;
	public const HTTP_MULTI_STATUS = 207;
	public const HTTP_ALREADY_REPORTED = 208;
	public const HTTP_IM_USED = 226;
	public const HTTP_MULTIPLE_CHOICES = 300;
	public const HTTP_MOVED_PERMANENTLY = 301;
	public const HTTP_FOUND = 302;
	public const HTTP_SEE_OTHER = 303;
	public const HTTP_NOT_MODIFIED = 304;
	public const HTTP_USE_PROXY = 305;
	public const HTTP_RESERVED = 306;
	public const HTTP_TEMPORARY_REDIRECT = 307;
	public const HTTP_PERMANENTLY_REDIRECT = 308;
	public const HTTP_BAD_REQUEST = 400;
	public const HTTP_UNAUTHORIZED = 401;
	public const HTTP_PAYMENT_REQUIRED = 402;
	public const HTTP_FORBIDDEN = 403;
	public const HTTP_NOT_FOUND = 404;
	public const HTTP_METHOD_NOT_ALLOWED = 405;
	public const HTTP_NOT_ACCEPTABLE = 406;
	public const HTTP_PROXY_AUTHENTICATION_REQUIRED = 407;
	public const HTTP_REQUEST_TIMEOUT = 408;
	public const HTTP_CONFLICT = 409;
	public const HTTP_GONE = 410;
	public const HTTP_LENGTH_REQUIRED = 411;
	public const HTTP_PRECONDITION_FAILED = 412;
	public const HTTP_REQUEST_ENTITY_TOO_LARGE = 413;
	public const HTTP_REQUEST_URI_TOO_LONG = 414;
	public const HTTP_UNSUPPORTED_MEDIA_TYPE = 415;
	public const HTTP_REQUESTED_RANGE_NOT_SATISFIABLE = 416;
	public const HTTP_EXPECTATION_FAILED = 417;
	public const HTTP_I_AM_A_TEAPOT = 418;
	public const HTTP_MISDIRECTED_REQUEST = 421;
	public const HTTP_UNPROCESSABLE_ENTITY = 422;
	public const HTTP_LOCKED = 423;
	public const HTTP_FAILED_DEPENDENCY = 424;
	public const HTTP_TOO_EARLY = 425;
	public const HTTP_UPGRADE_REQUIRED = 426;
	public const HTTP_PRECONDITION_REQUIRED = 428;
	public const HTTP_TOO_MANY_REQUESTS = 429;
	public const HTTP_REQUEST_HEADER_FIELDS_TOO_LARGE = 431;
	public const HTTP_UNAVAILABLE_FOR_LEGAL_REASONS = 451;
	public const HTTP_INTERNAL_SERVER_ERROR = 500;
	public const HTTP_NOT_IMPLEMENTED = 501;
	public const HTTP_BAD_GATEWAY = 502;
	public const HTTP_SERVICE_UNAVAILABLE = 503;
	public const HTTP_GATEWAY_TIMEOUT = 504;
	public const HTTP_VERSION_NOT_SUPPORTED = 505;
	public const HTTP_VARIANT_ALSO_NEGOTIATES_EXPERIMENTAL = 506;
	public const HTTP_INSUFFICIENT_STORAGE = 507;
	public const HTTP_LOOP_DETECTED = 508;
	public const HTTP_NOT_EXTENDED = 510;
	public const HTTP_NETWORK_AUTHENTICATION_REQUIRED = 511;
}


```
###  Path: `/src/classes/Connectors/Response/ResponseEndpointError.php`

```php
namespace Connectors\Response;

use AppUtils\ThrowableInfo as ThrowableInfo;

class ResponseEndpointError extends ResponseError
{
	public function getEndpointError(): ResponseError
	{
		/* ... */
	}


	public function isEndpointError(): bool
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Response/ResponseError.php`

```php
namespace Connectors\Response;

use AppUtils\ConvertHelper_Exception as ConvertHelper_Exception;
use AppUtils\ThrowableInfo as ThrowableInfo;

/**
 * Information on an error that occurred in a response.
 *
 * @package Connectors
 * @subpackage Response
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class ResponseError
{
	public function getMessage(): string
	{
		/* ... */
	}


	/**
	 * @return array<int|string,mixed>
	 */
	public function getData(): array
	{
		/* ... */
	}


	public function getCode(): int
	{
		/* ... */
	}


	public function getDetails(): string
	{
		/* ... */
	}


	public function getException(): ?ThrowableInfo
	{
		/* ... */
	}


	public function isEndpointError(): bool
	{
		/* ... */
	}


	/**
	 * Fetches a list of all error codes available in the error,
	 * from the error itself to any exceptions (and recursively
	 * within their previous exceptions).
	 *
	 * @return string[]
	 * @throws ConvertHelper_Exception
	 */
	public function getAllCodes(): array
	{
		/* ... */
	}


	public function hasErrorCode($code): bool
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Response/ResponseSerializer.php`

```php
namespace Connectors\Response;

use AppUtils\ArrayDataCollection as ArrayDataCollection;
use AppUtils\ConvertHelper as ConvertHelper;
use Application\Application as Application;
use Connectors\Request\BaseRequest as BaseRequest;
use HTTP_Request2_Response as HTTP_Request2_Response;
use Mistralys\AppFramework\Helpers\JSONUnserializer as JSONUnserializer;

/**
 * Utility class that handles serializing and unserializing
 * a connector response instance.
 *
 * @package Connectors
 * @subpackage Response
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class ResponseSerializer
{
	public const KEY_STATUS_CODE = 'statusCode';
	public const KEY_STATUS_MESSAGE = 'statusMessage';
	public const KEY_BODY = 'body';
	public const KEY_REQUEST = 'request';
	public const KEY_HEADERS = 'headers';

	public static function serialize(ConnectorResponse $response): string
	{
		/* ... */
	}


	/**
	 * Restores a response from its serialized form.
	 *
	 * @param string $serialized
	 * @param BaseRequest|null $request When given, the response is bound to
	 *        this request instead of the one rebuilt from the stored
	 *        `KEY_REQUEST` payload, which is then ignored. The status is
	 *        validated against this request's current policy (including
	 *        any subclass `$codesByMethod`), which a rebuilt plain request
	 *        cannot reproduce. Without it, the request is rebuilt from the payload.
	 * @return ConnectorResponse|null Null if the data is corrupt.
	 */
	public static function unserialize(string $serialized, ?BaseRequest $request = null): ?ConnectorResponse
	{
		/* ... */
	}
}


```