<?php

declare(strict_types=1);

namespace AppFrameworkTests\SystemMail;

use Application\SystemMails\MailContents\MailButton;
use Application\SystemMails\MailContents\MailParagraph;
use Application\SystemMails\MailContents\MailPreformatted;
use Application\SystemMails\MailContents\MailSeparator;
use PHPUnit\Framework\TestCase;

final class PlainTextRenderingTest extends TestCase
{
    public function test_paragraphStripsTags() : void
    {
        $block = new MailParagraph('Hello <b>world</b> &amp; <a href="x">you</a>');

        $this->assertSame('Hello world & you', $block->renderPlainText());
    }

    public function test_paragraphKeepsLineBreaks() : void
    {
        $block = new MailParagraph('One<br>Two<br/>Three');

        $this->assertSame("One\nTwo\nThree", $block->renderPlainText());
    }

    public function test_paragraphKeepsParagraphBreaks() : void
    {
        $block = new MailParagraph('<p>One</p><p>Two</p>');

        $this->assertSame("One\n\nTwo", $block->renderPlainText());
    }

    public function test_preformattedVerbatim() : void
    {
        $text = "Line <1>\n  Line 2 &amp;";

        $this->assertSame($text, (new MailPreformatted($text))->renderPlainText());
    }

    public function test_separatorLine() : void
    {
        $this->assertMatchesRegularExpression('/^-{3,}$/', (new MailSeparator())->renderPlainText());
    }

    public function test_buttonLabelAndURL() : void
    {
        $button = new MailButton('Click <b>me</b>', 'https://example.com/?a=1&b=2');

        $this->assertSame('Click <b>me</b>: https://example.com/?a=1&b=2', $button->renderPlainText());
    }

    public function test_paragraphCollapsesThreeOrMoreBreaks() : void
    {
        $this->assertSame("A\n\nB", (new MailParagraph('A<br><br><br><br>B'))->renderPlainText());
        $this->assertSame("A\n\nB", (new MailParagraph('<p>A</p><p></p><p>B</p>'))->renderPlainText());
    }

    public function test_paragraphUppercaseTags() : void
    {
        $this->assertSame("A\nB", (new MailParagraph('A<BR>B'))->renderPlainText());
        $this->assertSame("A\nB", (new MailParagraph('A<BR/>B'))->renderPlainText());
        $this->assertSame("A\n\nB", (new MailParagraph('<P>A</P><P>B</P>'))->renderPlainText());
    }
}
