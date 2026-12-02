<?php

declare(strict_types=1);

namespace AppFrameworkTests\AppSettings;

use Application\AppSettings\Admin\AppSettingsEditForm;
use Application\AppSettings\AppSettingsFilterCriteria;
use Application\AppFactory;
use Application_Driver;
use Application_Messagelogs;
use AppFrameworkTestClasses\ApplicationTestCase;
use Connectors\Request\KillSwitchTLSDefaults;

final class AppSettingsEditFormTest extends ApplicationTestCase
{
    private const string UNREGISTERED_KEY = 'edit_form_test_unregistered';

    public function test_build_addsRequiredKeyAndValue() : void
    {
        $formable = $this->createTestFormable();
        $form = (new AppSettingsEditForm($formable))->build();

        $this->assertSame($formable->getElementByName(AppSettingsEditForm::ELEMENT_KEY), $form->getKeyElement());
        $this->assertSame($formable->getElementByName(AppSettingsEditForm::ELEMENT_VALUE), $form->getValueElement());

        // Required: submitting empty values must not validate.
        $formable->makeSubmitted(array(
            AppSettingsEditForm::ELEMENT_KEY => '',
            AppSettingsEditForm::ELEMENT_VALUE => ''
        ));

        $this->assertFalse($formable->isFormValid());
        $this->assertNull($form->process());
    }

    public function test_build_isIdempotent() : void
    {
        $formable = $this->createTestFormable();
        $form = (new AppSettingsEditForm($formable))->build();

        $key = $form->getKeyElement();
        $value = $form->getValueElement();
        $rulesCount = count($value->getRules());

        $this->assertSame($form, $form->build());

        $this->assertSame($key, $form->getKeyElement());
        $this->assertSame($value, $form->getValueElement());
        $this->assertCount(1, $formable->getFormableContainer()->getElementsByName(AppSettingsEditForm::ELEMENT_KEY));
        $this->assertCount(1, $formable->getFormableContainer()->getElementsByName(AppSettingsEditForm::ELEMENT_VALUE));
        $this->assertCount($rulesCount, $value->getRules());
    }

    public function test_process_notSubmittedReturnsNull() : void
    {
        $form = (new AppSettingsEditForm($this->createTestFormable()))->build();

        $this->assertNull($form->process());
    }

    public function test_process_rejectedValueStoresNothing() : void
    {
        $formable = $this->createTestFormable();
        $form = (new AppSettingsEditForm($formable))->build();

        $formable->makeSubmitted(array(
            AppSettingsEditForm::ELEMENT_KEY => KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION,
            AppSettingsEditForm::ELEMENT_VALUE => '1'
        ));

        $this->assertNull($form->process());
        $this->assertFalse(Application_Driver::createSettings()->exists(KillSwitchTLSDefaults::APP_SETTING_DISABLE_VERIFICATION));
        $this->assertSame(0, AppFactory::createMessageLog()->countRecords());
    }

    public function test_process_validValueStoresTrimmedAndReportsAdded() : void
    {
        $result = $this->submit('  ' . self::UNREGISTERED_KEY . '  ', 'true');

        $this->assertNotNull($result);
        $this->assertSame(self::UNREGISTERED_KEY, $result->getKey());
        $this->assertFalse($result->isOverwritten());
        $this->assertSame('true', Application_Driver::createSettings()->get(self::UNREGISTERED_KEY));
    }

    public function test_process_existingKeyReportsOverwritten() : void
    {
        $this->submit(self::UNREGISTERED_KEY, 'one');
        $result = $this->submit(self::UNREGISTERED_KEY, 'two');

        $this->assertNotNull($result);
        $this->assertTrue($result->isOverwritten());
        $this->assertSame('two', Application_Driver::createSettings()->get(self::UNREGISTERED_KEY));
    }

    private function submit(string $key, string $value) : ?\Application\AppSettings\Admin\AppSettingsEditResult
    {
        $formable = $this->createTestFormable();
        $form = (new AppSettingsEditForm($formable))->build();

        $formable->makeSubmitted(array(
            AppSettingsEditForm::ELEMENT_KEY => $key,
            AppSettingsEditForm::ELEMENT_VALUE => $value
        ));

        return $form->process();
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
