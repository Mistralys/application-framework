<?php
/**
 * @package Connectors
 * @see \Connectors\Request\KillSwitchTLSDefaults
 */

declare(strict_types=1);

namespace Connectors\Request;

use Application\AppFactory;
use Application\Driver\DriverSettings;
use Application_Driver;
use Throwable;

/**
 * Decorator over another {@see TLSDefaultsInterface} that adds a runtime,
 * one-way emergency kill switch: when the app setting
 * {@see self::APP_SETTING_DISABLE_VERIFICATION} is on, TLS verification
 * is disabled for all requests without a per-request override.
 *
 * The switch can never enable verification: with the setting off or unset,
 * the inner defaults decide. The setting is resolved lazily and memoized
 * per instance, so the settings store is read at most once per instance
 * and all answers of one request object stay consistent.
 *
 * If the settings cannot be loaded or read, the switch counts as off and
 * the failure is logged; no exception is ever thrown from here.
 *
 * @package Connectors
 * @subpackage Request
 */
final class KillSwitchTLSDefaults implements TLSDefaultsInterface
{
    public const string APP_SETTING_DISABLE_VERIFICATION = 'connectors_tls_verification_disabled';

    private TLSDefaultsInterface $inner;
    private ?DriverSettings $settings;
    private ?bool $switchOn = null;

    /**
     * @param TLSDefaultsInterface $inner The defaults used when the switch is off.
     * @param DriverSettings|null $settings Settings store to read from; defaults to the driver's settings.
     */
    public function __construct(TLSDefaultsInterface $inner, ?DriverSettings $settings = null)
    {
        $this->inner = $inner;
        $this->settings = $settings;
    }

    public function getInner() : TLSDefaultsInterface
    {
        return $this->inner;
    }

    public function isVerifyEnabled() : bool
    {
        if($this->isSwitchOn()) {
            return false;
        }

        return $this->inner->isVerifyEnabled();
    }

    public function getCAFile() : string
    {
        return $this->inner->getCAFile();
    }

    public function getVerifySource() : string
    {
        if($this->isSwitchOn() && $this->inner->isVerifyEnabled()) {
            return TLSSettings::SOURCE_KILL_SWITCH;
        }

        return $this->inner->getVerifySource();
    }

    public function getCAFileSource() : string
    {
        return $this->inner->getCAFileSource();
    }

    private function isSwitchOn() : bool
    {
        if($this->switchOn === null) {
            $this->switchOn = $this->resolveSwitch();
        }

        return $this->switchOn;
    }

    private function resolveSwitch() : bool
    {
        try
        {
            $settings = $this->settings ?? Application_Driver::getInstance()->getSettings();

            // A missing setting resolves to the `false` default, so no
            // separate existence check (a second store read) is needed.
            return $settings->getBool(self::APP_SETTING_DISABLE_VERIFICATION);
        }
        catch (Throwable $e)
        {
            try {
                AppFactory::createLogger()->logError(sprintf(
                    'Connectors TLS kill switch [%s] could not be read, treating it as off: %s',
                    self::APP_SETTING_DISABLE_VERIFICATION,
                    $e->getMessage()
                ));
            } catch (Throwable $ignored) {
                // Logging must never break the request.
            }

            return false;
        }
    }
}
