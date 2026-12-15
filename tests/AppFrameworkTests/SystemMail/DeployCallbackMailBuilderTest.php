<?php

declare(strict_types=1);

namespace AppFrameworkTests\SystemMail;

use AppFrameworkTestClasses\ApplicationTestCase;
use AppFrameworkTestClasses\Stubs\SystemMails\CapturingMailTransport;
use AppFrameworkTestClasses\Stubs\SystemMails\FailingMailTransport;
use AppFrameworkTestClasses\Stubs\SystemMails\NoLocaleScope;
use AppFrameworkTestClasses\Stubs\SystemMails\TestSystemMailer;
use AppFrameworkTestClasses\Stubs\SystemMails\UndefinedSystemNameMailBuilder;
use Application\ConfigSettings\BaseConfigRegistry;
use AppLocalize\Localization\LocalizationException;
use Application\Bootstrap\DeployCallbackMailBuilder;
use Application\SystemMails\SystemMailException;
use Exception;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class DeployCallbackMailBuilderTest extends ApplicationTestCase
{
    private function createBuilder(bool $html = true, ?CapturingMailTransport $transport = null) : DeployCallbackMailBuilder
    {
        return new DeployCallbackMailBuilder(
            new TestSystemMailer($transport ?? new CapturingMailTransport(), array('test@example.com')),
            'Test App',
            $html
        );
    }

    public function test_resolveAppNameUsesDriverName() : void
    {
        $this->assertSame('Editor', DeployCallbackMailBuilder::resolveAppName('Editor'));
    }

    public function test_resolveAppNameFallsBackToSystemName() : void
    {
        $expected = (string)constant(BaseConfigRegistry::SYSTEM_NAME);

        $this->assertSame($expected, DeployCallbackMailBuilder::resolveAppName(null));
        $this->assertSame($expected, DeployCallbackMailBuilder::resolveAppName(''));
    }

    public function test_resolveAppNameDefault() : void
    {
        $this->assertSame('Application', UndefinedSystemNameMailBuilder::resolveAppName(null));
    }

    public function test_successMailContainsAppNameAndTime() : void
    {
        $mail = $this->createBuilder()->createSuccessMail();
        $text = $mail->renderPlainText();

        $this->assertStringContainsString('Test App', $mail->getSubject());
        $this->assertStringContainsString('Completion time:', $text);
        $this->assertStringContainsString(date('Y-m-d'), $text);
        $this->assertStringContainsString('Host:', $text);
    }

    public function test_errorMailEscapesExceptionMessage() : void
    {
        $mail = $this->createBuilder()->createErrorMail(new Exception('<script>alert(1)</script>'));
        $html = $mail->renderHTML();

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('Exception', $html);
    }

    public function test_errorMailIncludesPreviousExceptions() : void
    {
        $e = new Exception('Outer failure', 1, new RuntimeException('Inner failure'));
        $text = $this->createBuilder()->createErrorMail($e)->renderPlainText();

        $this->assertStringContainsString('Outer failure', $text);
        $this->assertStringContainsString('Inner failure', $text);
        $this->assertStringContainsString(RuntimeException::class, $text);
    }

    public function test_buildsWithoutDriver() : void
    {
        $builder = new DeployCallbackMailBuilder(new TestSystemMailer(new CapturingMailTransport(), array('a@example.com')), 'Plain Name', true);

        $this->assertStringContainsString('Plain Name', $builder->createSuccessMail()->getSubject());
        $this->assertStringContainsString('Plain Name', $builder->createErrorMail(new Exception('x'))->getSubject());
    }

    public function test_noHTMLLayerYieldsPlainTextMails() : void
    {
        $builder = $this->createBuilder(false);
        $success = $builder->createSuccessMail();
        $error = $builder->createErrorMail(new Exception('Plain failure'));

        $this->assertTrue($success->isPlainTextOnly());
        $this->assertTrue($error->isPlainTextOnly());

        $phpMailer = $error->createMailer();
        $this->assertSame(PHPMailer::CONTENT_TYPE_PLAINTEXT, $phpMailer->ContentType);
        $this->assertStringContainsString('Plain failure', $phpMailer->Body);
    }

    public function test_errorMailSendsWithoutSelectedLocale() : void
    {
        $transport = new CapturingMailTransport();
        $builder = $this->createBuilder(false, $transport);

        NoLocaleScope::run(function () use ($builder) : void
        {
            try {
                t('x');
                $this->fail('t() should throw without a selected locale.');
            } catch (LocalizationException $e) {
                $this->addToAssertionCount(1);
            }

            $builder->createErrorMail(new Exception('Early boot failure'))->send();
        });

        $this->assertSame(1, $transport->getSendCount());
        $this->assertStringContainsString('Early boot failure', $transport->getMIMEMessage());
    }

    public function test_sendFailureWithoutSelectedLocaleThrowsSendFailed() : void
    {
        $builder = new DeployCallbackMailBuilder(
            new TestSystemMailer(new FailingMailTransport(), array('test@example.com')),
            'Test App',
            false
        );

        $code = NoLocaleScope::run(function () use ($builder) : int
        {
            try {
                $builder->createErrorMail(new Exception('Early boot failure'))->send();
            } catch (SystemMailException $e) {
                return $e->getCode();
            }

            return 0;
        });

        $this->assertSame(SystemMailException::ERROR_SEND_FAILED, $code);
        $this->assertSame(159604, $code);
    }
}
