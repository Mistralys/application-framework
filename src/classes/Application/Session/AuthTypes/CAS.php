<?php
/**
 * @package Application
 * @subpackage Session
 */

declare(strict_types=1);

use Application\Application;
use Application\Logger\PSRLogger;
use function AppUtils\parseURL;

/**
 * Drop-in trait for sessions using CAS authentication.
 *
 * Usage:
 *
 * 1. Use this trait in your application session class
 * 2. Implement the matching interface
 * 3. Add the required configuration settings:
 *    - <code>APP_CAS_HOST</code> The CAS server host name, e.g. <code>cas.example.com</code>
 *    - <code>APP_CAS_PORT</code> The CAS server port. Default is <code>443</code>.
 *    - <code>APP_CAS_SERVER</code> URL to reach the service, e.g. <code>https://cas.example.com:443/login</code>
 *
 * Service registration:
 *
 * The session sends one fixed service URL to the CAS server, as returned
 * by {@see self::getServiceURL()} (the application root by default). Register
 * exactly that URL with the CAS server, not a pattern. After logging in, the
 * user is returned to the page they originally requested.
 *
 * @package Application
 * @subpackage Sessions
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 *
 * @see Application_Session_AuthTypes_CASInterface
 * @see Application_Session_Base
 */
trait Application_Session_AuthTypes_CAS
{
    abstract public function getEmailField() : string;
    abstract public function getFirstnameField() : string;
    abstract public function getLastnameField() : string;
    abstract public function getForeignIDField() : string;

    public function getAuthTypeID() : string
    {
        return Application_Session_AuthTypes_CASInterface::TYPE_ID;
    }

    private ?CAS_Client $client = null;

    /**
     * The one service URL sent to the CAS server, which must be
     * registered exactly like this (not as a pattern) with the CAS
     * server: the application root, with a single trailing slash.
     *
     * The URL must point to a dispatcher that authenticates the user,
     * otherwise the ticket sent back by the CAS server is never validated.
     * Applications whose root dispatcher does not authenticate can
     * override this method.
     *
     * @return string
     */
    public function getServiceURL() : string
    {
        return rtrim(APP_URL, '/').'/';
    }

    /**
     * Whether the current request is the callback from the CAS server,
     * i.e. it carries a non-empty service ticket in its query string.
     *
     * The query string of <code>REQUEST_URI</code> is parsed instead of
     * reading <code>$_GET</code>, because the phpCAS client constructor
     * removes the ticket from <code>$_GET</code>, which would make the
     * result depend on whether the client has been initialized already.
     *
     * @return bool
     */
    protected function isAuthenticationCallbackRequest() : bool
    {
        $query = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY);

        if(!is_string($query) || $query === '')
        {
            return false;
        }

        $params = array();
        parse_str($query, $params);

        $ticket = $params[Application_Session_AuthTypes_CASInterface::REQUEST_PARAM_TICKET] ?? null;

        return is_string($ticket) && $ticket !== '';
    }

    public function getClient() : CAS_Client
    {
        if(isset($this->client))
        {
            return $this->client;
        }

        $this->log('Initializing CAS client.');

        // Build the base URL dynamically, because it must only
        // contain the scheme and host, not the path. The path
        // is added by the CAS client.
        $url = parseURL(APP_URL);
        $baseURL = $url->getScheme().'://'.$url->getHost();

        $this->log('CAS Host: '.APP_CAS_HOST.':'.APP_CAS_PORT);
        $this->log('CAS Server URI: '.APP_CAS_SERVER);
        $this->log('CAS Client Base URL: '.$baseURL);

        // ARRRRRRRRGH. Who in the blazing, purple hell terminates
        // the script by default when an exception is thrown, and
        // even has the gall to call that graceful?!
        CAS_GracefullTerminationException::throwInsteadOfExiting();

        phpCAS::setLogger(new PSRLogger('CAS Auth'));

        try
        {
            phpCAS::client(
                CAS_VERSION_2_0,
                APP_CAS_HOST,
                APP_CAS_PORT,
                APP_CAS_SERVER,
                $baseURL,
                false
            );

            $serviceURL = $this->getServiceURL();
            $this->log('CAS Service URL: '.$serviceURL);

            phpCAS::setFixedServiceURL($serviceURL);

            // Keep the ticket in the URL: phpCAS would otherwise redirect to the
            // service URL (the root) and lose the page. The session's redirect
            // to the stored return URI removes the ticket.
            phpCAS::setNoClearTicketsFromUrl();

            phpCAS::SetNoCasServerValidation();

            $this->log('CAS client initialized.');

            $this->client = phpCAS::getCasClient();
            $this->client->setBaseURL(rtrim(APP_CAS_SERVER, '/').'/');

            return $this->client;
        }
        catch (Throwable $e)
        {
            throw new Application_Session_Exception(
                'CAS client initialization failed',
                sprintf(
                    'Failed to initialize the CAS client. The error was: %s',
                    $e->getMessage()
                ),
                Application_Session_AuthTypes_CASInterface::ERROR_CAS_CLIENT_INIT_FAILED,
                $e
            );
        }
    }

    /**
     * Handles a user's login when no user is present in the editor's
     * session: redirects to the intranet login page and also processes
     * the response from the login page.
     *
     * Can throw an exception if one of the required queries fails.
     *
     * @throws Application_Exception
     */
    protected function sendAuthenticationCallbacks() : Application_Users_User
    {
        $client = $this->getClient();

        $this->log('Starting CAS authentication.');

        try
        {
            $client->forceAuthentication();
        }
        catch (CAS_GracefullTerminationException $e)
        {
            $message = $e->getMessage();

            if($message !== '')
            {
                $this->log('CAS graceful termination: '.$message);
            }

            Application::exit(
                'CAS authentication redirect (graceful termination).'.
                ($message !== '' ? ' '.$message : '')
            );
        }

        $this->log('User is authenticated.');

        $email = $client->getAttribute($this->getEmailField());

        if (empty($email))
        {
            throw new Application_Session_Exception(
                'Empty user information',
                sprintf(
                    'Empty user email. The field [%s] was empty.',
                    $this->getEmailField()
                ),
                Application_Session_AuthTypes_CASInterface::ERROR_EMPTY_USER_INFO
            );
        }
        
        $this->log(
            'Information found in the request, registering the user %1$s in the session.',
            $email
        );

        return $this->registerUser(
            $email,
            (string)$client->getAttribute($this->getFirstnameField()),
            (string)$client->getAttribute($this->getLastnameField()),
            (string)$client->getAttribute($this->getForeignIDField())
        );
    }
}
