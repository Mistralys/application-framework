<?php

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppFrameworkTestClasses\ApplicationTestCase;
use AppUtils\ClassHelper\ClassNotExistsException;
use Connectors\Connectors;
use Connectors\Request\HTTPMethod;
use TestDriver\Connectors\InspectableConnectors;
use TestDriver\Connectors\InternalAjaxConnector;
use TestDriver\Connectors\ParameterizedConnector;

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

    public function test_createConnectorClassNameSpellingVariantsShareInstance() : void
    {
        // The canonical spelling must come first: the autoloader is
        // case-sensitive, so a differently cased name only resolves
        // once the class has been loaded.
        $canonical = Connectors::createConnector(ParameterizedConnector::class, 'spelling');

        $this->assertSame(
            $canonical,
            Connectors::createConnector('\\' . ParameterizedConnector::class, 'spelling')
        );

        $this->assertSame(
            $canonical,
            Connectors::createConnector(strtoupper(ParameterizedConnector::class), 'spelling')
        );
    }

    public function test_createConnectorDistinctArgumentsYieldDistinctInstances() : void
    {
        $a = Connectors::createConnector(ParameterizedConnector::class, 'a');
        $b = Connectors::createConnector(ParameterizedConnector::class, 'b');

        $this->assertInstanceOf(ParameterizedConnector::class, $a);
        $this->assertInstanceOf(ParameterizedConnector::class, $b);
        $this->assertNotSame($a, $b);
        $this->assertSame('a', $a->getLabel());
        $this->assertSame('b', $b->getLabel());
    }

    public function test_createConnectorUnknownIDLeavesCacheUntouched() : void
    {
        $before = InspectableConnectors::countCachedInstances();

        try {
            Connectors::createConnector('UnknownConnector');
            $this->fail('Expected a ClassNotExistsException.');
        } catch (ClassNotExistsException $e) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame($before, InspectableConnectors::countCachedInstances());
    }

    public function test_connectorExistsRejectsNonConnectorClass() : void
    {
        $this->assertFalse(Connectors::connectorExists(HTTPMethod::class));
    }
}
