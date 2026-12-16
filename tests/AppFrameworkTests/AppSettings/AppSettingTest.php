<?php

declare(strict_types=1);

namespace AppFrameworkTests\AppSettings;

use AppFrameworkTestClasses\ApplicationTestCase;
use Application\AppSettings\AppSettingDef;
use Application\AppSettings\AppSettingsFilterCriteria;
use Application\AppSettings\AppSettingsRegistry;
use Connectors\Request\KillSwitchTLSDefaults;
use DeeplHelper;

final class AppSettingTest extends ApplicationTestCase
{
    public function test_getItems() : void
    {
        $filters = new AppSettingsFilterCriteria();
        $filters->addSetting('test_key_1', 'test_value_1');

        $items = $filters->getItemsObjects();

        $this->assertCount(1, $items);
        $this->assertEquals('test_value_1', $items[0]->getDataValue());
    }

    public function test_definition_warnWhenEnabled() : void
    {
        $registry = AppSettingsRegistry::getInstance();

        $this->assertTrue($registry->getByID(KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION)->isWarnWhenEnabled());
        $this->assertFalse($registry->getByID(DeeplHelper::APP_SETTING_PROXY_ENABLED)->isWarnWhenEnabled());
        $this->assertFalse((new AppSettingDef('x', AppSettingDef::SETTING_TYPE_BOOLEAN))->isWarnWhenEnabled());
        $this->assertTrue((new AppSettingDef('x', AppSettingDef::SETTING_TYPE_BOOLEAN, '', true))->isWarnWhenEnabled());
    }

    public function test_definition_hasNoPublicProperties() : void
    {
        $properties = (new \ReflectionClass(AppSettingDef::class))->getProperties(\ReflectionProperty::IS_PUBLIC);

        $this->assertSame(array(), $properties);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->startTransaction();

        $this->cleanUpTables(array(AppSettingsFilterCriteria::TABLE_NAME));
    }
}