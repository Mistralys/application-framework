<?php

declare(strict_types=1);

namespace AppFrameworkTests\SystemMail;

use AppFrameworkTestClasses\ApplicationTestCase;
use AppFrameworkTestClasses\Stubs\SystemMails\CapturingMailTransport;
use AppFrameworkTestClasses\Stubs\SystemMails\FailingMailTransport;
use AppFrameworkTestClasses\Stubs\SystemMails\TestSystemMailer;
use Application\SystemMails\Diagnostics\TestMailSender;
use Application\SystemMails\SystemMailException;

final class TestMailSenderTest extends ApplicationTestCase
{
    private const URL = 'https://example.com/test-screen';

    public function test_sendsToChosenRecipientOnly() : void
    {
        $transport = new CapturingMailTransport();
        $mailer = new TestSystemMailer($transport, array('one@example.com', 'two@example.com'));

        $result = (new TestMailSender($mailer))->send('two@example.com', 'Hello note', 'Tester', self::URL);

        $this->assertTrue($result->isSuccess());
        $this->assertNull($result->getException());
        $this->assertSame('two@example.com', $result->getRecipient());
        $this->assertSame($transport->getLabel(), $result->getTransportLabel());
        $this->assertSame(1, $transport->getSendCount());

        $captured = $transport->getCaptured();
        $this->assertNotNull($captured);
        $this->assertCount(1, $captured->getToAddresses());
        $this->assertSame('two@example.com', $captured->getToAddresses()[0][0]);

        $mime = $transport->getMIMEMessage();
        $this->assertStringContainsString('system mail test', $captured->Subject);
        $this->assertStringContainsString('Hello note', $captured->AltBody);
        $this->assertStringContainsString('Sender:', $captured->AltBody);
        $this->assertStringContainsString('Tester', $captured->Body);
        $this->assertStringContainsString(self::URL, $captured->Body);
        $this->assertStringContainsString('<pre', $captured->Body);
        $this->assertStringContainsString('<hr', $captured->Body);
        $this->assertNotSame('', $mime);
    }

    public function test_transportFailureYieldsFailedResult() : void
    {
        $mailer = new TestSystemMailer(new FailingMailTransport(), array('one@example.com'));

        $result = (new TestMailSender($mailer))->send('one@example.com', '', 'Tester', self::URL);

        $this->assertFalse($result->isSuccess());
        $this->assertNotNull($result->getException());
        $this->assertSame(SystemMailException::ERROR_SEND_FAILED, $result->getException()->getCode());
    }

    public function test_unconfiguredRecipientYieldsFailedResult() : void
    {
        $transport = new CapturingMailTransport();
        $mailer = new TestSystemMailer($transport, array('one@example.com'));

        $result = (new TestMailSender($mailer))->send('other@example.com', '', 'Tester', self::URL);

        $this->assertFalse($result->isSuccess());
        $this->assertNotNull($result->getException());
        $this->assertSame(SystemMailException::ERROR_RECIPIENT_NOT_CONFIGURED, $result->getException()->getCode());
        $this->assertSame(0, $transport->getSendCount());
    }

    public function test_noteIsEscaped() : void
    {
        $transport = new CapturingMailTransport();
        $mailer = new TestSystemMailer($transport, array('one@example.com'));

        (new TestMailSender($mailer))->send('one@example.com', '<script>alert(1)</script>', 'Tester', self::URL);

        $body = $transport->getCaptured()->Body;
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $body);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $body);
    }

    public function test_invalidScreenURLReturnsFailure() : void
    {
        $transport = new CapturingMailTransport();
        $mailer = new TestSystemMailer($transport, array('one@example.com'));

        $result = (new TestMailSender($mailer))->send('one@example.com', '', 'Tester', 'javascript:alert(1)');

        $this->assertFalse($result->isSuccess());
        $this->assertNotNull($result->getException());
        $this->assertSame(SystemMailException::ERROR_INVALID_BUTTON_URL, $result->getException()->getCode());
        $this->assertSame(0, $transport->getSendCount());
    }
}
