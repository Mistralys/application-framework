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
 * The fix for defect 1 arms cURL's generic "upload" mode
 * (`CURLOPT_UPLOAD`) with the correct verb and a known body length,
 * for every custom verb. The fix for defect 2 only adds the missing
 * `CURLOPT_INFILESIZE` to the base adapter's native `PUT` upload mode.
 * `GET`, `HEAD` and `POST` in every form (with or without a body) are
 * left to the base adapter: it sends `POST` via `CURLOPT_POSTFIELDS`,
 * which announces its own content length, including `0`.
 *
 * Redirects: `PUT` and `POST` keep cURL's native modes, so libcurl's
 * own redirect handling applies. A 303 switches `POST` to `GET`. A `PUT`
 * with a body cannot follow a redirect at all: libcurl has no way to
 * rewind the upload body and fails with "necessary data rewind was not
 * possible", surfacing as a transport failure (verified by
 * `RequestMethodsLiveHTTPTest::test_redirect303SwitchesToGet()`).
 * Custom verbs are sent with `CURLOPT_CUSTOMREQUEST` and keep their
 * verb on any redirect, exactly like the stock adapter. Adding redirect
 * behaviour beyond the stock adapter is deliberately out of scope, so the
 * retirement criterion below stays reachable.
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
        // - POST, with or without a body, is sent via CURLOPT_POSTFIELDS,
        //   which announces its own content length, including 0.
        $handledByBase =
            HTTP_Request2::METHOD_GET === $method
            || HTTP_Request2::METHOD_HEAD === $method
            || HTTP_Request2::METHOD_POST === $method;

        if ($handledByBase) {
            return $ch;
        }

        // The base class's docblock still types this as a legacy
        // PHP 5-era `resource`, but `curl_init()` has returned a
        // `CurlHandle` object since PHP 8.0 - which is the only
        // shape `curl_setopt_array()`'s own stub accepts.
        /** @var \CurlHandle $ch */
        if (HTTP_Request2::METHOD_PUT === $method) {
            // Native CURLOPT_UPLOAD is already armed by the base adapter;
            // only the length is missing. No CURLOPT_CUSTOMREQUEST, so a
            // 303 redirect switches to GET.
            curl_setopt($ch, CURLOPT_INFILESIZE, $this->contentLength);

            return $ch;
        }

        curl_setopt_array($ch, array(
            CURLOPT_UPLOAD => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_INFILESIZE => $this->contentLength
        ));

        return $ch;
    }
}
