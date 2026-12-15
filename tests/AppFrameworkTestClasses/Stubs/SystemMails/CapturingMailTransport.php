<?php

declare(strict_types=1);

namespace AppFrameworkTestClasses\Stubs\SystemMails;

use Application\SystemMails\Transport\SystemMailTransportInterface;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Test transport that captures the mail instead of sending it.
 */
class CapturingMailTransport implements SystemMailTransportInterface
{
    private ?PHPMailer $captured = null;
    private string $mime = '';
    private int $sendCount = 0;

    public function getLabel() : string
    {
        return 'Capturing test transport';
    }

    public function getDiagnostics() : array
    {
        return array();
    }

    public function send(PHPMailer $mail) : void
    {
        $this->sendCount++;
        $this->captured = $mail;
        $mail->preSend();
        $this->mime = $mail->getSentMIMEMessage();
    }

    public function getCaptured() : ?PHPMailer
    {
        return $this->captured;
    }

    public function getMIMEMessage() : string
    {
        return $this->mime;
    }

    public function getSendCount() : int
    {
        return $this->sendCount;
    }
}
