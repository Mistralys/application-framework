<?php
/**
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTestClasses\Connectors;

use Connectors\Request\CacheHashSourceInterface;

/**
 * Object that describes its own cache identity.
 */
class IdentityHashSource implements CacheHashSourceInterface
{
    public function __construct(private string $value)
    {
    }

    public function getHashData() : array
    {
        return array('value' => $this->value);
    }
}
