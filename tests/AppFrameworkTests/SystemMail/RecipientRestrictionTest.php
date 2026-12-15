<?php

declare(strict_types=1);

namespace AppFrameworkTests\SystemMail;

use AppFrameworkTestClasses\ApplicationTestCase;
use AppFrameworkTestClasses\Stubs\SystemMails\CapturingMailTransport;
use AppFrameworkTestClasses\Stubs\SystemMails\TestSystemMailer;
use Application\SystemMails\SystemMailException;

final class RecipientRestrictionTest extends ApplicationTestCase
{
    private TestSystemMailer $mailer;

    protected function setUp() : void
    {
        parent::setUp();

        $this->mailer = new TestSystemMailer(
            new CapturingMailTransport(),
            array('first@example.com', 'Second@Example.com')
        );
    }

    public function test_defaultsToAllRecipients() : void
    {
        $this->assertSame(
            array('first@example.com', 'Second@Example.com'),
            $this->mailer->createMail()->getRecipients()
        );
    }

    public function test_limitIsCaseInsensitive() : void
    {
        $mail = $this->mailer->createMail()->limitToRecipient('SECOND@example.COM');

        $this->assertSame(array('Second@Example.com'), $mail->getRecipients());
    }

    public function test_limitedMailGoesToOneAddress() : void
    {
        $mail = $this->mailer->createMail()->setSubject('S')->para('x')->limitToRecipient('first@example.com');

        $addresses = $mail->createMailer()->getToAddresses();

        $this->assertCount(1, $addresses);
        $this->assertSame('first@example.com', $addresses[0][0]);
    }

    public function test_unconfiguredRecipientThrows() : void
    {
        $this->expectException(SystemMailException::class);
        $this->expectExceptionCode(SystemMailException::ERROR_RECIPIENT_NOT_CONFIGURED);

        $this->mailer->createMail()->limitToRecipient('other@example.com');
    }
}
