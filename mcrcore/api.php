<?php
/**
 * /var/www/html/mcrcore/api.php — Gateway Bridge Proxy to MCR Core Daemon (127.0.0.1:8787).
 * Protects all web requests via ci_guard.php and exposes the exact same REST API for
 * both PC Web Studio and Stage 2 Flutter Mobile App over local LAN.
 */

$remoteIp = (string)($_SERVER['REMOTE_ADDR'] ?? '');
$isLocal = ($remoteIp === '127.0.0.1' || $remoteIp === '::1');
if (!$isLocal) {
    require_once('/var/www/html/ci_guard.php');
}
// Allow slow TelOne Kiri song harvests / batch runs to complete without PHP's 30s cutoff
@set_time_limit(180);

$path = (string)($_GET['path'] ?? '/api/overview');
if (strpos($path, '/') !== 0) {
    $path = '/' . $path;
}
if (strpos($path, '..') !== false) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'error' => 'Invalid path']);
    exit;
}

// Forward extra query parameters cleanly
$params = $_GET;
unset($params['path']);
$qs = http_build_query($params);
$targetUrl = 'http://127.0.0.1:8787' . $path . ($qs !== '' ? ('?' . $qs) : '');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$body = ($method === 'POST') ? file_get_contents('php://input') : null;

$headers = ['Accept: */*'];
if ($method === 'POST') {
    $headers[] = 'Content-Type: application/json';
}

$ctx = stream_context_create([
    'http' => [
        'method'        => $method,
        'header'        => implode("\r\n", $headers) . "\r\n",
        'content'       => $body ?? '',
        'timeout'       => 165,
        'ignore_errors' => true,
    ],
]);

$resp = @file_get_contents($targetUrl, false, $ctx);
if ($resp === false) {
    http_response_code(503);
    header('Content-Type: application/json');
    echo json_encode([
        'ok'    => false,
        'error' => 'MCR Core daemon (127.0.0.1:8787) is offline. Start it via ~/Desktop/gnresearch/mcr core/run_mcrcore.sh',
    ]);
    exit;
}

$statusCode = 200;
$contentType = 'application/json; charset=utf-8';
if (!empty($http_response_header) && is_array($http_response_header)) {
    foreach ($http_response_header as $h) {
        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $h, $m)) {
            $statusCode = (int)$m[1];
        } elseif (stripos($h, 'Content-Type:') === 0) {
            $contentType = trim(substr($h, 13));
        }
    }
}

http_response_code($statusCode);
header('Content-Type: ' . $contentType);
header('Cache-Control: no-store');
echo $resp;
