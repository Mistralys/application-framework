<?php
/**
 * @package AppFrameworkTests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppFrameworkTestClasses\ApplicationTestCase;
use Connectors\Connector\ConnectorException;
use Connectors\Connector\StubConnector;
use Connectors\Request\BaseRequest;
use Connectors\Request\HTTPMethod;
use Connectors\Response\ConnectorResponse;
use HTTP_Request2_Response;
use TestDriver\Connectors\RecordingRequest;

/**
 * Tests access to RFC 9457 problem details from
 * {@see ConnectorResponse} and {@see ConnectorException}.
 */
final class ProblemDetailAccessTest extends ApplicationTestCase
{
    private const string URL = APP_URL . '/request-tests/endpoint-json-200.php';
    private const string PROBLEM_BODY = '{"type": "urn:problem:test:conflict", "title": "Conflict", "detail": "Already exists"}';

    private function createResponse(int $status, string $contentType, string $body) : HTTP_Request2_Response
    {
        $response = new HTTP_Request2_Response('HTTP/1.1 ' . $status . ' Test', true, self::URL);
        $response->parseHeaderLine('Content-Type: ' . $contentType);
        $response->appendBody($body);

        return $response;
    }

    private function createRequest(HTTP_Request2_Response $canned) : RecordingRequest
    {
        $request = new RecordingRequest(new StubConnector(), self::URL);
        $request->setHTTPMethod(HTTPMethod::POST);
        $request->setCannedResponse($canned);

        return $request;
    }

    public function test_responseGetProblemDetail() : void
    {
        $request = $this->createRequest($this->createResponse(409, 'application/problem+json', self::PROBLEM_BODY));
        $response = new ConnectorResponse($request, $this->createResponse(409, 'application/problem+json', self::PROBLEM_BODY));

        $this->assertTrue($response->hasProblemDetail());

        $problem = $response->getProblemDetail();
        $this->assertNotNull($problem);
        $this->assertTrue($problem->hasProblemType('conflict'));
        $this->assertSame(409, $problem->getStatus());
        $this->assertSame($problem, $response->getProblemDetail(), 'Result must be cached.');

        $plain = new ConnectorResponse($request, $this->createResponse(200, 'text/html', '<html></html>'));

        $this->assertNull($plain->getProblemDetail());
        $this->assertFalse($plain->hasProblemDetail());
    }

    public function test_exceptionGetProblemDetail_fromGetData() : void
    {
        $request = $this->createRequest($this->createResponse(409, 'application/problem+json', self::PROBLEM_BODY));
        $request->setExpectedResponseCodes(201);

        try {
            $request->getData();
            $this->fail('Expected a ConnectorException.');
        } catch (ConnectorException $e) {
            $this->assertSame(BaseRequest::ERROR_REQUEST_FAILED, $e->getCode());
            $this->assertTrue($e->hasProblemDetail());
            $this->assertSame('Conflict: Already exists', $e->getProblemDetail()?->getUserMessage());
        }
    }

    public function test_exceptionFallsBackToConnectorResponse() : void
    {
        $request = $this->createRequest($this->createResponse(200, 'text/html', ''));
        $raw = $this->createResponse(409, 'application/problem+json', self::PROBLEM_BODY);

        $e = new ConnectorException(new StubConnector(), 'Failure');
        $e->setConnectorResponse(new ConnectorResponse($request, $raw));

        $this->assertFalse($e->hasResponse());
        $this->assertTrue($e->hasProblemDetail());
    }

    public function test_exceptionWithoutResponse_returnsNull() : void
    {
        $e = new ConnectorException(new StubConnector(), 'Failure');

        $this->assertNull($e->getProblemDetail());
        $this->assertFalse($e->hasProblemDetail());
    }

    public function test_exceptionGetProblemDetail_isCached() : void
    {
        $e = new ConnectorException(new StubConnector(), 'Failure');
        $e->setResponse($this->createResponse(409, 'application/problem+json', self::PROBLEM_BODY));

        $first = $e->getProblemDetail();

        $this->assertNotNull($first);
        $this->assertSame($first, $e->getProblemDetail());
        $this->assertTrue($e->hasProblemDetail());
        $this->assertSame($first, $e->getProblemDetail());
    }

    private function getProblemType(ConnectorException $e) : ?string
    {
        return $e->getProblemDetail()?->getType();
    }

    public function test_exceptionGetProblemDetail_cachesNull() : void
    {
        $response = $this->createResponse(500, 'application/problem+json', '');

        $e = new ConnectorException(new StubConnector(), 'Failure');
        $e->setResponse($response);

        $this->assertNull($this->getProblemType($e));

        // Fill the empty body in place; the cached null must not be re-evaluated.
        $response->appendBody(self::PROBLEM_BODY);

        $this->assertNull($this->getProblemType($e), 'A cached null must not be parsed again.');

        // Setting the response resets the cache.
        $e->setResponse($this->createResponse(409, 'application/problem+json', self::PROBLEM_BODY));

        $this->assertSame('urn:problem:test:conflict', $this->getProblemType($e));
    }

    public function test_exceptionGetProblemDetail_resetBySetters() : void
    {
        $otherBody = '{"type": "urn:problem:test:other", "title": "Other"}';

        $e = new ConnectorException(new StubConnector(), 'Failure');
        $e->setResponse($this->createResponse(409, 'application/problem+json', self::PROBLEM_BODY));

        $this->assertSame('urn:problem:test:conflict', $this->getProblemType($e));

        $e->setResponse($this->createResponse(400, 'application/problem+json', $otherBody));

        $this->assertSame('urn:problem:test:other', $this->getProblemType($e));

        // Without a raw response, the connector response is used.
        $request = $this->createRequest($this->createResponse(200, 'text/html', ''));
        $e2 = new ConnectorException(new StubConnector(), 'Failure');

        $this->assertFalse($e2->hasProblemDetail());

        $e2->setConnectorResponse(new ConnectorResponse($request, $this->createResponse(409, 'application/problem+json', self::PROBLEM_BODY)));
        $this->assertSame('urn:problem:test:conflict', $this->getProblemType($e2));

        $e2->setConnectorResponse(new ConnectorResponse($request, $this->createResponse(400, 'application/problem+json', $otherBody)));
        $this->assertSame('urn:problem:test:other', $this->getProblemType($e2));
    }
}
