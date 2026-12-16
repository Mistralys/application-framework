<?php
/**
 * @package Connectors
 * @subpackage Request
 */

declare(strict_types=1);

namespace Connectors\Request;

/**
 * Implemented by objects held in request properties that know which of
 * their data identifies a request: the cache identity uses the returned
 * data instead of rejecting the object as unhashable.
 *
 * @package Connectors
 * @subpackage Request
 * @see RequestCacheIdentity
 */
interface CacheHashSourceInterface
{
    /**
     * @return array<int|string,mixed> Hashable data: scalars, null and arrays of those.
     */
    public function getHashData() : array;
}
