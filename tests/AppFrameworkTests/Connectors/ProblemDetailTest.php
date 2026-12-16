<?php
/**
 * @package AppFrameworkTests
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace AppFrameworkTests\Connectors;

use AppFrameworkTestClasses\ApplicationTestCase;
use Connectors\Response\ProblemDetail;
use HTTP_Request2_Response;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @covers \Connectors\Response\ProblemDetail
 */
final class ProblemDetailTest extends ApplicationTestCase
{
    private function createResponse(int $status, string $contentType, string $body) : HTTP_Request2_Response
    {
        $response = new HTTP_Request2_Response('HTTP/1.1 ' . $status . ' Test', true, 'https://localhost/test');
        $response->parseHeaderLine('Content-Type: ' . $contentType);
        $response->appendBody($body);

        return $response;
    }

    public function test_fromHTTPResponse_problemJsonMediaType() : void
    {
        $response = $this->createResponse(
            422,
            'Application/Problem+JSON; charset=utf-8',
            '{"balance": 30, "type": "https://example.com/probs/out-of-credit", "title": "Out of credit"}'
        );

        $problem = ProblemDetail::fromHTTPResponse($response);

        $this->assertNotNull($problem);
        $this->assertSame('https://example.com/probs/out-of-credit', $problem->getType());
        $this->assertSame('Out of credit', $problem->getTitle());
        $this->assertSame(422, $problem->getStatus());

        // Only extension members, which is accepted for the problem media type
        $extensionsOnly = ProblemDetail::fromHTTPResponse(
            $this->createResponse(400, ProblemDetail::MEDIA_TYPE, '{"foo": "bar"}')
        );

        $this->assertNotNull($extensionsOnly);
        $this->assertSame(ProblemDetail::TYPE_ABOUT_BLANK, $extensionsOnly->getType());
        $this->assertSame('bar', $extensionsOnly->getExtension('foo'));
    }

    public function test_fromHTTPResponse_plainJsonOnSuccess_returnsNull() : void
    {
        $this->assertNull(ProblemDetail::fromHTTPResponse(
            $this->createResponse(200, 'application/json', '{"title":"Widget","id":5}')
        ));
    }

    public function test_fromHTTPResponse_problemJsonOnSuccessStatus() : void
    {
        $problem = ProblemDetail::fromHTTPResponse(
            $this->createResponse(200, 'application/problem+json', '{"title":"Widget"}')
        );

        $this->assertNotNull($problem);
        $this->assertSame('Widget', $problem->getTitle());
    }

    public function test_fromHTTPResponse_plainJsonWithTitle() : void
    {
        $problem = ProblemDetail::fromHTTPResponse(
            $this->createResponse(409, 'application/json', '{"title": "Conflict", "status": 409}')
        );

        $this->assertNotNull($problem);
        $this->assertSame('Conflict', $problem->getTitle());

        $problem = ProblemDetail::fromHTTPResponse(
            $this->createResponse(404, 'application/json', '{"type": "urn:problem:test:missing"}')
        );

        $this->assertNotNull($problem);
        $this->assertSame('urn:problem:test:missing', $problem->getType());
    }

    /**
     * @return array<string,array{0:string}>
     */
    public static function provideNonProblemBodies() : array
    {
        return array(
            'HTML body' => array('<html><body>Error</body></html>'),
            'JSON array' => array('[{"title": "Foo"}]'),
            'JSON scalar' => array('"just a string"'),
            'Plain JSON without type or title' => array('{"message": "Something failed"}'),
            'Non-string title' => array('{"title": 42}'),
            'Empty body' => array('')
        );
    }

    #[DataProvider('provideNonProblemBodies')]
    public function test_fromHTTPResponse_returnsNull(string $body) : void
    {
        $this->assertNull(ProblemDetail::fromHTTPResponse($this->createResponse(500, 'application/json', $body)));
        $this->assertNull(ProblemDetail::fromJSON($body));
    }

    public function test_fromJSON_integerKeyedObject() : void
    {
        $problem = ProblemDetail::fromJSON('{"0":"a","1":"b"}', null, false);

        $this->assertNotNull($problem);
        $this->assertSame('a', $problem->getExtension('0'));
        $this->assertSame('b', $problem->getExtension('1'));
    }

    public function test_fromJSON_bomPrefixedBody() : void
    {
        $bom = "\xEF\xBB\xBF";

        $problem = ProblemDetail::fromJSON($bom . '{"type": "urn:test:a", "title": "Title", "foo": "bar"}');

        $this->assertNotNull($problem);
        $this->assertSame('urn:test:a', $problem->getType());
        $this->assertSame('Title', $problem->getTitle());
        $this->assertSame('bar', $problem->getExtension('foo'));

        $this->assertNull(ProblemDetail::fromJSON($bom . '[{"title": "Foo"}]'));
        $this->assertNull(ProblemDetail::fromJSON($bom . '"text"'));
    }

    /**
     * @return array<string,array{0:string,1:bool}>
     */
    public static function provideBomEdges() : array
    {
        $bom = "\xEF\xBB\xBF";
        $object = '{"type": "urn:test:a", "title": "Title"}';

        return array(
            'BOM only' => array($bom, false),
            'Double BOM plus object' => array($bom . $bom . $object, false),
            'BOM, whitespace, object' => array($bom . " \n\t" . $object, true),
            'Whitespace, BOM, object' => array(" \n\t" . $bom . $object, true)
        );
    }

    #[DataProvider('provideBomEdges')]
    public function test_fromJSON_bomEdges(string $body, bool $expectProblem) : void
    {
        $problem = ProblemDetail::fromJSON($body);

        if(!$expectProblem) {
            $this->assertNull($problem);
            return;
        }

        $this->assertNotNull($problem);
        $this->assertSame('urn:test:a', $problem->getType());
        $this->assertSame('Title', $problem->getTitle());
    }

    public function test_fromHTTPResponse_malformedProblemJson() : void
    {
        $response = $this->createResponse(500, ProblemDetail::MEDIA_TYPE, '{"title": "Broken');

        $this->assertNull(ProblemDetail::fromHTTPResponse($response));
    }

    public function test_defaultsAndTypeRules() : void
    {
        $empty = ProblemDetail::fromArray(array());

        $this->assertSame(ProblemDetail::TYPE_ABOUT_BLANK, $empty->getType());
        $this->assertSame('', $empty->getTitle());
        $this->assertSame('', $empty->getDetail());
        $this->assertSame('', $empty->getInstance());
        $this->assertNull($empty->getStatus());

        $wrong = ProblemDetail::fromArray(
            array(
                ProblemDetail::KEY_TITLE => 123,
                ProblemDetail::KEY_STATUS => '404',
                ProblemDetail::KEY_DETAIL => array('x'),
            ),
            503
        );

        $this->assertSame('', $wrong->getTitle());
        $this->assertSame('', $wrong->getDetail());
        $this->assertSame(503, $wrong->getStatus());

        $valid = ProblemDetail::fromArray(array(ProblemDetail::KEY_STATUS => 404, ProblemDetail::KEY_INSTANCE => '/x/1'), 503);

        $this->assertSame(404, $valid->getStatus());
        $this->assertSame('/x/1', $valid->getInstance());
    }

    public function test_extensions() : void
    {
        $problem = ProblemDetail::fromArray(array(
            'type' => 'urn:test:a',
            'title' => 'Title',
            'balance' => 30,
            'accounts' => array('a', 'b')
        ));

        $this->assertSame(array('balance' => 30, 'accounts' => array('a', 'b')), $problem->getExtensions());
        $this->assertTrue($problem->hasExtension('balance'));
        $this->assertFalse($problem->hasExtension('title'));
        $this->assertFalse($problem->hasExtension('missing'));
        $this->assertNull($problem->getExtension('missing'));
        $this->assertSame(30, $problem->getExtension('balance'));
        $this->assertSame('Title', $problem->toArray()['title']);
    }

    /**
     * @return array<string,array{0:string,1:string,2:bool}>
     */
    public static function provideProblemTypes() : array
    {
        return array(
            'Exact' => array('unknown-template', 'unknown-template', true),
            'URN suffix' => array('urn:problem:vnd.ionos.coma:unknown-template', 'unknown-template', true),
            'URI path suffix' => array('https://example.com/probs/out-of-credit', 'out-of-credit', true),
            'Partial non-match' => array('urn:problem:coma:unknown-template', 'template', false),
            'Empty slug' => array('urn:problem:coma:unknown-template', '', false)
        );
    }

    #[DataProvider('provideProblemTypes')]
    public function test_hasProblemType(string $type, string $slug, bool $expected) : void
    {
        $this->assertSame($expected, ProblemDetail::fromArray(array('type' => $type))->hasProblemType($slug));
    }

    /**
     * @return array<string,array{0:array<string,mixed>,1:string}>
     */
    public static function provideUserMessages() : array
    {
        return array(
            'Both blank' => array(array(), ''),
            'Title blank' => array(array('detail' => ' Only detail '), 'Only detail'),
            'Detail blank or equal' => array(array('title' => ' Same ', 'detail' => 'Same'), 'Same'),
            'Both different' => array(array('title' => 'Title', 'detail' => 'Detail'), 'Title: Detail')
        );
    }

    /**
     * @param array<string,mixed> $data
     */
    #[DataProvider('provideUserMessages')]
    public function test_getUserMessage(array $data, string $expected) : void
    {
        $this->assertSame($expected, ProblemDetail::fromArray($data)->getUserMessage());
    }
}
