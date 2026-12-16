<?php

declare(strict_types=1);

namespace Application\API\Connector;

use Application\Bootstrap\Screen\APIBootstrap;
use AppUtils\ArrayDataCollection;
use AppUtils\ClassHelper;
use Connectors\Connector\BaseConnector;
use Connectors\Connector\ConnectorException;
use Connectors\Connectors;
use Connectors\Headers\HTTPHeadersBasket;

class AppAPIConnector extends BaseConnector
{
    private string $appURL;

    public function __construct(string $appURL)
    {
        $this->appURL = $appURL;
        parent::__construct();
    }

    public static function create(string $appURL) : self
    {
        return ClassHelper::requireObjectInstanceOf(
            self::class,
            Connectors::createConnector(self::class, $appURL)
        );
    }

    protected function checkRequirements(): void
    {
    }

    public function getURL(): string
    {
        return $this->appURL.'/'.APIBootstrap::DISPATCHER;
    }

    /**
     * @param string $methodName
     * @param array<string,mixed>|ArrayDataCollection $params
     * @param HTTPHeadersBasket|null $headers Optional headers to include in the request
     * @return ArrayDataCollection
     * @throws ConnectorException
     */
    public function fetchMethodData(string $methodName, array|ArrayDataCollection $params=array(), ?HTTPHeadersBasket $headers=null) : ArrayDataCollection
    {
        return $this->createAPIMethod()
            ->fetchJSON($methodName, ArrayDataCollection::create($params), $headers);
    }

    private ?AppAPIMethod $apiMethod = null;

    private function createAPIMethod() : AppAPIMethod
    {
        if(!isset($this->apiMethod)) {
            $this->apiMethod = ClassHelper::requireObjectInstanceOf(
                AppAPIMethod::class,
                $this->createMethod(AppAPIMethod::class)
            );
        }

        return $this->apiMethod;
    }
}
