# Connectors - Core Architecture
_SOURCE: Connector base classes and method signatures_
# Connector base classes and method signatures
```
// Structure of documents
└── src/
    └── classes/
        └── Connectors/
            └── Connector/
                ├── BaseConnector.php
                ├── BaseConnectorMethod.php
                ├── ConnectorException.php
                ├── ConnectorInterface.php
                ├── Method/
                │   ├── BaseDeleteMethod.php
                │   ├── BaseGetMethod.php
                │   ├── BaseHeadMethod.php
                │   ├── BasePatchMethod.php
                │   ├── BasePostMethod.php
                │   ├── BasePutMethod.php
                ├── Stub/
                │   ├── Method/
                │   │   └── StubFailureMethod.php
                ├── StubConnector.php
            └── Connectors.php
            └── ConnectorsException.php
            └── MediaType.php
            └── ProxyConfiguration.php

```
###  Path: `/src/classes/Connectors/Connector/BaseConnector.php`

```php
namespace Connectors\Connector;

use AppUtils\ClassHelper as ClassHelper;
use AppUtils\ConvertHelper as ConvertHelper;
use Application_Request as Application_Request;
use Application_Traits_Loggable as Application_Traits_Loggable;
use Application_Traits_Simulatable as Application_Traits_Simulatable;
use Connectors\Request\BaseRequest as BaseRequest;
use Connectors\Request\MethodRequest as MethodRequest;
use Connectors\Request\URLRequest as URLRequest;
use Connectors\Response\ConnectorResponse as ConnectorResponse;

abstract class BaseConnector implements ConnectorInterface
{
	use Application_Traits_Simulatable;
	use Application_Traits_Loggable;

	public function isLiveRequestsEnabled(): bool
	{
		/* ... */
	}


	public function getID(): string
	{
		/* ... */
	}


	abstract public function getURL(): string;


	public function getActiveResponse(): ?ConnectorResponse
	{
		/* ... */
	}


	public function requireActiveResponse(): ConnectorResponse
	{
		/* ... */
	}


	public function addParam(string $name, string|int|float|bool $value): ConnectorInterface
	{
		/* ... */
	}


	public function setDebug(bool $state = true): ConnectorInterface
	{
		/* ... */
	}


	public function getLogIdentifier(): string
	{
		/* ... */
	}


	public function createMethod(string $nameOrClass, ...$constructorArgs): BaseConnectorMethod
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/BaseConnector.php`

```php
namespace Connectors\Connector;

use AppUtils\ClassHelper as ClassHelper;
use AppUtils\ConvertHelper as ConvertHelper;
use Application_Request as Application_Request;
use Application_Traits_Loggable as Application_Traits_Loggable;
use Application_Traits_Simulatable as Application_Traits_Simulatable;
use Connectors\Request\BaseRequest as BaseRequest;
use Connectors\Request\MethodRequest as MethodRequest;
use Connectors\Request\URLRequest as URLRequest;
use Connectors\Response\ConnectorResponse as ConnectorResponse;

abstract class BaseConnector implements ConnectorInterface
{
	use Application_Traits_Simulatable;
	use Application_Traits_Loggable;

	public function isLiveRequestsEnabled(): bool
	{
		/* ... */
	}


	public function getID(): string
	{
		/* ... */
	}


	abstract public function getURL(): string;


	public function getActiveResponse(): ?ConnectorResponse
	{
		/* ... */
	}


	public function requireActiveResponse(): ConnectorResponse
	{
		/* ... */
	}


	public function addParam(string $name, string|int|float|bool $value): ConnectorInterface
	{
		/* ... */
	}


	public function setDebug(bool $state = true): ConnectorInterface
	{
		/* ... */
	}


	public function getLogIdentifier(): string
	{
		/* ... */
	}


	public function createMethod(string $nameOrClass, ...$constructorArgs): BaseConnectorMethod
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/BaseConnectorMethod.php`

```php
namespace Connectors\Connector;

use Application_Interfaces_Loggable as Application_Interfaces_Loggable;
use Application_Traits_Loggable as Application_Traits_Loggable;
use Connectors\Request\BaseRequest as BaseRequest;
use Connectors\Request\MethodRequest as MethodRequest;
use Connectors\Request\URLRequest as URLRequest;
use Connectors\Response\ConnectorResponse as ConnectorResponse;

/**
 * Base class for connector methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseConnectorMethod implements Application_Interfaces_Loggable
{
	use Application_Traits_Loggable;

	/**
	 * Retrieves the ID of the method.
	 * @return string
	 */
	public function getID(): string
	{
		/* ... */
	}


	/**
	 * Retrieves the type of HTTP method used to communicate with the server.
	 * @return string
	 */
	abstract public function getHTTPMethod(): string;


	public function getLogIdentifier(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/BaseConnectorMethod.php`

```php
namespace Connectors\Connector;

use Application_Interfaces_Loggable as Application_Interfaces_Loggable;
use Application_Traits_Loggable as Application_Traits_Loggable;
use Connectors\Request\BaseRequest as BaseRequest;
use Connectors\Request\MethodRequest as MethodRequest;
use Connectors\Request\URLRequest as URLRequest;
use Connectors\Response\ConnectorResponse as ConnectorResponse;

/**
 * Base class for connector methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseConnectorMethod implements Application_Interfaces_Loggable
{
	use Application_Traits_Loggable;

	/**
	 * Retrieves the ID of the method.
	 * @return string
	 */
	public function getID(): string
	{
		/* ... */
	}


	/**
	 * Retrieves the type of HTTP method used to communicate with the server.
	 * @return string
	 */
	abstract public function getHTTPMethod(): string;


	public function getLogIdentifier(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/ConnectorException.php`

```php
namespace Connectors\Connector;

use Connectors\ConnectorsException as ConnectorsException;
use Connectors\Request\BaseRequest as BaseRequest;
use Connectors\Response\ConnectorResponse as ConnectorResponse;
use Connectors\Response\ProblemDetail as ProblemDetail;
use HTTP_Request2_Response as HTTP_Request2_Response;
use JsonException as JsonException;
use Throwable as Throwable;

/**
 * Connector-specific exception, which gives access to all
 * available information, from the request to the response.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class ConnectorException extends ConnectorsException
{
	public const ERROR_NO_ACTIVE_RESPONSE_AVAILABLE = 42401;

	/**
	 * Lower-case names of the headers whose values are replaced
	 * in {@see self::getDeveloperInfo()}.
	 */
	public const REDACTED_HEADERS = ['authorization', 'proxy-authorization', 'cookie', 'set-cookie', 'x-api-key'];
	public const REDACTED_VALUE = '[redacted]';

	public function getConnector(): ConnectorInterface
	{
		/* ... */
	}


	public function setRequest(BaseRequest $request): self
	{
		/* ... */
	}


	public function hasRequest(): bool
	{
		/* ... */
	}


	public function getRequest(): ?BaseRequest
	{
		/* ... */
	}


	/**
	 * @param HTTP_Request2_Response $response
	 * @return $this
	 */
	public function setResponse(HTTP_Request2_Response $response): self
	{
		/* ... */
	}


	public function hasResponse(): bool
	{
		/* ... */
	}


	public function getResponse(): ?HTTP_Request2_Response
	{
		/* ... */
	}


	public function setConnectorResponse(ConnectorResponse $response): self
	{
		/* ... */
	}


	public function getConnectorResponse(): ?ConnectorResponse
	{
		/* ... */
	}


	public function hasConnectorResponse(): bool
	{
		/* ... */
	}


	/**
	 * The RFC 9457 problem details of the failed response, resolved from
	 * the attached raw response first, then from the connector response.
	 * Resolved once and cached; attaching a response resets the cache.
	 *
	 * @return ProblemDetail|null `null` if no response is attached, or it holds no problem.
	 */
	public function getProblemDetail(): ?ProblemDetail
	{
		/* ... */
	}


	public function hasProblemDetail(): bool
	{
		/* ... */
	}


	/**
	 * Describes the failed request and response for developers.
	 *
	 * The values of credential headers ({@see self::REDACTED_HEADERS})
	 * are replaced with {@see self::REDACTED_VALUE}. Outside the CLI,
	 * the result is HTML and every interpolated value is escaped.
	 */
	public function getDeveloperInfo(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/ConnectorException.php`

```php
namespace Connectors\Connector;

use Connectors\ConnectorsException as ConnectorsException;
use Connectors\Request\BaseRequest as BaseRequest;
use Connectors\Response\ConnectorResponse as ConnectorResponse;
use Connectors\Response\ProblemDetail as ProblemDetail;
use HTTP_Request2_Response as HTTP_Request2_Response;
use JsonException as JsonException;
use Throwable as Throwable;

/**
 * Connector-specific exception, which gives access to all
 * available information, from the request to the response.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class ConnectorException extends ConnectorsException
{
	public const ERROR_NO_ACTIVE_RESPONSE_AVAILABLE = 42401;

	/**
	 * Lower-case names of the headers whose values are replaced
	 * in {@see self::getDeveloperInfo()}.
	 */
	public const REDACTED_HEADERS = ['authorization', 'proxy-authorization', 'cookie', 'set-cookie', 'x-api-key'];
	public const REDACTED_VALUE = '[redacted]';

	public function getConnector(): ConnectorInterface
	{
		/* ... */
	}


	public function setRequest(BaseRequest $request): self
	{
		/* ... */
	}


	public function hasRequest(): bool
	{
		/* ... */
	}


	public function getRequest(): ?BaseRequest
	{
		/* ... */
	}


	/**
	 * @param HTTP_Request2_Response $response
	 * @return $this
	 */
	public function setResponse(HTTP_Request2_Response $response): self
	{
		/* ... */
	}


	public function hasResponse(): bool
	{
		/* ... */
	}


	public function getResponse(): ?HTTP_Request2_Response
	{
		/* ... */
	}


	public function setConnectorResponse(ConnectorResponse $response): self
	{
		/* ... */
	}


	public function getConnectorResponse(): ?ConnectorResponse
	{
		/* ... */
	}


	public function hasConnectorResponse(): bool
	{
		/* ... */
	}


	/**
	 * The RFC 9457 problem details of the failed response, resolved from
	 * the attached raw response first, then from the connector response.
	 * Resolved once and cached; attaching a response resets the cache.
	 *
	 * @return ProblemDetail|null `null` if no response is attached, or it holds no problem.
	 */
	public function getProblemDetail(): ?ProblemDetail
	{
		/* ... */
	}


	public function hasProblemDetail(): bool
	{
		/* ... */
	}


	/**
	 * Describes the failed request and response for developers.
	 *
	 * The values of credential headers ({@see self::REDACTED_HEADERS})
	 * are replaced with {@see self::REDACTED_VALUE}. Outside the CLI,
	 * the result is HTML and every interpolated value is escaped.
	 */
	public function getDeveloperInfo(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/ConnectorInterface.php`

```php
namespace Connectors\Connector;

use AppUtils\ClassHelper\BaseClassHelperException as BaseClassHelperException;
use Application_Interfaces_Loggable as Application_Interfaces_Loggable;
use Application_Interfaces_Simulatable as Application_Interfaces_Simulatable;
use Connectors\Response\ConnectorResponse as ConnectorResponse;

/**
 * Base class for connector implementations: offers a number
 * of utility methods that can be used by the individual
 * connectors and defines the common interface that connectors
 * have to conform to.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
interface ConnectorInterface extends Application_Interfaces_Simulatable, Application_Interfaces_Loggable
{
	/**
	 * Checks if live requests are enabled. They are enabled
	 * by default but turned off in simulation mode.
	 *
	 * With the <code>live-requests</code> boolean request
	 * parameter, they can be turned on explicitly.
	 *
	 * @return bool
	 */
	public function isLiveRequestsEnabled(): bool;


	/**
	 * Retrieves the connector's ID (name). e.g. <code>Editor</code>.
	 * This is the name of the connector file without the extension
	 * (case-sensitive).
	 *
	 * @return string
	 */
	public function getID(): string;


	/**
	 * Retrieves the URL to connect to.
	 *
	 * @return string
	 */
	public function getURL(): string;


	/**
	 * Retrieves the response object from the last request.
	 * @return ConnectorResponse|null
	 */
	public function getActiveResponse(): ?ConnectorResponse;


	public function requireActiveResponse(): ConnectorResponse;


	/**
	 * Adds a parameter to be added to the target URL
	 * that the request will call. This is separate
	 * from the data array provided to {@link getData()},
	 * which is sent via POST.
	 *
	 * @param string $name
	 * @param string|int|float|bool $value
	 * @return ConnectorInterface
	 */
	public function addParam(string $name, string|int|float|bool $value): ConnectorInterface;


	/**
	 * @param bool $state
	 * @return $this
	 */
	public function setDebug(bool $state = true): ConnectorInterface;


	public function getLogIdentifier(): string;


	/**
	 * Creates a new connector method instance, which is
	 * loaded for the current connector type.
	 *
	 * ## Legacy class names
	 *
	 * For legacy methods, the class name follows this scheme:
	 *
	 * ```
	 * Connectors_Connector_(ConnectorName)_Method_(MethodName)
	 * ```
	 *
	 * @param string|class-string<BaseConnectorMethod> $nameOrClass
	 * @param mixed ...$constructorArgs Additional arguments to pass to the method constructor.
	 *                                  Note: The connector instance is always passed as the
	 *                                  first argument.
	 * @return BaseConnectorMethod
	 * @throws BaseClassHelperException
	 */
	public function createMethod(string $nameOrClass, ...$constructorArgs): BaseConnectorMethod;
}


```
###  Path: `/src/classes/Connectors/Connector/ConnectorInterface.php`

```php
namespace Connectors\Connector;

use AppUtils\ClassHelper\BaseClassHelperException as BaseClassHelperException;
use Application_Interfaces_Loggable as Application_Interfaces_Loggable;
use Application_Interfaces_Simulatable as Application_Interfaces_Simulatable;
use Connectors\Response\ConnectorResponse as ConnectorResponse;

/**
 * Base class for connector implementations: offers a number
 * of utility methods that can be used by the individual
 * connectors and defines the common interface that connectors
 * have to conform to.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
interface ConnectorInterface extends Application_Interfaces_Simulatable, Application_Interfaces_Loggable
{
	/**
	 * Checks if live requests are enabled. They are enabled
	 * by default but turned off in simulation mode.
	 *
	 * With the <code>live-requests</code> boolean request
	 * parameter, they can be turned on explicitly.
	 *
	 * @return bool
	 */
	public function isLiveRequestsEnabled(): bool;


	/**
	 * Retrieves the connector's ID (name). e.g. <code>Editor</code>.
	 * This is the name of the connector file without the extension
	 * (case-sensitive).
	 *
	 * @return string
	 */
	public function getID(): string;


	/**
	 * Retrieves the URL to connect to.
	 *
	 * @return string
	 */
	public function getURL(): string;


	/**
	 * Retrieves the response object from the last request.
	 * @return ConnectorResponse|null
	 */
	public function getActiveResponse(): ?ConnectorResponse;


	public function requireActiveResponse(): ConnectorResponse;


	/**
	 * Adds a parameter to be added to the target URL
	 * that the request will call. This is separate
	 * from the data array provided to {@link getData()},
	 * which is sent via POST.
	 *
	 * @param string $name
	 * @param string|int|float|bool $value
	 * @return ConnectorInterface
	 */
	public function addParam(string $name, string|int|float|bool $value): ConnectorInterface;


	/**
	 * @param bool $state
	 * @return $this
	 */
	public function setDebug(bool $state = true): ConnectorInterface;


	public function getLogIdentifier(): string;


	/**
	 * Creates a new connector method instance, which is
	 * loaded for the current connector type.
	 *
	 * ## Legacy class names
	 *
	 * For legacy methods, the class name follows this scheme:
	 *
	 * ```
	 * Connectors_Connector_(ConnectorName)_Method_(MethodName)
	 * ```
	 *
	 * @param string|class-string<BaseConnectorMethod> $nameOrClass
	 * @param mixed ...$constructorArgs Additional arguments to pass to the method constructor.
	 *                                  Note: The connector instance is always passed as the
	 *                                  first argument.
	 * @return BaseConnectorMethod
	 * @throws BaseClassHelperException
	 */
	public function createMethod(string $nameOrClass, ...$constructorArgs): BaseConnectorMethod;
}


```
###  Path: `/src/classes/Connectors/Connector/Method/BaseDeleteMethod.php`

```php
namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod as BaseConnectorMethod;
use HTTP_Request2 as HTTP_Request2;

/**
 * Base class for POST API methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseDeleteMethod extends BaseConnectorMethod
{
	public function getHTTPMethod(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Method/BaseDeleteMethod.php`

```php
namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod as BaseConnectorMethod;
use HTTP_Request2 as HTTP_Request2;

/**
 * Base class for POST API methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseDeleteMethod extends BaseConnectorMethod
{
	public function getHTTPMethod(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Method/BaseGetMethod.php`

```php
namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod as BaseConnectorMethod;
use HTTP_Request2 as HTTP_Request2;

/**
 * Base class for GET API methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseGetMethod extends BaseConnectorMethod
{
	public function getHTTPMethod(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Method/BaseGetMethod.php`

```php
namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod as BaseConnectorMethod;
use HTTP_Request2 as HTTP_Request2;

/**
 * Base class for GET API methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseGetMethod extends BaseConnectorMethod
{
	public function getHTTPMethod(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Method/BaseHeadMethod.php`

```php
namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod as BaseConnectorMethod;
use HTTP_Request2 as HTTP_Request2;

/**
 * Base class for HEAD API methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseHeadMethod extends BaseConnectorMethod
{
	public function getHTTPMethod(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Method/BaseHeadMethod.php`

```php
namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod as BaseConnectorMethod;
use HTTP_Request2 as HTTP_Request2;

/**
 * Base class for HEAD API methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseHeadMethod extends BaseConnectorMethod
{
	public function getHTTPMethod(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Method/BasePatchMethod.php`

```php
namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod as BaseConnectorMethod;
use Connectors\Request\HTTPMethod as HTTPMethod;

/**
 * Base class for PATCH API methods.
 *
 * Unlike its legacy, unnamespaced siblings ({@see BaseDeleteMethod},
 * {@see BaseGetMethod}, {@see BasePostMethod} and
 * {@see BasePutMethod}), this class uses the `Connectors\Connector\Method`
 * namespace, following the project's convention of namespacing new classes.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BasePatchMethod extends BaseConnectorMethod
{
	public function getHTTPMethod(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Method/BasePatchMethod.php`

```php
namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod as BaseConnectorMethod;
use Connectors\Request\HTTPMethod as HTTPMethod;

/**
 * Base class for PATCH API methods.
 *
 * Unlike its legacy, unnamespaced siblings ({@see BaseDeleteMethod},
 * {@see BaseGetMethod}, {@see BasePostMethod} and
 * {@see BasePutMethod}), this class uses the `Connectors\Connector\Method`
 * namespace, following the project's convention of namespacing new classes.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BasePatchMethod extends BaseConnectorMethod
{
	public function getHTTPMethod(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Method/BasePostMethod.php`

```php
namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod as BaseConnectorMethod;
use HTTP_Request2 as HTTP_Request2;

/**
 * Base class for POST API methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BasePostMethod extends BaseConnectorMethod
{
	public function getHTTPMethod(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Method/BasePostMethod.php`

```php
namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod as BaseConnectorMethod;
use HTTP_Request2 as HTTP_Request2;

/**
 * Base class for POST API methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BasePostMethod extends BaseConnectorMethod
{
	public function getHTTPMethod(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Method/BasePutMethod.php`

```php
namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod as BaseConnectorMethod;
use HTTP_Request2 as HTTP_Request2;

/**
 * Base class for POST API methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BasePutMethod extends BaseConnectorMethod
{
	public function getHTTPMethod(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Method/BasePutMethod.php`

```php
namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod as BaseConnectorMethod;
use HTTP_Request2 as HTTP_Request2;

/**
 * Base class for POST API methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BasePutMethod extends BaseConnectorMethod
{
	public function getHTTPMethod(): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Stub/Method/StubFailureMethod.php`

```php
namespace Connectors\Connector\Stub\Method;

use Connectors\Connector\ConnectorException as ConnectorException;
use Connectors\Connector\Method\BaseGetMethod as BaseGetMethod;

/**
 * Pigeon API method: Retrieves all words available in the
 * dictionary (placeholders for global information, like
 * phone numbers).
 *
 * @package Connectors
 * @subpackage Stub
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class StubFailureMethod extends BaseGetMethod
{
	public const ERROR_CONNECTION_DID_NOT_FAIL = 70101;
	public const ERROR_CONNECTION_FAILED = 70102;

	/**
	 * @return never
	 * @throws ConnectorException
	 */
	public function failFetchData()
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/Stub/Method/StubFailureMethod.php`

```php
namespace Connectors\Connector\Stub\Method;

use Connectors\Connector\ConnectorException as ConnectorException;
use Connectors\Connector\Method\BaseGetMethod as BaseGetMethod;

/**
 * Pigeon API method: Retrieves all words available in the
 * dictionary (placeholders for global information, like
 * phone numbers).
 *
 * @package Connectors
 * @subpackage Stub
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class StubFailureMethod extends BaseGetMethod
{
	public const ERROR_CONNECTION_DID_NOT_FAIL = 70101;
	public const ERROR_CONNECTION_FAILED = 70102;

	/**
	 * @return never
	 * @throws ConnectorException
	 */
	public function failFetchData()
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/StubConnector.php`

```php
namespace Connectors\Connector;

use AppUtils\ClassHelper as ClassHelper;
use AppUtils\ClassHelper\BaseClassHelperException as BaseClassHelperException;
use Connectors\Connector\Stub\Method\StubFailureMethod as StubFailureMethod;

/**
 * @package Connectors
 * @subpackage Stub
 */
class StubConnector extends BaseConnector
{
	public function getURL(): string
	{
		/* ... */
	}


	/**
	 * @return never
	 * @throws BaseClassHelperException
	 * @throws ConnectorException
	 */
	public function executeFailRequest()
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connector/StubConnector.php`

```php
namespace Connectors\Connector;

use AppUtils\ClassHelper as ClassHelper;
use AppUtils\ClassHelper\BaseClassHelperException as BaseClassHelperException;
use Connectors\Connector\Stub\Method\StubFailureMethod as StubFailureMethod;

/**
 * @package Connectors
 * @subpackage Stub
 */
class StubConnector extends BaseConnector
{
	public function getURL(): string
	{
		/* ... */
	}


	/**
	 * @return never
	 * @throws BaseClassHelperException
	 * @throws ConnectorException
	 */
	public function executeFailRequest()
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/Connectors.php`

```php
namespace Connectors;

use AppUtils\ClassHelper as ClassHelper;
use AppUtils\ClassHelper\ClassNotExistsException as ClassNotExistsException;
use AppUtils\ClassHelper\ClassNotImplementsException as ClassNotImplementsException;
use Connectors\Connector\ConnectorInterface as ConnectorInterface;
use Connectors\Connector\StubConnector as StubConnector;
use Mistralys\VariableHasher\VariableHasher as VariableHasher;
use ReflectionClass as ReflectionClass;

/**
 * External API connectors manager: handles access to
 * connector classes for the available connections to
 * external applications.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class Connectors
{
	public const ERROR_INVALID_CONNECTOR_TYPE = 100701;

	/**
	 * Creates/gets the connector of the specified type. The type is
	 * the name of the connector file, case-sensitive. Will throw
	 * an exception if the type does not exist.
	 *
	 * Connector instances are cached, so multiple calls with the same
	 * arguments will return the same instance. The cache is keyed on the
	 * resolved class, so a short ID and the full class name share one
	 * instance, as do spelling variants of a class name (letter case,
	 * leading backslash).
	 *
	 * @param string|class-string<ConnectorInterface> $typeOrClass Connector type ID or class name.
	 * @param mixed ...$constructorArguments Optional arguments to pass to the connector's constructor.
	 * @return ConnectorInterface
	 *
	 * @throws ClassNotExistsException
	 * @throws ClassNotImplementsException
	 * @see Connectors::ERROR_INVALID_CONNECTOR_TYPE
	 */
	public static function createConnector(string $typeOrClass, ...$constructorArguments): ConnectorInterface
	{
		/* ... */
	}


	public static function createStubConnector(): StubConnector
	{
		/* ... */
	}


	/**
	 * @param string|class-string<ConnectorInterface> $connectorID
	 * @return bool
	 */
	public static function connectorExists(string $connectorID): bool
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/ConnectorsException.php`

```php
namespace Connectors;

use Application\Exception\ApplicationException as ApplicationException;

class ConnectorsException extends ApplicationException
{
}


```
###  Path: `/src/classes/Connectors/MediaType.php`

```php
namespace Connectors;

/**
 * Helper for working with media types as found in `Content-Type` headers.
 *
 * @package Connectors
 * @subpackage Utilities
 */
final class MediaType
{
	/**
	 * Reduces a `Content-Type` header value to its essence: the
	 * lowercase, trimmed `type/subtype` without any parameters.
	 *
	 * Example: `Application/JSON; charset=UTF-8` becomes `application/json`.
	 *
	 * @param string $contentType The raw header value. May be empty.
	 * @return string The normalized media type, or an empty string if there is none.
	 */
	public static function essence(string $contentType): string
	{
		/* ... */
	}
}


```
###  Path: `/src/classes/Connectors/ProxyConfiguration.php`

```php
namespace Connectors;

/**
 * Utility class to hold proxy configuration details.
 *
 * @package Connectors
 * @subpackage Configuration
 */
class ProxyConfiguration
{
	public function getHost(): string
	{
		/* ... */
	}


	public function getPort(): int
	{
		/* ... */
	}


	public function getUsername(): ?string
	{
		/* ... */
	}


	public function getPassword(): ?string
	{
		/* ... */
	}
}


```