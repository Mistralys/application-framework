<?php
/**
 * @package TestDriver
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace TestDriver\Connectors;

use Connectors\Request\TLSDefaultsInterface;
use Connectors\Request\TLSSettings;

/**
 * Test double for {@see TLSDefaultsInterface} with constructor-supplied
 * values, so the fallback branches of {@see TLSSettings} can be tested
 * without touching the application configuration.
 *
 * @package TestDriver
 * @subpackage Connectors
 */
class StaticTLSDefaults implements TLSDefaultsInterface
{
    private bool $verify;
    private string $caFile;

    public function __construct(bool $verify = true, string $caFile = '')
    {
        $this->verify = $verify;
        $this->caFile = $caFile;
    }

    public function isVerifyEnabled() : bool
    {
        return $this->verify;
    }

    public function getCAFile() : string
    {
        return $this->caFile;
    }

    public function getVerifySource() : string
    {
        return TLSSettings::SOURCE_APP;
    }

    public function getCAFileSource() : string
    {
        return TLSSettings::SOURCE_APP;
    }
}
