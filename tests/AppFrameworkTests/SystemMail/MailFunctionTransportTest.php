<?php

declare(strict_types=1);

namespace AppFrameworkTests\SystemMail;

use Application\SystemMails\Transport\MailFunctionTransport;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;
use PHPUnit\Framework\TestCase;

final class MailFunctionTransportTest extends TestCase
{
    public function test_falseReturnBecomesException() : void
    {
        // No recipient: preSend() fails before mail() is ever reached.
        $mail = new PHPMailer(false);
        $mail->Subject = 'Test';
        $mail->Body = 'Test';

        $this->expectException(PHPMailerException::class);

        (new MailFunctionTransport())->send($mail);
    }

    public function test_diagnosticsReportIniSettings() : void
    {
        $diagnostics = (new MailFunctionTransport())->getDiagnostics();

        $this->assertSame(array('sendmail_path', 'SMTP', 'smtp_port'), array_keys($diagnostics));

        foreach ($diagnostics as $name => $value) {
            $this->assertNotSame('', $name);
            $this->assertSame((string)$value, $value);
        }
    }

    public function test_labelIsUntranslatedLiteral() : void
    {
        $this->assertSame('PHP mail() function', (new MailFunctionTransport())->getLabel());
    }
}
