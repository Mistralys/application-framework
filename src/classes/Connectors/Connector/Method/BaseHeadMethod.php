<?php
/**
 * File containing the {@see BaseHeadMethod} class.
 * 
 * @package Connectors
 * @see BaseHeadMethod
 */

declare(strict_types=1);

namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod;
use HTTP_Request2;

/**
 * Base class for HEAD API methods.
 *  
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseHeadMethod extends BaseConnectorMethod
{
    public function getHTTPMethod() : string
    {
        return HTTP_Request2::METHOD_HEAD;
    }
}
