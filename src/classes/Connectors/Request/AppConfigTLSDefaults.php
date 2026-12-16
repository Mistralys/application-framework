<?php
/**
 * @package Connectors
 * @see \Connectors\Request\AppConfigTLSDefaults
 */

declare(strict_types=1);

namespace Connectors\Request;

use Application\ConfigSettings\AppConfig;

/**
 * Production TLS defaults, read from the application configuration
 * ({@see AppConfig::isConnectorsTLSVerifyEnabled()} and
 * {@see AppConfig::getConnectorsTLSCAFile()}).
 *
 * @package Connectors
 * @subpackage Request
 */
final class AppConfigTLSDefaults implements TLSDefaultsInterface
{
    public function isVerifyEnabled() : bool
    {
        return AppConfig::isConnectorsTLSVerifyEnabled();
    }

    public function getCAFile() : string
    {
        return AppConfig::getConnectorsTLSCAFile();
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
