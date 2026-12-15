<?php

declare(strict_types=1);

namespace AppFrameworkTests\AppSettings;

use Application\AppFactory;
use Application\AppSettings\AppSettingsFilterCriteria;
use Application\AppSettings\AppSettingsRegistry;
use Application\AppSettings\AppSettingWriter;
use Application\Application;
use Application_Driver;
use Application_Driver_Storage_DB;
use Application_Messagelogs;
use Application_Messagelogs_Log;
use AppUtils\ClassHelper;
use AppFrameworkTestClasses\ApplicationTestCase;
use Connectors\Request\KillSwitchTLSDefaults;
use DBHelper;
use DBHelper_Exception;
use DeeplHelper;

final class AppSettingWriterTest extends ApplicationTestCase
{
    private const string UNREGISTERED_KEY = 'writer_test_unregistered';

    public function test_write_addsAndLogs() : void
    {
        $writer = new AppSettingWriter();

        $existed = $writer->write(self::UNREGISTERED_KEY, 'abc');

        $this->assertFalse($existed);
        $this->assertSame('abc', Application_Driver::createSettings()->get(self::UNREGISTERED_KEY));

        $log = $this->getLastLog();
        $this->assertSame(AppSettingWriter::getLogCategory(), $log->getCategory());
        $this->assertStringContainsString(self::UNREGISTERED_KEY, $log->getMessage());
        $this->assertStringContainsString('added', $log->getMessage());
        $this->assertSame((int)Application::getUser()->getID(), $log->getUserID());

        $this->assertTrue($writer->write(self::UNREGISTERED_KEY, 'def'));
        $this->assertStringContainsString('changed', $this->getLastLog()->getMessage());
    }

    public function test_write_zeroStringIsStoredAndRead() : void
    {
        $writer = new AppSettingWriter();

        $writer->write(self::UNREGISTERED_KEY, '0');

        $settings = Application_Driver::createSettings();
        $this->assertTrue($settings->exists(self::UNREGISTERED_KEY));
        $this->assertSame('0', $settings->get(self::UNREGISTERED_KEY));
    }

    public function test_write_escapesSettingNameInLogMessage() : void
    {
        $name = '<img src=x onerror=alert(1)>';

        (new AppSettingWriter())->write($name, 'abc');

        $message = $this->getLastLog()->getMessage();
        $this->assertStringNotContainsString('<img', $message);
        $this->assertStringContainsString('&lt;img', $message);

        (new AppSettingWriter())->delete($name);
        $this->assertStringNotContainsString('<img', $this->getLastLog()->getMessage());
    }

    public function test_delete_logsAndRemoves() : void
    {
        $writer = new AppSettingWriter();
        $writer->write(self::UNREGISTERED_KEY, 'abc');

        $writer->delete(self::UNREGISTERED_KEY);

        $this->assertFalse(Application_Driver::createSettings()->exists(self::UNREGISTERED_KEY));
        $this->assertSame(0, (int)DBHelper::fetchKeyInt(
            'cnt',
            sprintf(
                'SELECT COUNT(*) AS cnt FROM `%s` WHERE `%s`=:key',
                AppSettingsFilterCriteria::TABLE_NAME,
                AppSettingsFilterCriteria::COL_DATA_KEY
            ),
            array('key' => self::UNREGISTERED_KEY)
        ));

        $log = $this->getLastLog();
        $this->assertStringContainsString('deleted', $log->getMessage());
        $this->assertStringContainsString(self::UNREGISTERED_KEY, $log->getMessage());
    }

    public function test_write_requiresTransaction() : void
    {
        DBHelper::rollbackTransaction();

        $this->expectException(DBHelper_Exception::class);

        (new AppSettingWriter())->write(self::UNREGISTERED_KEY, 'abc');
    }

    public function test_delete_storedEmptyStringIsDeleted() : void
    {
        DBHelper::insertDynamic(
            AppSettingsFilterCriteria::TABLE_NAME,
            array(
                AppSettingsFilterCriteria::COL_DATA_KEY => self::UNREGISTERED_KEY,
                AppSettingsFilterCriteria::COL_DATA_VALUE => '',
                Application_Driver_Storage_DB::COL_ROLE => Application_Driver::SETTING_ROLE_PERSISTENT
            )
        );

        $this->assertFalse(Application_Driver::createSettings()->exists(self::UNREGISTERED_KEY));

        $this->assertTrue((new AppSettingWriter())->delete(self::UNREGISTERED_KEY));

        $this->assertFalse(DBHelper::recordExists(
            AppSettingsFilterCriteria::TABLE_NAME,
            array(AppSettingsFilterCriteria::COL_DATA_KEY => self::UNREGISTERED_KEY)
        ));

        $this->assertSame(1, AppFactory::createMessageLog()->countRecords());
        $this->assertStringContainsString('deleted', $this->getLastLog()->getMessage());
    }

    public function test_delete_requiresTransaction() : void
    {
        DBHelper::rollbackTransaction();

        $this->expectException(DBHelper_Exception::class);

        (new AppSettingWriter())->delete(self::UNREGISTERED_KEY);
    }

    public function test_write_changeLogsOldAndNewValue() : void
    {
        $writer = new AppSettingWriter();

        $writer->write(DeeplHelper::APP_SETTING_PROXY_ENABLED, 'false');
        $writer->write(DeeplHelper::APP_SETTING_PROXY_ENABLED, 'true');

        $message = $this->getLastLog()->getMessage();

        $this->assertStringContainsString('Old value: [false]', $message);
        $this->assertStringContainsString('New value: [true]', $message);
    }

    public function test_write_stringSettingNeverLogsValue() : void
    {
        $writer = new AppSettingWriter();

        $writer->write(DeeplHelper::APP_SETTING_API_KEY, 'secret-key-1');
        $this->assertStringNotContainsString('secret-key-1', $this->getLastLog()->getMessage());

        $writer->write(DeeplHelper::APP_SETTING_API_KEY, 'secret-key-2');
        $this->assertStringNotContainsString('secret-key', $this->getLastLog()->getMessage());

        $writer->write(self::UNREGISTERED_KEY, 'unregistered-secret');
        $this->assertStringNotContainsString('unregistered-secret', $this->getLastLog()->getMessage());

        $writer->delete(DeeplHelper::APP_SETTING_API_KEY);
        $this->assertStringNotContainsString('secret-key', $this->getLastLog()->getMessage());
    }

    public function test_write_killSwitchEnableLogsWarning() : void
    {
        $writer = new AppSettingWriter();

        $writer->write(KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION, 'true');
        $this->assertTrue($this->getLastLog()->isWarning());

        $writer->write(KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION, 'false');
        $this->assertTrue($this->getLastLog()->isInfo());
    }

    public function test_write_unflaggedBooleanEnableLogsInfo() : void
    {
        (new AppSettingWriter())->write(DeeplHelper::APP_SETTING_PROXY_ENABLED, 'true');

        $this->assertTrue($this->getLastLog()->isInfo());
    }

    public function test_validateValue_booleanRejectsNonTrueFalse() : void
    {
        $writer = new AppSettingWriter();
        $name = KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION;

        foreach(array('1', 'TRUE', 'yes', '') as $value) {
            $this->assertNotNull($writer->validateValue($name, $value), sprintf('Value [%s] should be rejected.', $value));
        }

        $this->assertNull($writer->validateValue($name, 'true'));
        $this->assertNull($writer->validateValue($name, 'false'));
    }

    public function test_validateValue_numericSettings() : void
    {
        $registry = $this->createRegistryWithNumericSettings();
        $writer = new AppSettingWriter(null, $registry);

        $this->assertNull($writer->validateValue('writer_test_int', '42'));
        $this->assertNull($writer->validateValue('writer_test_int', '-3'));
        $this->assertNotNull($writer->validateValue('writer_test_int', 'abc'));
        $this->assertNotNull($writer->validateValue('writer_test_int', '1.5'));

        $this->assertNull($writer->validateValue('writer_test_float', '1.5'));
        $this->assertNotNull($writer->validateValue('writer_test_float', 'abc'));
    }

    public function test_validateValue_integerRange() : void
    {
        $writer = new AppSettingWriter(null, $this->createRegistryWithNumericSettings());

        foreach(array('9223372036854775808', '-9223372036854775809', '99999999999999999999') as $value) {
            $error = $writer->validateValue('writer_test_int', $value);
            $this->assertNotNull($error, sprintf('Value [%s] should be rejected.', $value));
            $this->assertStringContainsString((string)PHP_INT_MAX, $error);
        }

        foreach(array('9223372036854775807', '-9223372036854775808', '007') as $value) {
            $this->assertNull($writer->validateValue('writer_test_int', $value), sprintf('Value [%s] should be accepted.', $value));
        }
    }

    public function test_validateValue_integerLeadingZeroEdgeCases() : void
    {
        $writer = new AppSettingWriter(null, $this->createRegistryWithNumericSettings());

        foreach(array('0', '000', '-0', '-007', '0009223372036854775807') as $value) {
            $this->assertNull($writer->validateValue('writer_test_int', $value), sprintf('Value [%s] should be accepted.', $value));
        }

        $this->assertNotNull($writer->validateValue('writer_test_int', '-0009223372036854775809'));
    }

    public function test_validateValue_floatForms() : void
    {
        $writer = new AppSettingWriter(null, $this->createRegistryWithNumericSettings());

        foreach(array('1e3', '-2.5E-3', '0.5') as $value) {
            $this->assertNull($writer->validateValue('writer_test_float', $value), sprintf('Value [%s] should be accepted.', $value));
        }

        foreach(array('1e999', 'abc') as $value) {
            $this->assertNotNull($writer->validateValue('writer_test_float', $value), sprintf('Value [%s] should be rejected.', $value));
        }
    }

    public function test_write_unchangedValueLoggedAsRewritten() : void
    {
        $writer = new AppSettingWriter();

        $writer->write(DeeplHelper::APP_SETTING_PROXY_ENABLED, 'true');
        $writer->write(DeeplHelper::APP_SETTING_PROXY_ENABLED, 'true');

        $message = $this->getLastLog()->getMessage();

        $this->assertStringContainsString('rewritten, value unchanged', $message);
        $this->assertStringNotContainsString('] changed', $message);
        $this->assertStringContainsString('New value: [true]', $message);
    }

    public function test_delete_missingKeyIsNoOp() : void
    {
        $this->assertFalse((new AppSettingWriter())->delete(self::UNREGISTERED_KEY));

        $this->assertSame(0, AppFactory::createMessageLog()->countRecords());
    }

    public function test_delete_existingKeyReturnsTrue() : void
    {
        $writer = new AppSettingWriter();
        $writer->write(self::UNREGISTERED_KEY, 'abc');

        $this->assertSame(1, AppFactory::createMessageLog()->countRecords());

        $this->assertTrue($writer->delete(self::UNREGISTERED_KEY));

        $this->assertFalse(Application_Driver::createSettings()->exists(self::UNREGISTERED_KEY));
        $this->assertSame(2, AppFactory::createMessageLog()->countRecords());
    }

    public function test_deleteMany_returnsDeletedNames() : void
    {
        $writer = new AppSettingWriter();
        $writer->write(self::UNREGISTERED_KEY, 'abc');
        $writer->write(self::UNREGISTERED_KEY . '_2', 'def');

        $this->assertSame(2, AppFactory::createMessageLog()->countRecords());

        $deleted = $writer->deleteMany(array(
            self::UNREGISTERED_KEY,
            self::UNREGISTERED_KEY . '_missing',
            self::UNREGISTERED_KEY . '_2'
        ));

        $this->assertSame(array(self::UNREGISTERED_KEY, self::UNREGISTERED_KEY . '_2'), $deleted);
        $this->assertSame(4, AppFactory::createMessageLog()->countRecords());
    }

    public function test_deleteMany_duplicateNameListedOnce() : void
    {
        $writer = new AppSettingWriter();
        $writer->write(self::UNREGISTERED_KEY, 'abc');

        $this->assertSame(1, AppFactory::createMessageLog()->countRecords());

        $deleted = $writer->deleteMany(array(self::UNREGISTERED_KEY, self::UNREGISTERED_KEY));

        $this->assertSame(array(self::UNREGISTERED_KEY), $deleted);
        $this->assertSame(2, AppFactory::createMessageLog()->countRecords());
    }

    public function test_validateValue_unregisteredAndStringAcceptAnything() : void
    {
        $writer = new AppSettingWriter();

        $this->assertNull($writer->validateValue(self::UNREGISTERED_KEY, 'yes'));
        $this->assertNull($writer->validateValue(DeeplHelper::APP_SETTING_API_KEY, 'anything at all'));
    }

    private function createRegistryWithNumericSettings() : AppSettingsRegistry
    {
        $registry = AppFactory::createAppSettings();

        if(!$registry->idExists('writer_test_int')) {
            $registry->addSettingInt('writer_test_int', 'Test integer');
            $registry->addSettingFloat('writer_test_float', 'Test float');
        }

        return $registry;
    }

    private function getLastLog() : Application_Messagelogs_Log
    {
        $items = AppFactory::createMessageLog()->getAll();

        $this->assertNotEmpty($items);

        usort($items, static fn($a, $b) => $b->getID() <=> $a->getID());

        return ClassHelper::requireObjectInstanceOf(Application_Messagelogs_Log::class, $items[0]);
    }

    protected function setUp() : void
    {
        parent::setUp();

        $this->startTransaction();

        $this->cleanUpTables(array(
            AppSettingsFilterCriteria::TABLE_NAME,
            Application_Messagelogs::TABLE_NAME
        ));
    }
}
