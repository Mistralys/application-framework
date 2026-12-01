<?php

declare(strict_types=1);

namespace AppFrameworkTests\AppSettings;

use Application\AppSettings\Admin\AppSettingValueRule;
use Application_Formable_Generic;
use AppFrameworkTestClasses\ApplicationTestCase;
use Connectors\Request\KillSwitchTLSDefaults;
use HTML_QuickForm2_Element_InputText;
use HTML_QuickForm2_Rule_Callback;

final class AppSettingValueRuleTest extends ApplicationTestCase
{
    public function test_booleanKeyRejectsInvalidValue() : void
    {
        $rule = $this->createRule(KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION, 'yes');

        $this->assertFalse($rule->validate());
        $this->assertNotEmpty($rule->getMessage());
    }

    public function test_booleanKeyAcceptsTrue() : void
    {
        $rule = $this->createRule(KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION, 'true');

        $this->assertTrue($rule->validate());
    }

    public function test_keyIsReadTrimmed() : void
    {
        $rule = $this->createRule('  ' . KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION . '  ', 'yes');

        $this->assertFalse($rule->validate());
    }

    public function test_unregisteredKeyAcceptsAnything() : void
    {
        $rule = $this->createRule('some_unregistered_key', 'yes');

        $this->assertTrue($rule->validate());
    }

    private function createRule(string $key, string $value) : HTML_QuickForm2_Rule_Callback
    {
        $formable = $this->createTestFormable();

        $keyElement = $formable->addElementText('key', 'Key');
        $keyElement->addFilterTrim();
        $keyElement->setValue($key);

        $valueElement = $formable->addElementText('value', 'Value');
        $valueElement->setValue($value);

        $rule = (new AppSettingValueRule())->applyTo($formable, $keyElement, $valueElement);

        $this->assertInstanceOf(HTML_QuickForm2_Rule_Callback::class, $rule);

        return $rule;
    }
}
