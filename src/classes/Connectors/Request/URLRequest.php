<?php
/**
 * @package Connectors
 * @subpackage Request
 * @see URLRequest
 */

declare(strict_types=1);

namespace Connectors\Request;

/**
 * Handles a URL-based API request.
 *
 * @package Connectors
 * @subpackage Request
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class URLRequest extends BaseRequest
{
    protected function _getHashData() : array
    {
        return array();
    }
}
