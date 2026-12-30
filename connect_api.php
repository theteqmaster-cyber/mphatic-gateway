<?php
require_once('/var/www/html/ci_guard.php');
require_once('/var/www/html/gateway_qr_lib.php');

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

/**
 * connect_api.php — Real-Time Gateway Connection Discovery, Offline SVG QR Generator
 * & Active Layer-2 ARP / Android mDNS Diagnostics
 *
 * Monitors:
 *   1. LAN / Wi-Fi Direct IP (e.g. http://192.168.0.10) + Active ARP Keep-Alive
 *   2. Local mDNS Zero-Conf (http://mphatic.local) + Docker/IPv6 Conflict Detection
 *   3. Global Cloud Tunnel (https://notak.mphathisi.com)
 */

$withPass = !isset($_GET['pass']) || $_GET['pass'] !== '0';
$qpassToken = substr(hash_hmac('sha256', 'gateway_qr_' . date('Y-m-d'), !empty($MASTER_PASSWORD) ? $MASTER_PASSWORD : gwQrMasterPassword()), 0, 16);

/**
 * Generate a crisp inline SVG QR code 100% offline using local Python qrcode library,
 * with /tmp caching by URL hash for sub-millisecond response times.
 */
function generateOfflineQrSvg(string $url): string {
    $hash = md5($url);
    $cacheFile = "/tmp/gw_qr_{$hash}.svg";
    if (is_file($cacheFile) && filesize($cacheFile) > 100) {
        return (string)file_get_contents($cacheFile);
    }

    $pyBin = is_executable('/var/www/html/mshare/.venv/bin/python3')
        ? '/var/www/html/mshare/.venv/bin/python3'
        : 'python3';

    $pyCode = <<<'PY'
import sys, qrcode
url = sys.argv[1]
qr = qrcode.QRCode(version=None, error_correction=qrcode.constants.ERROR_CORRECT_M, box_size=10, border=2)
qr.add_data(url)
qr.make(fit=True)
matrix = qr.get_matrix()
n = len(matrix)
paths = []
for r, row in enumerate(matrix):
    for c, val in enumerate(row):
        if val:
            paths.append(f"M{c},{r}h1v1h-1z")
d = "".join(paths)
svg = f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {n} {n}" shape-rendering="crispEdges"><rect width="{n}" height="{n}" fill="#ffffff" rx="1.5"/><path d="{d}" fill="#090d16"/></svg>'
sys.stdout.write(svg)
PY;

    $cmd = escapeshellarg($pyBin) . ' -c ' . escapeshellarg($pyCode) . ' ' . escapeshellarg($url) . ' 2>/dev/null';
    $svg = (string)shell_exec($cmd);
    if (strpos($svg, '<svg') !== false) {
        @file_put_contents($cacheFile, $svg);
        @chmod($cacheFile, 0666);
        return $svg;
    }
    return '';
}

/**
 * Active Layer-2 ARP Keep-Alive & Wi-Fi Power-Save Wakeup:
 * When the laptop Wi-Fi has `Power save: on` and the router filters wireless-to-wireless
 * broadcast ARP, an Android phone scanning `http://192.168.0.10` can get EHOSTUNREACH
 * (ERR_ADDRESS_UNREACHABLE). Probing the active local DHCP range in the background wakes
 * wlp0s20f3 and pushes the laptop's MAC into the phone's ARP cache before/during scan.
 */
function warmLanNeighborsAndInspect(string $ip, string $iface): array {
    if ($ip === '' || $iface === '') {
        return ['peers' => [], 'phone_peers' => [], 'power_save' => 'unknown'];
    }

    $parts = explode('.', $ip);
    if (count($parts) === 4) {
        $prefix = $parts[0] . '.' . $parts[1] . '.' . $parts[2];
        $stampFile = '/tmp/gw_arp_warmup.ts';
        $now = time();
        $lastRun = is_file($stampFile) ? (int)@file_get_contents($stampFile) : 0;
        if (($now - $lastRun) >= 3 || isset($_GET['force_arp'])) {
            @file_put_contents($stampFile, (string)$now);
            @chmod($stampFile, 0666);
            $safePrefix = preg_replace('/[^0-9.]/', '', $prefix);
            $bgCmd = "nohup sh -c 'for i in \$(seq 1 25); do ping -c 1 -W 1 {$safePrefix}.\$i >/dev/null 2>&1 & done; wait' >/dev/null 2>&1 &";
            @exec($bgCmd);
        }
    }

    $neighLines = [];
    @exec('ip -4 neigh show dev ' . escapeshellarg($iface) . ' 2>/dev/null', $neighLines);
    $peers = [];
    $phonePeers = [];

    foreach ($neighLines as $line) {
        // Format: 192.168.0.5 lladdr 72:5e:10:4d:81:85 REACHABLE
        if (preg_match('/^([0-9.]+)\s+lladdr\s+([0-9a-f:]+)\s+(\S+)/i', trim($line), $m)) {
            $peerIp = $m[1];
            $mac = strtolower($m[2]);
            $state = strtoupper($m[3]);
            if (in_array($state, ['REACHABLE', 'DELAY', 'STALE', 'PROBE'], true)) {
                $isGateway = preg_match('/\.1$/', $peerIp) === 1;
                $entry = [
                    'ip'         => $peerIp,
                    'mac'        => $mac,
                    'state'      => $state,
                    'is_gateway' => $isGateway
                ];
                $peers[] = $entry;
                if (!$isGateway && $peerIp !== $ip) {
                    $phonePeers[] = $entry;
                }
            }
        }
    }

    $psOut = trim((string)@shell_exec('iw dev ' . escapeshellarg($iface) . ' get power_save 2>/dev/null'));
    $powerSave = 'unknown';
    if (stripos($psOut, 'on') !== false) {
        $powerSave = 'on';
    } elseif (stripos($psOut, 'off') !== false) {
        $powerSave = 'off';
    }

    // Check for stuck 802.11z TDLS peer entries (iwlwifi TPK key addition failure with Samsung Galaxy phones)
    $stOut = (string)@shell_exec('iw dev ' . escapeshellarg($iface) . ' station dump 2>/dev/null');
    $tdlsPeers = [];
    if ($stOut !== '') {
        $blocks = preg_split('/^Station\s+/m', $stOut);
        foreach ($blocks as $blk) {
            if (preg_match('/^([0-9a-f:]{17})/i', trim($blk), $sm) && preg_match('/TDLS peer:\s*yes/i', $blk)) {
                $tdlsPeers[] = strtolower($sm[1]);
            }
        }
    }

    return [
        'peers'       => $peers,
        'phone_peers' => $phonePeers,
        'power_save'  => $powerSave,
        'tdls_peers'  => $tdlsPeers
    ];
}

/**
 * 1. Detect Physical Wi-Fi / LAN IPv4 Interface in Real Time
 */
function detectPhysicalLan(): array {
    $lines = [];
    @exec('ip -o -4 addr show up 2>/dev/null', $lines);

    $bestIp = '';
    $bestIface = '';

    foreach ($lines as $line) {
        if (!preg_match('/^\d+:\s+([^\s]+)\s+inet\s+([0-9.]+)\//', trim($line), $m)) {
            continue;
        }
        $iface = $m[1];
        $ip = $m[2];

        // Skip loopback and virtual/container bridges
        if ($iface === 'lo' || preg_match('/^(docker|br-|veth|virbr|tun|tap|wg|tailscale|flannel|cni)/i', $iface)) {
            continue;
        }
        if (strpos($ip, '127.') === 0 || strpos($ip, '169.254.') === 0) {
            continue;
        }

        $operFile = "/sys/class/net/{$iface}/operstate";
        if (is_file($operFile)) {
            $oper = trim((string)@file_get_contents($operFile));
            if ($oper === 'down' || $oper === 'dormant' || $oper === 'notpresent') {
                continue;
            }
        }

        $bestIp = $ip;
        $bestIface = $iface;
        if (preg_match('/^(wl|wlan|eth|en)/i', $iface)) {
            break;
        }
    }

    $ssid = '';
    if ($bestIp !== '') {
        $rawSsid = trim((string)@shell_exec('iwgetid -r 2>/dev/null'));
        if ($rawSsid === '') {
            $nmOut = trim((string)@shell_exec("nmcli -t -f active,ssid dev wifi 2>/dev/null | grep '^yes:' | head -n 1"));
            if (strpos($nmOut, 'yes:') === 0) {
                $rawSsid = substr($nmOut, 4);
            }
        }
        $ssid = $rawSsid;
    }

    $arpInfo = ($bestIp !== '') ? warmLanNeighborsAndInspect($bestIp, $bestIface) : ['peers' => [], 'phone_peers' => [], 'power_save' => 'unknown', 'tdls_peers' => []];

    return [
        'online'      => ($bestIp !== ''),
        'ip'          => $bestIp,
        'iface'       => $bestIface,
        'ssid'        => $ssid,
        'peers'       => $arpInfo['peers'],
        'phone_peers' => $arpInfo['phone_peers'],
        'power_save'  => $arpInfo['power_save'],
        'tdls_peers'  => $arpInfo['tdls_peers'] ?? []
    ];
}

/**
 * 2. Detect mDNS (mphatic.local) Status & Android IPv6 / Docker Bridge Conflict in Real Time
 */
function detectMdnsHost(bool $lanOnline, string $expectedLanIp, string $iface): array {
    $host = 'mphatic';
    if (is_readable('/etc/avahi/avahi-daemon.conf')) {
        $conf = (string)@file_get_contents('/etc/avahi/avahi-daemon.conf');
        if (preg_match('/^\s*host-name\s*=\s*([a-zA-Z0-9_-]+)/m', $conf, $m)) {
            $host = $m[1];
        }
    } else {
        $sysHost = trim((string)@gethostname());
        if ($sysHost !== '') {
            $host = explode('.', $sysHost)[0];
        }
    }

    $hostname = $host . '.local';
    $avahiOut = trim((string)@shell_exec('pgrep -x avahi-daemon 2>/dev/null'));
    $avahiRunning = ($avahiOut !== '') || is_dir('/run/avahi-daemon');

    $resolvedV4 = '';
    $resolvedV6 = '';
    if ($avahiRunning) {
        $v4Out = trim((string)@shell_exec('timeout 0.5 avahi-resolve -4 -n ' . escapeshellarg($hostname) . ' 2>/dev/null'));
        if (preg_match('/\s+([0-9.]+)$/', $v4Out, $m4)) {
            $resolvedV4 = $m4[1];
        }
        $v6Out = trim((string)@shell_exec('timeout 0.5 avahi-resolve -6 -n ' . escapeshellarg($hostname) . ' 2>/dev/null'));
        if (preg_match('/\s+([0-9a-f:]+)$/i', $v6Out, $m6)) {
            $resolvedV6 = $m6[1];
        }
    }

    // Detect if Avahi is advertising a virtual Docker bridge IP (172.x.x.x) or IPv6 link-local (fe80::)
    // which causes Android 12-15 DnsResolver on Galaxy A17 to fail with ERR_ADDRESS_UNREACHABLE
    $dockerLeak = ($resolvedV4 !== '' && $expectedLanIp !== '' && $resolvedV4 !== $expectedLanIp);
    $ipv6LinkLocalLeak = (stripos($resolvedV6, 'fe80:') === 0);
    $hasAndroidConflict = ($dockerLeak || $ipv6LinkLocalLeak);

    $targetIface = $iface !== '' ? $iface : 'wlp0s20f3';
    $fixCmd = "sudo sed -i '/^publish-aaaa-on-ipv4=/d; /^\\[publish\\]/a publish-aaaa-on-ipv4=no' /etc/avahi/avahi-daemon.conf && "
            . "sudo systemctl restart avahi-daemon";

    return [
        'hostname'         => $hostname,
        'avahi_running'    => $avahiRunning,
        'online'           => ($lanOnline && $avahiRunning),
        'resolved_v4'      => $resolvedV4,
        'resolved_v6'      => $resolvedV6,
        'docker_leak'      => $dockerLeak,
        'ipv6_leak'        => $ipv6LinkLocalLeak,
        'android_conflict' => $hasAndroidConflict,
        'fix_cmd'          => $fixCmd
    ];
}

/**
 * 3. Detect Cloudflare Tunnel (notak.mphathisi.com) Status in Real Time
 */
function detectCloudTunnel(): array {
    $cfOut = trim((string)@shell_exec('pgrep -f cloudflared 2>/dev/null'));
    $cloudflaredRunning = ($cfOut !== '');

    $hasDefaultRoute = false;
    if (is_readable('/proc/net/route')) {
        $routes = (string)@file_get_contents('/proc/net/route');
        foreach (explode("\n", $routes) as $rLine) {
            $parts = preg_split('/\s+/', trim($rLine));
            if (count($parts) >= 2 && $parts[1] === '00000000') {
                $hasDefaultRoute = true;
                break;
            }
        }
    }

    $internetReachable = false;
    if ($cloudflaredRunning && $hasDefaultRoute) {
        $probeCache = '/tmp/gw_tunnel_probe.json';
        $now = time();
        $cached = null;
        if (is_file($probeCache)) {
            $cached = @json_decode((string)@file_get_contents($probeCache), true);
        }
        if (is_array($cached) && isset($cached['ts']) && ($now - (int)$cached['ts']) < 4) {
            $internetReachable = (bool)$cached['ok'];
        } else {
            $fp = @fsockopen('1.1.1.1', 443, $errno, $errstr, 0.55);
            if (is_resource($fp)) {
                $internetReachable = true;
                fclose($fp);
            } else {
                $fp2 = @fsockopen('8.8.8.8', 53, $errno2, $errstr2, 0.55);
                if (is_resource($fp2)) {
                    $internetReachable = true;
                    fclose($fp2);
                }
            }
            @file_put_contents($probeCache, json_encode(['ts' => $now, 'ok' => $internetReachable]));
            @chmod($probeCache, 0666);
        }
    }

    $online = ($cloudflaredRunning && $hasDefaultRoute && $internetReachable);
    $reason = 'Cloudflare Edge Tunnel Active • Global Access';
    if (!$hasDefaultRoute) {
        $reason = 'PC Offline — No Active Wi-Fi / WAN Default Route';
    } elseif (!$cloudflaredRunning) {
        $reason = 'Cloudflared Tunnel Daemon Not Running';
    } elseif (!$internetReachable) {
        $reason = 'No Internet Access — Cloud Tunnel Unreachable';
    }

    return [
        'domain'              => 'notak.mphathisi.com',
        'cloudflared_running' => $cloudflaredRunning,
        'has_default_route'   => $hasDefaultRoute,
        'internet_reachable'  => $internetReachable,
        'online'              => $online,
        'detail'              => $reason
    ];
}

$lan    = detectPhysicalLan();
$mdns   = detectMdnsHost($lan['online'], $lan['ip'], $lan['iface']);
$tunnel = detectCloudTunnel();

// Build Channel 1: LAN Direct IP (192.168.x.x)
$lanBaseUrl = $lan['online'] ? ('http://' . $lan['ip']) : 'http://192.168.x.x';
$lanScanUrl = ($lan['online'] && $withPass) ? ($lanBaseUrl . '/?qpass=' . $qpassToken) : $lanBaseUrl;
$peerCount  = count($lan['phone_peers']);
$peerSummary = $peerCount > 0
    ? (' • ARP Warmed (' . implode(', ', array_map(fn($p) => $p['ip'], $lan['phone_peers'])) . ')')
    : ' • ARP Pulse Active';
$lanDetail  = $lan['online']
    ? (($lan['ssid'] !== '' ? "Wi-Fi: {$lan['ssid']}" : "LAN: {$lan['iface']}") . $peerSummary)
    : 'PC Not Connected to Wi-Fi / LAN';

// Build Channel 2: mDNS (mphatic.local)
$mdnsBaseUrl = 'http://' . $mdns['hostname'];
$mdnsScanUrl = ($mdns['online'] && $withPass) ? ($mdnsBaseUrl . '/?qpass=' . $qpassToken) : $mdnsBaseUrl;
if (!$mdns['online']) {
    $mdnsDetail = !$lan['online'] ? 'Offline — Connect PC to Wi-Fi / Hotspot First' : 'Avahi mDNS Service Stopped';
} elseif ($mdns['android_conflict']) {
    $leakParts = [];
    if ($mdns['docker_leak']) $leakParts[] = "Docker {$mdns['resolved_v4']}";
    if ($mdns['ipv6_leak'])   $leakParts[] = "IPv6 fe80::";
    $mdnsDetail = '⚠️ Avahi advertising ' . implode(' + ', $leakParts) . ' (Android 14+ may reject; use LAN IP or apply fix below)';
} else {
    $mdnsDetail = $lan['ssid'] !== '' ? "Zero-Conf mDNS on {$lan['ssid']} ({$lan['ip']})" : "Avahi mDNS Active ({$lan['ip']})";
}

// Build Channel 3: Global Tunnel (notak.mphathisi.com)
$tunnelBaseUrl = 'https://' . $tunnel['domain'];
$tunnelScanUrl = ($tunnel['online'] && $withPass) ? ($tunnelBaseUrl . '/?qpass=' . $qpassToken) : $tunnelBaseUrl;

$channels = [
    'lan' => [
        'id'       => 'lan',
        'title'    => 'Local Wi-Fi / LAN IP',
        'badge'    => 'BEST FOR ANDROID OFFLINE',
        'online'   => $lan['online'],
        'warning'  => false,
        'address'  => $lan['online'] ? $lan['ip'] : '192.168.x.x (Offline)',
        'base_url' => $lanBaseUrl,
        'scan_url' => $lanScanUrl,
        'detail'   => $lanDetail,
        'ssid'     => $lan['ssid'],
        'iface'    => $lan['iface'],
        'qr_svg'   => $lan['online'] ? generateOfflineQrSvg($lanScanUrl) : ''
    ],
    'mdns' => [
        'id'       => 'mdns',
        'title'    => 'Local mDNS Domain',
        'badge'    => $mdns['android_conflict'] ? 'AVAHI DOCKER/IPV6 LEAK' : 'FRIENDLY LOCAL URL',
        'online'   => $mdns['online'],
        'warning'  => $mdns['android_conflict'],
        'address'  => $mdns['hostname'],
        'base_url' => $mdnsBaseUrl,
        'scan_url' => $mdnsScanUrl,
        'detail'   => $mdnsDetail,
        'qr_svg'   => $mdns['online'] ? generateOfflineQrSvg($mdnsScanUrl) : ''
    ],
    'tunnel' => [
        'id'       => 'tunnel',
        'title'    => 'Global Cloud Tunnel',
        'badge'    => 'ANYWHERE / 4G / 5G',
        'online'   => $tunnel['online'],
        'warning'  => false,
        'address'  => $tunnel['domain'],
        'base_url' => $tunnelBaseUrl,
        'scan_url' => $tunnelScanUrl,
        'detail'   => $tunnel['detail'],
        'qr_svg'   => $tunnel['online'] ? generateOfflineQrSvg($tunnelScanUrl) : ''
    ]
];

$onlineCount = ($lan['online'] ? 1 : 0) + ($mdns['online'] ? 1 : 0) + ($tunnel['online'] ? 1 : 0);

// Ensure MSpot UDP Discovery Beacon (port 45454) is running in the background
$udpPid = trim((string)@shell_exec("pgrep -f '/var/www/html/mspot/udp_beacon.py' 2>/dev/null"));
if ($udpPid === '' && is_file('/var/www/html/mspot/udp_beacon.py')) {
    @exec('nohup python3 /var/www/html/mspot/udp_beacon.py >/dev/null 2>&1 &');
}

// Ensure iLearn UDP Discovery Beacon (port 45455) is running in the background
$ilearnUdpPid = trim((string)@shell_exec("pgrep -f '/var/www/html/reader/udp_beacon.py' 2>/dev/null"));
if ($ilearnUdpPid === '' && is_file('/var/www/html/reader/udp_beacon.py')) {
    @exec('nohup python3 /var/www/html/reader/udp_beacon.py >/dev/null 2>&1 &');
}

// Ensure MFlix UDP Discovery Beacon (port 45456) is running in the background
$mflixUdpPid = trim((string)@shell_exec("pgrep -f '/var/www/html/mflix/udp_beacon.py' 2>/dev/null"));
if ($mflixUdpPid === '' && is_file('/var/www/html/mflix/udp_beacon.py')) {
    @exec('nohup python3 /var/www/html/mflix/udp_beacon.py >/dev/null 2>&1 &');
}

// Ensure MShare UDP Discovery Beacon (port 45457) is running in the background
$mshareUdpPid = trim((string)@shell_exec("pgrep -f '/var/www/html/mshare/udp_beacon.py' 2>/dev/null"));
if ($mshareUdpPid === '' && is_file('/var/www/html/mshare/udp_beacon.py')) {
    @exec('nohup python3 /var/www/html/mshare/udp_beacon.py >/dev/null 2>&1 &');
}

// Ensure mBoard WebSocket Relay (:8790) + UDP Discovery Beacon (:45459) is running
$mboardRelayPid = trim((string)@shell_exec("pgrep -f '/var/www/html/mboard/ws_relay.py' 2>/dev/null"));
if ($mboardRelayPid === '' && is_file('/var/www/html/mboard/ws_relay.py')) {
    @mkdir('/var/www/html/mboard/data', 0777, true);
    @exec('setsid /usr/bin/python3 /var/www/html/mboard/ws_relay.py >> /var/www/html/mboard/data/ws_relay.log 2>&1 </dev/null &');
}

// Ensure mDNS Unicast & ARP Keep-Alive Helper for Android / Galaxy A17 is running
$mdnsHelperPid = trim((string)@shell_exec("pgrep -f '/var/www/html/mdns_unicast_helper.py' 2>/dev/null"));
if ($mdnsHelperPid === '' && is_file('/var/www/html/mdns_unicast_helper.py')) {
    @exec('nohup python3 /var/www/html/mdns_unicast_helper.py >/dev/null 2>&1 &');
}

$apkFile = '/var/www/html/mspot/mspot.apk';
if (!is_file($apkFile) && is_file('/var/www/html/mspot_flutter/build/app/outputs/flutter-apk/app-release.apk')) {
    $apkFile = '/var/www/html/mspot_flutter/build/app/outputs/flutter-apk/app-release.apk';
}
$apkAvailable = is_file($apkFile);
$apkUrl = $lan['online'] ? ('http://' . $lan['ip'] . '/mspot/download_apk.php') : 'http://mphatic.local/mspot/download_apk.php';

$ilearnApkFile = '/var/www/html/reader/ilearn.apk';
if (!is_file($ilearnApkFile) && is_file('/var/www/html/ilearn_flutter/build/app/outputs/flutter-apk/app-release.apk')) {
    $ilearnApkFile = '/var/www/html/ilearn_flutter/build/app/outputs/flutter-apk/app-release.apk';
}
$ilearnApkAvailable = is_file($ilearnApkFile);
$ilearnApkUrl = $lan['online'] ? ('http://' . $lan['ip'] . '/reader/download_apk.php') : 'http://mphatic.local/reader/download_apk.php';

$mflixApkFile = '/var/www/html/mflix/mflix.apk';
if (!is_file($mflixApkFile) && is_file('/var/www/html/mflix_flutter/build/app/outputs/flutter-apk/app-release.apk')) {
    $mflixApkFile = '/var/www/html/mflix_flutter/build/app/outputs/flutter-apk/app-release.apk';
}
$mflixApkAvailable = is_file($mflixApkFile);
$mflixApkUrl = $lan['online'] ? ('http://' . $lan['ip'] . '/mflix/download_apk.php') : 'http://mphatic.local/mflix/download_apk.php';

$mshareApkFile = '/var/www/html/mshare/mshare.apk';
if (!is_file($mshareApkFile) && is_file('/var/www/html/mshare_flutter/build/app/outputs/flutter-apk/app-release.apk')) {
    $mshareApkFile = '/var/www/html/mshare_flutter/build/app/outputs/flutter-apk/app-release.apk';
}
$mshareApkAvailable = is_file($mshareApkFile);
$mshareApkUrl = $lan['online'] ? ('http://' . $lan['ip'] . '/mshare/download_apk.php') : 'http://mphatic.local/mshare/download_apk.php';

$mspinApkFile = '/var/www/html/mspin/mspin.apk';
if (!is_file($mspinApkFile) && is_file('/var/www/html/mspin_flutter/build/app/outputs/flutter-apk/app-release.apk')) {
    $mspinApkFile = '/var/www/html/mspin_flutter/build/app/outputs/flutter-apk/app-release.apk';
}
$mspinApkAvailable = is_file($mspinApkFile);
$mspinApkUrl = $lan['online'] ? ('http://' . $lan['ip'] . '/mspin/download_apk.php') : 'http://mphatic.local/mspin/download_apk.php';

$masterpiApkFile = '/var/www/html/wakina/wakina.apk';
if (!is_file($masterpiApkFile)) {
    $masterpiApkFile = '/var/www/html/masterpi/masterpi.apk';
}
if (!is_file($masterpiApkFile) && is_file('/home/mphatic/Desktop/gnresearch/rasberry me/masterpi_flutter/build/app/outputs/flutter-apk/app-release.apk')) {
    $masterpiApkFile = '/home/mphatic/Desktop/gnresearch/rasberry me/masterpi_flutter/build/app/outputs/flutter-apk/app-release.apk';
}
$masterpiApkAvailable = is_file($masterpiApkFile);
$masterpiApkUrl = $lan['online'] ? ('http://' . $lan['ip'] . '/wakina/download_apk.php') : 'http://mphatic.local/wakina/download_apk.php';

$mboardApkFile = '/var/www/html/mboard/mboard.apk';
if (!is_file($mboardApkFile) && is_file('/var/www/html/mboard_flutter/build/app/outputs/flutter-apk/app-release.apk')) {
    $mboardApkFile = '/var/www/html/mboard_flutter/build/app/outputs/flutter-apk/app-release.apk';
}
$mboardApkAvailable = is_file($mboardApkFile);
$mboardApkUrl = $lan['online'] ? ('http://' . $lan['ip'] . '/mboard/download_apk.php') : 'http://mphatic.local/mboard/download_apk.php';

$mreadApkFile = '/var/www/html/mread/mread.apk';
if (!is_file($mreadApkFile) && is_file('/var/www/html/mread_flutter/build/app/outputs/flutter-apk/app-release.apk')) {
    $mreadApkFile = '/var/www/html/mread_flutter/build/app/outputs/flutter-apk/app-release.apk';
}
$mreadApkAvailable = is_file($mreadApkFile);
$mreadApkUrl = $lan['online'] ? ('http://' . $lan['ip'] . '/mread/download_apk.php') : 'http://mphatic.local/mread/download_apk.php';

$zwananeApkFile = '/var/www/html/zwanane/zwanane.apk';
if (!is_file($zwananeApkFile) && is_file('/home/mphatic/zwanane/build/app/outputs/flutter-apk/app-release.apk')) {
    $zwananeApkFile = '/home/mphatic/zwanane/build/app/outputs/flutter-apk/app-release.apk';
}
$zwananeApkAvailable = is_file($zwananeApkFile);
$zwananeApkUrl = $lan['online'] ? ('http://' . $lan['ip'] . '/zwanane/download_apk.php') : 'http://mphatic.local/zwanane/download_apk.php';

$universalPairUri = $lan['online'] ? gwQrBuildPairUri('gateway', $lan['ip'], 80) : '';
$universalPairQrSvg = ($lan['online'] && $universalPairUri !== '') ? gwQrGenerateSvg($universalPairUri) : '';
$zwananeDesktop = gwQrProbeLocalZwanane($lan['ip'] ?? '');

// Discover Headless Raspberry Pi 4 (Master Pi) on Local Wi-Fi via UDP 45458 (zero .local dependency)
function discoverMasterPi(string $lanIp = ''): array {
    $cacheFile = '/tmp/master_pi_last.json';
    $info = null;

    if (function_exists('socket_create')) {
        $sock = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if ($sock) {
            @socket_set_option($sock, SOL_SOCKET, SO_BROADCAST, 1);
            @socket_set_option($sock, SOL_SOCKET, SO_RCVTIMEO, ['sec' => 0, 'usec' => 450000]);
            $msg = 'MASTERPI_DISCOVER_V1';
            $targets = ['255.255.255.255'];
            $parts = explode('.', $lanIp);
            if (count($parts) === 4) {
                $targets[] = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.255';
            }
            foreach (array_unique($targets) as $bcast) {
                @socket_sendto($sock, $msg, strlen($msg), 0, $bcast, 45458);
            }
            $buf = '';
            $from = '';
            $port = 0;
            if (@socket_recvfrom($sock, $buf, 2048, 0, $from, $port) > 0) {
                $decoded = @json_decode($buf, true);
                if (is_array($decoded) && !empty($decoded['ok']) && !empty($decoded['lan_ip'])) {
                    $info = $decoded;
                }
            }
            @socket_close($sock);
        }
    }

    // Fallback: verify last known Pi IP via fast HTTP /api/status if broadcast filtered by router
    if ($info === null && is_file($cacheFile)) {
        $cached = @json_decode((string)@file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached['url'])) {
            $ctx = stream_context_create(['http' => ['timeout' => 0.6]]);
            $raw = @file_get_contents(rtrim($cached['url'], '/') . '/api/status', false, $ctx);
            if ($raw) {
                $st = @json_decode($raw, true);
                if (is_array($st) && !empty($st['ok']) && !empty($st['system']['lan_ip'])) {
                    $info = [
                        'ok'           => true,
                        'hostname'     => $st['system']['hostname'] ?? 'master',
                        'lan_ip'       => $st['system']['lan_ip'],
                        'http_port'    => $st['system']['http_port'] ?? 80,
                        'url'          => $st['system']['url'],
                        'wifi_ssid'    => $st['system']['wifi_ssid'] ?? '',
                        'temp_c'       => $st['system']['temp_c'] ?? null,
                        'bt_connected' => !empty($st['bt']['connected']),
                        'bt_battery'   => $st['bt']['battery'] ?? null,
                        'now_playing'  => ($st['music']['play_state'] ?? '') === 'playing'
                            ? ($st['music']['current_track']['title'] ?? '')
                            : '',
                    ];
                }
            }
        }
    }

    if ($info !== null) {
        $url = $info['url'] ?? ('http://' . $info['lan_ip']);
        $out = [
            'online'       => true,
            'hostname'     => $info['hostname'] ?? 'master',
            'lan_ip'       => $info['lan_ip'],
            'url'          => $url,
            'wifi_ssid'    => (string)($info['wifi_ssid'] ?? ''),
            'temp_c'       => $info['temp_c'] ?? null,
            'bt_connected' => !empty($info['bt_connected']),
            'bt_battery'   => $info['bt_battery'] ?? null,
            'now_playing'  => (string)($info['now_playing'] ?? ''),
            'qr_svg'       => generateOfflineQrSvg($url),
        ];
        @file_put_contents($cacheFile, json_encode(['url' => $url, 'lan_ip' => $info['lan_ip'], 'ts' => time()]));
        @chmod($cacheFile, 0666);
        return $out;
    }

    $lastIp = '';
    if (is_file($cacheFile)) {
        $c = @json_decode((string)@file_get_contents($cacheFile), true);
        if (is_array($c) && !empty($c['lan_ip'])) $lastIp = $c['lan_ip'];
    }
    return [
        'online'  => false,
        'lan_ip'  => $lastIp,
        'url'     => $lastIp ? ('http://' . $lastIp) : '',
        'qr_svg'  => '',
    ];
}

$masterPi = discoverMasterPi($lan['ip'] ?? '');

echo json_encode([
    'success'      => true,
    'online_count' => $onlineCount,
    'total_count'  => 3,
    'instant_pass' => $withPass,
    'wifi_ssid'    => $lan['ssid'],
    'lan_ip'       => $lan['ip'],
    'master_pi'    => $masterPi,
    'mspot_apk'    => [
        'available' => $apkAvailable,
        'url'       => $apkUrl,
        'size_mb'   => $apkAvailable ? round(filesize($apkFile) / (1024 * 1024), 1) : 0,
        'qr_svg'    => ($apkAvailable && $lan['online']) ? generateOfflineQrSvg($apkUrl) : ''
    ],
    'ilearn_apk'   => [
        'available' => $ilearnApkAvailable,
        'url'       => $ilearnApkUrl,
        'size_mb'   => $ilearnApkAvailable ? round(filesize($ilearnApkFile) / (1024 * 1024), 1) : 0,
        'qr_svg'    => ($ilearnApkAvailable && $lan['online']) ? generateOfflineQrSvg($ilearnApkUrl) : ''
    ],
    'mflix_apk'    => [
        'available' => $mflixApkAvailable,
        'url'       => $mflixApkUrl,
        'size_mb'   => $mflixApkAvailable ? round(filesize($mflixApkFile) / (1024 * 1024), 1) : 0,
        'qr_svg'    => ($mflixApkAvailable && $lan['online']) ? generateOfflineQrSvg($mflixApkUrl) : ''
    ],
    'mshare_apk'   => [
        'available' => $mshareApkAvailable,
        'url'       => $mshareApkUrl,
        'size_mb'   => $mshareApkAvailable ? round(filesize($mshareApkFile) / (1024 * 1024), 1) : 0,
        'qr_svg'    => ($mshareApkAvailable && $lan['online']) ? generateOfflineQrSvg($mshareApkUrl) : ''
    ],
    'mspin_apk'    => [
        'available' => $mspinApkAvailable,
        'url'       => $mspinApkUrl,
        'size_mb'   => $mspinApkAvailable ? round(filesize($mspinApkFile) / (1024 * 1024), 1) : 0,
        'qr_svg'    => ($mspinApkAvailable && $lan['online']) ? generateOfflineQrSvg($mspinApkUrl) : ''
    ],
    'masterpi_apk' => [
        'available' => $masterpiApkAvailable,
        'url'       => $masterpiApkUrl,
        'size_mb'   => $masterpiApkAvailable ? round(filesize($masterpiApkFile) / (1024 * 1024), 1) : 0,
        'qr_svg'    => ($masterpiApkAvailable && $lan['online']) ? generateOfflineQrSvg($masterpiApkUrl) : ''
    ],
    'mboard_apk'   => [
        'available' => $mboardApkAvailable,
        'url'       => $mboardApkUrl,
        'size_mb'   => $mboardApkAvailable ? round(filesize($mboardApkFile) / (1024 * 1024), 1) : 0,
        'qr_svg'    => ($mboardApkAvailable && $lan['online']) ? generateOfflineQrSvg($mboardApkUrl) : ''
    ],
    'mread_apk'    => [
        'available' => $mreadApkAvailable,
        'url'       => $mreadApkUrl,
        'size_mb'   => $mreadApkAvailable ? round(filesize($mreadApkFile) / (1024 * 1024), 1) : 0,
        'qr_svg'    => ($mreadApkAvailable && $lan['online']) ? generateOfflineQrSvg($mreadApkUrl) : ''
    ],
    'zwanane_apk'  => [
        'available' => $zwananeApkAvailable,
        'url'       => $zwananeApkUrl,
        'size_mb'   => $zwananeApkAvailable ? round(filesize($zwananeApkFile) / (1024 * 1024), 1) : 0,
        'qr_svg'    => ($zwananeApkAvailable && $lan['online']) ? generateOfflineQrSvg($zwananeApkUrl) : ''
    ],
    'universal_pair' => [
        'online'   => $lan['online'],
        'pair_uri' => $universalPairUri,
        'qr_svg'   => $universalPairQrSvg,
        'lan_ip'   => $lan['ip'],
        'ssid'     => $lan['ssid'],
    ],
    'zwanane_desktop' => $zwananeDesktop,
    'diagnostics'  => [
        'phone_peers'         => $lan['phone_peers'],
        'wifi_power_save'     => $lan['power_save'],
        'tdls_peers'          => $lan['tdls_peers'],
        'mdns_v4'             => $mdns['resolved_v4'],
        'mdns_v6'             => $mdns['resolved_v6'],
        'android_conflict'    => $mdns['android_conflict'],
        'mdns_helper_running' => ($mdnsHelperPid !== ''),
        'fix_cmd'             => $mdns['fix_cmd']
    ],
    'timestamp'    => time(),
    'channels'     => $channels
]);
