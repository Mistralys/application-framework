<?php

declare(strict_types=1);

namespace AppFrameworkTestClasses\Stubs\SystemMails;

use Application\SystemMails\Transport\SystemMailTransportInterface;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Test transport that always fails.
 */
class FailingMailTransport implements SystemMailTransportInterface
{
    public const string FAILURE_MESSAGE = 'Simulated transport failure';

    private PHPMailerException $exception;

    public function __construct()
    {
        $this->exception = new PHPMailerException(self::FAILURE_MESSAGE);
    }

    public function getException() : PHPMailerException
    {
        return $this->exception;
    }

    public function getLabel() : string
    {
        return 'Failing test transport';
    }

    public function getDiagnostics() : array
    {
        return array();
    }

    public function send(PHPMailer $mail) : void
    {
        throw $this->exception;
    }
}
