<?php
/**
 * @package Connectors
 * @see ConnectorException
 */

declare(strict_types=1);

namespace Connectors\Connector;

use AppUtils\ConvertHelper;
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

    public function getDeveloperInfo(): string
    {
        $lines = array();
        $details = parent::getDeveloperInfo();

        if (!empty($details)) {
            $lines[] = $details;
        }

        if (isset($this->response)) {
            $lines[] = sprintf('Requested URL: [%1$s]', $this->response->getEffectiveUrl());
            $lines[] = sprintf('Response status code: [%1$s]', $this->response->getStatus());
            $lines[] = sprintf('Response status message: [%1$s].', $this->response->getReasonPhrase());
            $lines[] = '';
            $lines[] = 'Response headers:';

            $headers = $this->response->getHeader();
            foreach ($headers as $name => $value) {
                $lines[] = $name . ' = ' . $value;
            }

            $lines[] = '';
            $lines[] = 'Response body:';
            $lines[] = $this->parseBody($this->response->getBody());
            $lines[] = '';
        }

        if (isset($this->request)) {
            $lines[] = sprintf('Request method: [%s]', $this->request->getHTTPMethod());
            $lines[] = '';
            $lines[] = 'Request headers:';

            $headers = $this->request->getHeaders();
            foreach ($headers as $name => $value) {
                $lines[] = $name . ' = ' . $value;
            }

            $body = $this->request->getBody();

            $lines[] = 'Request body:';
            $lines[] = $this->parseBody($body);
            $lines[] = '';

            $lines[] = 'Request variables:';
            $data = $this->request->getPostData();
            foreach ($data as $key => $val) {
                $lines[] = $key . ' = ' . $val;
            }

            $lines[] = '';
        }

        if (isCLI()) {
            return implode(PHP_EOL, $lines);
        }

        return implode('<br>', $lines);
    }

    protected function parseBody(string $source): string
    {
        $source = trim($source);

        if (empty($source)) {
            return '(empty string)';
        }

        if ($source[0] !== '{') {
            return $this->pre($source);
        }

        try {
            $data = json_decode($source, true, 512, JSON_THROW_ON_ERROR);

            if (is_array($data)) {
                $source = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
                return $this->pre($source);
            }
        } catch (JsonException $e) {
        }

        return $this->pre($source);
    }

    protected function pre(string $text): string
    {
        if (isCLI()) {
            return $text;
        }

        return ConvertHelper::print_r($text, true);
    }
}
