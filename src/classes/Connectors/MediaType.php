<?php
/**
 * @package Connectors
 * @subpackage Utilities
 */

declare(strict_types=1);

namespace Connectors;

/**
 * Helper for working with media types as found in `Content-Type` headers.
 *
 * @package Connectors
 * @subpackage Utilities
 */
final class MediaType
{
    /**
     * Reduces a `Content-Type` header value to its essence: the
     * lowercase, trimmed `type/subtype` without any parameters.
     *
     * Example: `Application/JSON; charset=UTF-8` becomes `application/json`.
     *
     * @param string $contentType The raw header value. May be empty.
     * @return string The normalized media type, or an empty string if there is none.
     */
    public static function essence(string $contentType) : string
    {
        return strtolower(trim(explode(';', $contentType)[0]));
    }
}
