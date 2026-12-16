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
use HTTP_Request2_Response;
use TestDriver\Connectors\RecordingRequest;

/**
 * Tests the redaction and escaping done by {@see ConnectorException::getDeveloperInfo()}.
 */
final class ConnectorExceptionDeveloperInfoTest extends ApplicationTestCase
{
    private const string URL = APP_URL . '/request-tests/endpoint-json-200.php';
    private const string SECRET = 'Bearer s3cr3t-token';

    /**
     * @param array<string,string> $responseHeaders
     * @param array<string,string> $requestHeaders
     */
    private function createException(array $requestHeaders = array(), array $responseHeaders = array(), string $url = self::URL, string $body = 'plain'): DeveloperInfoException
    {
        $response = new HTTP_Request2_Response('HTTP/1.1 500 Test', true, $url);
        foreach ($responseHeaders as $name => $value) {
            $response->parseHeaderLine($name . ': ' . $value);
        }
        $response->appendBody($body);

        $request = new RecordingRequest(new StubConnector(), self::URL);
        foreach ($requestHeaders as $name => $value) {
            $request->setHeader($name, $value);
        }

        $exception = new DeveloperInfoException(new StubConnector(), 'Failed');
        $exception->setRequest($request);
        $exception->setResponse($response);

        return $exception;
    }

    public function test_redactsAuthorizationHeader() : void
    {
        $info = $this->createException(array('Authorization' => self::SECRET))->render(false);

        $this->assertStringContainsString('Authorization = [redacted]', $info);
        $this->assertStringNotContainsString('s3cr3t-token', $info);
    }

    public function test_redactsHeadersCaseInsensitively() : void
    {
        $exception = $this->createException(array(
            'AUTHORIZATION' => 'secret-a',
            'x-API-key' => 'secret-b',
            'Proxy-Authorization' => 'secret-c',
            'COOKIE' => 'secret-d'
        ));

        foreach (array(false, true) as $html) {
            $info = $exception->render($html);

            foreach (array('secret-a', 'secret-b', 'secret-c', 'secret-d') as $secret) {
                $this->assertStringNotContainsString($secret, $info);
            }

            $this->assertSame(4, substr_count($info, '[redacted]'));
        }
    }

    public function test_redactsResponseSetCookie() : void
    {
        $info = $this->createException(array(), array('Set-Cookie' => 'session=abc123; HttpOnly'))->render(false);

        $this->assertStringNotContainsString('abc123', $info);
        $this->assertStringContainsString('set-cookie = [redacted]', strtolower($info));
    }

    public function test_keepsNonSensitiveHeaders() : void
    {
        $info = $this->createException(array('X-Trace-Id' => 'trace-42'), array('X-Served-By' => 'node-7'))->render(false);

        $this->assertStringContainsString('X-Trace-Id = trace-42', $info);
        $this->assertStringContainsString('x-served-by = node-7', $info);
    }

    public function test_htmlVariantEscapesBodyAndHeaders() : void
    {
        $exception = $this->createException(
            array('X-Evil' => '<script>alert(1)</script>'),
            array('X-Resp' => '"><img src=x>'),
            self::URL . '?a=<b>&c="d"',
            '<svg onload=alert(1)>'
        );

        $info = $exception->render(true);

        $this->assertStringNotContainsString('<script>', $info);
        $this->assertStringNotContainsString('<img', $info);
        $this->assertStringNotContainsString('<svg', $info);
        $this->assertStringNotContainsString('<b>', $info);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $info);
        $this->assertStringContainsString('&lt;svg onload=alert(1)&gt;', $info);
        $this->assertStringContainsString('&quot;&gt;&lt;img src=x&gt;', $info);
        $this->assertStringContainsString('<br>', $info);
    }

    public function test_cliVariantIsPlainText() : void
    {
        $info = $this->createException(
            array('X-Evil' => '<script>'),
            array(),
            self::URL,
            '<svg onload=alert(1)>'
        )->render(false);

        $this->assertStringContainsString('X-Evil = <script>', $info);
        $this->assertStringContainsString('<svg onload=alert(1)>', $info);
        $this->assertStringNotContainsString('<br>', $info);
        $this->assertStringNotContainsString('&lt;', $info);
        $this->assertSame($info, $this->createException(array('X-Evil' => '<script>'), array(), self::URL, '<svg onload=alert(1)>')->getDeveloperInfo());
    }
}

/**
 * Exposes the mode-selectable renderer, since the SAPI cannot be switched in tests.
 */
final class DeveloperInfoException extends ConnectorException
{
    public function render(bool $html) : string
    {
        return $this->renderDeveloperInfo($html);
    }
}
