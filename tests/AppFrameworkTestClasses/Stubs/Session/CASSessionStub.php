<?php

declare(strict_types=1);

namespace AppFrameworkTestClasses\Stubs\Session;

use Application_Session_AuthTypes_CAS;
use Application_Session_AuthTypes_CASInterface;
use Application_Session_Native;
use Application_User;

/**
 * Session stub class for the CAS authentication type.
 * Used for static code analysis and testing.
 */
class CASSessionStub extends Application_Session_Native implements Application_Session_AuthTypes_CASInterface
{
    use Application_Session_AuthTypes_CAS;

    protected function _getName(): string
    {
        return 'session_cas_stub';
    }

    public function fetchRights(Application_User $user): array
    {
        return array();
    }

    public function isRegistrationEnabled(): bool
    {
        return false;
    }

    public function getEmailField(): string
    {
        return 'email';
    }

    public function getFirstnameField(): string
    {
        return 'firstname';
    }

    public function getLastnameField(): string
    {
        return 'lastname';
    }

    public function getForeignIDField(): string
    {
        return 'foreignid';
    }
}
