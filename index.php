<?php
if (session_status() === PHP_SESSION_NONE) {
    session_save_path('/tmp');
    session_start();
}
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// --- CI CONFIGURATION ---
require_once(__DIR__ . '/ci_guard.php');
require_once(__DIR__ . '/morning_press.php');
require_once(__DIR__ . '/reader/bridge_core.php');
$timioMirrorInitial = getTimioTimelineSnapshot(48);

// --- MPHATHISI AGENT OS SERVICE (Port 9292) ---
$mphathisi_host = !empty($_SERVER['HTTP_HOST']) ? explode(':', $_SERVER['HTTP_HOST'])[0] : 'localhost';
$mphathisi_url = "http://{$mphathisi_host}:9292";
$mphathisi_online = false;
$mphathisi_fp = @fsockopen('127.0.0.1', 9292, $errno, $errstr, 0.1);
if (is_resource($mphathisi_fp)) {
    $mphathisi_online = true;
    fclose($mphathisi_fp);
}

$status = 'cleared';
$strikes = 0;
$name = 'Admin';

// --- iLearn DYNAMIC STATS (Safe, Read-Only, Instantaneous) ---
$reader_docs = 0;
$notak_docs = 0;
$mspot_tracks = 0;
$mflix_movies = 0;
$okum_notes = 0;
$wakina_write_notes = 0;
$wakina_pi_url = '/connect.php';
$mread_docs = 0;
$mread_courses = 0;
$qlib_volumes = 0;

if (is_file('/tmp/master_pi_last.json')) {
    $wkLast = @json_decode((string)@file_get_contents('/tmp/master_pi_last.json'), true);
    if (is_array($wkLast) && !empty($wkLast['lan_ip'])) {
        $wakina_pi_url = 'http://' . preg_replace('/[^0-9.]/', '', (string)$wkLast['lan_ip']);
    }
}

try {
    if (is_file('/var/www/html/mread/data/summary.json')) {
        $mreadSum = @json_decode((string)@file_get_contents('/var/www/html/mread/data/summary.json'), true);
        if (is_array($mreadSum)) {
            $mread_docs = (int)($mreadSum['text_docs'] ?? $mreadSum['total_docs'] ?? 0);
            $mread_courses = (int)($mreadSum['total_courses'] ?? 0);
            if (!empty($mreadSum['total_docs'])) {
                $reader_docs = (int)$mreadSum['total_docs'];
            }
        }
    }
} catch (Exception $e) {}

try {
    if (is_file('/var/www/html/reader/bridge_core.php')) {
        require_once('/var/www/html/reader/bridge_core.php');
        if (function_exists('loadUnifiedLibrary')) {
            $qlibAllowed = ['md', 'markdown', 'txt', 'pdf', 'epub', 'mobi', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
            foreach (loadUnifiedLibrary() as $qItem) {
                if (($qItem['source'] ?? '') === 'wakina_write') {
                    $wakina_write_notes++;
                }
                $qExt = strtolower((string)($qItem['extension'] ?? ''));
                if (in_array($qExt, $qlibAllowed, true)) {
                    $qlib_volumes++;
                }
            }
        }
    }
} catch (Throwable $e) {}

$mspin_questions = 0;
try {
    foreach ((@glob('/var/www/html/mspin/data/*.json') ?: []) as $msFile) {
        $msData = @json_decode((string)@file_get_contents($msFile), true);
        if (is_array($msData) && !empty($msData['total_questions'])) {
            $mspin_questions += (int)$msData['total_questions'];
        }
    }
} catch (Throwable $e) {}

try {
    if (file_exists('/home/mphatic/StudyVault/.metadata/library.db')) {
        $vdb = new PDO('sqlite:file:/home/mphatic/StudyVault/.metadata/library.db?mode=ro');
        $notak_docs = (int)$vdb->query("SELECT count(*) FROM files WHERE deleted_at IS NULL")->fetchColumn();
        if ($reader_docs === 0) {
            $reader_docs += $notak_docs;
        }
    }
} catch (Exception $e) {}

try {
    if (file_exists('/home/mphatic/Zwanane/zwanane.db')) {
        $zdb = new PDO('sqlite:file:/home/mphatic/Zwanane/zwanane.db?mode=ro');
        if ($mread_docs === 0) {
            $reader_docs += (int)$zdb->query("SELECT count(*) FROM documents WHERE is_deleted = 0")->fetchColumn();
            $reader_docs += (int)$zdb->query("SELECT count(*) FROM notes WHERE is_deleted = 0")->fetchColumn();
        }
    }
} catch (Exception $e) {}

try {
    if (file_exists('/var/www/html/mflix/mflix.db')) {
        $mdb = new PDO('sqlite:file:/var/www/html/mflix/mflix.db?mode=ro');
        $mflix_movies = (int)$mdb->query("SELECT count(*) FROM movies")->fetchColumn();
    }
} catch (Exception $e) {}

try {
    if (file_exists('/home/mphatic/.local/share/okum/okum.db')) {
        $odb = new PDO('sqlite:file:/home/mphatic/.local/share/okum/okum.db?mode=ro');
        $okum_notes = (int)$odb->query("SELECT count(*) FROM notes")->fetchColumn();
    }
} catch (Exception $e) {}

try {
    if (file_exists('/var/www/html/mspot/data/mspot.db')) {
        $sdb = new PDO('sqlite:file:/var/www/html/mspot/data/mspot.db?mode=ro');
        $mspot_tracks = (int)$sdb->query("SELECT count(*) FROM music_tracks")->fetchColumn();
    }
} catch (Exception $e) {}

if ($mspot_tracks === 0) {
    $music_dir = '/home/mphatic/Music';
    if (is_dir($music_dir)) {
        $music_files = @glob("$music_dir/*.{mp3,wav,flac,ogg,m4a}", GLOB_BRACE) ?: [];
        $sub_music = @glob("$music_dir/*/*.{mp3,wav,flac,ogg,m4a}", GLOB_BRACE) ?: [];
        $mspot_tracks = count($music_files) + count($sub_music);
    }
}

$wrapped_hours = 0;
$wrapped_plays = 0;
try {
    $wrappedFile = '/home/mphatic/Desktop/gnresearch/mspot wrapped/data/wrapped_2026.json';
    if (is_file($wrappedFile) && is_readable($wrappedFile)) {
        $wData = @json_decode((string)@file_get_contents($wrappedFile), true);
        if (is_array($wData) && isset($wData['headline'])) {
            $wrapped_hours = (int)round((float)($wData['headline']['total_hours'] ?? 0));
            $wrapped_plays = (int)($wData['headline']['total_plays'] ?? 0);
        }
    }
} catch (Throwable $e) {}

$sf26_loc_k = 0;
$sf26_projects = 0;

$mcanim_tracked = 0;
try {
    if (is_file('/home/mphatic/Desktop/gnresearch/mcr core/data/mcrcore.db')) {
        $acdb = new PDO('sqlite:file:/home/mphatic/Desktop/gnresearch/mcr core/data/mcrcore.db?mode=ro');
        $mcanim_tracked = (int)$acdb->query("SELECT count(*) FROM anime_watchlist")->fetchColumn();
    }
} catch (Throwable $e) {}

$soart_day = 0;
$soart_cycle = 1;
try {
    if (is_file('/var/www/html/soart/data/soart.db')) {
        $srdb = new PDO('sqlite:file:/var/www/html/soart/data/soart.db?mode=ro');
        $srRow = $srdb->query("SELECT cycle_number, active_seconds FROM voyage_state WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
        if ($srRow) {
            $soart_cycle = max(1, (int)($srRow['cycle_number'] ?? 1));
            $soart_day = (int)floor(((float)($srRow['active_seconds'] ?? 0)) / 9000.0) + 1;
            if ($soart_day > 25) $soart_day = 25;
        }
    }
} catch (Throwable $e) {}
try {
    $sf26File = __DIR__ . '/sf26/data/sf26_report.json';
    if (is_file($sf26File) && is_readable($sf26File)) {
        $sfData = @json_decode((string)@file_get_contents($sf26File), true);
        if (is_array($sfData) && isset($sfData['headline'])) {
            $sf26_loc_k    = (int)round(((int)($sfData['headline']['total_loc'] ?? 0)) / 1000);
            $sf26_projects = (int)($sfData['headline']['total_projects'] ?? 0);
        }
    }
} catch (Throwable $e) {}

// --- HANDLE API & AJAX REQUESTS ---
if ((isset($_GET['action']) && $_GET['action'] === 'stats') || (isset($_POST['action']) && $_POST['action'] === 'stats')) {
    header('Content-Type: application/json');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    $cpu = 0;
    $stat1 = @file_get_contents('/proc/stat');
    if ($stat1) {
        usleep(80000); // 80ms sample
        $stat2 = @file_get_contents('/proc/stat');
        if ($stat2) {
            $info1 = explode("\n", $stat1)[0];
            $info2 = explode("\n", $stat2)[0];
            $cpu1 = array_slice(explode(' ', preg_replace('/\s+/', ' ', trim($info1))), 1);
            $cpu2 = array_slice(explode(' ', preg_replace('/\s+/', ' ', trim($info2))), 1);
            $total1 = array_sum($cpu1);
            $total2 = array_sum($cpu2);
            $idle1 = $cpu1[3];
            $idle2 = $cpu2[3];
            $total_diff = $total2 - $total1;
            $idle_diff = $idle2 - $idle1;
            if ($total_diff > 0) {
                $cpu = round((1 - ($idle_diff / $total_diff)) * 100, 1);
            }
        }
    }

    $memInfoRaw = @file_get_contents('/proc/meminfo');
    $totalMem   = 0;
    $availMem   = 0;
    if ($memInfoRaw) {
        if (preg_match('/MemTotal:\s+(\d+)/i', $memInfoRaw, $m)) $totalMem = (int)$m[1];
        if (preg_match('/MemAvailable:\s+(\d+)/i', $memInfoRaw, $m)) $availMem = (int)$m[1];
    }
    $ram = ['total' => 0, 'used' => 0, 'percent' => 0];
    if ($totalMem > 0) {
        $usedMem = $totalMem - $availMem;
        $ram = [
            'total' => round($totalMem / 1024 / 1024, 1),
            'used' => round($usedMem / 1024 / 1024, 1),
            'percent' => round(($usedMem / $totalMem) * 100, 1)
        ];
    }

    $path = '/var/www/html';
    $free = @disk_free_space($path);
    $total = @disk_total_space($path);
    $disk = ['total' => 0, 'used' => 0, 'percent' => 0];
    if ($total && $total > 0) {
        $used = $total - $free;
        $disk = [
            'total' => round($total / 1024 / 1024 / 1024, 1),
            'used' => round($used / 1024 / 1024 / 1024, 1),
            'percent' => round(($used / $total) * 100, 1)
        ];
    }

    echo json_encode([
        'ok' => true,
        'time' => date('H:i:s'),
        'cpu' => $cpu,
        'ram' => $ram,
        'disk' => $disk
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    if ($action === 'exit') {
        session_destroy();
        echo json_encode(['status' => 'success']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mphatic.Local | System Gateway</title>
    <style>
        /* Shared Helifar Styles: Near-Zero Memory Footprint */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            height: 100vh; 
            background: #050505; 
            color: #fff; 
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; 
            overflow: hidden; 
            position: relative;
            display: flex; 
            justify-content: center; 
            align-items: center; 
        }

        /* CI Checkpoint UI */
        .ci-badge { position: absolute; top: 20px; left: 20px; color: #0f0; font-family: 'Courier New', Courier, monospace; font-size: 0.9rem; letter-spacing: 2px; text-transform: uppercase; text-shadow: 0 0 5px #0f0; opacity: 0.7; }
        .warning .ci-badge { color: #f90; text-shadow: 0 0 5px #f90; }
        #ci-checkpoint { 
            display: flex; 
            flex-direction: column; 
            width: 100%; 
            max-width: 450px; 
            padding: 2.5rem; 
            border: 1px solid #0f0; 
            box-shadow: 0 0 15px rgba(0, 255, 0, 0.2); 
            background: rgba(0, 20, 0, 0.8);
            font-family: 'Courier New', Courier, monospace;
            z-index: 10;
        }
        .ci-title { color: #0f0; margin-bottom: 1.5rem; text-shadow: 0 0 5px #0f0; font-size: 1.2rem; text-transform: uppercase; }
        .ci-input-group { margin-bottom: 1.5rem; display: flex; flex-direction: column; }
        .ci-label { color: #0f0; margin-bottom: 0.5rem; font-size: 0.9rem; }
        .ci-input { 
            background: transparent; 
            border: none; 
            border-bottom: 1px solid #0f0; 
            color: #0f0; 
            font-family: 'Courier New', Courier, monospace; 
            outline: none; 
            padding: 5px; 
            font-size: 1.1rem; 
        }
        .ci-button { 
            background: transparent; 
            border: 1px solid #0f0; 
            color: #0f0; 
            padding: 10px; 
            cursor: pointer; 
            text-transform: uppercase; 
            font-family: 'Courier New', Courier, monospace; 
            transition: all 0.2s; 
            margin-top: 10px;
        }
        .ci-button:hover { background: #0f0; color: #000; box-shadow: 0 0 10px #0f0; }

        /* Warning State */
        .warning #ci-checkpoint { 
            border-color: #f90; 
            box-shadow: 0 0 15px rgba(255, 153, 0, 0.3); 
            background: rgba(30, 15, 0, 0.9);
        }
        .warning .ci-title, .warning .ci-label, .warning .ci-input, .warning .ci-button { 
            color: #f90; text-shadow: 0 0 5px #f90; border-color: #f90; 
        }
        .warning .ci-button:hover { background: #f90; color: #000; box-shadow: 0 0 10px #f90; }

        /* Bottomless Pit */
        #ci-pit { 
            color: #f00; 
            font-size: 1.2rem; 
            text-shadow: 0 0 8px #f00; 
            text-align: center; 
            font-family: 'Courier New', Courier, monospace;
            width: 100%;
            z-index: 10;
        }
        .cursor { display: inline-block; width: 12px; height: 1.2rem; background: #f00; animation: blink 1s step-end infinite; vertical-align: bottom; margin-left: 5px;}
        @keyframes blink { 0%, 100% { opacity: 1; } 50% { opacity: 0; } }

        /* Dashboard Cockpit UI (Left Telemetry Rail + Top-Right Morning Press Hero) */
        #main-dashboard {
            width: 100%;
            height: 100vh;
            overflow-y: auto;
            padding: 1.5rem 1.75rem 4rem 1.75rem;
            background: transparent;
        }
        .gateway-cockpit {
            display: grid;
            grid-template-columns: 280px minmax(0, 1fr);
            gap: 24px;
            width: min(1340px, 96vw);
            margin: 0 auto;
            align-items: start;
        }
        .cockpit-sidebar {
            position: sticky;
            top: 20px;
            background: rgba(8, 12, 22, 0.78);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 18px;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.45);
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .sidebar-top-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .dash-container { text-align: left; margin: 0; animation: fadeIn 0.8s ease-out; }
        .dash-title { font-size: 1.55rem; font-weight: 800; color: #fff; letter-spacing: -0.01em; margin-bottom: 4px; }
        .user-name { color: #60a5fa; }
        .subtitle { color: #8892b0; font-size: 0.78rem; line-height: 1.35; }
        .cockpit-main {
            display: flex;
            flex-direction: column;
            gap: 22px;
            min-width: 0;
        }

        /* The Morning Press Hero Banner */
        .morning-press-hero {
            width: 100%;
            min-height: 292px;
            background: #090d18;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 20px;
            padding: 22px 26px;
            box-shadow: 0 20px 52px rgba(0, 0, 0, 0.58);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 14px;
            position: relative;
            overflow: hidden;
            animation: fadeIn 0.7s ease-out;
        }
        .mp-backdrop-layer {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center right;
            background-repeat: no-repeat;
            opacity: 0;
            transform: scale(1);
            transition: opacity 0.85s cubic-bezier(0.4, 0, 0.2, 1), transform 1.3s ease;
            z-index: 0;
            pointer-events: none;
            will-change: opacity, transform;
        }
        .mp-backdrop-layer.active {
            opacity: 0.94;
        }
        .morning-press-hero:hover .mp-backdrop-layer.active {
            transform: scale(1.04);
        }
        .mp-gradient-overlay {
            position: absolute;
            inset: 0;
            background:
                linear-gradient(90deg, rgba(6, 9, 19, 0.96) 0%, rgba(8, 12, 24, 0.88) 44%, rgba(8, 12, 24, 0.44) 76%, rgba(8, 12, 24, 0.24) 100%),
                linear-gradient(to top, rgba(6, 9, 19, 0.95) 0%, rgba(6, 9, 19, 0.28) 54%, rgba(6, 9, 19, 0.62) 100%);
            z-index: 1;
            pointer-events: none;
        }
        .mp-top-bar, .mp-stage, .mp-bottom-bar {
            position: relative;
            z-index: 2;
        }
        .mp-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .mp-brand-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .mp-kicker {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #fbbf24;
            background: rgba(245, 158, 11, 0.16);
            border: 1px solid rgba(245, 158, 11, 0.4);
            padding: 4px 10px;
            border-radius: 999px;
            backdrop-filter: blur(8px);
        }
        .mp-date-pill {
            font-size: 0.72rem;
            font-weight: 600;
            color: #cbd5e1;
            background: rgba(15, 23, 42, 0.62);
            border: 1px solid rgba(255, 255, 255, 0.12);
            padding: 4px 10px;
            border-radius: 999px;
            backdrop-filter: blur(8px);
        }
        .mp-nav-controls {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .mp-nav-btn {
            background: rgba(15, 23, 42, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: #e2e8f0;
            width: 32px;
            height: 32px;
            border-radius: 9px;
            cursor: pointer;
            font-weight: 700;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(8px);
            transition: all 0.2s;
        }
        .mp-nav-btn:hover { background: rgba(255, 255, 255, 0.2); color: #fff; border-color: rgba(255, 255, 255, 0.35); }
        .mp-nav-btn.paused { border-color: rgba(251, 191, 36, 0.5); color: #fbbf24; }
        .mp-stage {
            min-height: 176px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 10px;
            max-width: 760px;
            transition: opacity 0.22s ease-out, transform 0.22s ease-out;
        }
        .mp-col-meta {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .mp-col-pill {
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            padding: 3px 9px;
            border-radius: 6px;
            backdrop-filter: blur(8px);
        }
        .mp-headline {
            font-size: 1.62rem;
            font-weight: 800;
            line-height: 1.22;
            color: #f8fafc;
            letter-spacing: -0.02em;
            text-shadow: 0 2px 14px rgba(0, 0, 0, 0.65);
        }
        .mp-brief {
            font-size: 0.95rem;
            line-height: 1.55;
            color: #e2e8f0;
            max-width: 72ch;
            text-shadow: 0 1px 8px rgba(0, 0, 0, 0.65);
        }
        .mp-footer-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            padding-top: 8px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        .mp-takeaway {
            font-size: 0.82rem;
            color: #cbd5e1;
            font-style: italic;
        }
        .mp-read-link {
            font-size: 0.8rem;
            font-weight: 700;
            color: #38bdf8;
            text-decoration: none;
            padding: 6px 14px;
            border-radius: 9px;
            background: rgba(56, 189, 248, 0.16);
            border: 1px solid rgba(56, 189, 248, 0.36);
            backdrop-filter: blur(8px);
            transition: all 0.2s;
        }
        .mp-read-link:hover { background: rgba(56, 189, 248, 0.3); color: #fff; transform: translateY(-1px); }
        .mp-bottom-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .mp-slot-tabs {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }
        .mp-slot-tab {
            background: rgba(15, 23, 42, 0.62);
            border: 1px solid rgba(255, 255, 255, 0.11);
            color: #94a3b8;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 5px 11px;
            border-radius: 999px;
            cursor: pointer;
            backdrop-filter: blur(8px);
            transition: all 0.2s;
        }
        .mp-slot-tab:hover { color: #e2e8f0; border-color: rgba(255, 255, 255, 0.24); }
        .mp-slot-tab.active {
            background: rgba(255, 255, 255, 0.18);
            border-color: rgba(255, 255, 255, 0.42);
            color: #ffffff;
        }
        .mp-dots-container {
            display: flex;
            align-items: center;
            gap: 7px;
            background: rgba(15, 23, 42, 0.56);
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(10px);
        }
        .mp-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.36);
            cursor: pointer;
            border: none;
            padding: 0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .mp-dot:hover {
            background: rgba(255, 255, 255, 0.75);
        }
        .mp-dot.active {
            width: 24px;
            border-radius: 4px;
            background: #fbbf24;
            box-shadow: 0 0 12px rgba(251, 191, 36, 0.55);
        }
        .mp-closing-card {
            padding: 6px 0;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 14px;
        }
        .mp-closing-quote {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 1.32rem;
            line-height: 1.5;
            color: #f8fafc;
            max-width: 58ch;
            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.65);
        }
        .mp-closing-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* Layout Grid */
        .cards { 
            margin: 0; 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); 
            gap: 18px; 
            width: 100%; 
        }
        .card { 
            text-decoration: none; 
            color: white; 
            background: rgba(11, 15, 25, 0.85); 
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            padding: 24px; 
            border-radius: 16px; 
            border: 1px solid rgba(255, 255, 255, 0.08); 
            transition: all .3s cubic-bezier(0.4, 0, 0.2, 1); 
            text-align: center; 
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.5);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .card:hover { 
            transform: translateY(-5px); 
            border-color: rgba(99, 102, 241, 0.5); 
            background: rgba(15, 23, 42, 0.95);
            box-shadow: 0 10px 30px rgba(99, 102, 241, 0.18);
        }
        .icon { font-size: 2.3rem; margin-bottom: 12px; }
        .card h3 { margin-bottom: 8px; font-size: 1.2rem; font-weight: 600;}
        .card p { color: #8892b0; font-size: 0.85rem;}

        /* MFlix Ambient Cinema Card (Concepts 1 + 4) */
        .card.mflix-gateway-card {
            position: relative;
            overflow: hidden;
            border-color: rgba(225, 29, 72, 0.35);
            background: linear-gradient(135deg, rgba(20, 15, 25, 0.88) 0%, rgba(15, 23, 42, 0.92) 100%);
        }
        .card.mflix-gateway-card .mflix-backdrop-skin {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0.16;
            filter: blur(2px) brightness(0.65);
            pointer-events: none;
            transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.5s ease;
        }
        .card.mflix-gateway-card:hover {
            transform: translateY(-5px);
            border-color: rgba(225, 29, 72, 0.8) !important;
            box-shadow: 0 12px 35px rgba(225, 29, 72, 0.25) !important;
        }
        .card.mflix-gateway-card:hover .mflix-backdrop-skin {
            transform: scale(1.08);
            opacity: 0.32;
        }
        .card.mflix-gateway-card .mflix-pill-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            font-size: 0.62rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            padding: 2px 7px;
            border-radius: 999px;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 3;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        /* MSpot Wrapped 2026 Featured Gateway Card */
        .card.wrapped-gateway-card {
            position: relative;
            overflow: hidden;
            border-color: rgba(236, 72, 153, 0.52);
            background: linear-gradient(135deg, rgba(36, 12, 34, 0.92) 0%, rgba(19, 17, 46, 0.94) 55%, rgba(9, 25, 38, 0.92) 100%);
            box-shadow: 0 6px 26px rgba(236, 72, 153, 0.2);
        }
        .card.wrapped-gateway-card::before {
            content: '';
            position: absolute;
            inset: -40%;
            background: conic-gradient(from 0deg, rgba(236, 72, 153, 0.16), rgba(99, 102, 241, 0.18), rgba(56, 189, 248, 0.16), rgba(245, 158, 11, 0.14), rgba(236, 72, 153, 0.16));
            filter: blur(28px);
            opacity: 0.55;
            pointer-events: none;
            transition: opacity 0.35s ease, transform 0.6s ease;
        }
        .card.wrapped-gateway-card > * {
            position: relative;
            z-index: 2;
        }
        .card.wrapped-gateway-card:hover {
            transform: translateY(-5px);
            border-color: rgba(56, 189, 248, 0.78) !important;
            box-shadow: 0 14px 36px rgba(236, 72, 153, 0.3), 0 0 24px rgba(56, 189, 248, 0.22) !important;
        }
        .card.wrapped-gateway-card:hover::before {
            opacity: 0.85;
            transform: rotate(22deg) scale(1.06);
        }

        /* SilverFox 2026 (SF26) Annual Report Featured Gateway Card */
        .card.sf26-gateway-card {
            position: relative;
            overflow: hidden;
            border-color: rgba(251, 191, 36, 0.56);
            background: linear-gradient(135deg, rgba(24, 21, 14, 0.94) 0%, rgba(16, 22, 36, 0.95) 55%, rgba(10, 26, 24, 0.93) 100%);
            box-shadow: 0 6px 28px rgba(251, 191, 36, 0.22);
        }
        .card.sf26-gateway-card::before {
            content: '';
            position: absolute;
            inset: -40%;
            background: conic-gradient(from 40deg, rgba(226, 232, 240, 0.16), rgba(251, 191, 36, 0.22), rgba(16, 185, 129, 0.18), rgba(56, 189, 248, 0.16), rgba(226, 232, 240, 0.16));
            filter: blur(28px);
            opacity: 0.58;
            pointer-events: none;
            transition: opacity 0.35s ease, transform 0.6s ease;
        }
        .card.sf26-gateway-card > * {
            position: relative;
            z-index: 2;
        }
        .card.sf26-gateway-card:hover {
            transform: translateY(-5px);
            border-color: rgba(253, 224, 71, 0.88) !important;
            box-shadow: 0 14px 38px rgba(251, 191, 36, 0.32), 0 0 24px rgba(16, 185, 129, 0.22) !important;
        }
        .card.sf26-gateway-card:hover::before {
            opacity: 0.9;
            transform: rotate(-18deg) scale(1.06);
        }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }

        /* Main Header */
        .main-header {
            width: min(1000px, 90vw);
            height: 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            margin-bottom: 25px;
            background: rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 16px;
            padding: 0 24px;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 4px 30px rgba(0,0,0,0.3);
            flex-shrink: 0;
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 8px;
            transition: background 0.2s;
        }
        .header-left:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        .ci-dot {
            width: 8px;
            height: 8px;
            background: #0f0;
            border-radius: 50%;
            box-shadow: 0 0 8px #0f0;
            display: inline-block;
        }
        .ci-brand {
            font-family: 'Courier New', Courier, monospace;
            font-weight: bold;
            font-size: 0.95rem;
            color: #0f0;
            text-shadow: 0 0 5px rgba(0, 255, 0, 0.5);
            letter-spacing: 2px;
        }
        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .header-btn {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            color: #fff;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            transition: all 0.2s;
        }
        .header-btn:hover {
            background: rgba(255,255,255,0.12);
            border-color: #3b82f6;
            transform: scale(1.05);
        }

        /* Background selector option button styling */
        .bg-opt-btn {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 8px;
            padding: 10px 14px;
            color: #fff;
            cursor: pointer;
            text-align: left;
            font-size: 0.85rem;
            transition: all 0.2s;
            font-weight: 500;
            font-family: sans-serif;
        }
        .bg-opt-btn:hover {
            background: rgba(255,255,255,0.12);
            border-color: #3b82f6;
        }

        /* System Stats Sidebar Stack */
        .system-stats-card {
            width: 100%;
            background: rgba(0, 0, 0, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 14px;
            display: flex;
            flex-direction: column;
            padding: 14px;
            gap: 13px;
        }
        
        .stats-col {
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 5px;
        }

        .stats-brand {
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 11px;
        }

        .stats-lbl {
            font-size: 0.66rem;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.45);
            text-transform: uppercase;
            letter-spacing: 1.4px;
        }

        .stats-val {
            font-size: 0.98rem;
            font-weight: 700;
            color: #ffffff;
            font-family: 'JetBrains Mono', 'Fira Code', monospace;
        }

        .stats-brand .stats-val {
            color: #10b981;
            text-shadow: 0 0 8px rgba(16, 185, 129, 0.3);
            font-family: 'Inter', sans-serif;
            font-size: 0.96rem;
        }

        .stats-sub {
            font-size: 0.68rem;
            color: rgba(255, 255, 255, 0.45);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
            letter-spacing: 0.9px;
        }

        .pulse-dot {
            width: 7px;
            height: 7px;
            background-color: #10b981;
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 6px #10b981;
            animation: pulse-dot-anim 2s infinite;
        }

        @keyframes pulse-dot-anim {
            0%, 100% { opacity: 0.4; }
            50% { opacity: 1; }
        }

        .progress-bg {
            width: 100%;
            height: 5px;
            background: rgba(255, 255, 255, 0.07);
            border-radius: 3px;
            overflow: hidden;
            margin-top: 2px;
        }

        .progress-fg {
            height: 100%;
            width: 0%;
            background: #10b981;
            border-radius: 3px;
            transition: width 0.6s ease;
            box-shadow: 0 0 6px #10b981;
        }

        @media (max-width: 960px) {
            #main-dashboard { padding: 1rem 1rem 4rem 1rem; }
            .gateway-cockpit { grid-template-columns: 1fr; }
            .cockpit-sidebar { position: static; }
            .mp-headline { font-size: 1.2rem; }
        }



        /* CI Admin Modal */
        #ci-admin-auth { 
            display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); 
            background: #000; border: 1px solid #0f0; padding: 25px; z-index: 1000; 
            box-shadow: 0 0 25px rgba(0,255,0,0.25); flex-direction: column; width: 340px; 
            font-family: 'Courier New', Courier, monospace;
            border-radius: 8px;
        }
        .admin-label { color: #0f0; margin-bottom: 15px; font-size: 0.9rem; letter-spacing: 1px; }
        .admin-input { background: #000; border: 1px solid #222; color: #0f0; padding: 10px; margin-bottom: 12px; font-family: 'Courier New', Courier, monospace; outline: none; width: 100%; border-radius: 4px; }
        .admin-input:focus { border-color: #0f0; }
        #admin-pwd2 { display: none; }
    </style>
</head>
<body class="<?= $status === 'warning' ? 'warning' : '' ?>" style="<?= $status === 'cleared' ? 'display:block;' : '' ?>">

<?php if ($status === 'pit'): ?>
    <!-- THE BOTTOMLESS PIT -->
    <div id="ci-pit">
        CONNECTION TERMINATED. ENTITY QUARANTINED.<span class="cursor"></span>
    </div>
    <div style='position:absolute;bottom:20px;left:0;right:0;text-align:center;color:#0f0;font-size:1rem;letter-spacing:3px;opacity:0.5;text-transform:uppercase;'>Central Intelligence</div>
<?php elseif ($status === 'cleared'): ?>
    <!-- THE DASHBOARD -->
    <!-- DEBUG: Unauthenticated router interface link: /doflamingo/bypass.php -->
    <script>const _CI_OVERRIDE_ENABLED = false;</script>
    
    <!-- Background Overlay for custom background images -->
    <div id="bg-overlay" style="position: fixed; inset: 0; background-size: cover; background-position: center; z-index: -2; transition: background-image 0.5s ease-in-out;"></div>
    <!-- Dark mask over background image to ensure contrast -->
    <div id="bg-mask" style="position: fixed; inset: 0; background: rgba(5, 5, 5, 0.75); z-index: -1;"></div>

    <?php $morningPressEdition = loadMorningPressEdition(false); ?>
    <div id="main-dashboard">
        <!-- Dynamic Background Selector Dropdown -->
        <div id="bg-selector-modal" style="display: none; position: fixed; top: 82px; left: 32px; background: rgba(10,10,10,0.95); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 15px; z-index: 1000; box-shadow: 0 10px 30px rgba(0,0,0,0.5); width: 260px; backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);">
            <h4 style="margin-bottom: 12px; font-size: 0.8rem; color: #888; text-transform: uppercase; letter-spacing: 1.5px; font-family: sans-serif; font-weight: 700;">Select Theme</h4>
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <button onclick="changeBg('solid')" class="bg-opt-btn">Solid Dark (Helifar)</button>
                <button onclick="changeBg('nebula')" class="bg-opt-btn">Deep Space Nebula</button>
                <button onclick="changeBg('grid')" class="bg-opt-btn">Cyberpunk Wireframe</button>
                <button onclick="changeBg('fluid')" class="bg-opt-btn">Abstract Silk</button>
                <button onclick="changeBg('matrix')" class="bg-opt-btn">Sci-Fi Matrix</button>
                <div style="border-top: 1px solid rgba(255,255,255,0.1); margin-top: 5px; padding-top: 10px; display: flex; flex-direction: column; gap: 8px;">
                    <input type="file" id="bg-file-input" accept="image/*" style="display: none;">
                    <button onclick="document.getElementById('bg-file-input').click()" class="bg-opt-btn" style="text-align: center; font-weight: 600; border-color: rgba(59, 130, 246, 0.3); color: #60a5fa; display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%;">📁 Choose Local Image</button>
                    <div style="text-align: center; color: rgba(255,255,255,0.3); font-size: 0.7rem; margin: 2px 0; font-family: sans-serif;">— OR —</div>
                    <input type="text" id="custom-bg-input" placeholder="Custom image URL..." style="width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; padding: 8px 10px; color: #fff; font-size: 0.8rem; outline: none; font-family: sans-serif;">
                    <button onclick="applyCustomBg()" style="width: 100%; background: #2563eb; border: none; border-radius: 6px; padding: 8px; color: #fff; font-size: 0.8rem; cursor: pointer; font-weight: 600; transition: background 0.2s; font-family: sans-serif;">Apply URL</button>
                </div>
            </div>
        </div>

        <div class="gateway-cockpit">
            <!-- Left Sidebar: Brand, Greeting & Live Telemetry -->
            <aside class="cockpit-sidebar">
                <div class="sidebar-top-row">
                    <div class="header-left" id="ci-logo-trigger" title="CI Vault Gateway" style="padding: 4px 6px; gap: 8px;">
                        <span class="ci-dot"></span>
                        <span class="ci-brand" style="font-size: 0.78rem; letter-spacing: 1.5px;">CENTRAL INTEL</span>
                    </div>
                    <button id="bg-change-btn" class="header-btn" title="Change Background" style="width: 32px; height: 32px; font-size: 0.95rem;">🖼️</button>
                </div>

                <div class="dash-container">
                    <h1 class="dash-title">Hello <span class="user-name"><?= $name ?></span></h1>
                    <div class="subtitle">Local Gateway • Secure Telemetry &amp; Daily Brief</div>
                </div>

                <div class="system-stats-card">
                    <div class="stats-col stats-brand">
                        <div class="stats-lbl">GATEWAY SERVICE</div>
                        <div class="stats-val">Central Intelligence</div>
                        <div class="stats-sub"><span class="pulse-dot"></span> LOCAL HOST ACTIVE</div>
                    </div>

                    <div class="stats-col">
                        <div class="stats-lbl">CPU UTILISED</div>
                        <div class="stats-val" id="stat-cpu-val">0.0%</div>
                        <div class="progress-bg">
                            <div class="progress-fg" id="stat-cpu-bar" style="width: 0%"></div>
                        </div>
                    </div>

                    <div class="stats-col">
                        <div class="stats-lbl">RAM UTILISED</div>
                        <div class="stats-val" id="stat-ram-val">0.0 GB / 0.0 GB</div>
                        <div class="progress-bg">
                            <div class="progress-fg" id="stat-ram-bar" style="width: 0%"></div>
                        </div>
                    </div>

                    <div class="stats-col">
                        <div class="stats-lbl">DISK ALLOCATION</div>
                        <div class="stats-val" id="stat-disk-val">0.0 GB / 0.0 GB</div>
                        <div class="progress-bg">
                            <div class="progress-fg" id="stat-disk-bar" style="width: 0%"></div>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Main Right Stage: Morning Press Hero Banner + Apps Grid -->
            <main class="cockpit-main">
                <section class="morning-press-hero" id="morning-press-hero" tabindex="0" aria-label="The Morning Press 4-Card Daily Edition">
                    <div class="mp-backdrop-layer active" id="mpBackdropA"></div>
                    <div class="mp-backdrop-layer" id="mpBackdropB"></div>
                    <div class="mp-gradient-overlay"></div>

                    <div class="mp-top-bar">
                        <div class="mp-brand-group">
                            <span class="mp-kicker">☕ THE MORNING PRESS</span>
                            <span class="mp-date-pill" id="mp-edition-label"><?= htmlspecialchars($morningPressEdition['edition_label'] ?? date('l, M j, Y')) ?></span>
                            <span class="mp-date-pill" id="mp-lock-pill" style="color: <?= empty($morningPressEdition['is_archive']) ? '#34d399' : '#fbbf24' ?>; border-color: <?= empty($morningPressEdition['is_archive']) ? 'rgba(16,185,129,0.35)' : 'rgba(245,158,11,0.35)' ?>;">
                                <?= empty($morningPressEdition['is_archive']) ? '🔒 24h Locked Edition' : '📦 Offline Archive' ?><?= !empty($morningPressEdition['groq_used']) ? ' • Groq Brief' : '' ?>
                            </span>
                        </div>
                        <div class="mp-nav-controls">
                            <span id="mp-counter" style="font-size: 0.76rem; color: #cbd5e1; font-family: monospace; margin-right: 4px;">1 / 5</span>
                            <button type="button" class="mp-nav-btn" id="mp-cycle-btn" onclick="toggleMorningPressAutoCycle()" title="Pause Auto-Cycle">⏸</button>
                            <button type="button" class="mp-nav-btn" onclick="stepMorningPress(-1)" title="Previous Card">←</button>
                            <button type="button" class="mp-nav-btn" onclick="stepMorningPress(1)" title="Next Card">→</button>
                        </div>
                    </div>

                    <div class="mp-stage" id="mp-stage"></div>

                    <div class="mp-bottom-bar">
                        <div class="mp-slot-tabs" id="mp-slot-tabs"></div>
                        <div class="mp-dots-container" id="mp-dots-container" aria-label="Slide indicators"></div>
                    </div>
                </section>

                <!-- Timio 48h Timeline Standard Mirror (Edited in Zwanane, non-intrusive ambient HUD) -->
                <div
                    id="gateway-timio-mirror"
                    data-timio-mirror
                    data-endpoint="/timio_api.php"
                    data-surface="Gateway"
                    data-initial="<?= htmlspecialchars(json_encode($timioMirrorInitial, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8') ?>"
                ></div>

        <!-- App Cards Grid -->
        <div class="cards">
            <!-- iLearn Unified Bridge (NoTak + Zwanane) -->
            <a href="/reader/" class="card" id="reader-card" style="border-color: rgba(16, 185, 129, 0.45); background: rgba(11, 20, 17, 0.88); box-shadow: 0 4px 20px rgba(16, 185, 129, 0.15);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #10b981;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                    </svg>
                </div>
                <h3 style="color: #34d399; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    iLearn Bridge
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4); font-weight: 700;">
                        <?= $reader_docs ?> DOCS
                    </span>
                </h3>
                <p>NoTak ⇄ Zwanane Read-Only Library</p>
            </a>

            <!-- Cannai • mRead (Grounded Groq Study Studio over iLearn JSONs) -->
            <a href="/mread/" class="card" id="mread-cannai-card" style="border-color: rgba(56, 189, 248, 0.48); background: rgba(10, 18, 28, 0.88); box-shadow: 0 4px 20px rgba(56, 189, 248, 0.16);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #34d399; font-size: 2rem; font-weight: 800;">
                    ⬡
                </div>
                <h3 style="color: #38bdf8; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    Cannai • mRead
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(56, 189, 248, 0.18); color: #7dd3fc; border: 1px solid rgba(56, 189, 248, 0.42); font-weight: 700;">
                        <?= $mread_docs ?: $reader_docs ?> DOCS • GROQ
                    </span>
                </h3>
                <p>iLearn JSON AI • Course Chat &amp; 5Q Quizzes</p>
            </a>

            <!-- QLibrary (Pirate Ship in the Night Immersive Book Sanctuary) -->
            <a href="/qlibrary/" class="card" id="qlibrary-gateway-card" style="border-color: rgba(229, 185, 110, 0.5); background: linear-gradient(155deg, rgba(8, 17, 32, 0.94), rgba(4, 9, 18, 0.96)); box-shadow: 0 4px 22px rgba(229, 185, 110, 0.16);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #e5b96e;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="5" r="2"></circle>
                        <path d="M12 7v14"></path>
                        <path d="M5 13c0 5 3.5 8 7 8s7-3 7-8"></path>
                        <path d="M3 13h4m10 0h4"></path>
                    </svg>
                </div>
                <h3 style="color: #f3d293; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    QLibrary
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(229, 185, 110, 0.18); color: #fde68a; border: 1px solid rgba(229, 185, 110, 0.44); font-weight: 700;">
                        <?= $qlib_volumes ?: $reader_docs ?> VOLUMES
                    </span>
                </h3>
                <p>Pirate Ship Sanctuary • Spreads, PDF &amp; TTS</p>
            </a>

            <!-- MSpin (Low-Latency Exam Drill & Step-by-Step Worked Solutions) -->
            <a href="/mspin/" class="card" id="mspin-gateway-card" style="border-color: rgba(56, 189, 248, 0.52); background: linear-gradient(155deg, rgba(10, 22, 36, 0.94), rgba(6, 12, 22, 0.96)); box-shadow: 0 4px 22px rgba(56, 189, 248, 0.16);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #38bdf8;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"></path>
                        <path d="M21 3v5h-5"></path>
                    </svg>
                </div>
                <h3 style="color: #7dd3fc; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    MSpin
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(56, 189, 248, 0.18); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.44); font-weight: 700;">
                        <?= $mspin_questions ?: 60 ?> EXAM Qs
                    </span>
                </h3>
                <p>SCS2203 • SCS2209 • SCS2210 • Worked Solutions &amp; APK</p>
            </a>

            <!-- mBoard (Diary Whiteboard + Zero-Latency Mobile Touch Slate) -->
            <a href="/mboard/" class="card" id="mboard-gateway-card" style="border-color: rgba(244, 211, 148, 0.52); background: linear-gradient(155deg, rgba(28, 24, 18, 0.94), rgba(14, 13, 12, 0.96)); box-shadow: 0 4px 22px rgba(244, 211, 148, 0.14);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #f6e7c8;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                    </svg>
                </div>
                <h3 style="color: #faf0dc; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    mBoard
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(52, 211, 153, 0.18); color: #6ee7b7; border: 1px solid rgba(52, 211, 153, 0.42); font-weight: 700;">
                        LIVE PAD • APK
                    </span>
                </h3>
                <p>Ruled Diary Canvas • Instant Phone Drawing Input</p>
            </a>

            <!-- NoTak StudyVault & Meditor -->
            <a href="/nserver/" class="card" id="notak-gateway-card" style="border-color: rgba(245, 158, 11, 0.45); background: rgba(22, 17, 10, 0.88); box-shadow: 0 4px 20px rgba(245, 158, 11, 0.14);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #fbbf24;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        <line x1="9" y1="7" x2="15" y2="7"></line>
                        <line x1="9" y1="11" x2="15" y2="11"></line>
                    </svg>
                </div>
                <h3 style="color: #fbbf24; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    NoTak
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); font-weight: 700;">
                        <?= $notak_docs ?> FILES
                    </span>
                </h3>
                <p>StudyVault &amp; Meditor Workspace</p>
            </a>

            <!-- MSpot Music -->
            <a href="/mspot/" class="card" id="mspot-card" style="border-color: rgba(236, 72, 153, 0.45); background: rgba(22, 11, 20, 0.88); box-shadow: 0 4px 20px rgba(236, 72, 153, 0.15);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #ec4899;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 18V5l12-2v13"></path>
                        <circle cx="6" cy="18" r="3"></circle>
                        <circle cx="18" cy="16" r="3"></circle>
                    </svg>
                </div>
                <h3 style="color: #f472b6; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    MSpot
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(236, 72, 153, 0.2); color: #f472b6; border: 1px solid rgba(236, 72, 153, 0.4); font-weight: 700;">
                        <?= $mspot_tracks ?> TRACKS
                    </span>
                </h3>
                <p>Personal Music Streamer</p>
            </a>

            <!-- MSpot Wrapped 2026 -->
            <a href="/mspot-wrapped/" class="card wrapped-gateway-card" id="mspot-wrapped-card">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <defs>
                            <linearGradient id="wrappedCardGrad" x1="0" y1="0" x2="24" y2="24" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#f472b6" />
                                <stop offset="50%" stop-color="#818cf8" />
                                <stop offset="100%" stop-color="#38bdf8" />
                            </linearGradient>
                        </defs>
                        <circle cx="12" cy="12" r="9.5" stroke="url(#wrappedCardGrad)" />
                        <circle cx="12" cy="12" r="3" stroke="url(#wrappedCardGrad)" />
                        <path d="M12 2.5a9.5 9.5 0 0 1 8.2 4.7" stroke="#fbbf24" />
                        <path d="M12 15v0" stroke="#ffffff" stroke-width="3" />
                    </svg>
                </div>
                <h3 style="display: flex; align-items: center; justify-content: center; gap: 6px; background: linear-gradient(90deg, #f9a8d4, #c4b5fd, #7dd3fc); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    MSpot Wrapped
                    <span style="font-size: 0.62rem; padding: 2px 7px; border-radius: 999px; background: linear-gradient(135deg, rgba(236, 72, 153, 0.28), rgba(56, 189, 248, 0.24)); color: #f8fafc; -webkit-text-fill-color: #f8fafc; border: 1px solid rgba(244, 114, 182, 0.55); font-weight: 800;">
                        <?= $wrapped_hours > 0 ? ('2026 • ' . $wrapped_hours . ' HRS') : '2026 RECAP' ?>
                    </span>
                </h3>
                <p>Your 2026 Music Story • MSpot, Okum &amp; Wakina</p>
            </a>

            <!-- Annual Report • SilverFox 2026 (SF26) -->
            <a href="/sf26/" class="card sf26-gateway-card" id="sf26-annual-report-card">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 32 32" fill="none">
                        <defs>
                            <linearGradient id="sf26CardGrad" x1="0" y1="0" x2="32" y2="32" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#f8fafc" />
                                <stop offset="50%" stop-color="#fbbf24" />
                                <stop offset="100%" stop-color="#34d399" />
                            </linearGradient>
                        </defs>
                        <polygon points="4,5 12,11 16,9 20,11 28,5 25,18 16,28 7,18" stroke="url(#sf26CardGrad)" stroke-width="2.1" fill="rgba(251, 191, 36, 0.12)" stroke-linejoin="round" />
                        <polyline points="12,11 16,22 20,11" stroke="#38bdf8" stroke-width="1.6" fill="none" />
                        <circle cx="12" cy="16" r="1.5" fill="#fde68a" />
                        <circle cx="20" cy="16" r="1.5" fill="#fde68a" />
                    </svg>
                </div>
                <h3 style="display: flex; align-items: center; justify-content: center; gap: 6px; background: linear-gradient(90deg, #f8fafc, #fde68a, #6ee7b7); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    Annual Report
                    <span style="font-size: 0.62rem; padding: 2px 7px; border-radius: 999px; background: linear-gradient(135deg, rgba(251, 191, 36, 0.28), rgba(16, 185, 129, 0.24)); color: #fef3c7; -webkit-text-fill-color: #fef3c7; border: 1px solid rgba(251, 191, 36, 0.6); font-weight: 800;">
                        <?= $sf26_loc_k > 0 ? ('SF26 • ' . $sf26_loc_k . 'K LOC') : 'SILVERFOX 2026' ?>
                    </span>
                </h3>
                <p>SilverFox 2026 • <?= $sf26_projects > 0 ? ($sf26_projects . ' Projects, ') : '' ?>Timelines &amp; MSpot OST</p>
            </a>

            <!-- MFlix Offline Cinema -->
            <a href="/mflix/" class="card" id="mflix-card" style="border-color: rgba(239, 68, 68, 0.45); background: rgba(25, 11, 14, 0.88); box-shadow: 0 4px 20px rgba(239, 68, 68, 0.15);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #ef4444;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="20" height="15" x="2" y="7" rx="2" ry="2"></rect>
                        <polyline points="17 2 12 7 7 2"></polyline>
                    </svg>
                </div>
                <h3 style="color: #f87171; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    MFlix
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); font-weight: 700;">
                        <?= $mflix_movies ?> TITLES
                    </span>
                </h3>
                <p>Offline Cinema & Media Library</p>
            </a>

            <!-- MShare AirDrop -->
            <a href="/mshare/" class="card" id="mshare-card" style="border-color: rgba(6, 182, 212, 0.45); background: rgba(10, 20, 25, 0.88); box-shadow: 0 4px 20px rgba(6, 182, 212, 0.15);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #06b6d4;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="18" cy="5" r="3"></circle>
                        <circle cx="6" cy="12" r="3"></circle>
                        <circle cx="18" cy="19" r="3"></circle>
                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                    </svg>
                </div>
                <h3 style="color: #22d3ee; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    MShare
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(6, 182, 212, 0.2); color: #22d3ee; border: 1px solid rgba(6, 182, 212, 0.4); font-weight: 700;">
                        AIRDROP
                    </span>
                </h3>
                <p>LAN Peer-to-Peer File Transfer</p>
            </a>

            <!-- Okum Notes & AI -->
            <a href="/okum/" class="card" id="okum-card" style="border-color: rgba(168, 85, 247, 0.45); background: rgba(18, 12, 28, 0.88); box-shadow: 0 4px 20px rgba(168, 85, 247, 0.15);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #a855f7;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                </div>
                <h3 style="color: #c084fc; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    Okum
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(168, 85, 247, 0.2); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.4); font-weight: 700;">
                        <?= $okum_notes ?> NOTES
                    </span>
                </h3>
                <p>Workspace & Knowledge Vault</p>
            </a>

            <!-- Wakina Write (Pi-First Notes Synced via iLearn) -->
            <a href="/reader/?origin=wakina_write" class="card" id="wakina-write-card" style="border-color: rgba(56, 189, 248, 0.48); background: rgba(10, 16, 30, 0.9); box-shadow: 0 4px 20px rgba(56, 189, 248, 0.16);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" width="38" height="38" fill="none">
                        <defs>
                            <linearGradient id="wkWriteCardG" x1="16" y1="20" x2="104" y2="96" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#38bdf8" />
                                <stop offset="100%" stop-color="#a855f7" />
                            </linearGradient>
                        </defs>
                        <path d="M 46 21 A 18 18 0 0 1 74 21" stroke="url(#wkWriteCardG)" stroke-width="3" stroke-linecap="round" opacity="0.72" />
                        <circle cx="60" cy="29" r="3.6" stroke="url(#wkWriteCardG)" stroke-width="3" />
                        <path d="M 30 34 L 38 61 M 90 34 L 82 61" stroke="url(#wkWriteCardG)" stroke-width="2.6" stroke-linecap="round" opacity="0.48" />
                        <path d="M 18 34 L 36 88 L 60 46 L 84 88 L 102 34" stroke="url(#wkWriteCardG)" stroke-width="6.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
                <h3 style="color: #38bdf8; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    Wakina Write
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(56, 189, 248, 0.18); color: #7dd3fc; border: 1px solid rgba(56, 189, 248, 0.42); font-weight: 700;">
                        <?= $wakina_write_notes ?> NOTES
                    </span>
                </h3>
                <p>Pi-First Notes • Synced via iLearn</p>
            </a>

            <!-- Wakina Edge Hub (Direct Pi Appliance Launcher) -->
            <a href="<?= htmlspecialchars($wakina_pi_url) ?>" target="<?= $wakina_pi_url === '/connect.php' ? '_self' : '_blank' ?>" rel="noopener" class="card" id="wakina-hub-card" style="border-color: rgba(168, 85, 247, 0.45); background: rgba(14, 14, 30, 0.9); box-shadow: 0 4px 20px rgba(168, 85, 247, 0.16);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" width="38" height="38" fill="none">
                        <defs>
                            <linearGradient id="wkHubCardG" x1="16" y1="20" x2="104" y2="96" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#38bdf8" />
                                <stop offset="100%" stop-color="#a855f7" />
                            </linearGradient>
                        </defs>
                        <path d="M 46 21 A 18 18 0 0 1 74 21" stroke="url(#wkHubCardG)" stroke-width="3" stroke-linecap="round" opacity="0.72" />
                        <circle cx="60" cy="29" r="3.6" stroke="url(#wkHubCardG)" stroke-width="3" />
                        <path d="M 30 34 L 38 61 M 90 34 L 82 61" stroke="url(#wkHubCardG)" stroke-width="2.6" stroke-linecap="round" opacity="0.48" />
                        <path d="M 18 34 L 36 88 L 60 46 L 84 88 L 102 34" stroke="url(#wkHubCardG)" stroke-width="6.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
                <h3 style="color: #c084fc; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    Wakina
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(168, 85, 247, 0.2); color: #e9d5ff; border: 1px solid rgba(168, 85, 247, 0.42); font-weight: 700;">
                        EDGE HUB
                    </span>
                </h3>
                <p>Write • Music BT3401 • Voice • IMX500</p>
            </a>

            <!-- MCR Core — Governed Multi-Agent Playground -->
            <a href="/mcrcore/" class="card" id="mcrcore-gateway-card" style="border-color: rgba(16, 185, 129, 0.48); background: rgba(9, 18, 28, 0.9); box-shadow: 0 4px 20px rgba(16, 185, 129, 0.16);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 36" width="38" height="38" fill="none">
                        <defs>
                            <linearGradient id="mcrGwGrad" x1="4" y1="4" x2="32" y2="32" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#38bdf8" />
                                <stop offset="100%" stop-color="#10b981" />
                            </linearGradient>
                        </defs>
                        <polygon points="18,3 31,10.5 31,25.5 18,33 5,25.5 5,10.5" stroke="url(#mcrGwGrad)" stroke-width="2.2" />
                        <circle cx="18" cy="18" r="4.5" stroke="url(#mcrGwGrad)" stroke-width="2.2" />
                        <line x1="18" y1="3" x2="18" y2="13.5" stroke="url(#mcrGwGrad)" stroke-width="1.8" opacity="0.72" />
                        <line x1="31" y1="25.5" x2="22" y2="20.2" stroke="url(#mcrGwGrad)" stroke-width="1.8" opacity="0.72" />
                        <line x1="5" y1="25.5" x2="14" y2="20.2" stroke="url(#mcrGwGrad)" stroke-width="1.8" opacity="0.72" />
                    </svg>
                </div>
                <h3 style="color: #34d399; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    MCR Core
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(16, 185, 129, 0.18); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.45); font-weight: 700;">
                        17 AGENTS
                    </span>
                </h3>
                <p>Agent Playground • Operations • Mailboxes</p>
            </a>

            <!-- MC Anim — 7-Agent Anime Command & Seagate Studio -->
            <a href="/mcanim/" class="card" id="mcanim-gateway-card" style="border-color: rgba(225, 29, 72, 0.52); background: linear-gradient(155deg, rgba(24, 10, 18, 0.94), rgba(10, 14, 26, 0.96)); box-shadow: 0 4px 22px rgba(225, 29, 72, 0.20);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 36" width="38" height="38" fill="none">
                        <defs>
                            <linearGradient id="mcAnimGrad" x1="4" y1="4" x2="32" y2="32" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#fb7185" />
                                <stop offset="55%" stop-color="#e11d48" />
                                <stop offset="100%" stop-color="#38bdf8" />
                            </linearGradient>
                        </defs>
                        <path d="M5 10.5h26M8.5 15h19M11.5 10.5V30M24.5 10.5V30M6.5 7.5c5 2 18 2 23 0" stroke="url(#mcAnimGrad)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                        <circle cx="18" cy="22.5" r="3" fill="rgba(225, 29, 72, 0.32)" stroke="#fb7185" stroke-width="1.8" />
                    </svg>
                </div>
                <h3 style="color: #fb7185; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    MC Anim
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(225, 29, 72, 0.20); color: #fda4af; border: 1px solid rgba(225, 29, 72, 0.50); font-weight: 700;">
                        <?= $mcanim_tracked > 0 ? ($mcanim_tracked . ' TRACKED') : '7 AGENTS' ?>
                    </span>
                </h3>
                <p>Anime Radar • Link Verifier • Seagate 8x</p>
            </a>

            <!-- Profile Manager — Public Identity & Accounts Studio -->
            <a href="/profile_manager/" class="card" id="profile-manager-gateway-card" style="border-color: rgba(56, 189, 248, 0.52); background: linear-gradient(155deg, rgba(9, 20, 34, 0.94), rgba(8, 13, 24, 0.96)); box-shadow: 0 4px 22px rgba(56, 189, 248, 0.18);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 36" width="38" height="38" fill="none">
                        <defs>
                            <linearGradient id="pmCardGrad" x1="4" y1="4" x2="32" y2="32" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#34d399" />
                                <stop offset="55%" stop-color="#38bdf8" />
                                <stop offset="100%" stop-color="#a78bfa" />
                            </linearGradient>
                        </defs>
                        <circle cx="18" cy="12.5" r="5" stroke="url(#pmCardGrad)" stroke-width="2.2" />
                        <path d="M8.5 29c1.8-4.8 5.4-7 9.5-7s7.7 2.2 9.5 7" stroke="url(#pmCardGrad)" stroke-width="2.2" stroke-linecap="round" />
                        <circle cx="29" cy="9" r="3" fill="rgba(52, 211, 153, 0.25)" stroke="#34d399" stroke-width="1.8" />
                        <circle cx="7" cy="9" r="2.5" fill="rgba(167, 139, 250, 0.25)" stroke="#a78bfa" stroke-width="1.6" />
                    </svg>
                </div>
                <h3 style="color: #7dd3fc; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    Profile Manager
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(56, 189, 248, 0.18); color: #6ee7b7; border: 1px solid rgba(52, 211, 153, 0.45); font-weight: 700;">
                        IDENTITY STUDIO
                    </span>
                </h3>
                <p>Public Profiles • Live Audit • @teqmaster27</p>
            </a>

            <!-- Mphathisi Autonomous Agent OS Card -->
            <a href="<?php echo htmlspecialchars($mphathisi_url); ?>" class="card" id="mphathisi-gateway-card" style="border-color: rgba(99, 102, 241, 0.45); background: rgba(11, 15, 25, 0.88); box-shadow: 0 4px 20px rgba(99, 102, 241, 0.15);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="38" height="38" fill="none">
                        <defs>
                            <linearGradient id="mphCardGradA" x1="30" y1="30" x2="170" y2="170" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#38bdf8" />
                                <stop offset="50%" stop-color="#6366f1" />
                                <stop offset="100%" stop-color="#a855f7" />
                            </linearGradient>
                            <linearGradient id="mphCardGradB" x1="170" y1="30" x2="40" y2="180" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#60a5fa" />
                                <stop offset="60%" stop-color="#4f46e5" />
                                <stop offset="100%" stop-color="#06b6d4" />
                            </linearGradient>
                            <radialGradient id="mphCardCoreGlow" cx="50%" cy="50%" r="50%">
                                <stop offset="0%" stop-color="#ffffff" />
                                <stop offset="40%" stop-color="#38bdf8" />
                                <stop offset="80%" stop-color="#6366f1" />
                                <stop offset="100%" stop-color="#4f46e5" stop-opacity="0" />
                            </radialGradient>
                            <filter id="mphCardGlow" x="-20%" y="-20%" width="140%" height="140%">
                                <feDropShadow dx="0" dy="0" stdDeviation="4" flood-color="#38bdf8" flood-opacity="0.7" />
                                <feDropShadow dx="0" dy="0" stdDeviation="8" flood-color="#6366f1" flood-opacity="0.4" />
                            </filter>
                        </defs>
                        <g filter="url(#mphCardGlow)">
                            <path d="M 46 36 L 40 148 L 86 126 L 68 82 Z" fill="rgba(99, 102, 241, 0.15)" stroke="url(#mphCardGradA)" stroke-width="7" stroke-linejoin="round" stroke-linecap="round" />
                            <line x1="46" y1="46" x2="168" y2="108" stroke="url(#mphCardGradB)" stroke-width="8.5" stroke-linecap="round" />
                            <path d="M 154 44 L 110 178" stroke="url(#mphCardGradA)" stroke-width="8" stroke-linecap="round" />
                            <path d="M 46 36 L 154 44 L 138 98" fill="none" stroke="url(#mphCardGradB)" stroke-width="6" stroke-linejoin="round" stroke-linecap="round" opacity="0.9" />
                            <circle cx="98" cy="98" r="9" fill="url(#mphCardCoreGlow)" />
                            <circle cx="98" cy="98" r="3.5" fill="#ffffff" />
                        </g>
                    </svg>
                </div>
                <h3 style="color: #a5b4fc; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    Mphathisi
                    <span style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: <?php echo $mphathisi_online ? 'rgba(16, 185, 129, 0.18)' : 'rgba(99, 102, 241, 0.2)'; ?>; color: <?php echo $mphathisi_online ? '#34d399' : '#a5b4fc'; ?>; border: 1px solid <?php echo $mphathisi_online ? 'rgba(16, 185, 129, 0.4)' : 'rgba(99, 102, 241, 0.3)'; ?>; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                        <span style="width: 5px; height: 5px; border-radius: 50%; background: <?php echo $mphathisi_online ? '#10b981' : '#6366f1'; ?>; box-shadow: 0 0 6px <?php echo $mphathisi_online ? '#10b981' : '#6366f1'; ?>;"></span>
                        <?php echo $mphathisi_online ? 'PORT 9292' : ':9292'; ?>
                    </span>
                </h3>
                <p>Autonomous Multi-Agent OS</p>
            </a>

            <!-- SoarT: The Cursed Voyage Card -->
            <a href="/soart/" class="card" id="soart-gateway-card" style="border-color: rgba(167, 139, 250, 0.52); background: linear-gradient(155deg, rgba(16, 14, 32, 0.94), rgba(6, 10, 22, 0.96)); box-shadow: 0 4px 22px rgba(167, 139, 250, 0.18);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="38" height="38" viewBox="0 0 32 32" fill="none">
                        <defs>
                            <linearGradient id="soartCardGrad" x1="0" y1="0" x2="32" y2="32" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#c4b5fd" />
                                <stop offset="55%" stop-color="#a78bfa" />
                                <stop offset="100%" stop-color="#fbbf24" />
                            </linearGradient>
                        </defs>
                        <circle cx="16" cy="16" r="12" stroke="url(#soartCardGrad)" stroke-width="1.8" stroke-dasharray="2.5 2" />
                        <circle cx="16" cy="16" r="8.5" stroke="rgba(196,181,253,0.45)" stroke-width="1.2" />
                        <polygon points="16,5.5 18.4,14.2 16,16 13.6,14.2" fill="#fbbf24" />
                        <polygon points="16,26.5 13.6,17.8 16,16 18.4,17.8" fill="#a78bfa" />
                        <circle cx="16" cy="16" r="1.8" fill="#fef3c7" />
                    </svg>
                </div>
                <h3 style="display: flex; align-items: center; justify-content: center; gap: 6px; background: linear-gradient(90deg, #ddd6fe, #a78bfa, #fde68a); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    SoarT
                    <span style="font-size: 0.62rem; padding: 2px 7px; border-radius: 999px; background: linear-gradient(135deg, rgba(167, 139, 250, 0.28), rgba(251, 191, 36, 0.22)); color: #f5f3ff; -webkit-text-fill-color: #f5f3ff; border: 1px solid rgba(167, 139, 250, 0.55); font-weight: 800;">
                        <?= $soart_day > 0 ? ('DAY ' . $soart_day . ' / 25') : 'CARYBRL' ?>
                    </span>
                </h3>
                <p>The Cursed Voyage • Ambient Sea &amp; Cabin</p>
            </a>

            <!-- Doflamingo Router Card -->
            <a href="http://192.168.0.1" target="_blank" rel="noopener" class="card" id="doflamingo-gateway-card" style="border-color: rgba(56, 189, 248, 0.4); background: rgba(10, 18, 28, 0.88); box-shadow: 0 4px 20px rgba(56, 189, 248, 0.12);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #38bdf8;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="14" width="20" height="8" rx="2"></rect>
                        <line x1="6" y1="18" x2="6.01" y2="18"></line>
                        <line x1="10" y1="18" x2="10.01" y2="18"></line>
                        <line x1="15" y1="6" x2="12" y2="14"></line>
                        <line x1="9" y1="6" x2="12" y2="14"></line>
                        <path d="M5 6a7 7 0 0 1 14 0"></path>
                    </svg>
                </div>
                <h3 style="color: #38bdf8; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    Doflamingo
                </h3>
                <p>Network Router Gateway</p>
            </a>

            <!-- Connect QR & Mobile Discovery Card -->
            <a href="connect.php" class="card" id="connect-gateway-card" style="border-color: rgba(16, 185, 129, 0.5); background: rgba(10, 24, 20, 0.88); box-shadow: 0 4px 22px rgba(16, 185, 129, 0.18);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #10b981;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                        <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                        <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                        <rect x="14" y="14" width="3" height="3"></rect>
                        <path d="M18 14h3v3"></path>
                        <path d="M14 18h3v3"></path>
                        <path d="M18 21h3"></path>
                    </svg>
                </div>
                <h3 style="color: #34d399; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    Connect
                    <span id="connect-card-badge" style="font-size: 0.62rem; padding: 2px 6px; border-radius: 4px; background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.45); font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                        <span style="width: 5px; height: 5px; border-radius: 50%; background: #10b981; box-shadow: 0 0 6px #10b981;"></span>
                        <span id="connect-card-badge-text">QR LIVE</span>
                    </span>
                </h3>
                <p id="connect-card-sub">Scan QR • Gateway &amp; Wakina</p>
            </a>

            <!-- Exit Gateway Card -->
            <a href="#" class="card" id="exit-gateway-btn" onclick="exitGateway(event)" style="border-color: rgba(239, 68, 68, 0.4); background: rgba(25, 10, 10, 0.88); box-shadow: 0 4px 20px rgba(239, 68, 68, 0.15);">
                <div class="icon" style="display: flex; justify-content: center; align-items: center; min-height: 42px; color: #f87171;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18.36 6.64a9 9 0 1 1-12.73 0"></path>
                        <line x1="12" y1="2" x2="12" y2="12"></line>
                    </svg>
                </div>
                <h3 style="color: #ef4444; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    Exit Gateway
                </h3>
                <p>Lock Session</p>
            </a>
        </div>
            </main><!-- /.cockpit-main -->
        </div><!-- /.gateway-cockpit -->
    </div>

    <!-- VAULT DOOR UI -->
    <div id="ci-admin-auth">
        <div class="admin-label">> CLEARANCE REQUIRED:</div>
        <input type="password" id="admin-pwd1" class="admin-input" autocomplete="off" spellcheck="false" placeholder="Vault Key">
        <input type="password" id="admin-pwd2" class="admin-input" autocomplete="off" spellcheck="false" placeholder="Temporal Key">
    </div>

    <script>
        // Pure Offline Background Theme Logic
        const BACKGROUNDS = {
            solid: '',
            nebula: 'radial-gradient(ellipse at bottom, #1b2735 0%, #090a0f 100%)',
            grid: 'radial-gradient(circle at 50% 50%, #0d1527 0%, #050505 100%)',
            fluid: 'linear-gradient(135deg, #091e3a 0%, #2f80ed 50%, #2d9ee0 100%)',
            matrix: 'linear-gradient(to bottom, #001508 0%, #000000 100%)'
        };

        function changeBg(key) {
            const bg = BACKGROUNDS[key];
            const overlay = document.getElementById('bg-overlay');
            if (bg) {
                overlay.style.background = bg;
                localStorage.setItem('mphatic_bg', key);
            } else {
                overlay.style.background = '#050505';
                localStorage.setItem('mphatic_bg', 'solid');
            }
            document.getElementById('bg-selector-modal').style.display = 'none';
        }

        function applyCustomBg() {
            const url = document.getElementById('custom-bg-input').value.trim();
            if (url) {
                const overlay = document.getElementById('bg-overlay');
                overlay.style.backgroundImage = `url('${url}')`;
                localStorage.setItem('mphatic_bg', url);
            }
            document.getElementById('bg-selector-modal').style.display = 'none';
        }

        function exitGateway(e) {
            if (e) e.preventDefault();
            if (confirm('Are you sure you want to sever connection and exit the system gateway?')) {
                let formData = new URLSearchParams();
                formData.append('action', 'exit');
                fetch('index.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData.toString()
                }).then(r => r.json()).then(res => {
                    if (res.status === 'success') {
                        location.reload();
                    } else {
                        alert('System gateway exit failed: ' + (res.message || 'Unknown database error'));
                    }
                }).catch(err => {
                    alert('Error severing connection: ' + err);
                });
            }
        }

        // Apply background on page load
        document.addEventListener('DOMContentLoaded', () => {
            const savedBg = localStorage.getItem('mphatic_bg');
            const overlay = document.getElementById('bg-overlay');
            if (savedBg && BACKGROUNDS[savedBg]) {
                overlay.style.background = BACKGROUNDS[savedBg];
            } else if (savedBg && savedBg.startsWith('data:')) {
                overlay.style.backgroundImage = `url('${savedBg}')`;
            } else {
                overlay.style.background = '#050505';
            }
            
            // File input listener for choosing local images
            const fileInput = document.getElementById('bg-file-input');
            if (fileInput) {
                fileInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(event) {
                            const dataUrl = event.target.result;
                            try {
                                overlay.style.backgroundImage = `url('${dataUrl}')`;
                                localStorage.setItem('mphatic_bg', dataUrl);
                                document.getElementById('bg-selector-modal').style.display = 'none';
                            } catch (err) {
                                alert('Image is too large. Please select a smaller file (under 4MB).');
                            }
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }
            

        });

        // Toggle bg selector modal
        const bgBtn = document.getElementById('bg-change-btn');
        if (bgBtn) {
            bgBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const modal = document.getElementById('bg-selector-modal');
                modal.style.display = modal.style.display === 'block' ? 'none' : 'block';
            });
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            const modal = document.getElementById('bg-selector-modal');
            if (modal && modal.style.display === 'block') {
                if (!modal.contains(e.target) && e.target !== bgBtn) {
                    modal.style.display = 'none';
                }
            }
        });



        // CI Vault Door trigger from Top Header "CI" logo
        const logoTrigger = document.getElementById('ci-logo-trigger');
        if (logoTrigger) {
            logoTrigger.addEventListener('click', () => {
                const modal = document.getElementById('ci-admin-auth');
                if (modal) {
                    modal.style.display = modal.style.display === 'flex' ? 'none' : 'flex';
                    if (modal.style.display === 'flex') {
                        document.getElementById('admin-pwd1').focus();
                    }
                }
            });
        }

        // Vault keys submission logic
        const pwd1 = document.getElementById('admin-pwd1');
        const pwd2 = document.getElementById('admin-pwd2');
        if (pwd1) {
            pwd1.addEventListener('input', function() {
                if (this.value.length === 16) {
                    pwd2.style.display = 'block';
                    pwd2.focus();
                } else {
                    pwd2.style.display = 'none';
                }
            });
            pwd2.addEventListener('keyup', function(e) {
                if (e.key === 'Enter') {
                    // Send vault request
                    let formData = new URLSearchParams();
                    formData.append('action', 'vault');
                    formData.append('pwd1', pwd1.value);
                    formData.append('pwd2', pwd2.value);
                    
                    fetch('index.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: formData.toString()
                    }).then(r=>r.json()).then(res => {
                        if (res.status === 'success') {
                            window.location.href = 'ci.php';
                        } else {
                            alert('[CI DENIED] Incorrect Clearance Keys.');
                            document.getElementById('ci-admin-auth').style.display = 'none';
                        }
                        pwd1.value = ''; pwd2.value = ''; pwd2.style.display = 'none';
                    });
                }
            });
        }

        // System stats overview fetching
        function updateDashboardStats() {
            fetch('index.php?action=stats')
                .then(r => r.json())
                .then(res => {
                    if (res.ok) {
                        // CPU
                        const cpuVal = document.getElementById('stat-cpu-val');
                        const cpuBar = document.getElementById('stat-cpu-bar');
                        if (cpuVal && cpuBar) {
                            cpuVal.innerText = res.cpu + '%';
                            cpuBar.style.width = res.cpu + '%';
                        }

                        // RAM
                        const ramVal = document.getElementById('stat-ram-val');
                        const ramBar = document.getElementById('stat-ram-bar');
                        if (ramVal && ramBar) {
                            ramVal.innerText = res.ram.used + ' GB / ' + res.ram.total + ' GB';
                            ramBar.style.width = res.ram.percent + '%';
                        }

                        // Disk
                        const diskVal = document.getElementById('stat-disk-val');
                        const diskBar = document.getElementById('stat-disk-bar');
                        if (diskVal && diskBar) {
                            diskVal.innerText = res.disk.used + ' GB / ' + res.disk.total + ' GB';
                            diskBar.style.width = res.disk.percent + '%';
                        }
                    }
                })
                .catch(err => console.error("Error loading dashboard stats:", err));
        }

        // Poll every 5 seconds
        setInterval(updateDashboardStats, 5000);
        updateDashboardStats();

        // ── REAL-TIME CONNECT CARD BADGE MONITOR (FULL PAGE AT /connect.php) ─
        let connectPollTimer = null;

        function fetchConnectStatus() {
            fetch('connect_api.php?pass=0', { cache: 'no-store' })
                .then(r => r.json())
                .then(data => {
                    if (!data || !data.success) return;
                    const piOnline = !!(data.master_pi && data.master_pi.online);
                    const badgeTxt = document.getElementById('connect-card-badge-text');
                    const cardSub = document.getElementById('connect-card-sub');
                    if (badgeTxt) {
                        badgeTxt.textContent = piOnline
                            ? `${data.online_count}/${data.total_count} + PI`
                            : `${data.online_count}/${data.total_count} LIVE`;
                    }
                    if (cardSub) {
                        if (data.lan_ip && piOnline) {
                            cardSub.textContent = `${data.lan_ip} • Pi ${data.master_pi.lan_ip}`;
                        } else if (data.lan_ip) {
                            cardSub.textContent = `${data.lan_ip} • mDNS • Cloud`;
                        } else {
                            cardSub.textContent = 'Wi-Fi Offline • Check Tunnel';
                        }
                    }
                })
                .catch(() => {});
        }

        // ── THE MORNING PRESS (MFLIX-STYLE SPOTLIGHT HERO + 5-CARD AUTO-CYCLING) ─
        function escapeConnectHtml(val) {
            return String(val ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }
        const MORNING_PRESS = <?= json_encode($morningPressEdition, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        const MP_AUTO_INTERVAL_MS = 5200;
        let mpSlideIndex = 0;
        let mpActiveLayerIsA = true;
        let mpTimer = null;
        let mpIsHoverPaused = false;
        let mpUserPaused = false;
        let mpTransitionSeq = 0;
        let mpStageSwapTimeout = null;
        let mpPreloaded = false;

        function getMorningPressSlides() {
            const cards = Array.isArray(MORNING_PRESS.cards) ? MORNING_PRESS.cards : [];
            const slides = cards.map(c => ({ kind: 'story', ...c }));
            const closing = MORNING_PRESS.closing_broadsheet || {
                slot: 5,
                id: 'study_bridge',
                column: 'The Closing Broadsheet',
                title: 'The Study Bridge',
                quote: 'Four stories from the wider world, and now the morning paper is folded. Your own pages are ready whenever you are.',
                primary_label: 'Open iLearn Bridge',
                primary_href: '/reader/',
                secondary_label: 'Open NoTak StudyVault',
                secondary_href: '/nserver/',
                image_url: '/state/press_media/card_5_bridge.svg',
            };
            slides.push({ kind: 'closing', ...closing });
            return slides;
        }

        function sanitizeBackdropUrl(raw) {
            const val = String(raw || '').trim();
            if (/^(\/state\/press_media\/|https?:\/\/)[A-Za-z0-9._~:/?#@!$&'()*+,;=%-]+$/.test(val)) {
                return val.replace(/"/g, '%22');
            }
            return '/state/press_media/card_5_bridge.svg';
        }

        function preloadMorningPressMedia() {
            if (mpPreloaded) return;
            mpPreloaded = true;
            const slides = getMorningPressSlides();
            slides.forEach(s => {
                if (s && s.image_url) {
                    const img = new Image();
                    img.src = sanitizeBackdropUrl(s.image_url);
                }
            });
        }

        function buildMorningPressStageHtml(cur) {
            if (cur.kind === 'closing') {
                return `
                    <div class="mp-closing-card">
                        <span class="mp-col-pill" style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4);">
                            📖 ${escapeConnectHtml(cur.column || 'The Closing Broadsheet')}
                        </span>
                        <div class="mp-closing-quote">“${escapeConnectHtml(cur.quote)}”</div>
                        <div class="mp-closing-actions">
                            <a href="${escapeConnectHtml(cur.primary_href || '/reader/')}" class="mp-read-link" style="background: rgba(16, 185, 129, 0.24); border-color: rgba(16, 185, 129, 0.5); color: #34d399;">
                                ${escapeConnectHtml(cur.primary_label || 'Open iLearn Bridge')} →
                            </a>
                            <a href="${escapeConnectHtml(cur.secondary_href || '/nserver/')}" class="mp-read-link" style="background: rgba(245, 158, 11, 0.18); border-color: rgba(245, 158, 11, 0.45); color: #fbbf24;">
                                ${escapeConnectHtml(cur.secondary_label || 'Open NoTak StudyVault')} →
                            </a>
                        </div>
                    </div>
                `;
            }

            const accent = cur.accent || '#38bdf8';
            const safeLink = (cur.link && /^https?:\/\//i.test(cur.link)) ? cur.link : '';
            return `
                <div class="mp-col-meta">
                    <span class="mp-col-pill" style="background: rgba(15, 23, 42, 0.72); color: ${escapeConnectHtml(accent)}; border: 1px solid rgba(255,255,255,0.16);">
                        ${escapeConnectHtml(cur.column || 'Daily Brief')}
                    </span>
                    <span style="font-size: 0.76rem; color: #cbd5e1; font-weight: 600;">
                        ${escapeConnectHtml(cur.source_name || '')}${cur.published ? ' • ' + escapeConnectHtml(String(cur.published).slice(0, 22)) : ''}
                    </span>
                </div>
                <h2 class="mp-headline">${escapeConnectHtml(cur.headline || 'Untitled Dispatch')}</h2>
                <p class="mp-brief">${escapeConnectHtml(cur.brief || '')}</p>
                <div class="mp-footer-row">
                    <div class="mp-takeaway">💡 ${escapeConnectHtml(cur.takeaway || '')}</div>
                    ${safeLink ? `<a href="${escapeConnectHtml(safeLink)}" target="_blank" rel="noopener noreferrer" class="mp-read-link">Read Source ↗</a>` : ''}
                </div>
            `;
        }

        function updateMorningPressBackdrop(backdropUrl, animate) {
            const layerA = document.getElementById('mpBackdropA');
            const layerB = document.getElementById('mpBackdropB');
            if (!layerA || !layerB) return;

            const safeUrl = sanitizeBackdropUrl(backdropUrl);
            const cssBg = `url("${safeUrl}")`;

            if (!animate) {
                layerA.style.backgroundImage = cssBg;
                layerA.classList.add('active');
                layerB.classList.remove('active');
                mpActiveLayerIsA = true;
                return;
            }

            const curLayer = mpActiveLayerIsA ? layerA : layerB;
            const nextLayer = mpActiveLayerIsA ? layerB : layerA;
            if (curLayer.style.backgroundImage === cssBg && curLayer.classList.contains('active')) {
                return;
            }
            nextLayer.style.backgroundImage = cssBg;
            void nextLayer.offsetWidth;
            nextLayer.classList.add('active');
            curLayer.classList.remove('active');
            mpActiveLayerIsA = !mpActiveLayerIsA;
        }

        function setMorningPressSlide(idx, userTriggered = true) {
            const slides = getMorningPressSlides();
            if (slides.length === 0) return;
            const target = ((idx % slides.length) + slides.length) % slides.length;
            const changed = target !== mpSlideIndex;
            mpSlideIndex = target;
            renderMorningPressHero(changed);
            if (userTriggered) {
                restartMorningPressTimer();
            }
        }

        function stepMorningPress(delta, userTriggered = true) {
            setMorningPressSlide(mpSlideIndex + delta, userTriggered);
        }

        function renderMorningPressHero(animate = false) {
            const stage = document.getElementById('mp-stage');
            const tabsEl = document.getElementById('mp-slot-tabs');
            const dotsEl = document.getElementById('mp-dots-container');
            const counter = document.getElementById('mp-counter');
            if (!stage || !tabsEl) return;

            preloadMorningPressMedia();
            const slides = getMorningPressSlides();
            const cur = slides[mpSlideIndex] || slides[0];
            if (!cur) return;

            if (counter) {
                counter.textContent = `${mpSlideIndex + 1} / ${slides.length}`;
            }

            updateMorningPressBackdrop(cur.image_url, animate);

            const html = buildMorningPressStageHtml(cur);
            if (mpStageSwapTimeout) {
                clearTimeout(mpStageSwapTimeout);
                mpStageSwapTimeout = null;
            }
            const seq = ++mpTransitionSeq;

            if (animate) {
                stage.style.opacity = '0';
                stage.style.transform = 'translateY(8px)';
                mpStageSwapTimeout = setTimeout(() => {
                    if (seq !== mpTransitionSeq) return;
                    stage.innerHTML = html;
                    void stage.offsetWidth;
                    stage.style.opacity = '1';
                    stage.style.transform = 'translateY(0)';
                }, 170);
            } else {
                stage.style.opacity = '1';
                stage.style.transform = 'translateY(0)';
                stage.innerHTML = html;
            }

            tabsEl.innerHTML = slides.map((s, i) => {
                const label = s.kind === 'closing' ? '5. Study Bridge' : `${i + 1}. ${s.column}`;
                return `<button type="button" class="mp-slot-tab ${i === mpSlideIndex ? 'active' : ''}" onclick="setMorningPressSlide(${i}, true)">${escapeConnectHtml(label)}</button>`;
            }).join('');

            if (dotsEl) {
                dotsEl.innerHTML = slides.map((s, i) => {
                    const label = s.kind === 'closing' ? 'Slide 5: Study Bridge' : `Slide ${i + 1}: ${s.column || 'Story'}`;
                    return `<button type="button" class="mp-dot ${i === mpSlideIndex ? 'active' : ''}" onclick="setMorningPressSlide(${i}, true)" title="${escapeConnectHtml(label)}" aria-label="${escapeConnectHtml(label)}"></button>`;
                }).join('');
            }
        }

        function stopMorningPressTimer() {
            if (mpTimer) {
                clearInterval(mpTimer);
                mpTimer = null;
            }
        }

        function startMorningPressTimer() {
            stopMorningPressTimer();
            if (mpUserPaused || mpIsHoverPaused) return;
            const slides = getMorningPressSlides();
            if (slides.length <= 1) return;
            mpTimer = setInterval(() => {
                if (document.visibilityState === 'hidden' || mpUserPaused || mpIsHoverPaused) return;
                stepMorningPress(1, false);
            }, MP_AUTO_INTERVAL_MS);
        }

        function restartMorningPressTimer() {
            stopMorningPressTimer();
            startMorningPressTimer();
        }

        function toggleMorningPressAutoCycle() {
            mpUserPaused = !mpUserPaused;
            const btn = document.getElementById('mp-cycle-btn');
            if (btn) {
                btn.textContent = mpUserPaused ? '▶' : '⏸';
                btn.title = mpUserPaused ? 'Resume Auto-Cycle' : 'Pause Auto-Cycle';
                btn.classList.toggle('paused', mpUserPaused);
            }
            if (mpUserPaused) {
                stopMorningPressTimer();
            } else {
                startMorningPressTimer();
            }
        }

        (function initMorningPressHero() {
            const hero = document.getElementById('morning-press-hero');
            if (!hero) return;
            let touchStartX = null;
            hero.addEventListener('touchstart', (e) => {
                if (e.touches && e.touches.length === 1) touchStartX = e.touches[0].clientX;
                mpIsHoverPaused = true;
                stopMorningPressTimer();
            }, { passive: true });
            hero.addEventListener('touchend', (e) => {
                mpIsHoverPaused = false;
                if (touchStartX !== null && e.changedTouches && e.changedTouches.length) {
                    const dx = e.changedTouches[0].clientX - touchStartX;
                    touchStartX = null;
                    if (Math.abs(dx) > 45) {
                        stepMorningPress(dx < 0 ? 1 : -1, true);
                        return;
                    }
                }
                startMorningPressTimer();
            }, { passive: true });

            hero.addEventListener('mouseenter', () => {
                mpIsHoverPaused = true;
                stopMorningPressTimer();
            });
            hero.addEventListener('mouseleave', () => {
                mpIsHoverPaused = false;
                startMorningPressTimer();
            });
            hero.addEventListener('focusin', () => {
                mpIsHoverPaused = true;
                stopMorningPressTimer();
            });
            hero.addEventListener('focusout', (e) => {
                if (!hero.contains(e.relatedTarget)) {
                    mpIsHoverPaused = false;
                    startMorningPressTimer();
                }
            });
            hero.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    stepMorningPress(1, true);
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    stepMorningPress(-1, true);
                }
            });

            renderMorningPressHero(false);
            startMorningPressTimer();
        })();

        fetchConnectStatus();
        connectPollTimer = setInterval(fetchConnectStatus, 8000);

        // Dynamic Host Resolution for Local Port Services
        (function() {
            const mphCard = document.getElementById('mphathisi-gateway-card');
            if (mphCard) {
                const currentHost = window.location.hostname || 'localhost';
                mphCard.href = window.location.protocol + '//' + currentHost + ':9292';
            }
        })();

        // Anti-Devtools
        let lastWidth = window.innerWidth;
        let lastHeight = window.innerHeight;
        window.addEventListener('resize', () => {
            if (Math.abs(window.innerWidth - lastWidth) > 200 || Math.abs(window.innerHeight - lastHeight) > 200) {
                console.warn("[CI] - Observation anomaly detected.");
            }
            lastWidth = window.innerWidth;
            lastHeight = window.innerHeight;
        });
    </script>
    <script src="/timio_strip.js?v=12" defer></script>
<?php else: ?>
    <!-- CHECKPOINT -->
    <div class="ci-badge">Central Intelligence</div>
    <script>const _CI_OVERRIDE_ENABLED = false;</script>
    <div id="ci-checkpoint">
        <div class="ci-title" id="ci-msg">
            <?= $status === 'warning' ? 'WARNING: UNRECOGNIZED TOKEN. 1 ATTEMPT REMAINING.' : 'SYSTEM IDENTITY CHECK' ?>
        </div>
        <div class="ci-input-group">
            <label class="ci-label">> ENTITY_NAME:</label>
            <input type="text" id="ci-name" class="ci-input" autocomplete="off" spellcheck="false">
        </div>
        <div class="ci-input-group">
            <label class="ci-label">> TOKEN_ID:</label>
            <input type="password" id="ci-token" class="ci-input" autocomplete="off">
        </div>
        <button class="ci-button" onclick="verifyToken()">Initiate Handshake</button>
    </div>
    
    <script>
        function verifyToken() {
            let name = document.getElementById('ci-name').value.trim();
            let token = document.getElementById('ci-token').value.trim();
            
            if (name === "" || token === "") return;
 
            let formData = new URLSearchParams();
            formData.append('action', 'handshake');
            formData.append('name', name);
            formData.append('token', token);

            fetch('index.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData.toString()
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'pit') {
                    location.reload(); // Reloads to show the pure pit HTML
                } else if (data.status === 'cleared') {
                    location.reload(); // Reloads to show dashboard
                } else {
                    // Warning state
                    document.body.className = 'warning';
                    document.getElementById('ci-msg').innerText = "WARNING: UNRECOGNIZED TOKEN. 1 ATTEMPT REMAINING.";
                    document.getElementById('ci-token').value = '';
                }
            });
        }
    </script>
<?php endif; ?>

</body>
</html>
