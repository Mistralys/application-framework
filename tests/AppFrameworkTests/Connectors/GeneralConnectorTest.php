<?php

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppFrameworkTestClasses\ApplicationTestCase;
use AppUtils\ClassHelper\ClassNotExistsException;
use Connectors\Connectors;
use Connectors\Request\HTTPMethod;
use TestDriver\Connectors\InternalAjaxConnector;

final class GeneralConnectorTest extends ApplicationTestCase
{
    public function test_connectorExists() : void
    {
        $this->assertTrue(Connectors::connectorExists(InternalAjaxConnector::class));
    }

    public function test_connectorNotExists() : void
    {
        $this->assertFalse(Connectors::connectorExists('UnknownConnector'));
    }

    public function test_connectorExistsWithLegacyNaming() : void
    {
        $this->assertTrue(Connectors::connectorExists('LegacyNamingConnector'));
    }

    public function test_createConnectorWithLegacyShortID() : void
    {
        $connector = Connectors::createConnector('LegacyNamingConnector');

        $this->assertInstanceOf(\Connectors_Connector_LegacyNamingConnector::class, $connector);
        $this->assertSame($connector, Connectors::createConnector('LegacyNamingConnector'));
    }

    public function test_createConnectorShortIDAndClassNameShareInstance() : void
    {
        $this->assertSame(
            Connectors::createConnector('LegacyNamingConnector'),
            Connectors::createConnector(\Connectors_Connector_LegacyNamingConnector::class)
        );
    }

    public function test_createConnectorUnknownShortIDThrows() : void
    {
        $this->expectException(ClassNotExistsException::class);

        Connectors::createConnector('UnknownConnector');
    }

    public function test_connectorExistsRejectsNonConnectorClass() : void
    {
        $this->assertFalse(Connectors::connectorExists(HTTPMethod::class));
    }
}
