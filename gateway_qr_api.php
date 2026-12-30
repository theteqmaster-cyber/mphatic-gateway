<?php
/**
 * gateway_qr_api.php — Authenticated PC Endpoint Minting Offline SVG QR Codes
 * & Signed Local-Wi-Fi Pair Tickets for MFlix, MShare, mRead, MSpot, Zwanane & Gateway.
 *
 * Strictly guarded by `ci_guard.php` (requires cleared PC browser session) so unauthenticated
 * LAN clients can never request signed pair tickets.
 */
require_once '/var/www/html/ci_guard.php';
require_once '/var/www/html/gateway_qr_lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$app = strtolower(trim((string)($_GET['app'] ?? 'gateway')));
$forceArp = isset($_GET['force_arp']) && $_GET['force_arp'] === '1';

$net = gwQrDetectNetwork(true, $forceArp);
$lanIp = $net['lan_ip'];
$lanOnline = $net['online'];

$catalog = [
    'mflix' => [
        'title'    => 'MFlix Cinema',
        'apk'      => '/var/www/html/mflix/mflix.apk',
        'fallback' => '/var/www/html/mflix_flutter/build/app/outputs/flutter-apk/app-release.apk',
        'dl_path'  => '/mflix/download_apk.php',
        'udp_port' => 45456,
    ],
    'mshare' => [
        'title'    => 'MShare Rooms',
        'apk'      => '/var/www/html/mshare/mshare.apk',
        'fallback' => '/var/www/html/mshare_flutter/build/app/outputs/flutter-apk/app-release.apk',
        'dl_path'  => '/mshare/download_apk.php',
        'udp_port' => 45457,
    ],
    'mread' => [
        'title'    => "Cannai's mRead",
        'apk'      => '/var/www/html/mread/mread.apk',
        'fallback' => '/var/www/html/mread_flutter/build/app/outputs/flutter-apk/app-release.apk',
        'dl_path'  => '/mread/download_apk.php',
        'udp_port' => 0,
    ],
    'mspot' => [
        'title'    => 'MSpot Music',
        'apk'      => '/var/www/html/mspot/mspot.apk',
        'fallback' => '/var/www/html/mspot_flutter/build/app/outputs/flutter-apk/app-release.apk',
        'dl_path'  => '/mspot/download_apk.php',
        'udp_port' => 45454,
    ],
    'zwanane' => [
        'title'    => 'Zwanane Mesh',
        'apk'      => '/var/www/html/zwanane/zwanane.apk',
        'fallback' => '/home/mphatic/zwanane/build/app/outputs/flutter-apk/app-release.apk',
        'dl_path'  => '/zwanane/download_apk.php',
        'udp_port' => 41820,
    ],
    'gateway' => [
        'title'    => 'Mphatic Gateway',
        'apk'      => '',
        'fallback' => '',
        'dl_path'  => '',
        'udp_port' => 0,
    ],
];

if (!isset($catalog[$app])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Unknown app key']);
    exit;
}

$spec = $catalog[$app];

// For Zwanane, probe local desktop P2P server on :41821
if ($app === 'zwanane') {
    $zw = gwQrProbeLocalZwanane($lanIp);
    $apkFile = is_file($spec['apk']) ? $spec['apk'] : (is_file($spec['fallback']) ? $spec['fallback'] : '');
    $apkAvail = ($apkFile !== '');
    $apkUrl = $lanOnline ? ('http://' . $lanIp . $spec['dl_path']) : ('http://mphatic.local' . $spec['dl_path']);
    echo json_encode([
        'ok'            => true,
        'app'           => 'zwanane',
        'title'         => $spec['title'],
        'lan_online'    => $lanOnline,
        'lan_ip'        => $lanIp,
        'wifi_ssid'     => $net['ssid'],
        'hostname'      => $net['hostname'],
        'zwanane'       => $zw,
        'pair_uri'      => $zw['pair_uri'] ?? '',
        'pair_qr_svg'   => $zw['pair_qr_svg'] ?? '',
        'apk_available' => $apkAvail,
        'apk_url'       => $apkUrl,
        'apk_size_mb'   => $apkAvail ? round(filesize($apkFile) / (1024 * 1024), 1) : 0,
        'apk_qr_svg'    => ($apkAvail && $lanOnline) ? gwQrGenerateSvg($apkUrl) : '',
        'timestamp'     => time(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$pairUri = $lanOnline ? gwQrBuildPairUri($app, $lanIp, 80) : '';
$pairQrSvg = $lanOnline ? gwQrGenerateSvg($pairUri) : '';

$apkFile = '';
if ($spec['apk'] !== '' && is_file($spec['apk'])) {
    $apkFile = $spec['apk'];
} elseif ($spec['fallback'] !== '' && is_file($spec['fallback'])) {
    $apkFile = $spec['fallback'];
}
$apkAvail = ($apkFile !== '');
$apkUrl = ($spec['dl_path'] !== '')
    ? ($lanOnline ? ('http://' . $lanIp . $spec['dl_path']) : ('http://mphatic.local' . $spec['dl_path']))
    : '';

echo json_encode([
    'ok'            => true,
    'app'           => $app,
    'title'         => $spec['title'],
    'lan_online'    => $lanOnline,
    'lan_ip'        => $lanIp,
    'wifi_ssid'     => $net['ssid'],
    'hostname'      => $net['hostname'],
    'http_port'     => 80,
    'udp_port'      => $spec['udp_port'],
    'pair_uri'      => $pairUri,
    'pair_qr_svg'   => $pairQrSvg,
    'apk_available' => $apkAvail,
    'apk_url'       => $apkUrl,
    'apk_size_mb'   => $apkAvail ? round(filesize($apkFile) / (1024 * 1024), 1) : 0,
    'apk_qr_svg'    => ($apkAvail && $lanOnline && $apkUrl !== '') ? gwQrGenerateSvg($apkUrl) : '',
    'timestamp'     => time(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

