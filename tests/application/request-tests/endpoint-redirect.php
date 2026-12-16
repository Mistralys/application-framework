<?php
/**
 * Stub endpoint used for Connector request redirect tests.
 * Answers with a redirect to `endpoint-echo.php`, so a live-HTTP
 * test can assert which method and body the follow-up request used.
 *
 * Example: {@see \AppFrameworkTests\Connectors\RequestMethodsLiveHTTPTest::test_redirect303SwitchesToGet()}.
 *
 * Optional `status` query parameter selects the redirect status
 * code to answer with (default `303`).
 *
 * @package Application Tests
 * @subpackage Connectors
 */

declare(strict_types=1);

$status = (int)($_GET['status'] ?? 303);

http_response_code($status);

header('Location: endpoint-echo.php');

exit;
