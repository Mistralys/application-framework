<?php
/**
 * @package TestDriver
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace TestDriver\Connectors;

use Connectors\Connectors;

/**
 * Test-only subclass that exposes the connector factory's protected
 * instance cache to the tests.
 *
 * @package TestDriver
 * @subpackage Connectors
 */
final class InspectableConnectors extends Connectors
{
    /**
     * Test-only reader: the number of connector instances currently cached.
     *
     * @return int
     */
    public static function countCachedInstances() : int
    {
        return count(self::$connectors);
    }
}
