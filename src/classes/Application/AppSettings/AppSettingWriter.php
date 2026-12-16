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
 * Audited write path for application settings: stores or deletes the
 * setting and records every change in the message log, attributed to the
 * current user.
 *
 * The writer does not validate. Callers must validate a value through
 * {@see self::validateValue()} before passing it to {@see self::write()},
 * as `AppSettingsEditForm` (the sole consumer) does through its value rule.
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
 * Writing a value that equals the stored one is still an operator action
 * and stays on the audit trail, worded as "rewritten, value unchanged"
 * instead of "changed". Deleting a setting that does not exist changes
 * nothing, so it is a no-op that logs nothing and reports `false`.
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
     * Integers must be whole numbers within the PHP integer range
     * (leading zeros are tolerated). The range check exists because
     * {@see DriverSettings::getInt()} casts with `(int)`, which saturates
     * silently at the range limits instead of failing.
     *
     * Floats accept any `is_numeric()` form, including exponent notation
     * like `1e3`, which reads correctly as a float. Non-finite values
     * (e.g. `1e999`) are rejected.
     *
     * This is the single home of the typed-value rules. Callers (the
     * settings form) invoke it before {@see self::write()}, which does
     * not validate on its own.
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
                if(preg_match('/\A(-?)0*(\d+)\z/', $value, $matches) !== 1) {
                    return t('This setting is an integer: please enter a whole number.');
                }

                // Leading zeros of the magnitude are removed, so that 007 stays valid.
                if(filter_var($matches[1] . $matches[2], FILTER_VALIDATE_INT) === false) {
                    return t(
                        'This setting is an integer: the value must be between %1$s and %2$s.',
                        (string)PHP_INT_MIN,
                        (string)PHP_INT_MAX
                    );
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
     * The value must already have passed {@see self::validateValue()};
     * an unvalidated value is stored as given.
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

        if(!$exists) {
            $action = 'added';
        } else if((string)$oldValue === $value) {
            $action = 'rewritten, value unchanged';
        } else {
            $action = 'changed';
        }

        $message = sprintf('Application setting [%s] %s.', $name, $action);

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
     * A setting that exists in neither place is not touched and nothing
     * is logged. The raw record is checked as well, because
     * {@see DriverSettings::exists()} is false for a stored empty string.
     *
     * @param string $name
     * @return bool Whether the setting existed and was deleted.
     */
    public function delete(string $name) : bool
    {
        DBHelper::requireTransaction('Delete an application setting');

        $exists = $this->settings->exists($name)
            || DBHelper::recordExists(
                AppSettingsFilterCriteria::TABLE_NAME,
                array(AppSettingsFilterCriteria::COL_DATA_KEY => $name)
            );

        if(!$exists) {
            return false;
        }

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

        return true;
    }

    /**
     * Deletes several settings, see {@see self::delete()}.
     * Names that do not exist are skipped and not logged; a name
     * listed more than once appears once in the result.
     *
     * @param array<int|string,string|int> $names
     * @return list<string> The names of the settings actually deleted, in input order.
     */
    public function deleteMany(array $names) : array
    {
        $deleted = array();

        foreach($names as $name)
        {
            $name = (string)$name;

            if($this->delete($name)) {
                $deleted[] = $name;
            }
        }

        return $deleted;
    }

    private function log(string $message, bool $warning) : void
    {
        // Setting names and values are operator-controlled, and the message
        // log renders messages as HTML without escaping them.
        $message = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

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
