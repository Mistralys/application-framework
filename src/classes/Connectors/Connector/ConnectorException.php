<?php
/**
 * @package Connectors
 * @see ConnectorException
 */

declare(strict_types=1);

namespace Connectors\Connector;

use Connectors\ConnectorsException;
use Connectors\Request\BaseRequest;
use Connectors\Response\ConnectorResponse;
use Connectors\Response\ProblemDetail;
use HTTP_Request2_Response;
use JsonException;
use Throwable;

/**
 * Connector-specific exception, which gives access to all
 * available information, from the request to the response.
 *
 * @package Connectors
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class ConnectorException extends ConnectorsException
{
    public const int ERROR_NO_ACTIVE_RESPONSE_AVAILABLE = 42401;

    /**
     * Lower-case names of the headers whose values are replaced
     * in {@see self::getDeveloperInfo()}.
     */
    public const array REDACTED_HEADERS = array('authorization', 'proxy-authorization', 'cookie', 'set-cookie', 'x-api-key');

    public const string REDACTED_VALUE = '[redacted]';

    protected ConnectorInterface $connector;
    protected ?HTTP_Request2_Response $response = null;
    protected ?BaseRequest $request = null;
    private ?ConnectorResponse $connectorResponse = null;
    private ?ProblemDetail $problemDetail = null;
    private bool $problemDetailResolved = false;

    public function __construct(ConnectorInterface $connector, string $message, string $developerInfo = '', int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, $developerInfo, $code, $previous);

        $this->connector = $connector;
    }

    public function getConnector(): ConnectorInterface
    {
        return $this->connector;
    }

    public function setRequest(BaseRequest $request): self
    {
        $this->request = $request;

        return $this;
    }

    public function hasRequest(): bool
    {
        return isset($this->request);
    }

    public function getRequest(): ?BaseRequest
    {
        return $this->request;
    }

    /**
     * @param HTTP_Request2_Response $response
     * @return $this
     */
    public function setResponse(HTTP_Request2_Response $response): self
    {
        $this->response = $response;
        $this->problemDetailResolved = false;

        return $this;
    }

    public function hasResponse(): bool
    {
        return isset($this->response);
    }

    public function getResponse(): ?HTTP_Request2_Response
    {
        return $this->response;
    }

    public function setConnectorResponse(ConnectorResponse $response): self
    {
        $this->connectorResponse = $response;
        $this->problemDetailResolved = false;

        return $this;
    }

    public function getConnectorResponse(): ?ConnectorResponse
    {
        return $this->connectorResponse;
    }

    public function hasConnectorResponse(): bool
    {
        return isset($this->connectorResponse);
    }

    /**
     * The RFC 9457 problem details of the failed response, resolved from
     * the attached raw response first, then from the connector response.
     * Resolved once and cached; attaching a response resets the cache.
     *
     * @return ProblemDetail|null `null` if no response is attached, or it holds no problem.
     */
    public function getProblemDetail(): ?ProblemDetail
    {
        if ($this->problemDetailResolved) {
            return $this->problemDetail;
        }

        if (isset($this->response)) {
            $this->problemDetail = ProblemDetail::fromHTTPResponse($this->response);
        } else {
            $this->problemDetail = $this->connectorResponse?->getProblemDetail();
        }

        $this->problemDetailResolved = true;

        return $this->problemDetail;
    }

    public function hasProblemDetail(): bool
    {
        return $this->getProblemDetail() !== null;
    }

    /**
     * Describes the failed request and response for developers.
     *
     * The values of credential headers ({@see self::REDACTED_HEADERS})
     * are replaced with {@see self::REDACTED_VALUE}. Outside the CLI,
     * the result is HTML and every interpolated value is escaped.
     */
    public function getDeveloperInfo(): string
    {
        return $this->renderDeveloperInfo(!isCLI());
    }

    /**
     * @param bool $html Whether to render escaped HTML (`true`) or plain text (`false`).
     */
    protected function renderDeveloperInfo(bool $html): string
    {
        $lines = array();
        $details = parent::getDeveloperInfo();

        if (!empty($details)) {
            $lines[] = $details;
        }

        if (isset($this->response)) {
            $lines[] = sprintf('Requested URL: [%1$s]', $this->escape($this->response->getEffectiveUrl(), $html));
            $lines[] = sprintf('Response status code: [%1$s]', $this->escape((string)$this->response->getStatus(), $html));
            $lines[] = sprintf('Response status message: [%1$s].', $this->escape($this->response->getReasonPhrase(), $html));
            $lines[] = '';
            $lines[] = 'Response headers:';

            foreach ($this->response->getHeader() as $name => $value) {
                $lines[] = $this->renderHeader((string)$name, $value, $html);
            }

            $lines[] = '';
            $lines[] = 'Response body:';
            $lines[] = $this->parseBody($this->response->getBody(), $html);
            $lines[] = '';
        }

        if (isset($this->request)) {
            $lines[] = sprintf('Request method: [%s]', $this->escape($this->request->getHTTPMethod(), $html));
            $lines[] = '';
            $lines[] = 'Request headers:';

            foreach ($this->request->getHeaders() as $name => $value) {
                $lines[] = $this->renderHeader((string)$name, $value, $html);
            }

            $lines[] = 'Request body:';
            $lines[] = $this->parseBody($this->request->getBody(), $html);
            $lines[] = '';

            $lines[] = 'Request variables:';
            foreach ($this->request->getPostData() as $key => $val) {
                $lines[] = $this->escape((string)$key, $html) . ' = ' . $this->escape((string)$val, $html);
            }

            $lines[] = '';
        }

        if ($html) {
            return implode('<br>', $lines);
        }

        return implode(PHP_EOL, $lines);
    }

    private function renderHeader(string $name, mixed $value, bool $html): string
    {
        if (in_array(strtolower(trim($name)), self::REDACTED_HEADERS, true)) {
            $value = self::REDACTED_VALUE;
        }

        return $this->escape($name, $html) . ' = ' . $this->escape((string)$value, $html);
    }

    private function escape(string $text, bool $html): string
    {
        if (!$html) {
            return $text;
        }

        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    protected function parseBody(string $source, bool $html = false): string
    {
        $source = trim($source);

        if (empty($source)) {
            return '(empty string)';
        }

        if ($source[0] !== '{') {
            return $this->pre($source, $html);
        }

        try {
            $data = json_decode($source, true, 512, JSON_THROW_ON_ERROR);

            if (is_array($data)) {
                $source = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
            }
        } catch (JsonException $e) {
        }

        return $this->pre($source, $html);
    }

    protected function pre(string $text, bool $html = false): string
    {
        if (!$html) {
            return $text;
        }

        return '<pre style="background:#fff;color:#333;padding:16px;border:solid 1px #bbb;border-radius:4px">'
            . $this->escape($text, true)
            . '</pre>';
    }
}
