<?php
/**
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppFrameworkTestClasses\ApplicationTestCase;
use Connectors\Connector\BaseConnectorMethod;
use Connectors\Connector\Method\BasePatchMethod;
use Connectors\Connector\StubConnector;
use Connectors\Request\HTTPMethod;
use Connectors_Connector_Method_Get;
use Connectors_Request_Method;
use Connectors_Request_URL;

/**
 * Tests {@see BaseConnectorMethod}'s `getExpectedResponseCodes()`
 * hook: verifies that a method class overriding it gets those codes
 * applied to requests built by `createRequest()` and
 * `createMethodRequest()`, that a later `setExpectedResponseCodes()`
 * call on the returned request wins over the hook, and that
 * `resetExpectedResponseCodes()` falls back to the registry/
 * `$codesByMethod` defaults rather than back to the hook.
 *
 * This file is created by WP-004 and extended by WP-006 with a
 * PATCH-specific assertion (AC-14); each WP's test methods are
 * disjoint.
 *
 * @package Application Tests
 * @subpackage Connectors
 */
class ConnectorMethodTest extends ApplicationTestCase
{
    public function test_hook_appliedToCreateRequest() : void
    {
        $method = $this->createMethod();

        $request = $method->exposeCreateRequest();

        $this->assertSame(array(201, 202), $request->getExpectedResponseCodes());
    }

    public function test_hook_appliedToCreateMethodRequest() : void
    {
        $method = $this->createMethod();

        $request = $method->exposeCreateMethodRequest('some-method');

        $this->assertSame(array(201, 202), $request->getExpectedResponseCodes());
    }

    public function test_hook_overriddenBySetExpectedResponseCodes() : void
    {
        $method = $this->createMethod();

        $request = $method->exposeCreateRequest();
        $request->setExpectedResponseCodes(418);

        $this->assertSame(array(418), $request->getExpectedResponseCodes());
    }

    public function test_hook_resetFallsBackToRegistryDefaults() : void
    {
        $method = $this->createMethod();

        $request = $method->exposeCreateRequest();
        $request->setExpectedResponseCodes(418);
        $request->resetExpectedResponseCodes();

        // The hook's codes (201, 202) must not come back: the reset
        // falls back to the request's own defaults, never to the
        // method class's hook.
        $this->assertSame(
            HTTPMethod::getDefaultSuccessCodes(HTTPMethod::POST),
            $request->getExpectedResponseCodes()
        );
    }

    public function test_getValidResponseCodes_removedFromGetMethod() : void
    {
        $this->assertFalse(method_exists(Connectors_Connector_Method_Get::class, 'getValidResponseCodes'));
    }

    // region: AC-14 — BasePatchMethod

    public function test_basePatchMethod_createsPATCHRequests() : void
    {
        $method = new ConnectorMethodTestPatchMethod(new StubConnector());

        $request = $method->exposeCreateRequest();

        $this->assertSame(HTTPMethod::PATCH, $request->getHTTPMethod());
    }

    // endregion

    private function createMethod() : ConnectorMethodTestMethod
    {
        return new ConnectorMethodTestMethod(new StubConnector());
    }
}

/**
 * Thin test subclass that overrides the `getExpectedResponseCodes()`
 * hook, and exposes the protected `createRequest()`/`createMethodRequest()`
 * methods for inspection without sending an actual HTTP request.
 */
final class ConnectorMethodTestMethod extends BaseConnectorMethod
{
    public function getHTTPMethod() : string
    {
        return HTTPMethod::POST;
    }

    protected function getExpectedResponseCodes() : array
    {
        return array(201, 202);
    }

    public function exposeCreateRequest(string $endpoint = '') : Connectors_Request_URL
    {
        return $this->createRequest($endpoint);
    }

    public function exposeCreateMethodRequest(string $methodName) : Connectors_Request_Method
    {
        return $this->createMethodRequest($methodName);
    }
}

/**
 * Thin test subclass of {@see BasePatchMethod}, exposing the
 * protected `createRequest()` method for inspection without
 * sending an actual HTTP request.
 */
final class ConnectorMethodTestPatchMethod extends BasePatchMethod
{
    public function exposeCreateRequest(string $endpoint = '') : Connectors_Request_URL
    {
        return $this->createRequest($endpoint);
    }
}
