<?php

declare(strict_types=1);

namespace AppFrameworkTests\AppSettings;

use Application\AppFactory;
use Application\AppSettings\AppSettingsFilterCriteria;
use Application\AppSettings\AppSettingsRegistry;
use Application\AppSettings\AppSettingWriter;
use Application\Application;
use Application_Driver;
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
