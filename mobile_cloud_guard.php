<?php
/**
 * mobile_cloud_guard.php — Shared LAN-vs-Cloudflare security & physical LAN IP helper
 * for MFlix, MSpot, MShare, and iLearn mobile APIs.
 *
 * Security Rules:
 *   1. Device pairing (`action=pair`) is STRICTLY Local Wi-Fi / LAN only (never Cloudflare).
 *   2. Requests arriving via Cloudflare Tunnel (`notak.mphathisi.com`) are permitted
 *      ONLY when authenticated with a pre-paired `device_token`.
 *   3. Once paired locally, cloud fallback serves uncapped (including MFlix & MShare).
 */

function isCloudflareTunnelRequest(): bool {
    if (php_sapi_name() === 'cli') {
        return false;
    }
    return !empty($_SERVER['HTTP_CF_CONNECTING_IP']) || !empty($_SERVER['HTTP_CF_RAY']);
}

function isStrictLocalLanClient(): bool {
    if (php_sapi_name() === 'cli') {
        return true;
    }
    if (isCloudflareTunnelRequest()) {
        return false;
    }
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if ($ip === '') {
        return false;
    }
    if ($ip === '127.0.0.1' || $ip === '::1') {
        return true;
    }
    if (strpos($ip, '::ffff:') === 0) {
        $ip = substr($ip, 7);
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return (
            strpos($ip, '10.') === 0
            || strpos($ip, '192.168.') === 0
            || strpos($ip, '169.254.') === 0
            || preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $ip) === 1
            || strpos($ip, '127.') === 0
        );
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $lower = strtolower($ip);
        return strpos($lower, 'fe80:') === 0 || strpos($lower, 'fc') === 0 || strpos($lower, 'fd') === 0;
    }
    return false;
}

function detectGatewayPhysicalLanIp(): string {
    $lines = [];
    @exec('ip -o -4 addr show up 2>/dev/null', $lines);
    $fallback = '';
    foreach ($lines as $line) {
        if (!preg_match('/^\d+:\s+([^\s]+)\s+inet\s+([0-9.]+)\//', trim($line), $m)) {
            continue;
        }
        $iface = $m[1];
        $addr = $m[2];
        if (
            $iface === 'lo'
            || preg_match('/^(docker|br-|veth|virbr|tun|tap|wg|tailscale|CloudflareWARP)/i', $iface)
            || strpos($addr, '127.') === 0
        ) {
            continue;
        }
        if (preg_match('/^(wl|wlan|wifi)/i', $iface)) {
            return $addr;
        }
        if ($fallback === '') {
            $fallback = $addr;
        }
    }
    return $fallback;
}

function enforcePairingLocalOnly(): void {
    if (!isStrictLocalLanClient()) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'error' => 'Pairing is strictly restricted to Local Wi-Fi / LAN only. Pair on local Wi-Fi first.',
        ]);
        exit;
    }
}

