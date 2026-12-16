<?php
/**
 * @package TestDriver
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace TestDriver\Connectors;

use Connectors\Connector\BaseConnector;

/**
 * Test connector that takes a constructor argument, used to verify
 * that the connector factory passes arguments through and caches
 * instances per argument set.
 *
 * @package TestDriver
 * @subpackage Connectors
 */
final class ParameterizedConnector extends BaseConnector
{
    private string $label;

    public function __construct(string $label)
    {
        $this->label = $label;

        parent::__construct();
    }

    public function getLabel() : string
    {
        return $this->label;
    }

    protected function checkRequirements() : void
    {
    }

    public function getURL() : string
    {
        return '';
    }
}
