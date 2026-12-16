<?php
/**
 * @package Connectors
 * @see BaseRequest
 */

declare(strict_types=1);

namespace Connectors\Request;

use Application\Application;
use Application\Exception\UnexpectedInstanceException;
use Application_Exception;
use Application_Interfaces_Loggable;
use Application_Traits_Loggable;
use AppUtils\ArrayDataCollection;
use AppUtils\ConvertHelper;
use AppUtils\ConvertHelper\JSONConverter;
use AppUtils\ConvertHelper\JSONConverter\JSONConverterException;
use AppUtils\FileHelper_Exception;
use Connectors\Connector\ConnectorException;
use Connectors\Connector\ConnectorInterface;
use Connectors\ConnectorsException;
use Connectors\MediaType;
use Connectors\Request\Adapter\CurlAdapter;
use Connectors\Request\Attributes\ExcludeFromCacheHash;
use Connectors\Response\ConnectorResponse;
use HTTP_Request2;
use HTTP_Request2_Adapter_Socket;
use HTTP_Request2_ConnectionException;
use HTTP_Request2_Exception;
use HTTP_Request2_LogicException;
use HTTP_Request2_MessageException;
use HTTP_Request2_NotImplementedException;
use HTTP_Request2_Response;
use function AppUtils\parseURL;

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

    public const int ERROR_INVALID_AUTH_SCHEME = 339001;
    public const int ERROR_REQUEST_FAILED = 339002;
    public const int ERROR_NO_REQUEST_SENT_YET = 339005;
    public const int ERROR_INVALID_DATA_VALUE = 339006;
    public const int ERROR_INVALID_METHOD = 339008;
    public const int ERROR_TRANSPORT_FAILURE = 339009;
    public const int ERROR_TLS_CA_FILE_NOT_FOUND = 339010;
    public const int ERROR_POST_DATA_AND_BODY_CONFLICT = 339011;
    public const int ERROR_FORM_DATA_CONTENT_TYPE_MISMATCH = 339012;

    protected string $url;
    protected int $timeoutSeconds = 0;
    /**
     * Excluded from the identity: the connector class is added as a derived fact.
     */
    #[ExcludeFromCacheHash]
    protected ConnectorInterface $connector;
    protected string $body = '';
    protected string $HTTPMethod = HTTPMethod::POST;
    #[ExcludeFromCacheHash]
    protected ?HTTP_Request2 $request = null;
    #[ExcludeFromCacheHash]
    private string $id;
    #[ExcludeFromCacheHash]
    protected RequestCache $cache;
    #[ExcludeFromCacheHash]
    protected ConnectorResponse $response;
    #[ExcludeFromCacheHash]
    protected float $timeStart = 0.0;
    #[ExcludeFromCacheHash]
    protected float $timeTaken = 0.0;

    /**
     * Whether a send was attempted, regardless of its outcome.
     * Set once the request has completed, including by a transport failure.
     */
    #[ExcludeFromCacheHash]
    private bool $sendAttempted = false;

    /**
     * Query and form data are separate identity entries: the merged
     * {@see self::getPayload()} view lets form data mask a query
     * parameter of the same name, so requests differing only in
     * the masked query value would otherwise share one cache entry.
     *
     * @var array<string,string>
     */
    protected array $postData = array();

    /**
     * @var array<string,string>
     */
    protected array $getData = array();

    /**
     * @var array<string,string>
     */
    protected array $headers = array();

    /**
     * Credentials set via useAuth() are part of the request identity:
     * response headers and bodies may be user-specific, so requests
     * differing only in their credentials must not share a cache entry.
     *
     * @var array<string,string>|NULL
     */
    protected ?array $auth = null;

    /**
     * @var array<string,string>|NULL
     */
    protected ?array $proxyConfig = null;

    /**
     * Whether this specific request must be sent live even while
     * its connector is simulating. Set via {@see self::setLiveInSimulation()}.
     * A simulated response must never satisfy a live request: a cache-enabled
     * simulated request would otherwise store a dummy success that an
     * otherwise identical live request would receive without the write
     * ever being sent.
     */
    private bool $liveInSimulation = false;

    /**
     * Per-request TLS verification overrides; unset values fall
     * back to the application settings. Its identity data is the
     * effective policy: a response cached with verification disabled
     * must never satisfy an otherwise identical request that requires it.
     */
    private TLSSettings $tlsSettings;

    /**
     * @param ConnectorInterface $connector
     * @param string $url The URL to the API endpoint
     * @param array<string,mixed> $postData POST data to send with the request
     * @param array<string,mixed> $getData GET data to append the URL
     * @param string|null $id Request ID, used when restoring from serialized data.
     *
     * @throws Application_Exception
     * @throws ConnectorException
     */
    public function __construct(ConnectorInterface $connector, string $url, array $postData = array(), array $getData = array(), ?string $id = null)
    {
        // Remove any GET parameters from the target URL, and
        // merge them into the get data collection. We use only
        // the base, parameterless URL for the endpoint.
        $info = parseURL($url);
        $getData = array_merge($info->getParams(), $getData);

        $names = array_keys($getData);
        foreach ($names as $name) {
            $info->removeParam($name);
        }

        $this->url = $info->getNormalized();
        $this->connector = $connector;
        $this->cache = new RequestCache($this);
        $this->tlsSettings = $this->createTLSSettings();
        $this->id = $id ?? $this->createID();

        if (!empty($postData)) {
            foreach ($postData as $name => $value) {
                $this->setPOSTData($name, $value);
            }
        }

        if (!empty($getData)) {
            foreach ($getData as $name => $value) {
                $this->setGETData($name, $value);
            }
        }
    }

    /**
     * @return string
     *
     * @throws ConnectorException
     * @throws JSONConverterException
     */
    public function serialize(): string
    {
        return RequestSerializer::serialize($this);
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
        return RequestSerializer::unserialize($json);
    }

    /**
     * Unique request ID.
     *
     * @return string
     */
    public function getID(): string
    {
        return $this->id;
    }

    /**
     * Creates a unique request ID.
     *
     * @return string
     * @throws Application_Exception
     */
    private function createID(): string
    {
        $user = Application::getUser();

        return $user->getID() . '-' . microtime(true);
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
        $this->log(sprintf('Enabling use of authentication with user [%s].', $user));

        $this->auth = array(
            'user' => $user,
            'password' => $password
        );

        return $this;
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
    public function useProxy(string $host, string $port, string $user, string $password, string $authScheme = HTTP_Request2::AUTH_DIGEST): self
    {
        $this->log(sprintf('Enabling use of the proxy [%s].', $host));

        $validAuths = array(HTTP_Request2::AUTH_BASIC, HTTP_Request2::AUTH_DIGEST);

        if (!in_array($authScheme, $validAuths, true)) {
            $ex = new ConnectorException(
                $this->connector,
                'Invalid authentication scheme',
                sprintf(
                    'The authentication scheme [%s] is not valid. Valid schemes are: [%s]',
                    $authScheme,
                    implode(', ', $validAuths)
                ),
                self::ERROR_INVALID_AUTH_SCHEME
            );

            $ex->setRequest($this);

            throw $ex;
        }

        $this->proxyConfig = array(
            'proxy_host' => $host,
            'proxy_port' => $port,
            'proxy_user' => $user,
            'proxy_password' => $password,
            'proxy_auth_scheme' => $authScheme
        );

        return $this;
    }

    /**
     * The base URL as specified as target URL for the request. Can contain
     * parameters if they were included.
     *
     * @return string
     */
    public function getBaseURL(): string
    {
        return $this->url;
    }

    /**
     * Retrieves the full request URL including all GET request parameters.
     *
     * @return string
     * @throws ConnectorException
     */
    public function getRequestURL(): string
    {
        return $this->buildURL();
    }

    /**
     * Gets the request instance (available after sending a request).
     * @return HTTP_Request2|NULL
     */
    public function getRequest(): ?HTTP_Request2
    {
        return $this->request;
    }

    /**
     * Ensures a send was attempted, even if it ended in a transport
     * failure and no response is available.
     *
     * @throws ConnectorException
     */
    protected function requireSendAttempted(): void
    {
        if ($this->sendAttempted) {
            return;
        }

        $ex = new ConnectorException(
            $this->connector,
            'No request sent yet',
            'Cannot access some information before the request has been sent using the [getData] method.',
            self::ERROR_NO_REQUEST_SENT_YET
        );

        $ex->setRequest($this);

        throw $ex;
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
        $this->requireSendAttempted();

        return $this->timeTaken;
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

        if (!HTTPMethod::isSupported($method)) {
            $ex = new ConnectorException(
                $this->connector,
                sprintf('Invalid request method [%s]', $method),
                sprintf(
                    'The method [%s] is not a valid request method. Valid methods are [%s].',
                    $method,
                    implode(', ', HTTPMethod::getAll())
                ),
                self::ERROR_INVALID_METHOD
            );

            $ex->setRequest($this);

            throw $ex;
        }

        $this->HTTPMethod = $method;
        return $this;
    }

    /**
     * @return $this
     * @throws Application_Exception
     */
    public function makeGET(): self
    {
        return $this->setHTTPMethod(HTTPMethod::GET);
    }

    /**
     * @return $this
     * @throws ConnectorException
     */
    public function makeHEAD(): self
    {
        return $this->setHTTPMethod(HTTPMethod::HEAD);
    }

    /**
     * @return $this
     * @throws ConnectorException
     */
    public function makePOST(): self
    {
        return $this->setHTTPMethod(HTTPMethod::POST);
    }

    /**
     * @return $this
     * @throws ConnectorException
     */
    public function makePUT(): self
    {
        return $this->setHTTPMethod(HTTPMethod::PUT);
    }

    /**
     * @return $this
     * @throws ConnectorException
     */
    public function makePATCH(): self
    {
        return $this->setHTTPMethod(HTTPMethod::PATCH);
    }

    /**
     * @return $this
     * @throws ConnectorException
     */
    public function makeDELETE(): self
    {
        return $this->setHTTPMethod(HTTPMethod::DELETE);
    }

    public function isPOST(): bool
    {
        return $this->isHTTPMethod(HTTPMethod::POST);
    }

    public function isPUT(): bool
    {
        return $this->isHTTPMethod(HTTPMethod::PUT);
    }

    public function isGET(): bool
    {
        return $this->isHTTPMethod(HTTPMethod::GET);
    }

    public function isHEAD(): bool
    {
        return $this->isHTTPMethod(HTTPMethod::HEAD);
    }

    public function isPATCH(): bool
    {
        return $this->isHTTPMethod(HTTPMethod::PATCH);
    }

    public function isDELETE(): bool
    {
        return $this->isHTTPMethod(HTTPMethod::DELETE);
    }

    public function isHTTPMethod(string $method): bool
    {
        return $this->HTTPMethod === $method;
    }

    public function getPayload(): array
    {
        return array_merge($this->getData, $this->postData);
    }

    public function getHTTPMethod(): string
    {
        return $this->HTTPMethod;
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
        $this->timeoutSeconds = $seconds;
        return $this;
    }

    /**
     * Sets the body of the request to send.
     *
     * @param string $content
     * @return $this
     */
    public function setBody(string $content): self
    {
        $this->body = $content;

        return $this;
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
        if ($json instanceof ArrayDataCollection) {
            $json = JSONConverter::var2json($json->getData());
        } else if (is_array($json)) {
            $json = JSONConverter::var2json($json);
        }

        return $this
            ->setBody($json)
            ->setContentType('application/json; charset=utf-8');
    }

    /**
     * @param string $mime
     * @return $this
     */
    public function setContentType(string $mime): self
    {
        return $this->setHeader('Content-Type', $mime);
    }

    public const string AUTH_SCHEME_BASIC = 'Basic';
    public const string AUTH_SCHEME_DIGEST = 'Digest';

    /**
     * Sets the `Authorization` request header.
     *
     * @param string $scheme The auth scheme to use, e.g. {@see self::AUTH_SCHEME_BASIC} or {@see self::AUTH_SCHEME_DIGEST}.
     * @param string $value The value matching the selected auth scheme.
     * @return $this
     */
    public function setAuthorization(string $scheme, string $value): self
    {
        return $this->setHeader('Authorization', $scheme . ' ' . $value);
    }

    /**
     * Gives the request the <code>multipart/form-data</code>
     * content type for file uploads.
     *
     * @return $this
     */
    public function makeMultipart(): self
    {
        return $this->setContentType('multipart/form-data; boundary=' . $this->getBoundary());
    }

    /**
     * @return array<string,string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Retrieves the string that is used to separate mime boundaries.
     *
     * @return string
     */
    public function getBoundary(): string
    {
        return md5('connectors-multipart-request-boundary');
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
        $this->headers[$name] = $value;

        return $this;
    }

    public function getCache(): RequestCache
    {
        return $this->cache;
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
        $this->liveInSimulation = $enabled;

        return $this;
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
        return $this->liveInSimulation || $this->connector->isLiveRequestsEnabled();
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
        $url = $this->buildURL();

        $this->log(sprintf('Fetching data for URL: [%s].', $url));

        $this->handleRequestStarted();

        // Bypass the request entirely if the cache is valid.
        if ($this->cache->isValid()) {
            $this->log('Cache | Cache is valid, fetching cached response.');

            $response = $this->cache->fetchResponse();
            if ($response !== null) {
                return $response;
            }

            $this->log('Cache | No response returned, must have been invalid.');
        }

        $this->log('Cache is not valid, fetching live data.');

        $request = $this->createRequest();

        if (!$this->isLiveRequest()) {
            $result = $this->simulateResponse($request);
        } else {
            $result = $this->sendLive($request);
        }

        $this->handleRequestCompleted();

        $response = $this->createResponse($result);

        // Store the response in the cache, if applicable.
        $this->cache->storeResponse($response);

        return $response;
    }

    /**
     * Sends the request through the transport layer, translating
     * transport-level failures into a {@see ConnectorException} so
     * callers only ever have to handle a single exception type for
     * a failed send - as opposed to the raw PEAR exceptions
     * `HTTP_Request2` itself throws.
     *
     * Every `HTTP_Request2_Exception` is wrapped, except for
     * `HTTP_Request2_LogicException` and `HTTP_Request2_NotImplementedException`:
     * those (and any other throwable) propagate unchanged, since they
     * indicate a misuse of the `HTTP_Request2` API rather than a failure
     * of the transport itself (e.g. an unreachable host, a malformed
     * response or a truncated transfer).
     *
     * @param HTTP_Request2 $request
     * @return HTTP_Request2_Response
     *
     * @throws ConnectorException
     * @throws HTTP_Request2_LogicException
     * @throws HTTP_Request2_NotImplementedException
     */
    private function sendLive(HTTP_Request2 $request): HTTP_Request2_Response
    {
        $this->log('Sending the live request.');

        try {
            return $this->executeHTTPRequest($request);
        } catch (HTTP_Request2_LogicException|HTTP_Request2_NotImplementedException $e) {
            // API misuse, not a transport failure: propagate unchanged.
            throw $e;
        } catch (HTTP_Request2_Exception $e) {
            // Connection and message exceptions, as well as any other
            // transport failure outside PEAR's error map (e.g. a
            // truncated transfer, which raises the plain base class).
            // The time taken must still be recorded for a failed
            // request, since getData() never reaches its own call
            // to handleRequestCompleted() once this exception is
            // thrown.
            $this->handleRequestCompleted();

            $ex = new ConnectorException(
                $this->connector,
                'Transport failure while sending the request.',
                sprintf(
                    'The HTTP transport layer failed to send the request.' . PHP_EOL .
                    'URL: [%s].' . PHP_EOL .
                    'Method: [%s].' . PHP_EOL .
                    'Timeout: [%s] seconds.' . PHP_EOL .
                    'Time taken: [%s] seconds.' . PHP_EOL .
                    'Original error message: [%s].',
                    $request->getUrl()->getURL(),
                    $this->HTTPMethod,
                    $this->timeoutSeconds,
                    number_format($this->timeTaken, 4),
                    $e->getMessage()
                ),
                self::ERROR_TRANSPORT_FAILURE,
                $e
            );

            $ex->setRequest($this);

            throw $ex;
        }
    }

    /**
     * Executes the HTTP request and returns the raw response.
     * This is an overridable seam: test doubles can override it
     * to record the request that would have been sent, and/or
     * return a canned response or throw a configured exception,
     * without ever hitting the network.
     *
     * @param HTTP_Request2 $request
     * @return HTTP_Request2_Response
     *
     * @throws HTTP_Request2_Exception
     * @throws HTTP_Request2_LogicException
     */
    protected function executeHTTPRequest(HTTP_Request2 $request): HTTP_Request2_Response
    {
        return $request->send();
    }

    /**
     * Creates a dummy response that matches a valid response code
     * for the specified request method.
     *
     * @param HTTP_Request2 $request
     * @return HTTP_Request2_Response
     * @throws HTTP_Request2_MessageException
     */
    protected function simulateResponse(HTTP_Request2 $request): HTTP_Request2_Response
    {
        $this->log('Simulation mode | Creating a simulated response.');

        $codes = $this->getExpectedResponseCodes();
        $responseCode = $codes[0];

        return new HTTP_Request2_Response(
            'HTTP/1.0 ' . $responseCode . ' Simulation OK',
            true,
            $request->getUrl()->getURL()
        );
    }

    protected function handleRequestStarted(): void
    {
        $this->timeStart = microtime(true);
    }

    protected function handleRequestCompleted(): void
    {
        $end = microtime(true);

        $this->timeTaken = $end - $this->timeStart;
        $this->sendAttempted = true;

        $this->log(sprintf('Time taken: [%s].', number_format($this->timeTaken, 4)));
    }

    /**
     * Builds the full URL for the request, appending any
     * GET variables that may have been added.
     *
     * @return string
     * @throws ConnectorException If the URL is invalid.
     */
    protected function buildURL(): string
    {
        $url = $this->url;
        $getData = $this->getData;

        if (empty($getData)) {
            return $url;
        }

        $info = parseURL($url);

        foreach ($this->getData as $name => $value) {
            $info->setParam($name, $value);
        }

        return $info->getNormalized();
    }

    /**
     * Creates a connector response instance from an HTTP_Request2
     * response object.
     *
     * @param HTTP_Request2_Response $response
     * @return ConnectorResponse
     * @throws ConnectorException If the response code is not valid for the type of HTTP method.
     */
    protected function createResponse(HTTP_Request2_Response $response): ConnectorResponse
    {
        if (!$this->isValidResponseCode($response->getStatus())) {
            throw $this->createResponseException($response);
        }

        $this->response = new ConnectorResponse($this, $response);

        return $this->response;
    }

    private function createResponseException(HTTP_Request2_Response $response): ConnectorException
    {
        $body = $response->getBody();

        $ex = new ConnectorException(
            $this->connector,
            'Remote API request failed, invalid response code.',
            sprintf(
                'Got response code [%s], valid response codes are [%s].' . PHP_EOL .
                'Response message is [%s].' . PHP_EOL .
                'Accessed from API endpoint at [%s].' . PHP_EOL .
                'Response body (%s characters):' . PHP_EOL .
                '%s',
                $response->getStatus(),
                implode(', ', $this->getExpectedResponseCodes()),
                $response->getReasonPhrase(),
                $response->getEffectiveUrl(),
                strlen($body),
                $body
            ),
            self::ERROR_REQUEST_FAILED
        );

        $ex->setResponse($response);
        $ex->setRequest($this);

        return $ex;
    }

    public const string ADAPTER_CURL = 'curl';
    public const string ADAPTER_SOCKETS = 'socket';

    /**
     * @var array<string,string>
     */
    public const array ADAPTER_CLASSES = array(
        self::ADAPTER_CURL => CurlAdapter::class,
        self::ADAPTER_SOCKETS => HTTP_Request2_Adapter_Socket::class
    );

    private string $adapter = self::ADAPTER_CURL;

    /**
     * @return $this
     */
    public function useCURL(): self
    {
        return $this->setAdapter(self::ADAPTER_CURL);
    }

    /**
     * @return $this
     */
    public function useSockets(): self
    {
        return $this->setAdapter(self::ADAPTER_SOCKETS);
    }

    /**
     * @param string $adapter
     * @return $this
     */
    public function setAdapter(string $adapter): self
    {
        $this->adapter = $adapter;
        return $this;
    }

    /**
     * Creates and configures the HTTP request instance used
     * to send the request.
     *
     * @return HTTP_Request2
     * @throws ConnectorException
     * @throws HTTP_Request2_LogicException
     */
    protected function createRequest(): HTTP_Request2
    {
        $this->log('Creating and configuring request.');
        $this->log(sprintf('HTTP request method: [%s].', $this->HTTPMethod));
        $this->log(sprintf('Simulation mode: [%s]', bool2string($this->connector->isSimulationEnabled())));
        $this->log(sprintf('Live-in-simulation flag: [%s] (set via setLiveInSimulation()).', bool2string($this->liveInSimulation)));
        $this->log(sprintf('Live requests: [%s] (turn on in simulation mode with parameter live-requests=yes, or setLiveInSimulation()).', bool2string($this->isLiveRequest())));

        $req = new HTTP_Request2($this->buildURL(), $this->HTTPMethod);
        $this->configureAdapter($req);

        if (!empty($this->headers)) {
            foreach ($this->headers as $name => $value) {
                $req->setHeader($name, $value);

                $this->log(sprintf(
                    'Using header [%s] with value [%s].',
                    $name,
                    $value
                ));
            }
        }

        if ($this->timeoutSeconds > 0) {
            $this->log(sprintf(
                'Timeout is set to %s seconds (%s).',
                $this->timeoutSeconds,
                ConvertHelper::time2string($this->timeoutSeconds)
            ));

            $req->setConfig('timeout', $this->timeoutSeconds);
        }

        if (HTTPMethod::allowsBody($this->HTTPMethod)) {
            $totalSize = 0;

            if (!empty($this->postData)) {
                $this->requireNoBodyConflict();

                if ($this->HTTPMethod === HTTP_Request2::METHOD_POST) {
                    foreach ($this->postData as $param => $value) {
                        $req->addPostParameter($param, $value);
                    }
                } else {
                    // HTTP_Request2 only encodes post parameters for POST
                    // requests, so for the other methods the form data is
                    // encoded into the body here.
                    $this->applyFormDataAsBody($req);
                }

                $dataSize = strlen(serialize($this->postData));
                $totalSize += $dataSize;

                $this->log(sprintf('Also sending data keys in the body: [%s].', implode(', ', array_keys($this->postData))));
                $this->log(sprintf('Body data length: [%s] characters (approximate).', number_format($dataSize, 0, '.', ' ')));
            }

            if ($this->body !== '') {
                $req->setBody($this->body);

                $bodySize = strlen($this->body);
                $totalSize += $bodySize;

                $this->log('Also sending a body.');
                $this->log(sprintf('Body length: [%s] characters.', number_format($bodySize, 0, '.', ' ')));
            }

            $this->log(sprintf(
                'Body total size: [%s] characters (~%s) (approximate)',
                number_format($totalSize, 0, '.', ' '),
                ConvertHelper::bytes2readable($totalSize)
            ));

            $this->log('Body maximum size: [%s]', ini_get('post_max_size'));
        }

        // when not in a development environment, make sure
        // we use the proxy to connect to the target URL.
        if (isset($this->proxyConfig) && !Application::isDevelEnvironment()) {
            $req->setConfig($this->proxyConfig);

            $this->log(sprintf('Proxy is enabled via host [%s].', $this->proxyConfig['proxy_host']));
        }

        if (isset($this->auth)) {
            $req->setAuth($this->auth['user'], $this->auth['password']);

            $this->log(sprintf('Using authentication with user [%s].', $this->auth['user']));
        }

        $this->request = $req;

        return $req;
    }

    /**
     * Encodes the form data as an URL-encoded body for request methods
     * other than POST (PUT, PATCH, DELETE).
     *
     * Only an absent content type or `application/x-www-form-urlencoded`
     * is accepted, as any other encoding (e.g. multipart) cannot be honoured.
     *
     * @param HTTP_Request2 $req
     * @return void
     * @throws ConnectorException {@see self::ERROR_FORM_DATA_CONTENT_TYPE_MISMATCH}
     */
    private function applyFormDataAsBody(HTTP_Request2 $req): void
    {
        $contentType = (string)($req->getHeaders()['content-type'] ?? '');

        if ($contentType !== '') {
            $mediaType = MediaType::essence($contentType);

            if ($mediaType !== 'application/x-www-form-urlencoded') {
                throw new ConnectorException(
                    $this->connector,
                    'Form data for PUT, PATCH and DELETE is sent URL-encoded.',
                    sprintf(
                        'The [%s] request has form data but the content type [%s]. ' .
                        'Form data can only be sent as [application/x-www-form-urlencoded]; ' .
                        'use setBody() to send other encodings.',
                        $this->HTTPMethod,
                        $contentType
                    ),
                    self::ERROR_FORM_DATA_CONTENT_TYPE_MISMATCH
                );
            }
        }

        $req->setBody(http_build_query($this->postData, '', '&'));

        if (empty($req->getHeaders()['content-type'])) {
            $req->setHeader('content-type', 'application/x-www-form-urlencoded');
        }
    }

    /**
     * Form data and an explicit body are mutually exclusive: HTTP_Request2
     * would silently discard one of them.
     *
     * @return void
     * @throws ConnectorException
     */
    private function requireNoBodyConflict(): void
    {
        if ($this->body !== '') {
            throw new ConnectorException(
                $this->connector,
                'Cannot combine form data with an explicit body.',
                sprintf(
                    'The [%s] request has both form data (keys: [%s]) and an explicit body. ' .
                    'Only one of them can be sent as the request body.',
                    $this->HTTPMethod,
                    implode(', ', array_keys($this->postData))
                ),
                self::ERROR_POST_DATA_AND_BODY_CONFLICT
            );
        }
    }

    private function configureAdapter(HTTP_Request2 $req): void
    {
        $this->log('Using the adapter [%s] for the request.', $this->adapter);

        $adapterClass = self::ADAPTER_CLASSES[$this->adapter] ?? self::ADAPTER_CLASSES[self::ADAPTER_CURL];

        // HTTP_Request2::setAdapter() mangles any class name it is
        // given as a string that is not yet loaded and has no
        // underscore in its name (as is the case for a namespaced
        // class, e.g. CurlAdapter::class): it prepends its own
        // "HTTP_Request2_Adapter_" prefix, assuming an un-namespaced
        // PEAR-style short adapter name was passed (e.g. "curl").
        // Instantiating the adapter here instead of passing its class
        // name sidesteps that logic entirely, and triggers the
        // autoloader for the namespaced class in the process.
        $req->setAdapter(new $adapterClass());

        $req->setConfig('follow_redirects', true);

        $this->tlsSettings->applyTo($req, $this->connector);

        $this->log($this->tlsSettings->describe());

        if(!$this->tlsSettings->isVerificationEnabled()) {
            $this->log(TLSSettings::WARNING_VERIFICATION_DISABLED);
        }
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
        $this->tlsSettings->setVerify($enabled);

        return $this;
    }

    /**
     * Clears the override set via {@see self::setTLSVerification()},
     * restoring the application setting.
     *
     * @return $this
     */
    public function resetTLSVerification(): self
    {
        $this->tlsSettings->setVerify(null);

        return $this;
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
        $this->tlsSettings->setCAFile($path);

        return $this;
    }

    /**
     * Clears the override set via {@see self::setTLSCAFile()}.
     *
     * @return $this
     */
    public function resetTLSCAFile(): self
    {
        $this->tlsSettings->setCAFile(null);

        return $this;
    }

    /**
     * Creates the TLS settings of this request. This is the single place
     * where the production TLS wiring is decided, and the seam for
     * subclasses and tests: overrides should wrap the settings of, or
     * call, the parent implementation.
     *
     * @return TLSSettings
     */
    protected function createTLSSettings(): TLSSettings
    {
        return new TLSSettings(null, null, new KillSwitchTLSDefaults(new AppConfigTLSDefaults()));
    }

    public function getTLSSettings(): TLSSettings
    {
        return $this->tlsSettings;
    }

    /**
     * Valid HTTP response codes by request method. Empty by
     * default: this is an override seam for subclasses, used
     * only when a method's defaults need to deviate from
     * {@see HTTPMethod::getDefaultSuccessCodes()}. Excluded from the
     * identity: the effective expected codes are added as a derived fact.
     *
     * @var array<string,array<int,int>>
     */
    #[ExcludeFromCacheHash]
    protected array $codesByMethod = array();

    /**
     * Per-request override of the expected response codes, set
     * via {@see self::setExpectedResponseCodes()}. Takes precedence
     * over {@see self::$codesByMethod} and the registry defaults
     * when set; `null` means no override is active. Excluded from the
     * identity: only the effective codes enter it, as a derived fact.
     *
     * @var int[]|NULL
     */
    #[ExcludeFromCacheHash]
    private ?array $expectedResponseCodes = null;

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
        $this->expectedResponseCodes = array_merge(array($code), $moreCodes);

        return $this;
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
        $this->expectedResponseCodes = null;

        return $this;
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
        if ($this->expectedResponseCodes !== null) {
            return $this->expectedResponseCodes;
        }

        return $this->getCodesByMethod($this->HTTPMethod);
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
        return $this->expectedResponseCodes;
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
        $codes = $this->getExpectedResponseCodes();

        return in_array($code, $codes);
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
        if (isset($this->codesByMethod[$method])) {
            return $this->codesByMethod[$method];
        }

        return HTTPMethod::getDefaultSuccessCodes($method);
    }

    public function getConnector(): ConnectorInterface
    {
        return $this->connector;
    }

    public function getLogIdentifier(): string
    {
        return sprintf(
            'Connector [%s] | Request',
            $this->connector->getID()
        );
    }

    /**
     * @param string $name
     * @param mixed $value
     * @return $this
     * @throws ConnectorException
     */
    public function setPOSTData(string $name, mixed $value): self
    {
        if (empty($value) && $value !== '0' && $value !== 0 && $value !== false) {
            return $this;
        }

        if (!is_string($value) && !is_numeric($value)) {
            $ex = new ConnectorException(
                $this->connector,
                'Invalid data value',
                sprintf(
                    'The data key value [%s] must be a string or a number. Complex types like [%s] cannot be used.',
                    $name,
                    gettype($value)
                ),
                self::ERROR_INVALID_DATA_VALUE
            );

            $ex->setRequest($this);

            throw $ex;
        }

        $this->postData[$name] = (string)$value;
        return $this;
    }

    /**
     * @param array<int|string,mixed>|ArrayDataCollection $params
     * @return $this
     * @throws ConnectorException
     */
    public function setPOSTParams(array|ArrayDataCollection $params): self
    {
        if ($params instanceof ArrayDataCollection) {
            $params = $params->getData();
        }

        foreach ($params as $name => $value) {
            $this->setPOSTData($name, $value);
        }

        return $this;
    }

    /**
     * @return array<string,string>
     */
    public function getGetData(): array
    {
        return $this->getData;
    }

    /**
     * Retrieves the data to be sent via post, if any.
     * @return array<string,string>
     */
    public function getPostData(): array
    {
        return $this->postData;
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
        if (!is_string($value) && !is_numeric($value)) {
            $ex = new ConnectorException(
                $this->connector,
                'Invalid data value',
                sprintf(
                    'The data key value [%s] must be a string or a number. Complex types like [%s] cannot be used.',
                    $name,
                    gettype($value)
                ),
                self::ERROR_INVALID_DATA_VALUE
            );

            $ex->setRequest($this);

            throw $ex;
        }

        $this->getData[$name] = (string)$value;
        return $this;
    }

    public function getBody(): string
    {
        if (isset($this->request)) {
            return (string)$this->request->getBody();
        }

        return '';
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
        return $this->body;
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
        $this->cache->setEnabled($enabled, $durationSeconds);
        return $this;
    }

    public function getCacheHash(): string
    {
        return md5(serialize($this->getHashData()));
    }

    /**
     * Collects all internal data relevant to identify individual
     * requests to create a hash for caching purposes.
     *
     * The data is derived by {@see RequestCacheIdentity}: all properties
     * of the class chain take part unless marked with
     * {@see ExcludeFromCacheHash}. The facts below are added because they
     * are not (or not only) plain property values:
     *
     * - Live state: a simulated response must never satisfy a live request.
     * - Connector class: connectors may implement a request differently.
     * - Effective expected response codes: getData() returns a cached
     *   response without re-validating its status against the codes
     *   currently in force, so a request requiring exactly 201 must not
     *   receive a 200 cached by a request with looser defaults.
     * - The {@see self::_getHashData()} hook of subclasses.
     *
     * @return array<string,mixed>
     * @throws ConnectorsException {@see RequestCacheIdentity::ERROR_UNHASHABLE_PROPERTY}
     */
    protected function getHashData(): array
    {
        $codes = $this->getExpectedResponseCodes();
        sort($codes);

        return RequestCacheIdentity::collect(
            $this,
            array(
                'live' => $this->isLiveRequest(),
                'connector' => get_class($this->connector),
                'expectedCodes' => $codes,
                'hook' => $this->_getHashData()
            )
        );
    }

    /**
     * Optional hook for subclasses to add data to the cache identity
     * that is not held in a property.
     *
     * @return array<int|string,mixed>
     */
    protected function _getHashData(): array
    {
        return array();
    }


    /**
     * @return int Timeout duration in seconds.
     */
    public function getTimeout(): int
    {
        return $this->timeoutSeconds;
    }
}
