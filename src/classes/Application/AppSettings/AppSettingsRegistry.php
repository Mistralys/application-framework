<?php

declare(strict_types=1);

namespace Application\AppSettings;

use Application\AppFactory;
use Application\AppSettings\Events\RegisterAppSettingsEvent;
use Application_Driver;
use AppUtils\ClassHelper;
use AppUtils\Collections\BaseStringPrimaryCollection;
use Connectors\Request\KillSwitchTLSDefaults;
use DeeplHelper;
use UI_MarkupEditorInfo;

/**
 * Registry for application settings definitions.
 *
 * @package Application
 * @subpackage AppSettings
 *
 * @method AppSettingDef[] getAll()
 */
class AppSettingsRegistry extends BaseStringPrimaryCollection
{
    private static ?AppSettingsRegistry $instance = null;

    public static function getInstance(): self
    {
        if (!isset(self::$instance)) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getDefaultID(): string
    {
        return $this->getAutoDefault();
    }

    public function getByID(string $id): AppSettingDef
    {
        return ClassHelper::requireObjectInstanceOf(
            AppSettingDef::class,
            parent::getByID($id)
        );
    }

    protected function registerItems(): void
    {
        $this->registerItem(new AppSettingDef(
            UI_MarkupEditorInfo::SETTING_NAME_MARKUP_EDITOR_ID,
            AppSettingDef::SETTING_TYPE_STRING,
            t('The ID of the markup editor to use.')
        ));

        $this->registerItem(new AppSettingDef(
            Application_Driver::APP_SETTING_KEEP_ALIVE_INTERVAL,
            AppSettingDef::SETTING_TYPE_STRING,
            (string)sb()
                ->t('The interval in which the authentication keep-alive process is run.')
                ->t(
                    'Accepts a duration parseable by PHP\'s %1$s function, e.g. %2$s.',
                    sb()->link('strtotime', 'https://www.php.net/manual/en/function.strtotime.php', true),
                    sb()->code('20 seconds')
                )
        ));

        $this->registerItem(new AppSettingDef(
            DeeplHelper::APP_SETTING_API_KEY,
            AppSettingDef::SETTING_TYPE_STRING,
            t('The DeepL API key used for translation requests. Overrides the boot constant if set.')
        ));

        $this->registerItem(new AppSettingDef(
            DeeplHelper::APP_SETTING_PROXY_ENABLED,
            AppSettingDef::SETTING_TYPE_BOOLEAN,
            t('Whether to route DeepL API requests through a proxy. Overrides the boot constant if set.')
        ));

        $this->registerItem(new AppSettingDef(
            DeeplHelper::APP_SETTING_PROXY_URL,
            AppSettingDef::SETTING_TYPE_STRING,
            t('The proxy URL used for DeepL API requests when the proxy is enabled. Overrides the boot constant if set.')
        ));

        $this->registerItem(new AppSettingDef(
            KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION,
            AppSettingDef::SETTING_TYPE_BOOLEAN,
            t('Emergency override: disables TLS verification for all Connectors requests that have no per-request override. It cannot enable verification. Switch it off again once the cause is fixed.'),
            true
        ));

        // Allow the application to register any custom settings
        AppFactory::createOfflineEvents()->triggerEvent(
                RegisterAppSettingsEvent::EVENT_NAME,
                array($this)
            );
    }

    /**
     * @param string $name
     * @param string $type
     * @param string $description
     * @param bool $warnWhenEnabled Log a change to `true` as a warning (boolean settings only), see {@see AppSettingDef::isWarnWhenEnabled()}.
     * @return void
     */
    public function addSetting(string $name, string $type, string $description, bool $warnWhenEnabled = false): void
    {
        $this->registerItem(new AppSettingDef(
            $name,
            $type,
            $description,
            $warnWhenEnabled
        ));
    }

    /**
     * @param string $name
     * @param string $description
     * @param bool $warnWhenEnabled Log enabling the setting as a warning, see {@see AppSettingDef::isWarnWhenEnabled()}.
     * @return void
     */
    public function addSettingBool(string $name, string $description, bool $warnWhenEnabled = false): void
    {
        $this->addSetting($name, AppSettingDef::SETTING_TYPE_BOOLEAN, $description, $warnWhenEnabled);
    }

    public function addSettingString(string $name, string $description): void
    {
        $this->addSetting($name, AppSettingDef::SETTING_TYPE_STRING, $description);
    }

    public function addSettingInt(string $name, string $description): void
    {
        $this->addSetting($name, AppSettingDef::SETTING_TYPE_INTEGER, $description);
    }

    public function addSettingFloat(string $name, string $description): void
    {
        $this->addSetting($name, AppSettingDef::SETTING_TYPE_FLOAT, $description);
    }
}
