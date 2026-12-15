<?php
/**
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppFrameworkTestClasses\ApplicationTestCase;
use AppUtils\ConvertHelper\JSONConverter;
use Connectors\Connector\ConnectorException;
use Connectors\Connector\StubConnector;
use Connectors\Request\BaseRequest;
use Connectors\Request\HTTPMethod;
use Connectors\Request\URLRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Live-HTTP regression test proving the curl transport defects this
 * plan fixes - see {@see \Connectors\Request\Adapter\CurlAdapter} -
 * are actually closed, and that the socket adapter, which was never
 * affected, keeps working identically.
 *
 * Sends real requests over real HTTP to `request-tests/endpoint-echo.php`,
 * which answers with the method, `Content-Type`, `Content-Length`,
 * `Transfer-Encoding` and raw body it received, so this test can prove
 * the body actually arrived with the headers it was announced with -
 * something no in-process test can demonstrate, since the defects this
 * plan fixes are purely transport-level (see `CurlAdapter`'s docblock).
 *
 * Requires a running webserver reachable at `APP_URL` - excluded from
 * the default suite (see the `live-http` group exclusion in `phpunit.xml`).
 *
 * // region: AC-1, AC-3 - per-adapter, per-method body delivery
 *
 * `test_bodyIsDeliveredIntact()` is the data-provider driven matrix over
 * `{curl, socket} x {POST, PUT, PATCH, DELETE}`: each case sends a JSON
 * body with a vendor `Content-Type` and a 10-second timeout, and asserts
 * the echoed method, content type, `Content-Length` (equal to the body's
 * byte length) and body are correct, and that `Transfer-Encoding` is
 * never reported - i.e. never `chunked`, proving the original `PATCH`
 * hang and the `PUT` dual `chunked`/`Content-Length` defect are both
 * fixed, and that `POST` (never affected) and the socket adapter (never
 * affected) keep behaving identically.
 *
 * `test_binaryBodyIsDeliveredIntact()` runs the same matrix with a body of
 * all bytes `0x00-0xFF` plus multi-byte UTF-8 text, compared through the
 * endpoint's lossless `bodyBase64` field.
 *
 * // endregion
 * // region: AC-3 - no-body success and overridden-codes failure
 *
 * `test_patchWithNoContentSucceeds()` proves a `PATCH` answered with a
 * bodyless `204 No Content` - a default success code for `PATCH` - still
 * completes rather than timing out: the fix must not regress the
 * bodyless case the base adapter already handled correctly.
 *
 * `test_unexpectedResponseCodeFails()` proves a response code valid for
 * the method by default, but excluded by a per-request
 * `setExpectedResponseCodes()` override, still fails with
 * `BaseRequest::ERROR_REQUEST_FAILED` (339002) and carries the
 * real HTTP response on the exception, exactly as the in-process
 * coverage already proves for a canned response.
 *
 * // endregion
 * // region: AC-4 - transport failure wrapping
 *
 * `test_transportFailureIsWrappedAsConnectorException()` proves a request
 * to a closed local port surfaces as `BaseRequest::ERROR_TRANSPORT_FAILURE`
 * (339009), never as a raw PEAR `HTTP_Request2_Exception`.
 *
 * // endregion
 */
#[Group('live-http')]
class RequestMethodsLiveHTTPTest extends ApplicationTestCase
{
    public const ECHO_ENDPOINT_URL = APP_URL . '/request-tests/endpoint-echo.php';
    public const REDIRECT_ENDPOINT_URL = APP_URL . '/request-tests/endpoint-redirect.php';

    /**
     * @return array<string,array{0:string,1:string}>
     */
    public static function provideAdapterMethodCombinations(): array
    {
        $adapters = array(
            BaseRequest::ADAPTER_CURL,
            BaseRequest::ADAPTER_SOCKETS
        );

        $methods = array(
            HTTPMethod::POST,
            HTTPMethod::PUT,
            HTTPMethod::PATCH,
            HTTPMethod::DELETE
        );

        $combinations = array();

        foreach ($adapters as $adapter) {
            foreach ($methods as $method) {
                $combinations[$adapter . '/' . $method] = array($adapter, $method);
            }
        }

        return $combinations;
    }

    #[DataProvider('provideAdapterMethodCombinations')]
    public function test_bodyIsDeliveredIntact(string $adapter, string $method): void
    {
        $body = JSONConverter::var2json(array(
            'hello' => 'world',
            'method' => $method
        ));

        $request = $this->createEchoRequest($adapter)
            ->setHTTPMethod($method)
            ->setBody($body)
            ->setContentType('application/vnd.acme.test+json')
            ->setTimeout(10);

        $response = $request->getData();
        $echoed = $this->decodeEchoedBody($response->getBody());

        $this->assertSame($method, $echoed['method'], 'The echoed method must match the request method.');
        $this->assertSame(
            'application/vnd.acme.test+json',
            $echoed['contentType'],
            'The vendor Content-Type must arrive unchanged.'
        );
        $this->assertSame(
            (string)strlen($body),
            (string)$echoed['contentLength'],
            'The Content-Length must equal the body\'s actual byte length.'
        );
        $this->assertSame(
            '',
            $echoed['transferEncoding'],
            'The request must never be sent with Transfer-Encoding (e.g. chunked).'
        );
        $this->assertSame($body, $echoed['body'], 'The body must arrive byte-for-byte identical.');
    }

    #[DataProvider('provideAdapterMethodCombinations')]
    public function test_binaryBodyIsDeliveredIntact(string $adapter, string $method): void
    {
        $body = '';

        for ($byte = 0; $byte <= 255; $byte++) {
            $body .= chr($byte);
        }

        $body .= 'Zeichen: äöü € 日本語';

        $request = $this->createEchoRequest($adapter)
            ->setHTTPMethod($method)
            ->setBody($body)
            ->setContentType('application/octet-stream')
            ->setTimeout(10);

        $echoed = $this->decodeEchoedBody($request->getData()->getBody());

        $this->assertSame(
            $body,
            base64_decode($echoed['bodyBase64'], true),
            'The binary body must arrive byte-for-byte identical.'
        );
        $this->assertSame((string)strlen($body), $echoed['contentLength']);
        $this->assertNotSame('chunked', $echoed['transferEncoding']);
        $this->assertSame(
            '',
            $echoed['body'],
            'The echo endpoint (request-tests/endpoint-echo.php) blanks the body field for non-UTF-8 payloads.'
        );
    }

    public function test_patchWithNoContentSucceeds(): void
    {
        $request = $this->createEchoRequest(BaseRequest::ADAPTER_CURL)
            ->setHTTPMethod(HTTPMethod::PATCH)
            ->setTimeout(10);

        $request->setGETData('status', '204');

        $response = $request->getData();

        $this->assertSame(204, $response->getStatusCode());
    }

    /**
     * @return array<string,array{0:string,1:string}>
     */
    public static function provideAdapterRedirectMethodCombinations(): array
    {
        $combinations = array();

        foreach (array(BaseRequest::ADAPTER_CURL, BaseRequest::ADAPTER_SOCKETS) as $adapter) {
            foreach (array(HTTPMethod::POST, HTTPMethod::PUT) as $method) {
                $combinations[$adapter . '/' . $method] = array($adapter, $method);
            }
        }

        return $combinations;
    }

    /**
     * A 303 must be followed with GET and no body for POST and PUT,
     * through both adapters, except PUT through curl, which fails as
     * a transport error (documented in `CurlAdapter`; custom verbs keep their verb, as with
     * the stock adapter, and are not covered here).
     */
    #[DataProvider('provideAdapterRedirectMethodCombinations')]
    public function test_redirect303SwitchesToGet(string $adapter, string $method): void
    {
        $request = new URLRequest(new StubConnector(), self::REDIRECT_ENDPOINT_URL);
        $request->setAdapter($adapter);
        $request->setHTTPMethod($method)
            ->setBody('{"hello":"world"}')
            ->setContentType('application/json')
            ->setTimeout(10);

        // Documented deviation (see CurlAdapter): libcurl cannot rewind the
        // body of a native-mode upload, so a PUT answered with a 303 fails
        // as a transport error through the curl adapter instead of
        // switching to GET. This is the stock adapter's behaviour.
        if ($adapter === BaseRequest::ADAPTER_CURL && $method === HTTPMethod::PUT) {
            try {
                $request->getData();
                $this->fail('Expected a transport failure.');
            } catch (ConnectorException $e) {
                $this->assertSame(BaseRequest::ERROR_TRANSPORT_FAILURE, $e->getCode());
            }

            return;
        }

        $echoed = $this->decodeEchoedBody($request->getData()->getBody());

        $this->assertSame(HTTPMethod::GET, $echoed['method']);
        $this->assertSame('', $echoed['body']);
    }

    #[DataProvider('provideAdapters')]
    public function test_emptyPostBodyIsDelivered(string $adapter): void
    {
        $request = $this->createEchoRequest($adapter)
            ->setHTTPMethod(HTTPMethod::POST)
            ->setTimeout(10);

        $echoed = $this->decodeEchoedBody($request->getData()->getBody());

        $this->assertSame(HTTPMethod::POST, $echoed['method']);
        $this->assertSame('', $echoed['body']);
        $this->assertSame('0', $echoed['contentLength'], 'An empty POST must announce Content-Length: 0.');
        $this->assertSame('', $echoed['transferEncoding']);
    }

    /**
     * @return array<string,array{0:string}>
     */
    public static function provideAdapters(): array
    {
        return array(
            BaseRequest::ADAPTER_CURL => array(BaseRequest::ADAPTER_CURL),
            BaseRequest::ADAPTER_SOCKETS => array(BaseRequest::ADAPTER_SOCKETS)
        );
    }

    #[DataProvider('provideAdapters')]
    public function test_headRequestSucceeds(string $adapter): void
    {
        $request = $this->createEchoRequest($adapter)
            ->setHTTPMethod(HTTPMethod::HEAD)
            ->setTimeout(10);

        $response = $request->getData();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('', $response->getBody());
        $this->assertSame(HTTPMethod::HEAD, $response->getHeader('X-Echo-Method'));
        $this->assertSame('0', $response->getHeader('X-Echo-Content-Length'));
    }

    public function test_unexpectedResponseCodeFails(): void
    {
        $request = $this->createEchoRequest(BaseRequest::ADAPTER_CURL)
            ->setHTTPMethod(HTTPMethod::PATCH)
            ->setTimeout(10)
            ->setExpectedResponseCodes(201);

        $request->setGETData('status', '200');

        try {
            $request->getData();
            $this->fail('Expected a ConnectorException to be thrown.');
        } catch (ConnectorException $e) {
            $this->assertSame(BaseRequest::ERROR_REQUEST_FAILED, $e->getCode());
            $this->assertNotNull($e->getResponse());
            $this->assertSame(200, $e->getResponse()->getStatus());
        }
    }

    public function test_transportFailureIsWrappedAsConnectorException(): void
    {
        $request = (new URLRequest(
            new StubConnector(),
            'http://127.0.0.1:1/'
        ))
            ->useCURL()
            ->setTimeout(5);

        try {
            $request->getData();
            $this->fail('Expected a ConnectorException to be thrown.');
        } catch (ConnectorException $e) {
            $this->assertSame(BaseRequest::ERROR_TRANSPORT_FAILURE, $e->getCode());
        }
    }

    private function createEchoRequest(string $adapter): URLRequest
    {
        $request = new URLRequest(
            new StubConnector(),
            self::ECHO_ENDPOINT_URL
        );

        $request->setAdapter($adapter);

        return $request;
    }

    /**
     * @param string $body
     * @return array<string,string>
     */
    private function decodeEchoedBody(string $body): array
    {
        $data = JSONConverter::json2var($body);

        $this->assertIsArray($data, 'The echo endpoint must answer with a JSON object.');

        return array(
            'method' => (string)($data['method'] ?? ''),
            'contentType' => (string)($data['contentType'] ?? ''),
            'contentLength' => (string)($data['contentLength'] ?? ''),
            'transferEncoding' => (string)($data['transferEncoding'] ?? ''),
            'body' => (string)($data['body'] ?? ''),
            'bodyBase64' => (string)($data['bodyBase64'] ?? '')
        );
    }
}
