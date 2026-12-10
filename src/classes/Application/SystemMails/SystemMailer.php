<?php

declare(strict_types=1);

namespace Application\SystemMails;

use Application\ConfigSettings\AppConfig;
use Application\SystemMails\Admin\SystemMailAdminURLs;
use Application\SystemMails\Transport\MailFunctionTransport;
use Application\SystemMails\Transport\SystemMailTransportInterface;

/**
 * Entry point of the system mail module: creates mails and owns
 * everything the mails share, namely the sender, the configured
 * recipients and the transport used to deliver them.
 *
 * ## Failure contract
 *
 * A mail created here never fails silently: assembling or sending it
 * throws a {@see SystemMailException} (and logs it), see {@see SystemMail}.
 *
 * ## Transport
 *
 * The transport is chosen by {@see self::createTransport()} and is
 * deliberately not replaceable at runtime: the instance returned by the
 * application factory is process-wide, so a setter would be a global
 * mutator. Tests subclass the mailer and override the factory method.
 *
 * ## Locale independence
 *
 * Nothing on the send path uses translation functions: messages,
 * developer details and log lines are English literals, so that mail
 * delivery does not depend on the selected UI locale.
 *
 * @package Application
 * @subpackage SystemMails
 */
class SystemMailer
{
    private ?SystemMailTransportInterface $transport = null;
    private ?SystemMailAdminURLs $adminURLs = null;

    public function createMail() : SystemMail
    {
        return new SystemMail($this);
    }

    public function getSenderEmail() : string
    {
        return AppConfig::getSystemEmail();
    }

    public function getSenderName() : string
    {
        return AppConfig::getSystemName();
    }

    /**
     * The only reader of the recipient configuration in the module.
     *
     * @return string[]
     */
    public function getConfiguredRecipients() : array
    {
        return AppConfig::getSystemEmailRecipients();
    }

    /**
     * Gets the transport mails are sent with. The same instance
     * is returned on every call.
     */
    public function getTransport() : SystemMailTransportInterface
    {
        if($this->transport === null) {
            $this->transport = $this->createTransport();
        }

        return $this->transport;
    }

    /**
     * Admin URLs of the system mail screens.
     */
    public function adminURL() : SystemMailAdminURLs
    {
        if($this->adminURLs === null) {
            $this->adminURLs = new SystemMailAdminURLs();
        }

        return $this->adminURLs;
    }

    protected function createTransport() : SystemMailTransportInterface
    {
        return new MailFunctionTransport();
    }
}
