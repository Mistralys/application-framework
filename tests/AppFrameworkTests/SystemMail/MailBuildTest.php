<?php

declare(strict_types=1);

namespace AppFrameworkTests\SystemMail;

use AppFrameworkTestClasses\ApplicationTestCase;
use AppFrameworkTestClasses\Stubs\StringableStub;
use AppFrameworkTestClasses\Stubs\SystemMails\CapturingMailTransport;
use AppFrameworkTestClasses\Stubs\SystemMails\HTMLFailureSystemMail;
use AppFrameworkTestClasses\Stubs\SystemMails\TestSystemMailer;
use Application\SystemMails\SystemMail;
use Application\SystemMails\SystemMailException;
use PHPMailer\PHPMailer\PHPMailer;

final class MailBuildTest extends ApplicationTestCase
{
    private TestSystemMailer $mailer;

    protected function setUp() : void
    {
        parent::setUp();

        $this->mailer = new TestSystemMailer(new CapturingMailTransport());
    }

    public function test_htmlMailWithAlternative() : void
    {
        $mail = $this->mailer->createMail()->setSubject('Build subject')->para('Build content');

        $php = $mail->createMailer();

        $this->assertSame('Build subject', $php->Subject);
        $this->assertStringContainsString('Build content', $php->Body);
        $this->assertNotEmpty($php->AltBody);
        $this->assertStringContainsString('Build content', $php->AltBody);
        $this->assertSame(PHPMailer::CHARSET_UTF8, $php->CharSet);
        $this->assertSame('text/html', $php->ContentType);
    }

    public function test_bodyTextOnlyIsPlainTextMail() : void
    {
        $php = $this->mailer->createMail()->setSubject('S')->setBodyText('Plain body')->createMailer();

        $this->assertSame('Plain body', $php->Body);
        $this->assertSame('text/plain', $php->ContentType);
    }

    public function test_explicitBodyTextIsAlternative() : void
    {
        $php = $this->mailer->createMail()->setSubject('S')->para('Block')->setBodyText('Explicit')->createMailer();

        $this->assertSame('Explicit', $php->AltBody);
        $this->assertStringContainsString('Block', $php->Body);
    }

    public function test_senderComesFromMailer() : void
    {
        $php = $this->mailer->createMail()->setSubject('S')->para('x')->createMailer();

        $this->assertSame($this->mailer->getSenderEmail(), $php->From);
        $this->assertSame($this->mailer->getSenderName(), $php->FromName);
    }

    public function test_transportIsMemoized() : void
    {
        $this->assertSame($this->mailer->getTransport(), $this->mailer->getTransport());
    }

    public function test_noRecipients() : void
    {
        $mailer = new TestSystemMailer(new CapturingMailTransport(), array());
        $mail = $mailer->createMail()->setSubject('S')->para('x');

        $this->assertExceptionCode(SystemMailException::ERROR_NO_RECIPIENTS, static function () use ($mail) : void {
            $mail->createMailer();
        });
        $this->assertExceptionCode(SystemMailException::ERROR_NO_RECIPIENTS, static function () use ($mail) : void {
            $mail->send();
        });
    }

    public function test_invalidRecipient() : void
    {
        $mailer = new TestSystemMailer(new CapturingMailTransport(), array('not-an-address'));
        $mail = $mailer->createMail()->setSubject('S')->para('x');

        $this->assertExceptionCode(SystemMailException::ERROR_INVALID_ADDRESS, static function () use ($mail) : void {
            $mail->createMailer();
        });
    }

    public function test_htmlFailureThrowsWithPrevious() : void
    {
        $transport = new CapturingMailTransport();
        $mail = new HTMLFailureSystemMail(new TestSystemMailer($transport));
        $mail->setSubject('S')->para('x');

        try {
            $mail->send();
            $this->fail('Exception expected.');
        } catch (SystemMailException $e) {
            $this->assertSame(SystemMailException::ERROR_HTML_RENDERING_FAILED, $e->getCode());
            $this->assertNotNull($e->getPrevious());
            $this->assertSame(HTMLFailureSystemMail::FAILURE_MESSAGE, $e->getPrevious()->getMessage());
        }

        $this->assertSame(0, $transport->getSendCount());
    }

    public function test_plainTextOnlyNeverRendersHTML() : void
    {
        $mail = new HTMLFailureSystemMail($this->mailer);
        $mail->setSubject('S')->para('Some <b>text</b>')->setPlainTextOnly();

        $php = $mail->createMailer();

        $this->assertTrue($mail->isPlainTextOnly());
        $this->assertSame(0, $mail->getRenderCalls());
        $this->assertSame($mail->renderPlainText(), $php->Body);
        $this->assertSame('text/plain', $php->ContentType);
    }

    public function test_mailJoinsBlocks() : void
    {
        $mail = $this->mailer->createMail()->para('One')->para('Two');

        $this->assertSame("One\n\nTwo", $mail->renderPlainText());
    }

    public function test_preheaderAcceptsStringables() : void
    {
        $mail = $this->mailer->createMail();

        $this->assertSame('5', $mail->setPreheaderText(5)->getPreheaderText());
        $this->assertSame(StringableStub::RETURN_VALUE, $mail->setPreheaderText(new StringableStub())->getPreheaderText());
    }

    public function test_subjectControlCharactersAreCollapsed() : void
    {
        $mail = $this->mailer->createMail()->setSubject("Line one\r\nLine two\t end");

        $this->assertSame('Line one Line two end', $mail->getSubject());
    }

    public function test_subjectUnicodeSeparatorsAreCollapsed() : void
    {
        $mail = $this->mailer->createMail()->setSubject("One\u{2028}Two\u{2029}Three\u{0085}Four");

        $this->assertSame('One Two Three Four', $mail->getSubject());
    }

    public function test_subjectWithInvalidUTF8StillCollapsesControlCharacters() : void
    {
        $mail = $this->mailer->createMail()->setSubject("Bad \xC3\x28 byte\r\nnext");

        $this->assertSame("Bad \xC3\x28 byte next", $mail->getSubject());
    }

    public function test_subjectOfControlCharactersOnlyIsEmpty() : void
    {
        $mail = $this->mailer->createMail()->setSubject("\r\n\u{2028}");

        $this->assertSame('', $mail->getSubject());

        $mail->para('x');
        $this->assertExceptionCode(SystemMailException::ERROR_NO_SUBJECT_SET, static function () use ($mail) : void {
            $mail->createMailer();
        });
    }

    public function test_escapeText() : void
    {
        $this->assertSame('A &lt;b&gt; &amp; &quot;c&quot; &#039;d&#039;', SystemMail::escapeText('A <b> & "c" \'d\''));
        $this->assertSame("a\u{FFFD}b", SystemMail::escapeText("a\xC3b"));
    }

    private function assertExceptionCode(int $code, callable $callback) : void
    {
        try {
            $callback();
        } catch (SystemMailException $e) {
            $this->assertSame($code, $e->getCode());
            return;
        }

        $this->fail('Exception expected.');
    }
}
