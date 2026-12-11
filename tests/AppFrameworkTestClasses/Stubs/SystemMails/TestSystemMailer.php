<?php

declare(strict_types=1);

namespace AppFrameworkTestClasses\Stubs\SystemMails;

use Application\SystemMails\SystemMailer;
use Application\SystemMails\Transport\SystemMailTransportInterface;

/**
 * Named (not anonymous) mailer for tests: fixed transport and,
 * optionally, fixed recipients. Never replaces the factory instance.
 */
class TestSystemMailer extends SystemMailer
{
    private SystemMailTransportInterface $testTransport;

    /**
     * @var string[]|null
     */
    private ?array $testRecipients;

    /**
     * @param SystemMailTransportInterface $transport
     * @param string[]|null $recipients Null to use the configured recipients.
     */
    public function __construct(SystemMailTransportInterface $transport, ?array $recipients = null)
    {
        $this->testTransport = $transport;
        $this->testRecipients = $recipients;
    }

    public function getConfiguredRecipients() : array
    {
        return $this->testRecipients ?? parent::getConfiguredRecipients();
    }

    protected function createTransport() : SystemMailTransportInterface
    {
        return $this->testTransport;
    }
}
