<?php

declare(strict_types=1);

namespace Application\SystemMails\Admin\Screens;

use Application\Admin\Area\BaseMode;
use Application\Admin\Traits\DevelModeInterface;
use Application\Admin\Traits\DevelModeTrait;
use Application\AppFactory;
use Application\Development\DevManager;
use Application\SystemMails\Admin\SystemMailScreenRights;
use Application\SystemMails\Diagnostics\TestMailResult;
use Application\SystemMails\Diagnostics\TestMailSender;
use Application\SystemMails\SystemMailer;
use UI;
use UI_Themes_Theme_ContentRenderer;

/**
 * Developer tools screen to send a test mail to one of the
 * configured system mail recipients.
 *
 * NOTE: The constructor must stay free of side effects, since the
 * developer area instantiates all of its subscreens.
 *
 * @package Application
 * @subpackage SystemMails
 */
class SystemMailTestDevMode extends BaseMode implements DevelModeInterface
{
    use DevelModeTrait;

    public const string URL_NAME = 'system-mail-test';
    public const string FORM_NAME = 'system_mail_test';
    public const string FIELD_RECIPIENT = 'recipient';
    public const string FIELD_NOTE = 'note';

    private ?SystemMailer $mailer = null;

    public function getURLName() : string
    {
        return self::URL_NAME;
    }

    public function getRequiredRight() : string
    {
        return SystemMailScreenRights::SCREEN_TEST_MAIL;
    }

    public function getNavigationTitle() : string
    {
        return t('System mail test');
    }

    public function getTitle() : string
    {
        return t('System mail test');
    }

    public function getDevCategory() : string
    {
        return t('Tools');
    }

    private function getMailer() : SystemMailer
    {
        if($this->mailer === null) {
            $this->mailer = AppFactory::createSystemMailer();
        }

        return $this->mailer;
    }

    /**
     * @return string[]
     */
    private function getRecipients() : array
    {
        return $this->getMailer()->getConfiguredRecipients();
    }

    protected function _handleBreadcrumb() : void
    {
        $this->breadcrumb->appendArea($this->area);
        $this->breadcrumb->appendItem($this->getNavigationTitle())->makeLinkedFromMode($this);
    }

    protected function _handleHelp() : void
    {
        $this->renderer
            ->getTitle()
            ->setText($this->getTitle())
            ->setIcon(UI::icon()->send());

        $this->renderer
            ->setAbstract(sb()
                ->t('Sends a test mail to one of the configured system mail recipients, to verify that the system mailer works.')
                ->nl()
                ->note()
                ->t(
                    'The sender and recipients are configured in the %1$s screen.',
                    sb()->link(t('Application configuration'), DevManager::getInstance()->adminURL()->appConfiguration())
                )
            );
    }

    protected function _handleActions() : bool
    {
        if(empty($this->getRecipients())) {
            return true;
        }

        $this->createFormableForm(self::FORM_NAME);
        $this->injectRecipient();
        $this->injectNote();

        if($this->isFormValid())
        {
            $values = $this->getFormValues();
            $this->handleTest((string)$values[self::FIELD_RECIPIENT], trim((string)($values[self::FIELD_NOTE] ?? '')));
        }

        return true;
    }

    private function handleTest(string $recipient, string $note) : void
    {
        $sender = new TestMailSender($this->getMailer());

        $result = $sender->send(
            $recipient,
            $note,
            AppFactory::createUser()->getName(),
            $this->getMailAdminURL()
        );

        // Rendered in place, without a redirect, so that the full failure detail stays visible.
        $this->renderer->appendContent($this->renderResult($result));
    }

    private function getMailAdminURL() : string
    {
        return (string)$this->getMailer()->adminURL()->testMail();
    }

    private function renderResult(TestMailResult $result) : string
    {
        $section = $this->ui->createSection();

        if($result->isSuccess())
        {
            return (string)$section
                ->setTitle(t('Test mail sent'))
                ->setContent(
                    sb()
                        ->t(
                            'The test mail was handed over to the transport %1$s for %2$s at %3$s.',
                            sb()->bold($result->getTransportLabel()),
                            sb()->bold($result->getRecipient()),
                            $result->getSentAt()->format('Y-m-d H:i:s')
                        )
                        ->nl()
                        ->note()
                        ->t('Handing the mail over to the transport does not prove that it was delivered. Check the mailbox of the recipient.')
                );
        }

        $exception = $result->getException();
        $previous = $exception?->getPrevious();

        $content = sb()
            ->t('The test mail could not be sent to %1$s.', sb()->bold($result->getRecipient()))
            ->nl()
            ->t('Message:')->add(' '.htmlspecialchars((string)$exception?->getMessage(), ENT_QUOTES))
            ->nl()
            ->t('Error code:')->add(' '.(string)$exception?->getCode());

        if($previous !== null) {
            $content
                ->nl()
                ->t('PHPMailer error:')->add(' '.htmlspecialchars($previous->getMessage(), ENT_QUOTES));
        }

        $content
            ->nl()
            ->link(t('Open the error log'), DevManager::getInstance()->adminURL()->errorLog());

        return (string)$section
            ->setTitle(t('Test mail failed'))
            ->makeDangerous()
            ->setContent($content);
    }

    protected function _handleSidebar() : void
    {
        if(empty($this->getRecipients())) {
            return;
        }

        $this->sidebar->addButton('send_test_mail', t('Send test mail'))
            ->setIcon(UI::icon()->send())
            ->makeClickableSubmit($this);
    }

    protected function _renderContent() : UI_Themes_Theme_ContentRenderer
    {
        $mailer = $this->getMailer();
        $transport = $mailer->getTransport();

        $grid = $this->ui->createPropertiesGrid();
        $grid->add(t('Sender'), $mailer->getSenderEmail());
        $grid->add(t('Sender name'), $mailer->getSenderName());
        $grid->add(t('Recipients'), implode(', ', $this->getRecipients()))
            ->ifEmpty(t('None configured'));
        $grid->add(t('Transport'), $transport->getLabel());

        foreach($transport->getDiagnostics() as $name => $value) {
            $grid->add($name, $value);
        }

        $this->renderer->appendContent($grid->makeSection(t('Configuration')));

        if(empty($this->getRecipients()))
        {
            $this->renderer->appendContent($this->ui->createMessage(
                t('No system mail recipients are configured, so no test mail can be sent.'),
                UI::MESSAGE_TYPE_WARNING
            ));

            return $this->renderer;
        }

        return $this->renderer
            ->appendFormable($this)
            ->makeWithSidebar();
    }

    private function injectRecipient() : void
    {
        $el = $this->addElementSelect(self::FIELD_RECIPIENT, t('Recipient'));

        foreach($this->getRecipients() as $recipient) {
            $el->addOption($recipient, $recipient);
        }

        $this->makeRequired($el);
    }

    private function injectNote() : void
    {
        $this->addElementTextarea(self::FIELD_NOTE, t('Note'))
            ->addClass('input-xxlarge')
            ->addFilterTrim()
            ->setRows(3);
    }
}
