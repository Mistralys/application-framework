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
use Connectors_Request;
use Connectors_Request_Method;
use Connectors_Request_URL;
use Connectors_Response;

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
    protected ?Connectors_Request_URL $activeRequest = null;
    protected ?Connectors_Response $activeResponse = null;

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
     * {@see \Connectors_Request::setExpectedResponseCodes()} in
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
     * @param Connectors_Request $request
     * @return void
     */
    private function applyExpectedResponseCodes(Connectors_Request $request): void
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
     * @return Connectors_Request_URL
     */
    protected function createRequest(string $endpoint = ''): Connectors_Request_URL
    {
        $request = new Connectors_Request_URL(
            $this->connector,
            $this->connector->getURL() . '/' . $endpoint
        );

        $request->setHTTPMethod($this->getHTTPMethod());

        $this->applyExpectedResponseCodes($request);

        return $request;
    }

    protected function createMethodRequest(string $methodName) : Connectors_Request_Method
    {
        $request = new Connectors_Request_Method(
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
     * @param Connectors_Request_URL $request
     * @return Connectors_Response
     */
    protected function executeRequest(Connectors_Request_URL $request): Connectors_Response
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
     * @return Connectors_Response
     */
    protected function executeRequestByName(string $endpoint): Connectors_Response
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
