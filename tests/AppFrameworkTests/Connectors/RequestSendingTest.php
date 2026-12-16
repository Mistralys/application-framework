<?php
/**
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use Application\AppFactory;
use Application\ConfigSettings\BaseConfigRegistry;
use AppFrameworkTestClasses\ApplicationTestCase;
use ArgumentCountError;
use Connectors\Connector\ConnectorException;
use Connectors\Connector\StubConnector;
use Connectors\Request\BaseRequest;
use Connectors\Request\HTTPMethod;
use Connectors\Request\TLSDefaultsInterface;
use Connectors\Request\TLSSettings;
use Connectors\Request\MethodRequest;
use Connectors\Request\URLRequest;
use Connectors\Response\ResponseSerializer;
use Connectors\Response\ConnectorResponse;
use HTTP_Request2;
use HTTP_Request2_ConnectionException;
use HTTP_Request2_Exception;
use HTTP_Request2_LogicException;
use HTTP_Request2_MessageException;
use HTTP_Request2_Response;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use TestDriver\Connectors\RecordingRequest;
use TestDriver\Connectors\StaticTLSDefaults;
use function boot_define;

/**
 * Tests the transport-level behavior of {@see BaseRequest}:
 * verifies that the `HTTP_Request2` instance built by `createRequest()`
 * carries a configured body and POST data for the methods that are
 * meant to support them, and never for `GET`.
 *
 * This file is shared with WP-004 (expected-codes assertions) and
 * WP-005 (simulation/transport assertions). Each WP adds its own,
 * disjoint test methods.
 *
 * @package Application Tests
 * @subpackage Connectors
 */
class RequestSendingTest extends ApplicationTestCase
{
    public const BASE_ENDPOINT_URL = APP_URL . '/request-tests/endpoint-json-200.php';
    private const BASE_URL_FOR_CACHE = 'https://mistralys.eu/api/endpoint';

    /**
     * @return array<int,array{0:string}>
     */
    public static function provideBodyCarryingMethods() : array
    {
        return array(
            array(HTTPMethod::POST),
            array(HTTPMethod::PUT),
            array(HTTPMethod::PATCH),
            array(HTTPMethod::DELETE)
        );
    }

    #[DataProvider('provideBodyCarryingMethods')]
    public function test_body_sentForWriteMethods(string $method) : void
    {
        $request = $this->createRequestInstance($method);
        $request->setBody('{"foo":"bar"}');

        $built = $request->exposeCreateRequest();

        $this->assertSame('{"foo":"bar"}', $built->getBody());
    }

    #[DataProvider('provideBodyCarryingMethods')]
    public function test_postData_sentForWriteMethods(string $method) : void
    {
        $request = $this->createRequestInstance($method, array('foo' => 'bar'));

        $built = $request->exposeCreateRequest();

        // What counts is the body that goes over the wire: HTTP_Request2
        // only encodes post parameters for POST requests.
        $this->assertSame('foo=bar', $built->getBody());
        $this->assertSame('application/x-www-form-urlencoded', $built->getHeaders()['content-type']);
    }

    #[DataProvider('provideBodyCarryingMethods')]
    public function test_postDataWithExplicitBody_rejected(string $method) : void
    {
        $request = $this->createRequestInstance($method, array('foo' => 'bar'));
        $request->setBody('{"a":1}');

        try {
            $request->exposeCreateRequest();
            $this->fail('Expected a ConnectorException.');
        } catch (ConnectorException $e) {
            $this->assertSame(BaseRequest::ERROR_POST_DATA_AND_BODY_CONFLICT, $e->getCode());
        }
    }

    public static function provideNonPostWriteMethods() : array
    {
        return array(
            array(HTTPMethod::PUT),
            array(HTTPMethod::PATCH),
            array(HTTPMethod::DELETE)
        );
    }

    #[DataProvider('provideNonPostWriteMethods')]
    public function test_postData_incompatibleContentType_rejected(string $method) : void
    {
        $request = $this->createRequestInstance($method, array('foo' => 'bar'));
        $request->makeMultipart();

        try {
            $request->exposeCreateRequest();
            $this->fail('Expected a ConnectorException.');
        } catch (ConnectorException $e) {
            $this->assertSame(339012, $e->getCode());
            $this->assertSame(BaseRequest::ERROR_FORM_DATA_CONTENT_TYPE_MISMATCH, $e->getCode());
        }
    }

    public function test_postData_urlencodedContentTypeWithCharset_sent() : void
    {
        $request = $this->createRequestInstance(HTTPMethod::PUT, array('foo' => 'bar'));
        $request->setContentType('Application/X-WWW-Form-Urlencoded; charset=UTF-8');

        $this->assertSame('foo=bar', $request->exposeCreateRequest()->getBody());
    }

    public function test_cacheHash_differsByAuthCredentials() : void
    {
        $connector = new StubConnector();

        $a = $this->createRecordingRequest($connector)->useAuth('alice', 'secret');
        $b = $this->createRecordingRequest($connector)->useAuth('bob', 'secret');
        $c = $this->createRecordingRequest($connector)->useAuth('alice', 'secret');

        $this->assertNotSame($a->getCacheHash(), $b->getCacheHash());
        $this->assertSame($a->getCacheHash(), $c->getCacheHash());
    }

    public function test_cacheStore_nonUtf8Header_skipsCacheWrite() : void
    {
        $url = self::BASE_URL_FOR_CACHE . '/' . uniqid('latin1', true);

        $http = new HTTP_Request2_Response('HTTP/1.0 200 OK', true, $url);
        $http->parseHeaderLine("X-Label: caf\xE9");
        $http->parseHeaderLine('');

        // Guards the assumption that HTTP_Request2 accepts raw bytes in header values.
        $this->assertSame("caf\xE9", $http->getHeader('x-label'));

        $request = new IMUsedRecordingRequest(new StubConnector(), $url);
        $request->setHTTPMethod(HTTPMethod::PATCH);
        $request->setExpectedResponseCodes(200);
        $request->setCacheEnabled(true, 60);
        $request->setCannedResponse($http);

        $response = $request->getData();

        $file = $request->getCache()->getCacheFile();

        $this->assertFalse($response->isError());
        $this->assertFileDoesNotExist($file);
        $this->assertSame(array(), glob($file . '.*.tmp') ?: array());
    }

    #[DataProvider('provideBodyCarryingMethods')]
    public function test_bodyZeroString_sentUnchanged(string $method) : void
    {
        $request = $this->createRequestInstance($method);
        $request->setBody('0');

        $this->assertSame('0', $request->exposeCreateRequest()->getBody());
    }

    public function test_cacheHash_differsBetweenSimulatedAndLiveRequests() : void
    {
        $connector = new StubConnector();
        $connector->setSimulation(true);

        $simulated = $this->createRecordingRequest($connector);
        $live = $this->createRecordingRequest($connector);
        $live->setLiveInSimulation();

        $this->assertNotSame($simulated->getCacheHash(), $live->getCacheHash());
    }

    public function test_cachedResponse_usesRequestingSubclassPolicy() : void
    {
        $url = self::BASE_URL_FOR_CACHE . '/' . uniqid('policy', true);

        $first = new IMUsedRecordingRequest(new StubConnector(), $url);
        $first->setHTTPMethod(HTTPMethod::PATCH);
        $first->setCacheEnabled(true, 60);
        $first->setCannedResponse(new HTTP_Request2_Response('HTTP/1.0 226 IM Used', true, $url));

        $second = new IMUsedRecordingRequest(new StubConnector(), $url);
        $second->setHTTPMethod(HTTPMethod::PATCH);
        $second->setCacheEnabled(true, 60);

        try {
            $first->getData();
            $this->assertTrue($first->hasRecordedRequest());

            $response = $second->getData();

            $this->assertFalse($second->hasRecordedRequest(), 'The cache must answer, not the transport.');
            $this->assertFalse($response->isError());
            $this->assertSame(226, $response->getStatusCode());
            $this->assertSame($second, $response->getRequest());
        } finally {
            @unlink($first->getCache()->getCacheFile());
        }
    }

    public function test_responseUnserialize_withoutRequest_stillRestores() : void
    {
        $request = new URLRequest(new StubConnector(), self::BASE_URL_FOR_CACHE);
        $serialized = ResponseSerializer::serialize(new ConnectorResponse($request, $this->createCraftedResponse(200)));

        $restored = ConnectorResponse::unserialize($serialized);

        $this->assertNotNull($restored);
        $this->assertSame(200, $restored->getStatusCode());
        $this->assertNotSame($request, $restored->getRequest());

        $bound = ConnectorResponse::unserialize($serialized, $request);

        $this->assertNotNull($bound);
        $this->assertSame($request, $bound->getRequest());
    }

    public function test_liveInSimulation_cacheStillAnswersFromLiveEntry() : void
    {
        $url = self::BASE_URL_FOR_CACHE . '/' . uniqid('live', true);
        $connector = new StubConnector();
        $connector->setSimulation(true);

        $first = new RecordingRequest($connector, $url);
        $first->setHTTPMethod(HTTPMethod::POST)->setLiveInSimulation()->setCacheEnabled(true, 60);

        $second = new RecordingRequest($connector, $url);
        $second->setHTTPMethod(HTTPMethod::POST)->setLiveInSimulation()->setCacheEnabled(true, 60);

        try {
            $first->getData();
            $this->assertTrue($first->hasRecordedRequest());

            $second->getData();
            $this->assertFalse($second->hasRecordedRequest(), 'An enabled cache still answers a forced-live request.');
        } finally {
            @unlink($first->getCache()->getCacheFile());
        }
    }

    public function test_getData_unmappedTransportException_wrappedAsConnectorException() : void
    {
        $request = $this->createRecordingRequest(new StubConnector());
        $request->setExceptionToThrow(new HTTP_Request2_Exception('Truncated transfer'));

        try {
            $request->getData();
            $this->fail('Expected a ConnectorException.');
        } catch (ConnectorException $e) {
            $this->assertSame(BaseRequest::ERROR_TRANSPORT_FAILURE, $e->getCode());
        }
    }

    public function test_methodRequest_headAndNoContentSucceedWithoutBody() : void
    {
        $head = new MethodRequest(new StubConnector(), self::BASE_ENDPOINT_URL, 'ping');
        $head->setHTTPMethod(HTTPMethod::HEAD);
        $head->setExpectedResponseCodes(200);

        $this->assertFalse((new ConnectorResponse($head, $this->createCraftedResponse(200)))->isError());

        $patch = new MethodRequest(new StubConnector(), self::BASE_ENDPOINT_URL, 'ping');
        $patch->setHTTPMethod(HTTPMethod::PATCH);
        $patch->setExpectedResponseCodes(204);

        $this->assertFalse((new ConnectorResponse($patch, $this->createCraftedResponse(204)))->isError());
    }

    public static function provideContentFreeStatuses() : array
    {
        return array(
            array(205),
            array(304)
        );
    }

    #[DataProvider('provideContentFreeStatuses')]
    public function test_methodRequest_205And304SucceedWithoutBody(int $status) : void
    {
        $request = new MethodRequest(new StubConnector(), self::BASE_ENDPOINT_URL, 'ping');
        $request->setHTTPMethod(HTTPMethod::PATCH);
        $request->setExpectedResponseCodes($status);

        $this->assertFalse((new ConnectorResponse($request, $this->createCraftedResponse($status)))->isError());
    }

    public function test_responseSerializer_roundTripsHeaders() : void
    {
        $request = new URLRequest(new StubConnector(), self::BASE_URL_FOR_CACHE);
        $request->setHTTPMethod(HTTPMethod::HEAD);

        $http = $this->createCraftedResponse(200);
        $http->parseHeaderLine('ETag: "abc123"');
        $http->parseHeaderLine('');

        $restored = ResponseSerializer::unserialize(ResponseSerializer::serialize(new ConnectorResponse($request, $http)));

        $this->assertNotNull($restored);
        $this->assertSame('"abc123"', $restored->getResult()->getHeader('etag'));
    }

    public function test_body_notSentForGET() : void
    {
        $request = $this->createRequestInstance(HTTPMethod::GET);
        $request->setBody('{"foo":"bar"}');

        $built = $request->exposeCreateRequest();

        $this->assertSame('', $built->getBody());
    }

    public function test_postData_notSentForGET() : void
    {
        $request = $this->createRequestInstance(HTTPMethod::GET, array('foo' => 'bar'));

        $built = $request->exposeCreateRequest();

        $this->assertSame(array(), $this->getPostParams($built));
    }

    /**
     * @return array<string,string>
     */
    private function getPostParams(HTTP_Request2 $request) : array
    {
        $ref = new ReflectionProperty($request, 'postParams');

        return $ref->getValue($request);
    }

    public function test_setExpectedResponseCodes_rejectsInvalidResponse() : void
    {
        $request = $this->createRequestInstance(HTTPMethod::POST);
        $request->setExpectedResponseCodes(201);

        $response = $this->createCraftedResponse(200);

        try {
            $request->exposeCreateResponse($response);
            $this->fail('Expected a ConnectorException to be thrown for status 200.');
        } catch (ConnectorException $e) {
            $this->assertSame(BaseRequest::ERROR_REQUEST_FAILED, $e->getCode());
            $this->assertTrue($e->hasResponse());
            $this->assertSame($response, $e->getResponse());
        }
    }

    public function test_setExpectedResponseCodes_acceptsMatchingResponse() : void
    {
        $request = $this->createRequestInstance(HTTPMethod::POST);
        $request->setExpectedResponseCodes(201);

        $response = $this->createCraftedResponse(201);

        $connectorResponse = $request->exposeCreateResponse($response);

        $this->assertSame(201, $connectorResponse->getStatusCode());
    }

    public function test_setExpectedResponseCodes_requiresAtLeastOneCode() : void
    {
        $request = $this->createRequestInstance(HTTPMethod::POST);

        // Simulates a caller spreading an empty, dynamically-built
        // config array into the setter (e.g. `$request->setExpectedResponseCodes(...$configuredCodes)`
        // where $configuredCodes happens to be empty). call_user_func_array()
        // is used so PHPStan analyzes this as the dynamic invocation it
        // represents, instead of a statically detectable argument-count
        // mismatch: the point of this test is the runtime ArgumentCountError.
        $codes = array();

        $this->expectException(ArgumentCountError::class);

        call_user_func_array(array($request, 'setExpectedResponseCodes'), $codes);
    }

    public function test_resetExpectedResponseCodes_restoresMethodDefaults() : void
    {
        $request = $this->createRequestInstance(HTTPMethod::POST);
        $request->setExpectedResponseCodes(201);
        $request->resetExpectedResponseCodes();

        $this->assertSame(
            HTTPMethod::getDefaultSuccessCodes(HTTPMethod::POST),
            $request->getExpectedResponseCodes()
        );
    }

    public function test_simulateResponse_usesFirstExpectedCode() : void
    {
        $request = $this->createRequestInstance(HTTPMethod::POST);
        $request->setExpectedResponseCodes(201, 202);

        $built = $request->exposeCreateRequest();
        $response = $request->exposeSimulateResponse($built);

        $this->assertSame(201, $response->getStatus());
    }

    // region: AC-01 — Live sends in simulation

    public function test_getData_simulationWithoutLiveFlag_transportNotInvoked() : void
    {
        $connector = new StubConnector();
        $connector->setSimulation(true);

        $request = $this->createRecordingRequest($connector);

        $request->getData();

        $this->assertFalse($request->hasRecordedRequest());
        $this->assertFalse($request->isLiveRequest());
    }

    public function test_getData_simulationWithLiveInSimulation_transportInvoked() : void
    {
        $connector = new StubConnector();
        $connector->setSimulation(true);

        $request = $this->createRecordingRequest($connector);
        $request->setLiveInSimulation();

        $request->getData();

        $this->assertTrue($request->hasRecordedRequest());
        $this->assertTrue($request->isLiveRequest());
    }

    public function test_getData_liveConnector_transportInvoked() : void
    {
        // StubConnector is not in simulation mode by default, so it
        // is considered live without any flag being set.
        $connector = new StubConnector();

        $request = $this->createRecordingRequest($connector);

        $request->getData();

        $this->assertTrue($request->hasRecordedRequest());
        $this->assertTrue($request->isLiveRequest());
    }

    // endregion

    // region: AC-02 — Transport failures as ConnectorException

    /**
     * @return array<string,array{0:class-string}>
     */
    public static function provideTransportExceptionClasses() : array
    {
        return array(
            'ConnectionException' => array(HTTP_Request2_ConnectionException::class),
            'MessageException' => array(HTTP_Request2_MessageException::class)
        );
    }

    /**
     * @param class-string $exceptionClass
     */
    #[DataProvider('provideTransportExceptionClasses')]
    public function test_getData_transportException_wrappedAsConnectorException(string $exceptionClass) : void
    {
        $connector = new StubConnector();
        $request = $this->createRecordingRequest($connector);

        $transportException = new $exceptionClass('Simulated transport failure');
        $request->setExceptionToThrow($transportException);

        try {
            $request->getData();
            $this->fail('Expected a ConnectorException to be thrown.');
        } catch (ConnectorException $e) {
            $this->assertSame(BaseRequest::ERROR_TRANSPORT_FAILURE, $e->getCode());
            $this->assertSame($transportException, $e->getPrevious());
            $this->assertSame($request, $e->getRequest());
        }
    }

    public function test_getData_transportException_recordsTimeTaken() : void
    {
        $connector = new StubConnector();
        $request = $this->createRecordingRequest($connector);
        $request->setExceptionToThrow(new HTTP_Request2_ConnectionException('Simulated transport failure'));

        try {
            $request->getData();
            $this->fail('Expected a ConnectorException to be thrown.');
        } catch (ConnectorException $e) {
            $this->assertSame(BaseRequest::ERROR_TRANSPORT_FAILURE, $e->getCode());
            $this->assertStringContainsString('Time taken: [', $e->getDeveloperInfo());
            $this->assertStringContainsString('] seconds.', $e->getDeveloperInfo());
        }

        $this->assertGreaterThanOrEqual(0.0, $request->getTimeTaken());
    }

    public function test_getTimeTaken_beforeSend_throws() : void
    {
        $request = $this->createRecordingRequest(new StubConnector());

        try {
            $request->getTimeTaken();
            $this->fail('Expected a ConnectorException to be thrown.');
        } catch (ConnectorException $e) {
            $this->assertSame(BaseRequest::ERROR_NO_REQUEST_SENT_YET, $e->getCode());
        }
    }

    public function test_getData_logicException_propagatesUnwrapped() : void
    {
        $connector = new StubConnector();
        $request = $this->createRecordingRequest($connector);

        $logicException = new HTTP_Request2_LogicException('Simulated logic failure');
        $request->setExceptionToThrow($logicException);

        $this->expectException(HTTP_Request2_LogicException::class);

        $request->getData();
    }

    // endregion

    // region: TLS configuration of the transport

    public function test_tls_defaultConfigApplied() : void
    {
        $request = $this->createRecordingRequest(new StubConnector());
        $request->getData();

        $config = $request->getRecordedRequest()?->getConfig();

        $this->assertNotNull($config);
        $this->assertTrue($config['ssl_verify_peer']);
        $this->assertTrue($config['ssl_verify_host']);
        $this->assertEmpty($config['ssl_cafile'] ?? null);
    }

    public function test_tls_requestOverrideApplied() : void
    {
        $request = $this->createRecordingRequest(new StubConnector());
        $request->setTLSVerification(false);
        $request->getData();

        $config = $request->getRecordedRequest()?->getConfig();
        $this->assertNotNull($config);
        $this->assertFalse($config['ssl_verify_peer']);
        $this->assertFalse($config['ssl_verify_host']);

        $request = $this->createRecordingRequest(new StubConnector());
        $request->setTLSVerification(true);
        $request->getData();

        $config = $request->getRecordedRequest()?->getConfig();
        $this->assertNotNull($config);
        $this->assertTrue($config['ssl_verify_peer']);
        $this->assertTrue($config['ssl_verify_host']);

        $request->resetTLSVerification();
        $this->assertNull($request->getTLSSettings()->getVerifyOverride());
    }

    /**
     * The app setting is resolved to a real constant during boot and
     * cannot be changed afterwards, so the disabled app setting is
     * emulated by injecting defaults that report verification as
     * disabled. This exercises the `configureAdapter()` path with a
     * non-overridden request.
     */
    public function test_tls_appSettingDisabled() : void
    {
        $request = $this->createRecordingRequest(new StubConnector(), new StaticTLSDefaults(false, ''));
        $request->getData();

        $config = $request->getRecordedRequest()?->getConfig();
        $this->assertNotNull($config);
        $this->assertFalse($config['ssl_verify_peer']);
        $this->assertFalse($config['ssl_verify_host']);

        // A request override wins over the app setting
        $request->getTLSSettings()->setVerify(true);
        $request->getData();

        $config = $request->getRecordedRequest()?->getConfig();
        $this->assertNotNull($config);
        $this->assertTrue($config['ssl_verify_peer']);
        $this->assertTrue($config['ssl_verify_host']);
    }

    /**
     * The TLS log line names the origin of each value separately:
     * a CA file override reports the request, while the untouched
     * verification flag reports the app setting.
     */
    public function test_tls_logReportsBothSources() : void
    {
        $logger = AppFactory::createLogger();
        $wasEnabled = $logger->isLoggingEnabled();
        $logger->setLoggingEnabled(true);

        try {
            $logger->clearLog();

            // Created after enabling logging: the request caches the logging state.
            $request = $this->createRecordingRequest(new StubConnector(), new StaticTLSDefaults(true, ''));
            $request->getTLSSettings()->setCAFile(__FILE__);
            $request->getData();

            $log = implode("\n", $logger->getLog());
        } finally {
            $logger->setLoggingEnabled($wasEnabled);
        }

        $this->assertStringContainsString($request->getTLSSettings()->describe(), $log);
        $this->assertSame(TLSSettings::SOURCE_REQUEST, $request->getTLSSettings()->getCAFileSource());
        $this->assertSame(TLSSettings::SOURCE_APP, $request->getTLSSettings()->getVerifySource());
    }

    /**
     * With verification enabled, the TLS description is logged,
     * but the disabled-verification warning is not.
     */
    public function test_tls_logOmitsWarningWhenVerificationEnabled() : void
    {
        $logger = AppFactory::createLogger();
        $wasEnabled = $logger->isLoggingEnabled();
        $logger->setLoggingEnabled(true);

        try {
            $logger->clearLog();

            // Created after enabling logging: the request caches the logging state.
            $request = $this->createRecordingRequest(new StubConnector(), new StaticTLSDefaults(true, ''));
            $request->getData();

            $log = implode("\n", $logger->getLog());
        } finally {
            $logger->setLoggingEnabled($wasEnabled);
        }

        $this->assertStringContainsString($request->getTLSSettings()->describe(), $log);
        $this->assertStringNotContainsString(TLSSettings::WARNING_VERIFICATION_DISABLED, $log);
    }

    // endregion

    private function createRecordingRequest(StubConnector $connector, ?TLSDefaultsInterface $tlsDefaults = null) : RecordingRequest
    {
        $request = new RecordingRequest(
            $connector,
            self::BASE_ENDPOINT_URL,
            array(),
            array(),
            null,
            $tlsDefaults
        );

        $request->setHTTPMethod(HTTPMethod::POST);

        return $request;
    }

    private function createCraftedResponse(int $status) : HTTP_Request2_Response
    {
        return new HTTP_Request2_Response(
            'HTTP/1.0 ' . $status . ' Test',
            true,
            self::BASE_ENDPOINT_URL
        );
    }

    /**
     * @param array<string,string> $postData
     */
    private function createRequestInstance(string $method, array $postData = array()) : RequestSendingTestRequest
    {
        $request = new RequestSendingTestRequest(
            new StubConnector(),
            self::BASE_ENDPOINT_URL,
            $postData
        );

        $request->setHTTPMethod($method);

        return $request;
    }
}

/**
 * Thin test subclass exposing the protected `createRequest()` method,
 * so the body-delivery assertions above can inspect the built
 * `HTTP_Request2` instance without sending an actual HTTP request.
 */
final class RequestSendingTestRequest extends URLRequest
{
    public function exposeCreateRequest() : HTTP_Request2
    {
        return $this->createRequest();
    }

    public function exposeCreateResponse(HTTP_Request2_Response $response) : ConnectorResponse
    {
        return $this->createResponse($response);
    }

    public function exposeSimulateResponse(HTTP_Request2 $request) : HTTP_Request2_Response
    {
        return $this->simulateResponse($request);
    }
}

/**
 * Recording request whose PATCH accepts 226 (IM Used) as a success code.
 */
class IMUsedRecordingRequest extends RecordingRequest
{
    protected array $codesByMethod = array(
        HTTPMethod::PATCH => array(226)
    );
}
