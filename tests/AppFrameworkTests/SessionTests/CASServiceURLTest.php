<?php

declare(strict_types=1);

namespace AppFrameworkTests\SessionTests;

use AppFrameworkTestClasses\ApplicationTestCase;
use AppFrameworkTestClasses\Stubs\Session\CASSessionStub;
use AppFrameworkTestClasses\Stubs\Session\OAuthSessionStub;
use Application_Session_Base;
use ReflectionMethod;

/**
 * Tests the return URI capture seam in {@see Application_Session_Base}.
 */
final class CASServiceURLTest extends ApplicationTestCase
{
    private ?string $origRequestURI = null;
    private ?string $origRequestedWith = null;
    private ?string $origFetchMode = null;

    protected function setUp() : void
    {
        parent::setUp();

        $_SESSION = array();
        $_GET = array();

        $this->origRequestURI = $_SERVER['REQUEST_URI'] ?? null;
        $this->origRequestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? null;
        $this->origFetchMode = $_SERVER['HTTP_SEC_FETCH_MODE'] ?? null;

        unset($_SERVER['HTTP_X_REQUESTED_WITH'], $_SERVER['HTTP_SEC_FETCH_MODE']);
    }

    protected function tearDown() : void
    {
        $this->restoreServerValue('REQUEST_URI', $this->origRequestURI);
        $this->restoreServerValue('HTTP_X_REQUESTED_WITH', $this->origRequestedWith);
        $this->restoreServerValue('HTTP_SEC_FETCH_MODE', $this->origFetchMode);

        $_SESSION = array();
        $_GET = array();

        parent::tearDown();
    }

    private function restoreServerValue(string $key, ?string $value) : void
    {
        if($value === null) {
            unset($_SERVER[$key]);
        } else {
            $_SERVER[$key] = $value;
        }
    }

    /**
     * @param object $session
     * @param string $method
     * @return mixed
     */
    private function invoke(object $session, string $method)
    {
        $ref = new ReflectionMethod($session, $method);

        return $ref->invoke($session);
    }

    private function createSession() : OAuthSessionStub
    {
        return new OAuthSessionStub();
    }

    private function storedURI(Application_Session_Base $session) : ?string
    {
        $value = $session->getValue(Application_Session_Base::KEY_NAME_AUTH_RETURN_URI);

        return $value === null ? null : (string)$value;
    }

    public function test_defaultSessionIsNeverCallback() : void
    {
        $_SERVER['REQUEST_URI'] = '/?ticket=ST-1';
        $_GET['ticket'] = 'ST-1';

        $this->assertFalse($this->invoke($this->createSession(), 'isAuthenticationCallbackRequest'));
    }

    public function test_captureStoresRequestURI() : void
    {
        $session = $this->createSession();
        $_SERVER['REQUEST_URI'] = '/media.php?x=1';

        $this->invoke($session, 'captureReturnURI');

        $this->assertSame('/media.php?x=1', $this->storedURI($session));
    }

    public function test_logSanitizingStripsControlCharacters() : void
    {
        $session = $this->createSession();
        $ref = new ReflectionMethod($session, 'sanitizeURIForLog');

        $this->assertSame(
            '/a?x=1FakeLog: forged',
            $ref->invoke($session, "/a?x=1\r\nFakeLog: forged")
        );
        $this->assertSame('/plain?x=%0D%0A', $ref->invoke($session, '/plain?x=%0D%0A'));
    }

    public function test_captureStoresURIUnchangedDespiteLogSanitizing() : void
    {
        $session = $this->createSession();
        $_SERVER['REQUEST_URI'] = "/a?x=1\r\ny";

        $this->invoke($session, 'captureReturnURI');

        $this->assertSame("/a?x=1\r\ny", $this->storedURI($session));
    }

    public function test_callbackKeepsStoredURI() : void
    {
        $session = new CASSessionStub();
        $session->setValue(Application_Session_Base::KEY_NAME_AUTH_RETURN_URI, '/media.php?x=1');
        $_SERVER['REQUEST_URI'] = '/?ticket=ST-1';

        $this->invoke($session, 'captureReturnURI');

        $this->assertSame('/media.php?x=1', $this->storedURI($session));
    }

    public function test_callbackWithoutStoredURIStoresNothing() : void
    {
        $session = new CASSessionStub();
        $_SERVER['REQUEST_URI'] = '/?ticket=ST-1';

        $this->invoke($session, 'captureReturnURI');

        $this->assertFalse($session->valueExists(Application_Session_Base::KEY_NAME_AUTH_RETURN_URI));
    }

    public function test_ticketDetection() : void
    {
        $session = new CASSessionStub();

        $positive = array('/?ticket=ST-1', '/?a=1&ticket=ST-1', '/media.php?ticket=ST-1');
        foreach($positive as $uri)
        {
            $_SERVER['REQUEST_URI'] = $uri;
            $this->assertTrue($this->invoke($session, 'isAuthenticationCallbackRequest'), $uri);
        }

        $negative = array('/', '/?a=1', '/?ticket=', '/?ticket[]=ST-1');
        foreach($negative as $uri)
        {
            $_SERVER['REQUEST_URI'] = $uri;
            $this->assertFalse($this->invoke($session, 'isAuthenticationCallbackRequest'), $uri);
        }

        unset($_SERVER['REQUEST_URI']);
        $this->assertFalse($this->invoke($session, 'isAuthenticationCallbackRequest'));
    }

    public function test_ticketDetectionIgnoresGet() : void
    {
        $_GET['ticket'] = 'ST-1';
        $_SERVER['REQUEST_URI'] = '/media.php';

        $this->assertFalse($this->invoke(new CASSessionStub(), 'isAuthenticationCallbackRequest'));
    }

    public function test_serviceURLIsAppRoot() : void
    {
        $url = (new CASSessionStub())->getServiceURL();

        $this->assertSame(rtrim(APP_URL, '/').'/', $url);
        $this->assertStringEndsWith('/', $url);
        $this->assertStringEndsNotWith('//', $url);
    }

    public function test_xhrRequestKeepsStoredURI() : void
    {
        $session = $this->createSession();
        $session->setValue(Application_Session_Base::KEY_NAME_AUTH_RETURN_URI, '/media.php?x=1');

        $_SERVER['REQUEST_URI'] = '/ajax/?method=KeepAlive';
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';

        $this->invoke($session, 'captureReturnURI');

        $this->assertSame('/media.php?x=1', $this->storedURI($session));
    }

    public function test_nonNavigateFetchKeepsStoredURI() : void
    {
        foreach(array('cors', 'no-cors') as $mode)
        {
            $session = $this->createSession();
            $session->setValue(Application_Session_Base::KEY_NAME_AUTH_RETURN_URI, '/media.php?x=1');

            $_SERVER['REQUEST_URI'] = '/ajax/?method=KeepAlive';
            $_SERVER['HTTP_SEC_FETCH_MODE'] = $mode;

            $this->invoke($session, 'captureReturnURI');

            $this->assertSame('/media.php?x=1', $this->storedURI($session), $mode);
        }
    }

    public function test_navigateFetchCaptures() : void
    {
        $session = $this->createSession();
        $session->setValue(Application_Session_Base::KEY_NAME_AUTH_RETURN_URI, '/media.php?x=1');

        $_SERVER['REQUEST_URI'] = '/media.php?x=2';
        $_SERVER['HTTP_SEC_FETCH_MODE'] = 'navigate';

        $this->invoke($session, 'captureReturnURI');

        $this->assertSame('/media.php?x=2', $this->storedURI($session));
    }

    public function test_navigationDetection() : void
    {
        $session = $this->createSession();

        $this->assertTrue($this->invoke($session, 'isNavigationRequest'));

        foreach(array('XMLHttpRequest', 'xmlhttprequest', 'XMLHTTPREQUEST') as $header)
        {
            $_SERVER['HTTP_X_REQUESTED_WITH'] = $header;
            $this->assertFalse($this->invoke($session, 'isNavigationRequest'), $header);
        }

        unset($_SERVER['HTTP_X_REQUESTED_WITH']);

        $_SERVER['HTTP_SEC_FETCH_MODE'] = 'navigate';
        $this->assertTrue($this->invoke($session, 'isNavigationRequest'));

        foreach(array('cors', 'no-cors', 'same-origin') as $mode)
        {
            $_SERVER['HTTP_SEC_FETCH_MODE'] = $mode;
            $this->assertFalse($this->invoke($session, 'isNavigationRequest'), $mode);
        }
    }
}
