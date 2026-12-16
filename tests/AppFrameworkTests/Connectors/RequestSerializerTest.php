<?php
/**
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppUtils\ConvertHelper\JSONConverter;
use Connectors\Connector\StubConnector;
use Connectors\Request\BaseRequest;
use Connectors\Request\HTTPMethod;
use Connectors\Request\MethodRequest;
use Connectors\Request\RequestSerializer;
use Connectors\Request\URLRequest;
use AppFrameworkTestClasses\ApplicationTestCase;

/**
 * Tests for {@see RequestSerializer}: round-tripping URL and method
 * requests through {@see BaseRequest::serialize()} and
 * {@see BaseRequest::unserialize()}, including the body,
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
        $request = new URLRequest(new StubConnector(), self::BASE_URL);
        $request->setHTTPMethod(HTTPMethod::PATCH);
        $request->setBody('{"foo":"bar"}');
        $request->setExpectedResponseCodes(201, 204);

        $restored = BaseRequest::unserialize($request->serialize());

        $this->assertInstanceOf(URLRequest::class, $restored);
        $this->assertSame(HTTPMethod::PATCH, $restored->getHTTPMethod());
        $this->assertSame('{"foo":"bar"}', $restored->getConfiguredBody());
        $this->assertSame(array(201, 204), $restored->getExpectedResponseCodesOverride());
    }

    public function test_urlRequest_roundTripsBinaryBody() : void
    {
        $body = "\xFF\xFE\x00invalid-utf8\x80";

        $request = new URLRequest(new StubConnector(), self::BASE_URL);
        $request->setHTTPMethod(HTTPMethod::PUT);
        $request->setBody($body);

        $restored = BaseRequest::unserialize($request->serialize());

        $this->assertNotNull($restored);
        $this->assertSame($body, $restored->getConfiguredBody());
    }

    public function test_urlRequest_legacyPlaintextBodyStillRestores() : void
    {
        $request = new URLRequest(new StubConnector(), self::BASE_URL);
        $request->setBody('plain');

        $data = JSONConverter::json2array($request->serialize());
        unset($data[RequestSerializer::KEY_BODY_ENCODED]);
        $data[RequestSerializer::KEY_BODY] = 'legacy';

        $restored = BaseRequest::unserialize(JSONConverter::var2json($data));

        $this->assertNotNull($restored);
        $this->assertSame('legacy', $restored->getConfiguredBody());
    }

    public function test_urlRequest_legacyPayloadRestoresWithDefaults() : void
    {
        $request = new URLRequest(new StubConnector(), self::BASE_URL);

        $legacyPayload = $this->stripKeysFromSerializedRequest(
            $request->serialize(),
            array(
                RequestSerializer::KEY_BODY,
                RequestSerializer::KEY_BODY_ENCODED,
                RequestSerializer::KEY_EXPECTED_CODES,
                RequestSerializer::KEY_TLS_VERIFY,
                RequestSerializer::KEY_TLS_CA_FILE
            )
        );

        $restored = BaseRequest::unserialize($legacyPayload);

        $this->assertInstanceOf(URLRequest::class, $restored);
        $this->assertSame('', $restored->getConfiguredBody());
        $this->assertNull($restored->getExpectedResponseCodesOverride());
        $this->assertNull($restored->getTLSSettings()->getVerifyOverride());
        $this->assertNull($restored->getTLSSettings()->getCAFileOverride());
    }

    public function test_urlRequest_roundTripsTLSOverrides() : void
    {
        $request = new URLRequest(new StubConnector(), self::BASE_URL);
        $request->setTLSVerification(false);
        $request->setTLSCAFile('/path/to/ca.pem');

        $restored = BaseRequest::unserialize($request->serialize());

        $this->assertInstanceOf(URLRequest::class, $restored);
        $this->assertFalse($restored->getTLSSettings()->getVerifyOverride());
        $this->assertSame('/path/to/ca.pem', $restored->getTLSSettings()->getCAFileOverride());

        $plain = BaseRequest::unserialize((new URLRequest(new StubConnector(), self::BASE_URL))->serialize());

        $this->assertInstanceOf(URLRequest::class, $plain);
        $this->assertNull($plain->getTLSSettings()->getVerifyOverride());
        $this->assertNull($plain->getTLSSettings()->getCAFileOverride());
    }

    public function test_methodRequest_roundTripsMethodNameAndVar() : void
    {
        $request = new MethodRequest(new StubConnector(), self::BASE_URL, 'DoSomething');
        $request->setMethodVar('action');
        $request->setHTTPMethod(HTTPMethod::PATCH);
        $request->setBody('{"foo":"bar"}');
        $request->setExpectedResponseCodes(200);

        $restored = BaseRequest::unserialize($request->serialize());

        $this->assertInstanceOf(MethodRequest::class, $restored);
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
        $request = new MethodRequest(new StubConnector(), self::BASE_URL, 'DoSomething');

        $legacyPayload = $this->stripKeysFromSerializedRequest(
            $request->serialize(),
            array(RequestSerializer::KEY_METHOD_NAME)
        );

        $restored = BaseRequest::unserialize($legacyPayload);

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
