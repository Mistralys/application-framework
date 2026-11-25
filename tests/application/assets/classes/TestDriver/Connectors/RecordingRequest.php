<?php
/**
 * @package TestDriver
 * @subpackage Connectors
 */

declare(strict_types=1);

namespace TestDriver\Connectors;

use Connectors\Request\BaseRequest;
use Connectors\Request\URLRequest;
use HTTP_Request2;
use HTTP_Request2_Response;
use Throwable;

/**
 * Test double for {@see BaseRequest}, overriding the
 * `executeHTTPRequest()` seam to record the `HTTP_Request2` instance
 * it is given, without ever reaching the network.
 *
 * By default, it returns a canned `200 OK` response. Use
 * {@see self::setCannedResponse()} to configure a specific response,
 * or {@see self::setExceptionToThrow()} to simulate a transport
 * failure instead.
 *
 * @package TestDriver
 * @subpackage Connectors
 */
class RecordingRequest extends URLRequest
{
    private ?HTTP_Request2 $recordedRequest = null;
    private ?HTTP_Request2_Response $cannedResponse = null;
    private ?Throwable $exceptionToThrow = null;

    /**
     * Configures the response to return from `executeHTTPRequest()`.
     * Clears any exception previously configured via
     * {@see self::setExceptionToThrow()}.
     *
     * @param HTTP_Request2_Response $response
     * @return $this
     */
    public function setCannedResponse(HTTP_Request2_Response $response): self
    {
        $this->cannedResponse = $response;
        $this->exceptionToThrow = null;

        return $this;
    }

    /**
     * Configures `executeHTTPRequest()` to throw the given exception
     * instead of returning a response. Clears any canned response
     * previously configured via {@see self::setCannedResponse()}.
     *
     * @param Throwable $exception
     * @return $this
     */
    public function setExceptionToThrow(Throwable $exception): self
    {
        $this->exceptionToThrow = $exception;
        $this->cannedResponse = null;

        return $this;
    }

    /**
     * The `HTTP_Request2` instance recorded during the last call
     * to `executeHTTPRequest()`, or `null` if it has not been
     * called yet.
     *
     * @return HTTP_Request2|NULL
     */
    public function getRecordedRequest(): ?HTTP_Request2
    {
        return $this->recordedRequest;
    }

    /**
     * Whether `executeHTTPRequest()` has been called at least once.
     * @return bool
     */
    public function hasRecordedRequest(): bool
    {
        return $this->recordedRequest !== null;
    }

    protected function executeHTTPRequest(HTTP_Request2 $request): HTTP_Request2_Response
    {
        $this->recordedRequest = $request;

        if ($this->exceptionToThrow !== null) {
            throw $this->exceptionToThrow;
        }

        if ($this->cannedResponse !== null) {
            return $this->cannedResponse;
        }

        return new HTTP_Request2_Response(
            'HTTP/1.0 200 Recorded OK',
            true,
            $request->getUrl()->getURL()
        );
    }
}
