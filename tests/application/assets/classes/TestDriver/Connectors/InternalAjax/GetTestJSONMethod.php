<?php
/**
 * @package TestDriver
 * @subpackage AJAX
 */

declare(strict_types=1);

namespace TestDriver\Connectors\InternalAjax;

use Connectors\Connector\Method\BaseGetMethod;
use Connectors\Response\ConnectorResponse;
use TestDriver\AjaxMethods\AjaxGetTestJSON;

/**
 * Test connector method to fetch the response from
 * the AJAX method {@see AjaxGetTestJSON}.
 *
 * @package TestDriver
 * @subpackage AJAX
 */
class GetTestJSONMethod extends BaseGetMethod
{
    public const string REQUEST_METHOD_NAME = 'GetTestJSON';

    public function getID(): string
    {
        return self::REQUEST_METHOD_NAME;
    }

    public function unknownMethod() : ConnectorResponse
    {
        return $this->createMethodRequest('UnknownMethod')->getData();
    }

    public function knownMethod() : ConnectorResponse
    {
        return $this->createMethodRequest(AjaxGetTestJSON::METHOD_NAME)->getData();
    }
}
