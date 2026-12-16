<?php
/**
 * @package Connectors
 */

declare(strict_types=1);

namespace Connectors;

use AppUtils\ClassHelper;
use AppUtils\ClassHelper\ClassNotExistsException;
use AppUtils\ClassHelper\ClassNotImplementsException;
use Connectors\Connector\ConnectorInterface;
use Connectors\Connector\StubConnector;
use Mistralys\VariableHasher\VariableHasher;
use ReflectionClass;

/**
 * External API connectors manager: handles access to
 * connector classes for the available connections to 
 * external applications.
 * 
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class Connectors
{
    public const int ERROR_INVALID_CONNECTOR_TYPE = 100701;

    /**
     * @var array<string,ConnectorInterface>
     */
    protected static array $connectors = array();

    /**
     * Creates/gets the connector of the specified type. The type is
     * the name of the connector file, case-sensitive. Will throw
     * an exception if the type does not exist.
     *
     * Connector instances are cached, so multiple calls with the same
     * arguments will return the same instance. The cache is keyed on the
     * resolved class, so a short ID and the full class name share one
     * instance, as do spelling variants of a class name (letter case,
     * leading backslash).
     *
     * @param string|class-string<ConnectorInterface> $typeOrClass Connector type ID or class name.
     * @param mixed ...$constructorArguments Optional arguments to pass to the connector's constructor.
     * @return ConnectorInterface
     *
     * @throws ClassNotExistsException
     * @throws ClassNotImplementsException
     * @see Connectors::ERROR_INVALID_CONNECTOR_TYPE
     */
    public static function createConnector(string $typeOrClass, ...$constructorArguments) : ConnectorInterface
    {
        // Resolve the class first, so that a short ID and the full class
        // name share one cache entry. An unknown ID throws here, before
        // anything is stored. An existing class name is canonicalized to
        // the declared name, so spelling variants (case, leading
        // backslash) share the instance, too.
        if(class_exists($typeOrClass)) {
            $class = (new ReflectionClass($typeOrClass))->getName();
        } else {
            $class = ClassHelper::requireResolvedClass('Connectors_Connector_' . $typeOrClass);
        }

        $cacheKey = VariableHasher::create($class, $constructorArguments)->getHash();

        if(isset(self::$connectors[$cacheKey]))
        {
            return self::$connectors[$cacheKey];
        }

        $instance = ClassHelper::requireObjectInstanceOf(
            ConnectorInterface::class,
            new $class(...$constructorArguments),
            self::ERROR_INVALID_CONNECTOR_TYPE
        );

        self::$connectors[$cacheKey] = $instance;

        return $instance;
    }

    public static function createStubConnector() : StubConnector
    {
        return ClassHelper::requireObjectInstanceOf(
            StubConnector::class,
            self::createConnector(StubConnector::class)
        );
    }

    /**
     * @param string|class-string<ConnectorInterface> $connectorID
     * @return bool
     */
    public static function connectorExists(string $connectorID) : bool
    {
        if(class_exists($connectorID) && is_a($connectorID, ConnectorInterface::class, true)) {
            return true;
        }

        $class = ClassHelper::resolveClassName('Connectors_Connector_' . $connectorID);

        return $class !== null && class_exists($class) && is_a($class, ConnectorInterface::class, true);
    }
}
