<?php
/**
 * morning_press.php — 24-Hour Locked 4-Card Daily Broadsheet API & Cache Loader.
 */

/**
 * Load today's locked Morning Press edition from cache (or brew via Python if date rolled over).
 */
function loadMorningPressEdition(bool $force = false): array {
    $stateDir = '/var/www/html/state';
    $cacheFile = $stateDir . '/morning_press.json';
    $today = date('Y-m-d');

    if (!$force && is_file($cacheFile)) {
        $raw = @file_get_contents($cacheFile);
        $cached = is_string($raw) ? @json_decode($raw, true) : null;
        if (
            is_array($cached)
            && ($cached['last_edition_date'] ?? '') === $today
            && empty($cached['is_archive'])
            && !empty($cached['cards'])
        ) {
            return $cached;
        }
    }

    $cmd = '/usr/bin/python3 ' . escapeshellarg(__DIR__ . '/morning_press.py') . ($force ? ' --force' : '') . ' 2>/dev/null';
    $out = trim((string)@shell_exec($cmd));
    $decoded = $out !== '' ? @json_decode($out, true) : null;
    if (is_array($decoded) && isset($decoded['cards'])) {
        return $decoded;
    }

    if (is_file($cacheFile)) {
        $fallback = @json_decode((string)@file_get_contents($cacheFile), true);
        if (is_array($fallback)) {
            $fallback['is_archive'] = true;
            return $fallback;
        }
    }

    return [
        'ok' => true,
        'last_edition_date' => $today,
        'edition_label' => date('l, M j, Y'),
        'locked_24h' => false,
        'is_archive' => true,
        'groq_used' => false,
        'cards' => [],
        'closing_broadsheet' => [
            'slot' => 5,
            'id' => 'study_bridge',
            'column' => 'The Closing Broadsheet',
            'title' => 'The Study Bridge',
            'quote' => 'Four stories from the wider world, and now the morning paper is folded. Your own pages are ready whenever you are.',
            'primary_label' => 'Open iLearn Bridge',
            'primary_href' => '/reader/',
            'secondary_label' => 'Open NoTak StudyVault',
            'secondary_href' => '/nserver/',
        ],
    ];
}

// Direct HTTP access requires CI Gateway clearance
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'morning_press.php') {
    require_once('/var/www/html/ci_guard.php');
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $force = !empty($_GET['force']) && ($_GET['force'] === '1');
    echo json_encode(loadMorningPressEdition($force), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

