<?php

declare(strict_types=1);

namespace AppFrameworkTests\SystemMail;

use AppFrameworkTestClasses\ApplicationTestCase;
use AppFrameworkTestClasses\Stubs\SystemMails\CapturingMailTransport;
use AppFrameworkTestClasses\Stubs\SystemMails\FailingMailTransport;
use AppFrameworkTestClasses\Stubs\SystemMails\TestSystemMailer;
use Application\SystemMails\SystemMailException;

final class SendTest extends ApplicationTestCase
{
    public function test_sendHandsMailToTransport() : void
    {
        $transport = new CapturingMailTransport();
        $mailer = new TestSystemMailer($transport);

        $mailer->createMail()->setSubject('Send subject')->para('Send content text')->send();

        $this->assertSame(1, $transport->getSendCount());
        $this->assertStringContainsString('Send subject', $transport->getMIMEMessage());
        $this->assertStringContainsString('Send content text', $transport->getMIMEMessage());
    }

    public function test_transportFailure() : void
    {
        $transport = new FailingMailTransport();
        $mail = (new TestSystemMailer($transport))->createMail()->setSubject('S')->para('x');

        try {
            $mail->send();
            $this->fail('Exception expected.');
        } catch (SystemMailException $e) {
            $this->assertSame(SystemMailException::ERROR_SEND_FAILED, $e->getCode());
            $this->assertSame($transport->getException(), $e->getPrevious());
        }
    }

    public function test_sharedMailerIsNotMutable() : void
    {
        $this->assertFalse(method_exists(\Application\SystemMails\SystemMailer::class, 'setTransport'));

        $method = new \ReflectionMethod(\Application\SystemMails\SystemMailer::class, 'createTransport');
        $this->assertTrue($method->isProtected());

        $shared = \Application\AppFactory::createSystemMailer();
        $this->assertSame($shared, \Application\AppFactory::createSystemMailer());
    }

    public function test_configuredRecipients() : void
    {
        $mailer = \Application\AppFactory::createSystemMailer();

        $this->assertNotEmpty($mailer->getConfiguredRecipients());
        $this->assertSame(
            \Application\ConfigSettings\AppConfig::getSystemEmailRecipients(),
            $mailer->getConfiguredRecipients()
        );
    }

    public function test_systemEmailRecipientsAreParsedFromConfig() : void
    {
        $expected = array();

        foreach(explode(',', TESTS_SYSTEM_EMAIL_RECIPIENTS) as $address)
        {
            $address = trim($address);

            if($address !== '') {
                $expected[] = $address;
            }
        }

        $this->assertSame($expected, \Application\ConfigSettings\AppConfig::getSystemEmailRecipients());
    }
}
