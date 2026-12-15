<?php

declare(strict_types=1);

namespace AppFrameworkTestClasses\Stubs\SystemMails;

use Application\SystemMails\SystemMail;
use RuntimeException;

/**
 * System mail whose HTML rendering always fails.
 */
class HTMLFailureSystemMail extends SystemMail
{
    public const string FAILURE_MESSAGE = 'Simulated rendering failure';

    private int $renderCalls = 0;

    public function renderHTML() : string
    {
        $this->renderCalls++;

        throw new RuntimeException(self::FAILURE_MESSAGE);
    }

    public function getRenderCalls() : int
    {
        return $this->renderCalls;
    }
}
