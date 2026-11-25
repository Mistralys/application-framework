<?php

declare(strict_types=1);

namespace AppFrameworkTestClasses\Traits;

use Application\Ajax\AjaxMethodInterface;
use Application_AjaxMethod;
use AppUtils\ConvertHelper\JSONConverter;
use Connectors\Response\ConnectorResponse;

trait ConnectorTestTrait
{
    public function assertResponseIsError(ConnectorResponse $response): void
    {
        $this->assertTrue($response->isError());
        $this->assertResponseHasState($response, AjaxMethodInterface::STATE_ERROR);
    }

    public function assertResponseIsSuccess(ConnectorResponse $response): void
    {
        $this->assertFalse($response->isError());
        $this->assertResponseHasState($response, AjaxMethodInterface::STATE_SUCCESS);
    }

    public function assertResponseHasState(ConnectorResponse $response, string $state): void
    {
        $rawData = JSONConverter::json2array($response->getRawJSON());

        $this->assertArrayHasKey(AjaxMethodInterface::PAYLOAD_STATE, $rawData, print_r($rawData, true));
        $this->assertSame($state, $rawData[AjaxMethodInterface::PAYLOAD_STATE]);
    }
}
