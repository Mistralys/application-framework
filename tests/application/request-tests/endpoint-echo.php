<?php
/**
 * Stub endpoint used for Connector request body-delivery tests.
 * Echoes back the method, content type, content length, transfer
 * encoding and raw body it received, so a live-HTTP test can assert
 * that the body actually arrived, with the headers it was announced
 * with.
 *
 * Example: {@see \AppFrameworkTests\Connectors\RequestMethodsLiveHTTPTest}.
 *
 * The `bodyBase64` field carries the raw body base64-encoded, which
 * is lossless for binary content. The `body` field is only filled
 * for bodies that are valid UTF-8, since JSON cannot carry other bytes.
 *
 * Two response headers carry what was received, so a `HEAD` request
 * (which has no response body) can be verified as well:
 * `X-Echo-Method` (the received request method) and `X-Echo-Content-Length`
 * (the received `Content-Length`, or `0` when absent). They are sent for
 * every status code, including `204`.
 *
 * Optional `status` query parameter selects the HTTP status code
 * to answer with (default `200`). A `status=204` sends no body,
 * per HTTP semantics for that status code.
 *
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

use AppUtils\ConvertHelper\JSONConverter;

require_once __DIR__.'/../bootstrap.php';

$status = (int)($_GET['status'] ?? 200);

http_response_code($status);

header('X-Echo-Method: ' . ($_SERVER['REQUEST_METHOD'] ?? ''));
header('X-Echo-Content-Length: ' . ($_SERVER['CONTENT_LENGTH'] ?? '0'));

if ($status === 204) {
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$raw = (string)file_get_contents('php://input');

echo JSONConverter::var2json(array(
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'contentType' => $_SERVER['CONTENT_TYPE'] ?? '',
    'contentLength' => $_SERVER['CONTENT_LENGTH'] ?? '',
    'transferEncoding' => $_SERVER['HTTP_TRANSFER_ENCODING'] ?? '',
    'body' => mb_check_encoding($raw, 'UTF-8') ? $raw : '',
    'bodyBase64' => base64_encode($raw)
));

exit;
