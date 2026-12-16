<?php
/**
 * @package Connectors
 * @subpackage Request
 */

declare(strict_types=1);

namespace Connectors\Request\Attributes;

use Attribute;

/**
 * Marks a request property as not being part of the request's cache
 * identity. All other non-static properties of a request, across its
 * whole class chain, are included in the cache hash by default.
 *
 * Use it for runtime state that does not describe the request (timers,
 * responses, caches), and for object-typed properties that cannot be
 * hashed. For the latter, implementing {@see \Connectors\Request\CacheHashSourceInterface}
 * on the object is the alternative.
 *
 * @package Connectors
 * @subpackage Request
 * @see \Connectors\Request\RequestCacheIdentity
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class ExcludeFromCacheHash
{
}
