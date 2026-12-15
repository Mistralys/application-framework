<?php

declare(strict_types=1);

namespace Application\SystemMails;

use Application\SystemMails\MailContents\BaseMailContent;
use Application\SystemMails\MailContents\MailButton;
use Application\SystemMails\MailContents\MailParagraph;
use Application\SystemMails\MailContents\MailPreformatted;
use Application\SystemMails\MailContents\MailSeparator;
use AppUtils\Interfaces\StringableInterface;
use Application_Interfaces_Loggable;
use Application_Traits_Loggable;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;
use template_default_system_mail_html_email;
use UI;
use Throwable;
use UI_Exception;

/**
 * A system mail: a plain state holder (subject, content blocks, optional
 * plain text body, restricted recipient) that builds exactly one
 * PHPMailer instance in {@see self::createMailer()} and sends it through
 * the transport of its {@see SystemMailer}.
 *
 * ## Failure contract
 *
 * Nothing fails silently. Assembling and sending throw a
 * {@see SystemMailException}, which logs itself:
 *
 * - {@see SystemMailException::ERROR_NO_RECIPIENTS}: no recipients.
 * - {@see SystemMailException::ERROR_NO_SUBJECT_SET}: no subject.
 * - {@see SystemMailException::ERROR_NO_BODY_CONTENT}: no content blocks and no body text.
 * - {@see SystemMailException::ERROR_INVALID_ADDRESS}: invalid sender or recipient address.
 * - {@see SystemMailException::ERROR_HTML_RENDERING_FAILED}: rendering the HTML failed;
 *   there is no fallback, use {@see self::setPlainTextOnly()} to opt in to plain text.
 * - {@see SystemMailException::ERROR_RECIPIENT_NOT_CONFIGURED}: {@see self::limitToRecipient()}
 *   was given an address that is not configured.
 * - {@see SystemMailException::ERROR_SEND_FAILED}: the transport failed; the original
 *   exception is the previous exception.
 *
 * ## Locale independence
 *
 * No translation functions are used on the build and send path: messages,
 * developer details and log lines are English literals. External text
 * (subject, addresses, error info) is only ever passed as log format arguments.
 *
 * @package Application
 * @subpackage SystemMails
 */
class SystemMail implements Application_Interfaces_Loggable
{
    use Application_Traits_Loggable;

    private SystemMailer $systemMailer;

    /**
     * @var BaseMailContent[]
     */
    private array $contents = array();
    private string $preheaderText = '';
    private string $subject = '';
    private string $bodyText = '';
    private ?string $restrictedRecipient = null;
    private bool $plainTextOnly = false;

    public function __construct(SystemMailer $systemMailer)
    {
        $this->systemMailer = $systemMailer;
    }

    public function getLogIdentifier() : string
    {
        return 'System mail';
    }

    /**
     * The single way to embed plain text in HTML mail content.
     * Locale- and driver-independent, so it is safe to use before
     * the application has finished booting. Invalid UTF-8 bytes
     * are replaced with U+FFFD instead of emptying the result.
     *
     * @param string $text
     * @return string
     */
    public static function escapeText(string $text) : string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function getPreheaderText(): string
    {
        return $this->preheaderText;
    }

    /**
     * Sets the preheader text. It is plain text, and is escaped
     * when rendered in the HTML layout.
     *
     * @param string|number|StringableInterface $text
     * @return $this
     * @throws UI_Exception
     */
    public function setPreheaderText($text) : self
    {
        $this->preheaderText = toString($text);
        return $this;
    }

    /**
     * Sets the subject. It is plain text and always single-line: each
     * run of control characters (including CR and LF) and of Unicode
     * line/paragraph separators, with the spaces around it, is collapsed into one space, and the
     * result is trimmed. It is escaped when rendered in the HTML layout.
     *
     * @param string|number|StringableInterface $title
     * @return $this
     * @throws UI_Exception
     */
    public function setSubject($title) : self
    {
        $this->subject = $this->normalizeSubject(toString($title));
        return $this;
    }

    private function normalizeSubject(string $subject) : string
    {
        $result = preg_replace('/ *[\p{Cc}\x{2028}\x{2029}]+ */u', ' ', $subject);

        // The unicode pattern returns null on invalid UTF-8: collapse bytewise instead.
        if($result === null) {
            $result = preg_replace('/ *[\x00-\x1F\x7F]+ */', ' ', $subject) ?? $subject;
        }

        return trim($result);
    }

    /**
     * @return BaseMailContent[]
     */
    public function getContents(): array
    {
        return $this->contents;
    }

    /**
     * Adds a paragraph. The text is HTML by contract (not escaped),
     * for use within the mailing's body. The frame around this,
     * from the head to the footer, is added automatically.
     *
     * @param string|number|StringableInterface $text
     * @return $this
     * @throws UI_Exception
     */
    public function para($text) : self
    {
        $this->contents[] = new MailParagraph($text);
        return $this;
    }

    /**
     * @return $this
     */
    public function separator() : self
    {
        $this->contents[] = new MailSeparator();
        return $this;
    }

    /**
     * @param string|number|StringableInterface $text
     * @return $this
     * @throws UI_Exception
     */
    public function preformatted($text) : self
    {
        $this->contents[] = new MailPreformatted($text);
        return $this;
    }

    /**
     * Adds a button. The label is plain text (escaped when rendered
     * in the HTML mail, used verbatim in the plain text alternative).
     * The URL must be an https, http or mailto URL, see
     * {@see MailButton::isAllowedURL()}; it is escaped when rendered.
     *
     * @param string|number|StringableInterface $label Plain text.
     * @param string $url
     * @return self
     * @throws UI_Exception
     * @throws SystemMailException {@see SystemMailException::ERROR_INVALID_BUTTON_URL} if the URL is not allowed.
     */
    public function button($label, string $url) : self
    {
        $this->contents[] = new MailButton($label, $url);
        return $this;
    }

    /**
     * Plain text to use for the mail body.
     *
     * Without content blocks, the mail is sent as a plain text mail with
     * this text as its body. With content blocks, it is used as the
     * plain-text alternative of the HTML mail instead of the generated one.
     *
     * @param string|number|StringableInterface $body
     * @return $this
     * @throws UI_Exception
     */
    public function setBodyText($body) : self
    {
        $this->bodyText = toString($body);
        return $this;
    }

    public function getBodyText() : string
    {
        return $this->bodyText;
    }

    /**
     * Opts in to sending the mail as plain text only, even when it has
     * content blocks. The HTML is then never rendered.
     *
     * @param bool $enabled
     * @return $this
     */
    public function setPlainTextOnly(bool $enabled = true) : self
    {
        $this->plainTextOnly = $enabled;
        return $this;
    }

    public function isPlainTextOnly() : bool
    {
        return $this->plainTextOnly;
    }

    /**
     * Restricts the mail to a single recipient, which must be one of the
     * configured system recipients (compared case-insensitively).
     *
     * @param string $email
     * @return $this
     * @throws SystemMailException {@see SystemMailException::ERROR_RECIPIENT_NOT_CONFIGURED}
     */
    public function limitToRecipient(string $email) : self
    {
        $email = trim($email);

        foreach($this->systemMailer->getConfiguredRecipients() as $configured) {
            if(strcasecmp($configured, $email) === 0) {
                $this->restrictedRecipient = $configured;
                return $this;
            }
        }

        throw new SystemMailException(
            'The recipient is not one of the configured system recipients.',
            sprintf(
                'Requested: [%s]. Configured: [%s].',
                $email,
                implode(', ', $this->systemMailer->getConfiguredRecipients())
            ),
            SystemMailException::ERROR_RECIPIENT_NOT_CONFIGURED
        );
    }

    /**
     * The effective recipients: the restricted recipient if set,
     * otherwise all configured system recipients.
     *
     * @return string[]
     */
    public function getRecipients() : array
    {
        if($this->restrictedRecipient !== null) {
            return array($this->restrictedRecipient);
        }

        return $this->systemMailer->getConfiguredRecipients();
    }

    public function getSubject() : string
    {
        return $this->subject;
    }

    /**
     * Creates the fully configured PHPMailer instance used to send the email.
     *
     * @return PHPMailer
     * @throws SystemMailException
     */
    public function createMailer() : PHPMailer
    {
        $recipients = $this->getRecipients();

        if(empty($recipients)) {
            throw new SystemMailException(
                'No recipients to send the mail to.',
                'No system recipients are configured.',
                SystemMailException::ERROR_NO_RECIPIENTS
            );
        }

        if($this->subject === '') {
            throw new SystemMailException(
                'No subject has been set.',
                'The subject is empty.',
                SystemMailException::ERROR_NO_SUBJECT_SET
            );
        }

        if(empty($this->contents) && $this->bodyText === '') {
            throw new SystemMailException(
                'No body content has been set.',
                'Both the content blocks and the plain text are empty.',
                SystemMailException::ERROR_NO_BODY_CONTENT
            );
        }

        // Rendering happens before the PHPMailer is built, so that
        // a rendering error is reported as such.
        $html = null;
        if(!empty($this->contents) && !$this->plainTextOnly) {
            $html = $this->renderHTMLSafe();
        }

        try
        {
            $mail = new PHPMailer(true);
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->setFrom($this->systemMailer->getSenderEmail(), $this->systemMailer->getSenderName());

            foreach($recipients as $recipient) {
                $mail->addAddress($recipient);
            }
        }
        catch (PHPMailerException $e)
        {
            throw new SystemMailException(
                'A sender or recipient address is invalid.',
                sprintf(
                    'Sender: [%s], recipients: [%s]. Error: %s',
                    $this->systemMailer->getSenderEmail(),
                    implode(', ', $recipients),
                    $e->getMessage()
                ),
                SystemMailException::ERROR_INVALID_ADDRESS,
                $e
            );
        }

        $mail->Subject = $this->subject;

        if($html !== null) {
            $mail->isHTML();
            $mail->Body = $html;
            $mail->AltBody = $this->bodyText !== '' ? $this->bodyText : $this->renderPlainText();
        } else {
            $mail->isHTML(false);
            $mail->Body = $this->bodyText !== '' ? $this->bodyText : $this->renderPlainText();
        }

        return $mail;
    }

    /**
     * Sends the mail through the transport of the system mailer.
     *
     * @return $this
     * @throws SystemMailException
     */
    public function send() : self
    {
        $mail = $this->createMailer();
        $transport = $this->systemMailer->getTransport();
        $recipients = $this->getRecipients();

        try
        {
            $transport->send($mail);
        }
        catch (Throwable $e)
        {
            $this->logError(
                'Sending failed via [%s]. Subject: [%s], recipients: [%s]. Error: %s',
                $transport->getLabel(),
                $this->subject,
                implode(', ', $recipients),
                $mail->ErrorInfo . ' / ' . $e->getMessage()
            );

            throw new SystemMailException(
                'The mail could not be sent.',
                sprintf(
                    'Transport: [%s]. Subject: [%s]. Recipients: [%s]. Error info: %s. Error: %s',
                    $transport->getLabel(),
                    $this->subject,
                    implode(', ', $recipients),
                    $mail->ErrorInfo,
                    $e->getMessage()
                ),
                SystemMailException::ERROR_SEND_FAILED,
                $e
            );
        }

        $this->log(
            'Sent via [%s]. Subject: [%s], recipients: [%s].',
            $transport->getLabel(),
            $this->subject,
            implode(', ', $recipients)
        );

        return $this;
    }

    /**
     * @return string
     * @throws SystemMailException
     */
    private function renderHTMLSafe() : string
    {
        try
        {
            return $this->renderHTML();
        }
        catch (Throwable $e)
        {
            throw new SystemMailException(
                'Rendering the HTML of the mail failed.',
                'Error: ' . $e->getMessage(),
                SystemMailException::ERROR_HTML_RENDERING_FAILED,
                $e
            );
        }
    }

    /**
     * Renders the plain-text form of the content blocks,
     * joined by blank lines.
     *
     * @return string
     */
    public function renderPlainText() : string
    {
        $parts = array();

        foreach($this->contents as $content) {
            $parts[] = $content->renderPlainText();
        }

        return implode("\n\n", $parts);
    }

    /**
     * @return string
     * @throws UI_Exception
     * @see template_default_system_mail_html_email
     */
    public function renderHTML() : string
    {
        return UI::getInstance()
            ->createTemplate(template_default_system_mail_html_email::TEMPLATE_ID)
            ->setVar(template_default_system_mail_html_email::VAR_EMAIL_INSTANCE, $this)
            ->render();
    }
}
