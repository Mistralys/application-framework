<?php

declare(strict_types=1);

namespace Application\SystemMails\Admin;

use Application_User;

/**
 * Rights required by the screens of the system mail module.
 *
 * @package Application
 * @subpackage SystemMails
 */
class SystemMailScreenRights
{
    public const string SCREEN_TEST_MAIL = Application_User::RIGHT_DEVELOPER;
}
