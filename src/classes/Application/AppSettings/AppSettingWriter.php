<?php
/**
 * @package Application
 * @subpackage AppSettings
 */

declare(strict_types=1);

namespace Application\AppSettings;

use Application\AppFactory;
use Application\Driver\DriverSettings;
use Application_Driver;
use Application_Messagelogs;
use DBHelper;

/**
 * Audited write path for application settings: validates typed values,
 * stores or deletes the setting and records every change in the message
 * log, attributed to the current user.
 *
 * The write and its log entry must commit together, so an open database
 * transaction is required.
 *
 * Values are only logged for registered boolean, integer and float
 * settings. String settings (which may hold secrets like API keys) and
 * unregistered settings never have their values logged.
 *
 * A registered boolean setting flagged with
 * {@see AppSettingDef::isWarnWhenEnabled()} is logged with warning
 * severity when it is set to `true`; everything else is logged as info.
 *
 * Mirrored behaviour of the unaudited
 * {@see AppSettingsFilterCriteria::addSetting()} and
 * {@see AppSettingsFilterCriteria::deleteSetting()}.
 *
 * @package Application
 * @subpackage AppSettings
 */
class AppSettingWriter
{
    public const string VALUE_TRUE = 'true';
    public const string VALUE_FALSE = 'false';

    private DriverSettings $settings;
    private AppSettingsRegistry $registry;

    public function __construct(?DriverSettings $settings = null, ?AppSettingsRegistry $registry = null)
    {
        $this->settings = $settings ?? Application_Driver::createSettings();
        $this->registry = $registry ?? AppFactory::createAppSettings();
    }

    public static function getLogCategory() : string
    {
        return t('Application settings');
    }

    /**
     * Validates a value against the registered type of the setting.
     * Unregistered and string settings accept any value.
     *
     * @param string $name
     * @param string $value
     * @return string|null An error message, or null if the value is valid.
     */
    public function validateValue(string $name, string $value) : ?string
    {
        $def = $this->getDefinition($name);

        if($def === null) {
            return null;
        }

        switch($def->getType())
        {
            case AppSettingDef::SETTING_TYPE_BOOLEAN:
                if($value !== self::VALUE_TRUE && $value !== self::VALUE_FALSE) {
                    return t('This setting is a boolean: only %1$s or %2$s are accepted.', self::VALUE_TRUE, self::VALUE_FALSE);
                }
                break;

            case AppSettingDef::SETTING_TYPE_INTEGER:
                if(preg_match('/\A-?\d+\z/', $value) !== 1) {
                    return t('This setting is an integer: please enter a whole number.');
                }
                break;

            case AppSettingDef::SETTING_TYPE_FLOAT:
                if(!is_numeric($value) || !is_finite((float)$value)) {
                    return t('This setting is a float: please enter a number.');
                }
                break;
        }

        return null;
    }

    /**
     * Stores the setting and logs the change.
     *
     * @param string $name
     * @param string $value
     * @return bool Whether the setting existed before it was written.
     */
    public function write(string $name, string $value) : bool
    {
        DBHelper::requireTransaction('Write an application setting');

        $exists = $this->settings->exists($name);
        $oldValue = $this->settings->get($name);

        $this->settings->set($name, $value);

        $def = $this->getDefinition($name);
        $logValues = $def !== null && $this->isLoggedType($def);

        $message = sprintf(
            'Application setting [%s] %s.',
            $name,
            $exists ? 'changed' : 'added'
        );

        if($logValues) {
            if($exists) {
                $message .= sprintf(' Old value: [%s].', (string)$oldValue);
            }

            $message .= sprintf(' New value: [%s].', $value);
        }

        $warn = $def !== null
            && $def->isWarnWhenEnabled()
            && $def->getType() === AppSettingDef::SETTING_TYPE_BOOLEAN
            && $value === self::VALUE_TRUE;

        $this->log($message, $warn);

        return $exists;
    }

    /**
     * Deletes the setting and logs the change. Performs both deletions
     * of {@see AppSettingsFilterCriteria::deleteSetting()}: the driver
     * storage, and the raw record.
     *
     * @param string $name
     * @return void
     */
    public function delete(string $name) : void
    {
        DBHelper::requireTransaction('Delete an application setting');

        $oldValue = $this->settings->get($name);

        $this->settings->delete($name);

        DBHelper::deleteRecords(
            AppSettingsFilterCriteria::TABLE_NAME,
            array(
                AppSettingsFilterCriteria::COL_DATA_KEY => $name
            )
        );

        $def = $this->getDefinition($name);

        $message = sprintf('Application setting [%s] deleted.', $name);

        if($def !== null && $this->isLoggedType($def) && $oldValue !== null) {
            $message .= sprintf(' Old value: [%s].', $oldValue);
        }

        $this->log($message, false);
    }

    private function log(string $message, bool $warning) : void
    {
        $log = AppFactory::createMessageLog();

        if($warning) {
            $log->addWarning($message, self::getLogCategory());
            return;
        }

        $log->addInfo($message, self::getLogCategory());
    }

    private function isLoggedType(AppSettingDef $def) : bool
    {
        return in_array(
            $def->getType(),
            array(
                AppSettingDef::SETTING_TYPE_BOOLEAN,
                AppSettingDef::SETTING_TYPE_INTEGER,
                AppSettingDef::SETTING_TYPE_FLOAT
            ),
            true
        );
    }

    private function getDefinition(string $name) : ?AppSettingDef
    {
        if($this->registry->idExists($name)) {
            return $this->registry->getByID($name);
        }

        return null;
    }
}
