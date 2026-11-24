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

if ($status === 204) {
    exit;
}

header('Content-Type: application/json; charset=utf-8');

echo JSONConverter::var2json(array(
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'contentType' => $_SERVER['CONTENT_TYPE'] ?? '',
    'contentLength' => $_SERVER['CONTENT_LENGTH'] ?? '',
    'transferEncoding' => $_SERVER['HTTP_TRANSFER_ENCODING'] ?? '',
    'body' => file_get_contents('php://input')
));

exit;
