<?php
/**
 * timio_api.php — Standard Read-Only Timio 48-Hour Timeline Mirror API.
 * Sourced directly from Zwanane's SQLite database (`~/Zwanane/zwanane.db`) via `bridge_core.php`.
 * Consumed by Gateway, iLearn Web, Okum Web/Desktop, and Master Pi Hub over local LAN.
 */

require_once __DIR__ . '/mobile_cloud_guard.php';
if (!isStrictLocalLanClient()) {
    require_once __DIR__ . '/ci_guard.php';
}
require_once __DIR__ . '/reader/bridge_core.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$horizon = isset($_GET['horizon']) ? (int)$_GET['horizon'] : 48;
echo json_encode(
    getTimioTimelineSnapshot($horizon),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

