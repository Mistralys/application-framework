<?php

declare(strict_types=1);

namespace Application\SystemMails\Diagnostics;

use Application\SystemMails\SystemMailException;
use DateTimeImmutable;

/**
 * The outcome of a test mail sent by the {@see TestMailSender}.
 *
 * @package Application
 * @subpackage SystemMails
 */
class TestMailResult
{
    private string $recipient;
    private string $transportLabel;
    private DateTimeImmutable $sentAt;
    private ?SystemMailException $exception;

    public function __construct(string $recipient, string $transportLabel, DateTimeImmutable $sentAt, ?SystemMailException $exception = null)
    {
        $this->recipient = $recipient;
        $this->transportLabel = $transportLabel;
        $this->sentAt = $sentAt;
        $this->exception = $exception;
    }

    public function isSuccess() : bool
    {
        return $this->exception === null;
    }

    public function getRecipient() : string
    {
        return $this->recipient;
    }

    public function getTransportLabel() : string
    {
        return $this->transportLabel;
    }

    public function getSentAt() : DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function getException() : ?SystemMailException
    {
        return $this->exception;
    }
}
