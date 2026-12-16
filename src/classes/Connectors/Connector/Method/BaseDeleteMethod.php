<?php
/**
 * File containing the {@see BaseDeleteMethod} class.
 *
 * @package Connectors
 * @see BaseDeleteMethod
 */

declare(strict_types=1);

namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod;
use HTTP_Request2;

/**
 * Base class for POST API methods.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BaseDeleteMethod extends BaseConnectorMethod
{
    public function getHTTPMethod() : string
    {
        return HTTP_Request2::METHOD_DELETE;
    }
}
