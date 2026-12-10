<?php

declare(strict_types=1);

namespace Application\SystemMails\Transport;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Default transport: sends via the PHP `mail()` function.
 *
 * Label and diagnostics are locale-independent (no `t()` calls), as
 * required by {@see SystemMailTransportInterface}.
 *
 * @package Application
 * @subpackage SystemMails
 */
class MailFunctionTransport implements SystemMailTransportInterface
{
    public function getLabel() : string
    {
        return 'PHP mail() function';
    }

    public function getDiagnostics() : array
    {
        $result = array();

        foreach (array('sendmail_path', 'SMTP', 'smtp_port') as $name) {
            $value = ini_get($name);
            $result[$name] = $value === false ? '' : (string)$value;
        }

        return $result;
    }

    public function send(PHPMailer $mail) : void
    {
        $mail->isMail();

        if ($mail->send() === false) {
            throw new PHPMailerException($mail->ErrorInfo);
        }
    }
}
