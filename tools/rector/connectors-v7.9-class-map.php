<?php
/**
 * Legacy-to-namespaced class map for the Connectors module, introduced
 * in Application Framework version 7.9.
 *
 * This file is the single source of truth for the rename. It is read by
 * the Rector config {@see connectors-v7.9-rename.php} and by the
 * framework's namespace migration guard test.
 *
 * @package Application
 * @subpackage Connectors
 *
 * @return array<string,string> Legacy class name => new fully qualified class name.
 */

declare(strict_types=1);

return array(
    'Connectors' => 'Connectors\Connectors',
    'Connectors_Request' => 'Connectors\Request\BaseRequest',
    'Connectors_Request_Method' => 'Connectors\Request\MethodRequest',
    'Connectors_Request_URL' => 'Connectors\Request\URLRequest',
    'Connectors_Request_Cache' => 'Connectors\Request\RequestCache',
    'Connectors_Response' => 'Connectors\Response\ConnectorResponse',
    'Connectors_ResponseCode' => 'Connectors\Response\ResponseCode',
    'Connectors_Connector_Method_Get' => 'Connectors\Connector\Method\BaseGetMethod',
    'Connectors_Connector_Method_Post' => 'Connectors\Connector\Method\BasePostMethod',
    'Connectors_Connector_Method_Put' => 'Connectors\Connector\Method\BasePutMethod',
    'Connectors_Connector_Method_Delete' => 'Connectors\Connector\Method\BaseDeleteMethod',
);
