<?php
/**
 * @package Application
 * @subpackage Bootstrap
 * @see \Application\Bootstrap\DeployCallbackMailBuilder
 */

declare(strict_types=1);

namespace Application\Bootstrap;

use Application\SystemMails\SystemMail;
use Application\SystemMails\SystemMailer;
use Throwable;
use function AppUtils\parseThrowable;

/**
 * Builds the status mails sent by the {@see DeployCallbackBootstrap}.
 *
 * Deliberately independent of the driver and of the selected locale:
 * the app name is passed in as a plain string, and all texts are
 * English literals (no `t()` calls), so that a failure early in the
 * boot process can still be reported.
 *
 * @package Application
 * @subpackage Bootstrap
 */
class DeployCallbackMailBuilder
{
    private SystemMailer $mailer;
    private string $appName;
    private bool $htmlAvailable;

    /**
     * @param SystemMailer $mailer
     * @param string $appName
     * @param bool $htmlAvailable Whether the HTML mail layer can be used. If not, the mails are plain text only.
     */
    public function __construct(SystemMailer $mailer, string $appName, bool $htmlAvailable)
    {
        $this->mailer = $mailer;
        $this->appName = $appName;
        $this->htmlAvailable = $htmlAvailable;
    }

    public function createSuccessMail() : SystemMail
    {
        $mail = $this->createMail(sprintf('%s deployment successful', $this->appName));

        $mail
            ->para('The deployment callback has been executed successfully.')
            ->para('Completion time: <strong>'.date('Y-m-d H:i:s').'</strong>')
            ->para('Host: '.$this->escape($this->getHost()));

        return $mail;
    }

    public function createErrorMail(Throwable $e) : SystemMail
    {
        $mail = $this->createMail(sprintf('%s deployment callback error', $this->appName));

        $mail
            ->para('The deployment callback encountered an error.')
            ->para('Host: '.$this->escape($this->getHost()));

        $this->addThrowable($mail, $e);

        return $mail;
    }

    private function createMail(string $subject) : SystemMail
    {
        $mail = $this->mailer->createMail()->setSubject($subject);

        if(!$this->htmlAvailable) {
            $mail->setPlainTextOnly();
        }

        return $mail;
    }

    private function addThrowable(SystemMail $mail, Throwable $e) : void
    {
        $mail
            ->para('<strong>Exception: '.$this->escape(get_class($e)).'</strong>')
            ->para('Message: '.$this->escape($e->getMessage()))
            ->para('Code: '.$this->escape((string)$e->getCode()))
            ->para('File: '.$this->escape($e->getFile().':'.$e->getLine()))
            ->para('Stack trace:')
            ->preformatted(parseThrowable($e)->toString());

        $previous = $e->getPrevious();
        if($previous !== null) {
            $mail->separator();
            $this->addThrowable($mail, $previous);
        }
    }

    private function getHost() : string
    {
        $host = gethostname();

        return $host !== false ? $host : 'unknown';
    }

    private function escape(string $text) : string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
