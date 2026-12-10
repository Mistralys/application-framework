<?php

declare(strict_types=1);

namespace Application\SystemMails\Diagnostics;

use Application\SystemMails\SystemMailer;
use Application\SystemMails\SystemMailException;
use DateTimeImmutable;

/**
 * Sends a diagnostic test mail to one of the configured system recipients
 * and reports the outcome as a {@see TestMailResult}. Failures are returned,
 * not thrown, so that the caller can show the full detail.
 *
 * Translation is allowed here: this class only runs in a booted UI. The
 * mail send path itself stays free of translation.
 *
 * @package Application
 * @subpackage SystemMails
 */
class TestMailSender
{
    private SystemMailer $mailer;

    public function __construct(SystemMailer $mailer)
    {
        $this->mailer = $mailer;
    }

    public function send(string $recipient, string $note, string $requestedBy, string $screenURL) : TestMailResult
    {
        $transport = $this->mailer->getTransport();
        $sentAt = new DateTimeImmutable();

        try
        {
            $mail = $this->mailer->createMail();
            $mail->setSubject(t('%1$s system mail test', $this->mailer->getSenderName()));
            $mail->para(t('This is a test mail, requested by %1$s.', '<strong>'.$this->escape($requestedBy).'</strong>'));
            $mail->para(t('Time:').' '.$sentAt->format('Y-m-d H:i:s'));
            $mail->para(t('Host:').' '.$this->escape((string)gethostname()));

            if($note !== '') {
                $mail->para(t('Note:').' '.$this->escape($note));
            }

            $mail->preformatted($this->renderDiagnostics());
            $mail->separator();
            $mail->button(t('Open the test screen'), $screenURL);

            $mail->limitToRecipient($recipient);
            $mail->send();
        }
        catch (SystemMailException $e)
        {
            return new TestMailResult($recipient, $transport->getLabel(), $sentAt, $e);
        }

        return new TestMailResult($recipient, $transport->getLabel(), $sentAt);
    }

    private function renderDiagnostics() : string
    {
        $transport = $this->mailer->getTransport();

        $lines = array(
            'Sender: '.$this->mailer->getSenderName().' <'.$this->mailer->getSenderEmail().'>',
            'Transport: '.$transport->getLabel()
        );

        foreach($transport->getDiagnostics() as $name => $value) {
            $lines[] = $name.': '.$value;
        }

        return implode("\n", $lines);
    }

    private function escape(string $text) : string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
