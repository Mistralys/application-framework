<?php
/**
 * File containing the {@see \Connectors\Request\Adapter\CurlAdapter} class.
 *
 * @package Connectors
 * @subpackage Request
 * @see \Connectors\Request\Adapter\CurlAdapter
 */

declare(strict_types=1);

namespace Connectors\Request\Adapter;

use HTTP_Request2;
use HTTP_Request2_Adapter_Curl;

/**
 * Framework subclass of PEAR's stock cURL adapter, fixing two
 * transport defects present in `HTTP_Request2_Adapter_Curl`
 * v2.8.0 (the latest release at the time of writing) that affect
 * every body-carrying method other than `POST`:
 *
 * 1. A `PATCH` (or `DELETE`, or any other custom-verb) request
 *    with a body hangs: the base adapter announces a `Content-Length`
 *    header via {@see \HTTP_Request2_Adapter::calculateRequestLength()},
 *    but never arms cURL's upload machinery (`CURLOPT_UPLOAD`) for
 *    any method besides `POST` and `PUT`, so the body is never
 *    actually sent. The remote server waits for bytes that never
 *    arrive and the client eventually times out with an
 *    `HTTP_Request2_MessageException`.
 * 2. A `PUT` request with a body sends both `Transfer-Encoding: chunked`
 *    and a `Content-Length` header, which is invalid per RFC 9112
 *    §6.3: `CURLOPT_UPLOAD` is set for `PUT`, but `CURLOPT_INFILESIZE`
 *    is never set, so cURL falls back to chunked transfer encoding
 *    while the base adapter's own `Content-Length` header is still
 *    present on the wire.
 *
 * Both defects share the same root cause and the same fix: cURL's
 * generic "upload" mode (`CURLOPT_UPLOAD`) needs to be armed, with
 * the correct verb and a known body length, for every method that
 * is not already handled correctly by the base adapter. The base
 * adapter only handles `GET` (no body), `HEAD` (no body) and `POST`
 * with a non-empty body (uses `CURLOPT_POSTFIELDS`) correctly as-is;
 * every other case - `PUT`, `PATCH`, `DELETE`, any other custom verb,
 * and `POST` with an empty body - is corrected here.
 *
 * Upstream hooks depended on: the protected `createCurlHandle()` method
 * of `HTTP_Request2_Adapter_Curl` and the protected `contentLength` and
 * `request` properties. The default-suite guard test
 * `CurlAdapterUpstreamContractTest` fails if any of them disappears.
 *
 * Rule: run `composer test-group -- live-http` after every
 * `pear/http_request2` update, before committing the lock file.
 *
 * Retirement criterion: this adapter can be removed once
 * `RequestMethodsLiveHTTPTest` passes with the stock adapter, by
 * temporarily pointing `ADAPTER_CLASSES[ADAPTER_CURL]` at it. See the
 * "Keeping the curl workaround effective" paragraph in the Connectors README.
 *
 * @package Connectors
 * @subpackage Request
 * @author Sebastian Mordziol <s.mordziol@mistralys.eu>
 */
class CurlAdapter extends HTTP_Request2_Adapter_Curl
{
    /**
     * @return resource|\CurlHandle A cURL handle, as created by `curl_init()`.
     *
     * @throws \HTTP_Request2_LogicException
     * @throws \HTTP_Request2_NotImplementedException
     */
    protected function createCurlHandle()
    {
        $ch = parent::createCurlHandle();

        $method = $this->request->getMethod();

        // The base adapter already does the right thing for these
        // cases, so they are left untouched:
        // - GET and HEAD never carry a body.
        // - POST with a non-empty body is sent via CURLOPT_POSTFIELDS,
        //   which correctly announces its own content length.
        $handledByBase =
            HTTP_Request2::METHOD_GET === $method
            || HTTP_Request2::METHOD_HEAD === $method
            || (HTTP_Request2::METHOD_POST === $method && $this->contentLength > 0);

        if (!$handledByBase) {
            // The base class's docblock still types this as a legacy
            // PHP 5-era `resource`, but `curl_init()` has returned a
            // `CurlHandle` object since PHP 8.0 - which is the only
            // shape `curl_setopt_array()`'s own stub accepts.
            /** @var \CurlHandle $ch */
            curl_setopt_array($ch, array(
                CURLOPT_UPLOAD => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_INFILESIZE => $this->contentLength
            ));
        }

        return $ch;
    }
}
