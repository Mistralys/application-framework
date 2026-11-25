<?php
/**
 * File containing the {@see BaseGetMethod} class.
 * 
 * @package Connectors
 * @see BaseGetMethod
 */

declare(strict_types=1);

namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod;
use HTTP_Request2;

/**
 * Base class for GET API methods.
 *  
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseGetMethod extends BaseConnectorMethod
{
    public function getHTTPMethod() : string
    {
        return HTTP_Request2::METHOD_GET;
    }
}
