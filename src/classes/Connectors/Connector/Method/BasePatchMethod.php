<?php
/**
 * File containing the {@see \Connectors\Connector\Method\BasePatchMethod} class.
 *
 * @package Connectors
 * @see \Connectors\Connector\Method\BasePatchMethod
 */

declare(strict_types=1);

namespace Connectors\Connector\Method;

use Connectors\Connector\BaseConnectorMethod;
use Connectors\Request\HTTPMethod;

/**
 * Base class for PATCH API methods.
 *
 * Unlike its legacy, unnamespaced siblings ({@see \Connectors_Connector_Method_Delete},
 * {@see \Connectors_Connector_Method_Get}, {@see \Connectors_Connector_Method_Post} and
 * {@see \Connectors_Connector_Method_Put}), this class uses the `Connectors\Connector\Method`
 * namespace, following the project's convention of namespacing new classes.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
abstract class BasePatchMethod extends BaseConnectorMethod
{
    public function getHTTPMethod() : string
    {
        return HTTPMethod::PATCH;
    }
}
