<?php

declare(strict_types=1);

namespace AppFrameworkTestClasses\Stubs\SystemMails;

use Application\Bootstrap\DeployCallbackMailBuilder;

/**
 * Mail builder whose system name constant is never defined,
 * to reach the default app name fallback.
 */
class UndefinedSystemNameMailBuilder extends DeployCallbackMailBuilder
{
    protected static function getSystemNameConstant() : string
    {
        return 'APP_FRAMEWORK_TESTS_UNDEFINED_SYSTEM_NAME';
    }
}
