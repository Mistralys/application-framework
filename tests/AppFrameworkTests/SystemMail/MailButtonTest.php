<?php

declare(strict_types=1);

namespace AppFrameworkTests\SystemMail;

use AppFrameworkTestClasses\ApplicationTestCase;
use Application\SystemMails\MailContents\MailButton;
use Application\AppFactory;
use Application\SystemMails\SystemMailException;

final class MailButtonTest extends ApplicationTestCase
{
    public function test_allowedSchemes() : void
    {
        foreach(array('https://example.com', 'http://example.com/a?b=1', 'mailto:a@example.com', 'HTTPS://example.com') as $url) {
            $this->assertSame($url, (new MailButton('Go', $url))->getURL());
        }
    }

    public function test_disallowedSchemesThrow() : void
    {
        foreach(array('javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'data:text/html,x', 'vbscript:x', 'file:///etc/passwd', 'ftp://example.com') as $url) {
            $this->assertInvalidURL($url);
        }
    }

    public function test_buttonMethodThrows() : void
    {
        $mail = AppFactory::createSystemMailer()->createMail();

        $this->expectException(SystemMailException::class);
        $this->expectExceptionCode(SystemMailException::ERROR_INVALID_BUTTON_URL);

        $mail->button('Go', 'javascript:alert(1)');
    }

    public function test_obfuscatedURLsThrow() : void
    {
        foreach(array(' https://example.com', "java\tscript:alert(1)", "https://a\nb", "https://a\x01b", 'https://a b') as $url) {
            $this->assertInvalidURL($url);
        }
    }

    public function test_relativeAndEmptyURLsThrow() : void
    {
        foreach(array('/path', '//evil.example', 'example.com', '', 'https://', 'mailto:') as $url) {
            $this->assertInvalidURL($url);
        }
    }

    public function test_invalidUTF8URLThrows() : void
    {
        $this->assertFalse(MailButton::isAllowedURL("https://example.com/\xC3\x28"));

        $this->assertInvalidURL("https://example.com/\xC3\x28");
    }

    public function test_isAllowedURL() : void
    {
        $this->assertTrue(MailButton::isAllowedURL('https://example.com'));
        $this->assertTrue(MailButton::isAllowedURL('mailto:a@example.com'));
        $this->assertFalse(MailButton::isAllowedURL('javascript:alert(1)'));
        $this->assertFalse(MailButton::isAllowedURL(''));
    }

    private function assertInvalidURL(string $url) : void
    {
        try {
            new MailButton('Go', $url);
        } catch (SystemMailException $e) {
            $this->assertSame(SystemMailException::ERROR_INVALID_BUTTON_URL, $e->getCode(), $url);
            return;
        }

        $this->fail('No exception thrown for URL: '.json_encode($url, JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
