<?php
/**
 * File containing the {@see MethodRequest} class.
 *
 * @package Connectors
 * @see MethodRequest
 */

declare(strict_types=1);

namespace Connectors\Request;

use Application_Exception;
use Application_Localization;
use Connectors\Connector\ConnectorException;
use Connectors\Connector\ConnectorInterface;
use Connectors\Headers\HTTPHeadersBasket;
use Connectors\Response\ConnectorResponse;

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
    protected string $method;
    protected string $methodVar = 'method';

    /**
     * @param ConnectorInterface $connector
     * @param string $url The URL to the API endpoint
     * @param string $method The API method to call
     * @param array<string,string> $postData POST parameters to send with the request
     * @param array<string,string> $getData GET parameters to append to the request URL
     *
     * @throws Application_Exception
     * @throws ConnectorException
     */
    public function __construct(ConnectorInterface $connector, string $url, string $method, array $postData = array(), array $getData = array(), ?string $id=null)
    {
        parent::__construct($connector, $url, $postData, $getData, $id);

        $this->method = $method;
    }

    /**
     * @return string
     */
    public function getMethod() : string
    {
        return $this->method;
    }

    /**
     * @param string $varName
     * @return $this
     */
    public function setMethodVar(string $varName) : self
    {
        $this->methodVar = $varName;
        return $this;
    }

    /**
     * @return string
     */
    public function getMethodVar() : string
    {
        return $this->methodVar;
    }


    public function getData() : ConnectorResponse
    {
        $this->log(sprintf('Method: [%s]', $this->method));
        
        $this->setGETData($this->methodVar, $this->method);
        $this->setGETData(Application_Localization::REQUEST_PARAM_CONTENT_LOCALE, 'de_DE');
        $this->setGETData(Application_Localization::REQUEST_PARAM_APPLICATION_LOCALE, 'de_DE');
        
        return parent::getData();
    }

    public function setHeaders(?HTTPHeadersBasket $headers) : self
    {
        if($headers === null) {
            return $this;
        }

        foreach($headers->getAll() as $header) {
            $this->setHeader($header->getName(), $header->getValue());
        }

        return $this;
    }

    protected function _getHashData() : array
    {
        return array(
            'method' => $this->method,
            'methodVar' => $this->methodVar
        );
    }
}
