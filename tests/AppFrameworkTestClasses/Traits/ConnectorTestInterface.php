<?php

declare(strict_types=1);

namespace AppFrameworkTestClasses\Traits;

use AppFrameworkTestClasses\ApplicationTestCaseInterface;
use Connectors\Response\ConnectorResponse;

interface ConnectorTestInterface extends ApplicationTestCaseInterface
{
    public function assertResponseIsError(ConnectorResponse $response) : void;
    public function assertResponseIsSuccess(ConnectorResponse $response) : void;
    public function assertResponseHasState(ConnectorResponse $response, string $state) : void;
}
