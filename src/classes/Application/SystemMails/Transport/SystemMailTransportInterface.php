<?php

declare(strict_types=1);

namespace Application\SystemMails\Transport;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Transport used by the system mailer to hand a fully assembled
 * mail over for delivery.
 *
 * NOTE: The label and diagnostics are used on the send path and in
 * logs, so they must not depend on a selected locale (no `t()` calls).
 *
 * @package Application
 * @subpackage SystemMails
 */
interface SystemMailTransportInterface
{
    /**
     * Human-readable transport label. Locale-independent.
     */
    public function getLabel() : string;

    /**
     * Transport settings relevant for troubleshooting. Locale-independent.
     *
     * @return array<string,string>
     */
    public function getDiagnostics() : array;

    /**
     * Sends the mail.
     *
     * @param PHPMailer $mail
     * @return void
     * @throws PHPMailerException If the mail could not be sent.
     */
    public function send(PHPMailer $mail) : void;
}
