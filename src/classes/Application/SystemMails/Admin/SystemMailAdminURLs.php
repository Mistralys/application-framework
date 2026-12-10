<?php

declare(strict_types=1);

namespace Application\SystemMails\Admin;

use Application\Development\Admin\Screens\DevelArea;
use Application\SystemMails\Admin\Screens\SystemMailTestDevMode;
use UI\AdminURLs\AdminURL;
use UI\AdminURLs\AdminURLInterface;

/**
 * Admin URLs of the system mail module screens.
 *
 * @package Application
 * @subpackage SystemMails
 */
class SystemMailAdminURLs
{
    public function testMail() : AdminURLInterface
    {
        return AdminURL::create()
            ->area(DevelArea::URL_NAME)
            ->mode(SystemMailTestDevMode::URL_NAME);
    }
}
