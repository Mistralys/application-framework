<?php
/**
 * File containing the {@see BaseConnectorMethod} class.
 *
 * @package Connectors
 * @see BaseConnectorMethod
 */

declare(strict_types=1);

namespace Connectors\Connector;

use Application_Interfaces_Loggable;
use Application_Traits_Loggable;
use Connectors\Request\BaseRequest;
use Connectors\Request\MethodRequest;
use Connectors\Request\URLRequest;
use Connectors\Response\ConnectorResponse;

/**
 * Base class for connector methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseConnectorMethod implements Application_Interfaces_Loggable
{
    use Application_Traits_Loggable;

    protected ConnectorInterface $connector;
    protected ?URLRequest $activeRequest = null;
    protected ?ConnectorResponse $activeResponse = null;

    public function __construct(ConnectorInterface $connector)
    {
        $this->connector = $connector;
    }

    /**
     * Retrieves the ID of the method.
     * @return string
     */
    public function getID(): string
    {
        return getClassTypeName($this);
    }

    /**
     * Retrieves the type of HTTP method used to communicate with the server.
     * @return string
     */
    abstract public function getHTTPMethod(): string;

    /**
     * Overridable hook for method classes to specify the expected
     * HTTP response codes for requests created by this method class.
     * Empty by default, meaning the request's own defaults (the
     * registry's or an override set on the request class) are used.
     *
     * The codes returned here are applied to the request via
     * {@see BaseRequest::setExpectedResponseCodes()} in
     * {@see self::createRequest()} and {@see self::createMethodRequest()}.
     * A later `setExpectedResponseCodes()` call made directly on the
     * returned request replaces the codes applied here.
     *
     * @return int[]
     */
    protected function getExpectedResponseCodes(): array
    {
        return array();
    }

    /**
     * Applies this method class's {@see self::getExpectedResponseCodes()}
     * hook to the given request, if it returns any codes.
     *
     * @param BaseRequest $request
     * @return void
     */
    private function applyExpectedResponseCodes(BaseRequest $request): void
    {
        $codes = $this->getExpectedResponseCodes();

        if (!empty($codes)) {
            $request->setExpectedResponseCodes(...$codes);
        }
    }

    /**
     * Creates a request instance configured for the type
     * of method.
     *
     * @param string $endpoint The endpoint to call: this is appended to the API URL.
     * @return URLRequest
     */
    protected function createRequest(string $endpoint = ''): URLRequest
    {
        $request = new URLRequest(
            $this->connector,
            $this->connector->getURL() . '/' . $endpoint
        );

        $request->setHTTPMethod($this->getHTTPMethod());

        $this->applyExpectedResponseCodes($request);

        return $request;
    }

    protected function createMethodRequest(string $methodName) : MethodRequest
    {
        $request = new MethodRequest(
            $this->connector,
            $this->connector->getURL(),
            $methodName
        );

        $request->setHTTPMethod($this->getHTTPMethod());

        $this->applyExpectedResponseCodes($request);

        return $request;
    }

    /**
     * Executes the specified request, and returns the response.
     * Stores the request and response internally to be able to
     * access them after the fact.
     *
     * @param URLRequest $request
     * @return ConnectorResponse
     */
    protected function executeRequest(URLRequest $request): ConnectorResponse
    {
        $this->activeRequest = $request;
        $this->activeResponse = $request->getData();

        return $this->activeResponse;
    }

    /**
     * Executes a request for the specified endpoint, creating the
     * request instance automatically. The request cannot be configured
     * further before it is sent - this is meant to be used for requests
     * that have no parameters.
     *
     * @param string $endpoint
     * @return ConnectorResponse
     */
    protected function executeRequestByName(string $endpoint): ConnectorResponse
    {
        $request = $this->createRequest($endpoint);

        return $this->executeRequest($request);
    }

    public function getLogIdentifier(): string
    {
        return sprintf(
            '%s | Method [%s:%s]',
            $this->connector->getLogIdentifier(),
            $this->getHTTPMethod(),
            $this->getID()
        );
    }
}
