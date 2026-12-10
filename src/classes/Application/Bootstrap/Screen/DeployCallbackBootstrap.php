<?php
/**
 * @package Application
 * @subpackage Bootstrap
 * @see \Application\Bootstrap\DeployCallbackBootstrap
 */

declare(strict_types=1);

namespace Application\Bootstrap;

use Application\AppFactory;
use Application\Application;
use Application\DeploymentRegistry\DeploymentRegistry;
use Application\ConfigSettings\BaseConfigRegistry;
use Application_Bootstrap;
use Application_Bootstrap_Screen;
use DBHelper;
use Throwable;

/**
 * Deployment callback bootstrapper: Creates an instance of
 * the {@see DeploymentRegistry}, and lets it process all
 * tasks required after a deployment.
 *
 * @package Application
 * @subpackage Bootstrap
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class DeployCallbackBootstrap extends Application_Bootstrap_Screen
{
    public const string DISPATCHER_NAME = 'deploy-callback.php';
    public const string REQUEST_PARAM_ENABLE_OUTPUT = 'enable-output';

    public function getDispatcher() : string
    {
        return self::DISPATCHER_NAME;
    }

    protected function _boot() : void
    {
        $exception = null;
        $logger = AppFactory::createLogger();

        try
        {
            $this->enableScriptMode();
            $this->disableAuthentication();
            $this->createEnvironment();

            $logger->setMemoryStorageEnabled(true);

            $output = AppFactory::createRequest()->getBool(self::REQUEST_PARAM_ENABLE_OUTPUT);

            DBHelper::startTransaction();

            if ($output)
            {
                header('Content-Type: text/plain; charset=UTF-8');
                $logger->logModeEcho();
            }

            $registry = AppFactory::createDeploymentRegistry();
            $registry->registerDeployment();

            DBHelper::commitTransaction();

            $code = 200;
        }
        catch (Throwable $e)
        {
            $code = 500;
            $exception = $e;

            $this->logError('An exception occurred: #%s "%s"', $e->getCode(), $e->getMessage());
        }

        // Send an email with the status of the operation
        try {
            $this->sendMail($exception);
        }
        catch (Throwable $e)
        {
            $this->logError('An exception occurred while sending the email: #%s "%s"', $e->getCode(), $e->getMessage());

            // The message is passed as data, never as a format string.
            error_log('Deployment callback: sending the status mail failed. '.$e->getCode().' '.$e->getMessage());

            // We cannot do more than log the exception.
            Application_Bootstrap::convertException($e)->log();
        }

        $this->log('Sending status code [%s].', $code);

        http_response_code($code);

        Application::exit('Bootstrap callback complete');
    }

    private function sendMail(?Throwable $exception) : void
    {
        $builder = new DeployCallbackMailBuilder(
            AppFactory::createSystemMailer(),
            $this->resolveAppName(),
            isset($this->driver)
        );

        $mail = $exception !== null ? $builder->createErrorMail($exception) : $builder->createSuccessMail();
        $mail->send();

        $this->log('Status mail sent to [%s].', implode(', ', $mail->getRecipients()));
    }

    /**
     * Resolves the application name without requiring the driver
     * or a selected locale, since the mail may report an early-boot failure.
     */
    private function resolveAppName() : string
    {
        if(isset($this->driver)) {
            return $this->driver->getAppNameShort();
        }

        if(defined(BaseConfigRegistry::SYSTEM_NAME)) {
            return (string)constant(BaseConfigRegistry::SYSTEM_NAME);
        }

        return 'Application';
    }
}
