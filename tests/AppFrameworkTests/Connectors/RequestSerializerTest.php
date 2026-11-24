<?php
/**
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppUtils\ConvertHelper\JSONConverter;
use Connectors\Connector\StubConnector;
use Connectors\Request\HTTPMethod;
use Connectors\Request\RequestSerializer;
use Connectors_Request;
use Connectors_Request_Method;
use Connectors_Request_URL;
use AppFrameworkTestClasses\ApplicationTestCase;

/**
 * Tests for {@see RequestSerializer}: round-tripping URL and method
 * requests through {@see Connectors_Request::serialize()} and
 * {@see Connectors_Request::unserialize()}, including the body,
 * HTTP method, expected response codes, API method name and
 * `methodVar` added by this work package, plus restoring legacy
 * (pre-upgrade) cache payloads that predate those keys.
 *
 * @package Application Tests
 * @subpackage Connectors
 */
class RequestSerializerTest extends ApplicationTestCase
{
    public const string BASE_URL = 'https://mistralys.eu/api/endpoint';

    public function test_urlRequest_roundTripsBodyAndExpectedCodes() : void
    {
        $request = new Connectors_Request_URL(new StubConnector(), self::BASE_URL);
        $request->setHTTPMethod(HTTPMethod::PATCH);
        $request->setBody('{"foo":"bar"}');
        $request->setExpectedResponseCodes(201, 204);

        $restored = Connectors_Request::unserialize($request->serialize());

        $this->assertInstanceOf(Connectors_Request_URL::class, $restored);
        $this->assertSame(HTTPMethod::PATCH, $restored->getHTTPMethod());
        $this->assertSame('{"foo":"bar"}', $restored->getConfiguredBody());
        $this->assertSame(array(201, 204), $restored->getExpectedResponseCodesOverride());
    }

    public function test_urlRequest_legacyPayloadRestoresWithDefaults() : void
    {
        $request = new Connectors_Request_URL(new StubConnector(), self::BASE_URL);

        $legacyPayload = $this->stripKeysFromSerializedRequest(
            $request->serialize(),
            array(
                RequestSerializer::KEY_BODY,
                RequestSerializer::KEY_EXPECTED_CODES
            )
        );

        $restored = Connectors_Request::unserialize($legacyPayload);

        $this->assertInstanceOf(Connectors_Request_URL::class, $restored);
        $this->assertSame('', $restored->getConfiguredBody());
        $this->assertNull($restored->getExpectedResponseCodesOverride());
    }

    public function test_methodRequest_roundTripsMethodNameAndVar() : void
    {
        $request = new Connectors_Request_Method(new StubConnector(), self::BASE_URL, 'DoSomething');
        $request->setMethodVar('action');
        $request->setHTTPMethod(HTTPMethod::PATCH);
        $request->setBody('{"foo":"bar"}');
        $request->setExpectedResponseCodes(200);

        $restored = Connectors_Request::unserialize($request->serialize());

        $this->assertInstanceOf(Connectors_Request_Method::class, $restored);
        $this->assertSame('DoSomething', $restored->getMethod());
        $this->assertSame('action', $restored->getMethodVar());
        $this->assertSame(HTTPMethod::PATCH, $restored->getHTTPMethod());
        $this->assertSame('{"foo":"bar"}', $restored->getConfiguredBody());
        $this->assertSame(array(200), $restored->getExpectedResponseCodesOverride());
    }

    /**
     * A method-request payload created before the API method name was
     * persisted (the pre-upgrade bug this work package fixes) must be
     * discarded rather than restored with the wrong method name.
     */
    public function test_methodRequest_legacyPayloadWithoutMethodNameRestoresAsNull() : void
    {
        $request = new Connectors_Request_Method(new StubConnector(), self::BASE_URL, 'DoSomething');

        $legacyPayload = $this->stripKeysFromSerializedRequest(
            $request->serialize(),
            array(RequestSerializer::KEY_METHOD_NAME)
        );

        $restored = Connectors_Request::unserialize($legacyPayload);

        $this->assertNull($restored);
    }

    /**
     * @param string $json
     * @param string[] $keys
     * @return string
     */
    private function stripKeysFromSerializedRequest(string $json, array $keys) : string
    {
        $data = JSONConverter::json2var($json);
        $this->assertIsArray($data);

        foreach ($keys as $key) {
            unset($data[$key]);
        }

        return JSONConverter::var2json($data);
    }
}
