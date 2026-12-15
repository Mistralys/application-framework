<?php

declare(strict_types=1);

namespace AppFrameworkTests\SystemMail;

use AppFrameworkTestClasses\ApplicationTestCase;
use Application\AppFactory;
use Application\SystemMails\SystemMailer;
use Application\SystemMails\SystemMailException;

final class RenderingTest extends ApplicationTestCase
{
    public function test_subject() : void
    {
        $mail = $this->mailer->createMail();
        $mail->setSubject('Test subject');

        $this->assertStringContainsString('Test subject', $mail->renderHTML());
    }

    public function test_preheader() : void
    {
        $mail = $this->mailer->createMail();
        $mail->setPreheaderText('Preheader text');

        $this->assertStringContainsString('Preheader text', $mail->renderHTML());
    }

    public function test_preheaderAcceptsNumbers() : void
    {
        $mail = $this->mailer->createMail();
        $mail->setPreheaderText(42);

        $this->assertSame('42', $mail->getPreheaderText());
    }

    public function test_subjectIsEscaped() : void
    {
        $mail = $this->mailer->createMail();
        $mail->setSubject('A <b> & "c"');

        $html = $mail->renderHTML();
        $this->assertStringContainsString('<title>A &lt;b&gt; &amp; &quot;c&quot;</title>', $html);
        $this->assertStringNotContainsString('<title>A <b>', $html);
    }

    public function test_preheaderIsEscaped() : void
    {
        $mail = $this->mailer->createMail();
        $mail->setPreheaderText('<i>preview</i>');

        $html = $mail->renderHTML();
        $this->assertStringContainsString('&lt;i&gt;preview&lt;/i&gt;', $html);
        $this->assertStringNotContainsString('<i>preview</i>', $html);
    }

    public function test_separatorRendersRule() : void
    {
        $mail = $this->mailer->createMail();
        $mail->separator();

        $this->assertStringContainsString('<hr/>', $mail->renderHTML());
    }

    public function test_paragraph() : void
    {
        $mail = $this->mailer->createMail();
        $mail->para('Paragraph one');
        $mail->para('Paragraph two');

        $html = $mail->renderHTML();
        $this->assertStringContainsString('Paragraph one', $html);
        $this->assertStringContainsString('Paragraph two', $html);
    }

    public function test_button() : void
    {
        $mail = $this->mailer->createMail();
        $mail->button('Button text', 'https://example.com');

        $html = $mail->renderHTML();
        $this->assertStringContainsString('Button text', $html);
        $this->assertStringContainsString('https://example.com', $html);
    }

    public function test_preformattedIsEscaped() : void
    {
        $mail = $this->mailer->createMail();
        $mail->preformatted('a <script>alert(1)</script> b');

        $html = $mail->renderHTML();
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
    }

    public function test_buttonURLIsEscaped() : void
    {
        $mail = $this->mailer->createMail();
        $mail->button('Go', 'https://example.com/?a=1&b="2"');

        $html = $mail->renderHTML();
        $this->assertStringContainsString('href="https://example.com/?a=1&amp;b=&quot;2&quot;"', $html);
    }

    public function test_buttonLabelIsEscaped() : void
    {
        $mail = $this->mailer->createMail();
        $mail->button('A <b>&"x"', 'https://example.com');

        $html = $mail->renderHTML();
        $this->assertStringContainsString('A &lt;b&gt;&amp;&quot;x&quot;', $html);
        $this->assertStringNotContainsString('A <b>', $html);
    }

    public function test_subjectInvalidUTF8IsSubstituted() : void
    {
        $mail = $this->mailer->createMail();
        $mail->setSubject("Bad \xC3\x28 subject");

        $html = $mail->renderHTML();
        $this->assertMatchesRegularExpression('/<title>[^<]*\x{FFFD}[^<]*<\/title>/u', $html);
        $this->assertStringNotContainsString("\xC3\x28", $html);
    }

    public function test_preheaderInvalidUTF8IsSubstituted() : void
    {
        $mail = $this->mailer->createMail();
        $mail->setPreheaderText("Pre \xC3\x28 header");

        $html = $mail->renderHTML();
        $this->assertStringContainsString("Pre \u{FFFD}( header", $html);
        $this->assertStringNotContainsString("\xC3\x28", $html);
    }

    public function test_recipientsNotEmpty() : void
    {
        $mail = $this->mailer->createMail();

        $this->assertNotEmpty($mail->getRecipients());
    }

    public function test_emptyBodyException() : void
    {
        $mail = $this->mailer->createMail();
        $mail->setSubject('Some subject');

        $this->expectExceptionCode(SystemMailException::ERROR_NO_BODY_CONTENT);

        $mail->createMailer();
    }

    public function test_emptySubjectException() : void
    {
        $mail = $this->mailer->createMail();
        $mail->para('Some content');

        $this->expectExceptionCode(SystemMailException::ERROR_NO_SUBJECT_SET);

        $mail->createMailer();
    }

    public function test_createMailerInstance() : void
    {
        $mail = $this->mailer->createMail();
        $mail->setSubject('Some subject');
        $mail->para('Some content');

        $this->assertSame('Some subject', $mail->createMailer()->Subject);
    }

    private SystemMailer $mailer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mailer = AppFactory::createSystemMailer();
    }
}
