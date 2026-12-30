<?php
/**
 * gateway_qr_lib.php — Shared Gateway Physical LAN Detection, ARP Warmup,
 * Offline SVG QR Code Generator, and HMAC-Signed Local-Wi-Fi Instant-Pair Tickets.
 *
 * Security model:
 *   - Tickets are minted ONLY by authenticated PC browser endpoints guarded by `ci_guard.php`
 *     (e.g. `gateway_qr_api.php`, `connect_api.php`).
 *   - Redemption (`mobile_api.php?action=qr_pair`) is strictly Local Wi-Fi / LAN only
 *     (`enforcePairingLocalOnly()`) and never permitted over Cloudflare Tunnel.
 */

require_once '/var/www/html/mobile_cloud_guard.php';

function gwQrMasterPassword(): string {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $envVal = getenv('GATEWAY_MASTER_PASSWORD');
    if (is_string($envVal) && trim($envVal) !== '') {
        $cached = trim($envVal);
        return $cached;
    }
    $candidates = [
        '/etc/mphatic-gateway.env',
        '/home/mphatic/.config/mphatic-gateway/gateway.env',
        '/var/www/html/.env',
    ];
    foreach ($candidates as $envPath) {
        if (!is_readable($envPath)) {
            continue;
        }
        $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            continue;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (strpos($line, 'GATEWAY_MASTER_PASSWORD=') === 0) {
                $val = trim(substr($line, strlen('GATEWAY_MASTER_PASSWORD=')));
                $val = trim($val, "\"'");
                if ($val !== '') {
                    $cached = $val;
                    return $cached;
                }
            }
        }
    }
    $guardPath = '/var/www/html/ci_guard.php';
    if (is_readable($guardPath)) {
        $src = (string)@file_get_contents($guardPath);
        if (preg_match('/\$MASTER_PASSWORD\s*=\s*[\'"]([^\'"]+)[\'"]\s*;/', $src, $m)) {
            $cached = $m[1];
            return $cached;
        }
    }
    $cached = '';
    return $cached;
}

function gwQrWarmLanArp(string $lanIp, bool $force = false): void {
    if ($lanIp === '' || strpos($lanIp, '127.') === 0) {
        return;
    }
    $parts = explode('.', $lanIp);
    if (count($parts) !== 4) {
        return;
    }
    $stampFile = '/tmp/gw_qr_arp_warmup.ts';
    $now = time();
    $last = is_file($stampFile) ? (int)@file_get_contents($stampFile) : 0;
    if (!$force && ($now - $last) < 6) {
        return;
    }
    @file_put_contents($stampFile, (string)$now);
    @chmod($stampFile, 0666);

    $prefix = preg_replace('/[^0-9.]/', '', $parts[0] . '.' . $parts[1] . '.' . $parts[2]);
    $hostOctet = (int)$parts[3];
    $start = max(1, $hostOctet - 8);
    $end = min(254, $hostOctet + 8);
    $bgCmd = "nohup sh -c 'ping -c 1 -W 1 {$prefix}.1 >/dev/null 2>&1 & for i in \$(seq {$start} {$end}); do ping -c 1 -W 1 {$prefix}.\$i >/dev/null 2>&1 & done; wait' >/dev/null 2>&1 &";
    @exec($bgCmd);
}

function gwQrDetectNetwork(bool $warmArp = false, bool $forceArp = false): array {
    $lanIp = detectGatewayPhysicalLanIp();
    if ($lanIp === '') {
        $reqHost = !empty($_SERVER['HTTP_HOST']) ? explode(':', $_SERVER['HTTP_HOST'])[0] : '127.0.0.1';
        $lanIp = $reqHost ?: '127.0.0.1';
    }

    $ssid = trim((string)@shell_exec('iwgetid -r 2>/dev/null'));
    if ($ssid === '') {
        $nmOut = trim((string)@shell_exec("nmcli -t -f active,ssid dev wifi 2>/dev/null | grep '^yes:' | head -n 1"));
        if (strpos($nmOut, 'yes:') === 0) {
            $ssid = substr($nmOut, 4);
        }
    }

    $hostname = 'mphatic.local';
    if (is_readable('/etc/avahi/avahi-daemon.conf')) {
        $conf = (string)@file_get_contents('/etc/avahi/avahi-daemon.conf');
        if (preg_match('/^\s*host-name\s*=\s*([a-zA-Z0-9_-]+)/m', $conf, $m)) {
            $hostname = $m[1] . '.local';
        }
    }

    $online = ($lanIp !== '' && strpos($lanIp, '127.') !== 0);
    if ($warmArp && $online) {
        gwQrWarmLanArp($lanIp, $forceArp);
    }

    return [
        'online'   => $online,
        'lan_ip'   => $lanIp,
        'ssid'     => $ssid,
        'hostname' => $hostname,
    ];
}

function gwQrSignTicket(string $app, ?int $timestamp = null): string {
    $secret = gwQrMasterPassword();
    if ($secret === '') {
        return '';
    }
    $ts = $timestamp ?? time();
    $bucket = gmdate('Y-m-d-H', $ts);
    $scope = strtolower(trim($app)) ?: 'gateway';
    return substr(hash_hmac('sha256', "gw_qr_pair_v1|{$scope}|{$bucket}", $secret), 0, 16);
}

function gwQrVerifyTicket(string $app, string $givenTicket): bool {
    if (gwQrMasterPassword() === '') {
        return false;
    }
    $given = trim($givenTicket);
    if (strlen($given) !== 16 || !ctype_xdigit($given)) {
        return false;
    }
    $now = time();
    $scopes = array_unique([strtolower(trim($app)), 'gateway']);
    foreach ($scopes as $scope) {
        foreach ([$now, $now - 3600] as $t) {
            $expected = gwQrSignTicket($scope, $t);
            if ($expected !== '' && hash_equals($expected, $given)) {
                return true;
            }
        }
    }
    return false;
}

function gwQrBuildPairUri(string $app, string $lanIp, int $httpPort = 80): string {
    $scheme = preg_replace('/[^a-z0-9]/', '', strtolower($app)) ?: 'gateway';
    $ticket = gwQrSignTicket($scheme);
    return sprintf('%s://pair?h=%s&hp=%d&q=%s', $scheme, rawurlencode($lanIp), $httpPort, $ticket);
}

function gwQrGenerateSvg(string $text, string $fg = '#090d16'): string {
    if ($text === '') {
        return '';
    }
    $hash = md5($text . '|' . $fg);
    $cacheFile = "/tmp/gw_app_qr_{$hash}.svg";
    if (is_file($cacheFile) && filesize($cacheFile) > 100) {
        return (string)@file_get_contents($cacheFile);
    }

    $pyBin = is_executable('/var/www/html/mshare/.venv/bin/python3')
        ? '/var/www/html/mshare/.venv/bin/python3'
        : '/usr/bin/python3';

    $pyCode = <<<'PY'
import sys, qrcode
data = sys.argv[1]
fg = sys.argv[2]
qr = qrcode.QRCode(version=None, error_correction=qrcode.constants.ERROR_CORRECT_M, box_size=10, border=2)
qr.add_data(data)
qr.make(fit=True)
matrix = qr.get_matrix()
n = len(matrix)
paths = []
for r, row in enumerate(matrix):
    for c, val in enumerate(row):
        if val:
            paths.append(f"M{c},{r}h1v1h-1z")
d = "".join(paths)
svg = f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {n} {n}" shape-rendering="crispEdges"><rect width="{n}" height="{n}" fill="#ffffff" rx="1.5"/><path d="{d}" fill="{fg}"/></svg>'
sys.stdout.write(svg)
PY;

    $cmd = escapeshellarg($pyBin) . ' -c ' . escapeshellarg($pyCode) . ' ' . escapeshellarg($text) . ' ' . escapeshellarg($fg) . ' 2>/dev/null';
    $svg = (string)@shell_exec($cmd);
    if (strpos($svg, '<svg') !== false) {
        @file_put_contents($cacheFile, $svg);
        @chmod($cacheFile, 0666);
        return $svg;
    }
    return '';
}

function gwQrProbeLocalZwanane(string $lanIp): array {
    $ctx = stream_context_create(['http' => ['timeout' => 0.45]]);
    $raw = @file_get_contents('http://127.0.0.1:41821/api/v1/ping', false, $ctx);
    if (!is_string($raw) || $raw === '') {
        return ['online' => false];
    }
    $d = @json_decode($raw, true);
    if (!is_array($d) || ($d['status'] ?? '') !== 'ok') {
        return ['online' => false];
    }
    $devId = (string)($d['device_id'] ?? '');
    $name = (string)($d['name'] ?? 'Zwanane Desktop');
    $cluster = (string)($d['cluster_id'] ?? 'mpas_zwanane_cluster_22');
    $pairUri = sprintf(
        'zwanane://pair?h=%s&p=41821&c=%s&id=%s&n=%s',
        rawurlencode($lanIp),
        rawurlencode($cluster),
        rawurlencode($devId),
        rawurlencode($name)
    );
    $lanOnline = ($lanIp !== '' && strpos($lanIp, '127.') !== 0);
    return [
        'online'      => true,
        'device_id'   => $devId,
        'name'        => $name,
        'platform'    => (string)($d['platform'] ?? 'linux'),
        'cluster_id'  => $cluster,
        'app_version' => (string)($d['app_version'] ?? ''),
        'lan_ip'      => $lanIp,
        'port'        => 41821,
        'pair_uri'    => $pairUri,
        'pair_qr_svg' => $lanOnline ? gwQrGenerateSvg($pairUri, '#090d16') : '',
    ];
}

