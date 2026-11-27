<?php
/**
 * @package Connectors
 * @see \Connectors\Request\TLSDefaultsInterface
 */

declare(strict_types=1);

namespace Connectors\Request;

/**
 * Supplies the fallback TLS policy that a {@see TLSSettings} instance
 * uses for every value that has no per-request override, together with
 * a human-readable origin for each value.
 *
 * The production implementation is {@see AppConfigTLSDefaults}.
 *
 * @package Connectors
 * @subpackage Request
 */
interface TLSDefaultsInterface
{
    /**
     * Whether TLS verification is enabled by default.
     * @return bool
     */
    public function isVerifyEnabled() : bool;

    /**
     * The default CA file path, or an empty string for none.
     * @return string
     */
    public function getCAFile() : string;

    /**
     * Human-readable origin of the default verification flag.
     * @return string
     */
    public function getVerifySource() : string;

    /**
     * Human-readable origin of the default CA file.
     * @return string
     */
    public function getCAFileSource() : string;
}
