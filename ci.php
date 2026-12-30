<?php
if (session_status() === PHP_SESSION_NONE) {
    session_save_path('/tmp');
    session_start();
}
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

$DB_FILE = __DIR__ . '/ci.sqlite';
$db = new SQLite3($DB_FILE);
$db->busyTimeout(5000);

// Schema updates
$db->exec('CREATE TABLE IF NOT EXISTS config (key TEXT PRIMARY KEY, value TEXT)');
$db->exec("INSERT OR IGNORE INTO config (key, value) VALUES ('lockdown', '0')");
$db->exec("INSERT OR IGNORE INTO config (key, value) VALUES ('admin_ip', '')");

$db->exec('CREATE TABLE IF NOT EXISTS threats (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ip TEXT,
    threat_type TEXT,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP
)');

$db->exec('CREATE TABLE IF NOT EXISTS network_spikes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    bytes INTEGER,
    interface TEXT,
    severity TEXT,
    destinations TEXT
)');

if (empty($_SESSION['ci_admin'])) {
    http_response_code(403);
    die("<!DOCTYPE html><html><body style='background:black;color:red;font-family:monospace;text-align:center;padding-top:20%;font-size:2rem;'>UNAUTHORIZED ACCESS ATTEMPT LOGGED.</body></html>");
}



// Handle AJAX actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $target_ip = $_POST['ip'] ?? '';

    if ($action === 'get_spikes') {
        $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
        if ($page < 1) $page = 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $total = $db->querySingle("SELECT COUNT(*) FROM network_spikes");
        $total_pages = ceil($total / $limit);

        $stmt = $db->prepare("SELECT * FROM network_spikes ORDER BY timestamp DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', $limit, SQLITE3_INTEGER);
        $stmt->bindValue(':offset', $offset, SQLITE3_INTEGER);
        $res = $stmt->execute();

        $spikes = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $spikes[] = $row;
        }

        header('Content-Type: application/json');
        echo json_encode([
            'spikes' => $spikes,
            'total_pages' => $total_pages,
            'current_page' => $page
        ]);
        exit;
    }

    if ($action === 'get_state_logs') {
        $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
        if ($page < 1) $page = 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $state_db_file = '/var/www/html/state/state.db';
        $state_audits = [];
        $total_pages = 0;
        
        if (file_exists($state_db_file)) {
            try {
                $sdb = new SQLite3($state_db_file);
                $sdb->busyTimeout(5000);
                $total = $sdb->querySingle("SELECT COUNT(*) FROM sf_audit");
                $total_pages = ceil($total / $limit);

                $stmt = $sdb->prepare("SELECT * FROM sf_audit ORDER BY ts DESC LIMIT :limit OFFSET :offset");
                $stmt->bindValue(':limit', $limit, SQLITE3_INTEGER);
                $stmt->bindValue(':offset', $offset, SQLITE3_INTEGER);
                $res = $stmt->execute();

                if ($res) {
                    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
                        $state_audits[] = $row;
                    }
                }
            } catch(Exception $e) {}
        }

        header('Content-Type: application/json');
        echo json_encode([
            'logs' => $state_audits,
            'total_pages' => $total_pages,
            'current_page' => $page
        ]);
        exit;
    }

    if ($action === 'pardon' && $target_ip) {
        $stmt = $db->prepare("UPDATE devices SET strikes = 0, status = 'cleared' WHERE ip = :ip");
        $stmt->bindValue(':ip', $target_ip, SQLITE3_TEXT);
        $stmt->execute();
        echo json_encode(['status' => 'success']);
        exit;
    }
    
    if ($action === 'quarantine' && $target_ip) {
        $stmt = $db->prepare("UPDATE devices SET status = 'pit' WHERE ip = :ip");
        $stmt->bindValue(':ip', $target_ip, SQLITE3_TEXT);
        $stmt->execute();
        echo json_encode(['status' => 'success']);
        exit;
    }

    if ($action === 'toggle_lockdown') {
        $state = $_POST['state'] ?? '0';
        $db->exec("UPDATE config SET value = '$state' WHERE key = 'lockdown'");
        $db->exec("UPDATE config SET value = '{$_SERVER['REMOTE_ADDR']}' WHERE key = 'admin_ip'");
        echo json_encode(['status' => 'success']);
        exit;
    }

    if ($action === 'logout') {
        unset($_SESSION['ci_admin']);
        echo json_encode(['status' => 'success']);
        exit;
    }
}

// Fetch Census Data
$results = $db->query('SELECT * FROM devices ORDER BY last_seen DESC');
$devices = [];
while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
    $devices[] = $row;
}

// Fetch Lockdown state
$lockdown_res = $db->querySingle("SELECT value FROM config WHERE key = 'lockdown'");
$is_lockdown = ($lockdown_res === '1');

// Fetch Threats
$threat_res = $db->query('SELECT * FROM threats ORDER BY timestamp DESC LIMIT 5');
$threats = [];
while ($row = $threat_res->fetchArray(SQLITE3_ASSOC)) {
    $threats[] = $row;
}

// Helifar Telemetry
$memTotal = 0; $memFree = 0;
if (file_exists('/proc/meminfo')) {
    $meminfo = file_get_contents('/proc/meminfo');
    if (preg_match('/MemTotal:\s+(\d+) kB/', $meminfo, $mt)) $memTotal = round($mt[1]/1024);
    if (preg_match('/MemAvailable:\s+(\d+) kB/', $meminfo, $ma)) $memFree = round($ma[1]/1024);
}
$memUsed = $memTotal - $memFree;
$memPercent = $memTotal > 0 ? round(($memUsed / $memTotal) * 100) : 0;
$load = sys_getloadavg();
$cpuLoad = $load[0] ?? 0;
$cpuPercent = round($cpuLoad * 100);
if ($cpuPercent > 100) $cpuPercent = 100;
if ($cpuPercent < 0) $cpuPercent = 0;

// --- SERVICE PULSE ---
// Each entry: ['label', 'host', port, directory]
$SERVICES = [
    ['MShare',    '127.0.0.1', 80, 'mshare'],
    ['MFlix',     '127.0.0.1', 80, 'mflix'],
    ['MSpot',     '127.0.0.1', 80, 'mspot'],
    ['NoTak',     '127.0.0.1', 80, 'nserver'],
    ['Q-Library', '127.0.0.1', 80, 'qlibrary'],
    ['Bannai',    '127.0.0.1', 80, 'bannai'],
    ['Cannai',    '127.0.0.1', 80, 'cannai'],
    ['Apache',    '127.0.0.1', 80, ''],
];

function checkService(string $host, int $port, string $dir = ''): bool {
    if ($dir === '') {
        $fp = @fsockopen($host, $port, $errno, $errstr, 1);
        if ($fp) { fclose($fp); return true; }
        return false;
    }
    return is_dir('/var/www/html/' . $dir);
}

// Handle AJAX service pulse refresh
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'service_pulse') {
    global $SERVICES;
    $pulse = [];
    foreach ($SERVICES as [$label, $host, $port, $dir]) {
        $pulse[] = ['label' => $label, 'port' => $port, 'up' => checkService($host, $port, $dir)];
    }
    header('Content-Type: application/json');
    echo json_encode($pulse);
    exit;
}

$service_pulse = [];
foreach ($SERVICES as [$label, $host, $port, $dir]) {
    $service_pulse[] = ['label' => $label, 'port' => $port, 'up' => checkService($host, $port, $dir)];
}
$services_up   = count(array_filter($service_pulse, fn($s) => $s['up']));
$services_down = count($service_pulse) - $services_up;

// Fetch State Audit Data is now handled via paginated AJAX
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CI | Nexus</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            background: #000; 
            color: #0f0; 
            font-family: 'Courier New', Courier, monospace; 
            overflow-x: hidden;
            background-image: 
                linear-gradient(rgba(0, 255, 0, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0, 255, 0, 0.03) 1px, transparent 1px);
            background-size: 20px 20px;
        }

        /* CRT Screen Scanline effect */
        body::after {
            content: " ";
            display: block;
            position: fixed;
            top: 0; left: 0; bottom: 0; right: 0;
            background: linear-gradient(rgba(18, 16, 16, 0) 50%, rgba(0, 0, 0, 0.15) 50%);
            z-index: 9999;
            background-size: 100% 4px;
            pointer-events: none;
            opacity: 0.8;
        }

        .container { padding: 2rem; max-width: 1200px; margin: 0 auto; }

        header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 2px solid #0f0;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
            text-shadow: 0 0 5px #0f0;
        }

        .title h1 { font-size: 2rem; text-transform: uppercase; letter-spacing: 2px; }
        .title p { font-size: 0.9rem; opacity: 0.8; margin-top: 5px; }
        
        .header-actions button, .btn-action, .btn-pulse-refresh, .pagination-btn, .pagination-btn-orange, .overview-grid button {
            background: transparent;
            border: 1px solid #0f0;
            color: #0f0;
            padding: 5px 15px;
            cursor: pointer;
            font-family: inherit;
            text-transform: uppercase;
            transition: all 0.2s;
        }
        .header-actions button:hover, .btn-action:hover, .btn-pulse-refresh:hover, .pagination-btn:hover:not(:disabled), .overview-grid button:hover {
            background: #0f0;
            color: #000;
            box-shadow: 0 0 10px #0f0;
        }
        .header-actions button {
            margin-left: 10px;
        }

        .btn-danger {
            border-color: #f00 !important;
            color: #f00 !important;
        }
        .btn-danger:hover {
            background: #f00 !important;
            color: #000 !important;
            box-shadow: 0 0 10px #f00 !important;
        }

        .hamburger { font-size: 1.5rem; cursor: pointer; color: #0f0; margin-right: 15px; }
        .menu { display: none; position: absolute; top: 70px; left: 20px; background: rgba(0,20,0,0.95); border: 1px solid #0f0; padding: 10px; box-shadow: 0 0 15px rgba(0,255,0,0.5); z-index: 1000; flex-direction: column; gap: 10px; }
        .menu-item { cursor: pointer; padding: 5px 10px; font-weight: bold; text-transform: uppercase; }
        .menu-item:hover, .menu-item.active { background: #0f0; color: #000; }
        .view-section { display: none; }
        .view-section.active { display: block; }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 3fr;
            gap: 2rem;
        }

        .panel {
            border: 1px solid rgba(0, 255, 0, 0.3);
            background: rgba(0, 20, 0, 0.6);
            padding: 1.5rem;
            box-shadow: 0 0 15px rgba(0,255,0,0.05);
        }

        .panel-title {
            font-size: 1.1rem;
            border-bottom: 1px solid rgba(0, 255, 0, 0.3);
            padding-bottom: 0.5rem;
            margin-bottom: 1rem;
            text-transform: uppercase;
        }

        /* Stats Panel */
        .stat-row { display: flex; justify-content: space-between; margin-bottom: 0.8rem; font-size: 0.9rem; }
        .stat-val { font-weight: bold; }

        /* Table */
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid rgba(0,255,0,0.1); }
        th { color: rgba(0,255,0,0.6); font-weight: normal; text-transform: uppercase; }
        
        .status-cleared { color: #0f0; text-shadow: 0 0 5px #0f0; }
        .status-pit { color: #f00; text-shadow: 0 0 5px #f00; }
        .status-warning { color: #f90; text-shadow: 0 0 5px #f90; }
        .status-unknown { color: #888; }

        .threat-feed { height: 150px; overflow-y: auto; font-size: 0.85rem; color: #f90; margin-top: 2rem;}
        .threat-item { margin-bottom: 5px; }

        /* Service Pulse Panel */
        .pulse-panel { margin-top: 1.5rem; }
        .pulse-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 7px 0;
            border-bottom: 1px solid rgba(0,255,0,0.08);
            font-size: 0.88rem;
        }
        .pulse-row:last-child { border-bottom: none; }
        .pulse-label { display: flex; align-items: center; gap: 8px; }
        .pulse-dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            flex-shrink: 0;
            box-shadow: 0 0 6px currentColor;
        }
        .pulse-dot.up   { background: #0f0; color: #0f0; animation: pulseGlow 2s ease-in-out infinite; }
        .pulse-dot.down { background: #f00; color: #f00; }
        @keyframes pulseGlow {
            0%,100% { box-shadow: 0 0 4px #0f0; }
            50%      { box-shadow: 0 0 12px #0f0, 0 0 20px rgba(0,255,0,0.4); }
        }
        .pulse-badge {
            font-size: 0.72rem;
            padding: 2px 6px;
            border-radius: 3px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: bold;
        }
        .pulse-badge.up   { background: rgba(0,255,0,0.12); color: #0f0; border: 1px solid rgba(0,255,0,0.3); }
        .pulse-badge.down { background: rgba(255,0,0,0.12); color: #f00; border: 1px solid rgba(255,0,0,0.3); }
        .pulse-port { color: rgba(0,255,0,0.4); font-size: 0.75rem; }
        .pulse-summary { 
            display: flex; gap: 10px; margin-bottom: 0.8rem; 
            font-size: 0.8rem; padding-bottom: 0.6rem;
            border-bottom: 1px dashed rgba(0,255,0,0.25);
        }
        .pulse-summary span { opacity: 0.9; }

        /* Service Pulse dedicated view */
        .pulse-view-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1rem;
            margin-top: 0.5rem;
        }
        .pulse-card {
            border: 1px solid rgba(0,255,0,0.2);
            background: rgba(0,20,0,0.5);
            padding: 1.2rem;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .pulse-card.down { border-color: rgba(255,0,0,0.3); background: rgba(20,0,0,0.5); }
        .pulse-card-name { font-size: 1rem; font-weight: bold; letter-spacing: 1px; }
        .pulse-card.down .pulse-card-name { color: #f00; text-shadow: 0 0 5px #f00; }
        .pulse-card-port { color: rgba(0,255,0,0.4); font-size: 0.8rem; }
        .pulse-card.down .pulse-card-port { color: rgba(255,0,0,0.4); }
        .pulse-card-status { font-size: 0.85rem; display: flex; align-items: center; gap: 8px; }

        .glitch { animation: glitch 3s infinite; }
        @keyframes glitch {
            0% { opacity: 1; }
            95% { opacity: 1; }
            96% { opacity: 0; }
            97% { opacity: 1; }
            100% { opacity: 1; }
        }

        /* Network severity styles */
        .sev-mild { color: #0f0; text-shadow: 0 0 5px #0f0; font-weight: bold; }
        .sev-medium { color: #ff0; text-shadow: 0 0 5px #ff0; font-weight: bold; }
        .sev-high { color: #f90; text-shadow: 0 0 5px #f90; font-weight: bold; }
        .sev-critical { color: #f00; text-shadow: 0 0 5px #f00; font-weight: bold; }
        .sev-extreme { color: #d000ff; text-shadow: 0 0 8px #d000ff; font-weight: bold; animation: extremePulse 1.5s infinite; }
        
        @keyframes extremePulse {
            0%, 100% { opacity: 1; text-shadow: 0 0 5px #d000ff; }
            50% { opacity: 0.6; text-shadow: 0 0 15px #d000ff, 0 0 25px #d000ff; }
        }

        .pagination-btn:disabled {
            opacity: 0.3;
            cursor: not-allowed;
            border-color: rgba(0, 255, 0, 0.1);
        }
        .pagination-current {
            padding: 3px 8px;
            border: 1px solid #0f0;
            background: #0f0;
            color: #000;
            font-weight: bold;
        }

        .pagination-btn-orange {
            border-color: rgba(201, 149, 26, 0.4);
            color: #c9951a;
        }
        .pagination-btn-orange:hover:not(:disabled) {
            background: #c9951a;
            color: #000;
        }
        .pagination-btn-orange:disabled {
            opacity: 0.3;
            cursor: not-allowed;
            border-color: rgba(201, 149, 26, 0.1);
        }

        /* Modern Progress Bars in terminal style */
        .progress-bar-container {
            width: 100%;
            height: 10px;
            background: transparent;
            margin: 5px 0 12px;
            border: 1px solid #0f0;
            overflow: hidden;
        }
        .progress-bar-fill {
            height: 100%;
            background: #0f0;
            width: 0%;
        }

        /* Custom scrollbars */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #000; }
        ::-webkit-scrollbar-thumb { background: rgba(0, 255, 0, 0.3); border: 1px solid #0f0; }
        ::-webkit-scrollbar-thumb:hover { background: #0f0; }
    </style>
</head>
<body>

<div class="container">
    <header>
        <div style="display:flex; align-items:center;">
            <div class="hamburger" onclick="document.getElementById('side-menu').style.display = document.getElementById('side-menu').style.display === 'flex' ? 'none' : 'flex'">☰</div>
            <div class="menu" id="side-menu">
                <div class="menu-item active menu-item-overview" onclick="switchView('overview', this)">OVERVIEW</div>
                <div class="menu-item menu-item-nexus" onclick="switchView('nexus', this)">NEXUS CENSUS</div>
                <div class="menu-item menu-item-network" onclick="switchView('network', this); loadSpikes(1);">NETWORK MONITOR</div>
                <div class="menu-item menu-item-state" onclick="switchView('state', this); loadStateLogs(1);">STATE MONITOR</div>
                <div class="menu-item menu-item-pulse" onclick="switchView('pulse', this)">SERVICE PULSE</div>
                <div class="menu-item menu-item-bannai" onclick="switchView('bannai', this); loadBannaiStats();">BANNAI MONITOR</div>
                <div class="menu-item menu-item-cannai" onclick="switchView('cannai', this); loadCannaiStats();">CANNAI MONITOR</div>
                <hr style="border-color: rgba(0, 255, 0, 0.2); margin: 5px 0;">
                <div class="menu-item" onclick="location.href='index.php'">PORTAL INDEX</div>
            </div>
            <div class="title" onclick="switchView('overview', document.querySelector('.menu-item-overview'))" style="cursor: pointer;">
                <h1 class="glitch">Central Intelligence</h1>
                <p>Nexus Global Administration Node</p>
            </div>
        </div>
        <div class="header-actions">
            <?php if ($is_lockdown): ?>
                <button onclick="toggleLockdown(0)" style="background:#f00; color:#000; border-color:#f00; box-shadow: 0 0 15px #f00;">DEFCON 1 ACTIVE - DISABLE</button>
            <?php else: ?>
                <button onclick="toggleLockdown(1)" class="btn-danger">INITIATE LOCKDOWN</button>
            <?php endif; ?>
            <button onclick="location.href='index.php'" style="margin-left: 10px;">Return to Portal</button>
            <button onclick="logout()" style="margin-left: 10px;">Terminate Session</button>
        </div>
    </header>

    <div class="dashboard-grid">
        <!-- Sidebar Stats -->
        <div class="sidebar">
            <div class="panel">
                <div class="panel-title">System Status</div>
                <div class="stat-row">
                    <span>SHIELD STATUS</span>
                    <span class="stat-val status-cleared">ONLINE</span>
                </div>
                <div class="stat-row">
                    <span>ACTIVE DEVICES</span>
                    <span class="stat-val"><?= count($devices) ?></span>
                </div>
                <div class="stat-row">
                    <span>THREATS IN PIT</span>
                    <span class="stat-val status-pit">
                        <?= count(array_filter($devices, fn($d) => $d['status'] === 'pit')) ?>
                    </span>
                </div>
                <div class="stat-row" style="margin-top:1.2rem; border-top:1px dashed rgba(0, 230, 118, 0.15); padding-top:1rem; margin-bottom: 0.2rem;">
                    <span>SERVER CPU</span>
                    <span class="stat-val"><?= $cpuPercent ?>%</span>
                </div>
                <div class="progress-bar-container">
                    <div class="progress-bar-fill" style="width: <?= $cpuPercent ?>%; <?php if ($cpuPercent > 80) echo 'background:var(--accent-red); box-shadow: 0 0 8px var(--accent-red);'; elseif ($cpuPercent > 50) echo 'background:var(--accent-amber); box-shadow: 0 0 8px var(--accent-amber);'; ?>"></div>
                </div>

                <div class="stat-row" style="margin-bottom: 0.2rem;">
                    <span>SERVER RAM</span>
                    <span class="stat-val"><?= $memPercent ?>% (<?= $memUsed ?>MB/<?= $memTotal ?>MB)</span>
                </div>
                <div class="progress-bar-container">
                    <div class="progress-bar-fill" style="width: <?= $memPercent ?>%; <?php if ($memPercent > 80) echo 'background:var(--accent-red); box-shadow: 0 0 8px var(--accent-red);'; elseif ($memPercent > 50) echo 'background:var(--accent-amber); box-shadow: 0 0 8px var(--accent-amber);'; ?>"></div>
                </div>

                <div class="stat-row">
                    <span>NEXUS TIME</span>
                    <span class="stat-val" id="clock">00:00:00</span>
                </div>
            </div>

            <!-- Service Pulse Sidebar Panel -->
            <div class="panel pulse-panel" id="sidebar-pulse">
                <div class="panel-title" style="display:flex; align-items:center; justify-content:space-between;">
                    <span>Service Pulse</span>
                    <button class="btn-pulse-refresh" id="pulse-refresh-btn" onclick="refreshPulse()">⟳ Refresh</button>
                </div>
                <div class="pulse-summary">
                    <span style="color:var(--accent-green);">▲ <?= $services_up ?> UP</span>
                    <span style="color:<?= $services_down > 0 ? 'var(--accent-red)' : 'var(--text-secondary)'; ?>;">▼ <?= $services_down ?> DOWN</span>
                </div>
                <div id="pulse-rows">
                <?php foreach ($service_pulse as $svc): ?>
                    <div class="pulse-row" data-svc="<?= htmlspecialchars($svc['label']) ?>">
                        <div class="pulse-label">
                            <span class="pulse-dot <?= $svc['up'] ? 'up' : 'down' ?>"></span>
                            <span><?= htmlspecialchars($svc['label']) ?></span>
                            <span class="pulse-port">:<?= $svc['port'] ?></span>
                        </div>
                        <span class="pulse-badge <?= $svc['up'] ? 'up' : 'down' ?>"><?= $svc['up'] ? 'ONLINE' : 'DOWN' ?></span>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>

            <div class="panel threat-feed" id="live-feed">
                <div class="panel-title" style="color: #f90; border-color: #f90;">Live Intercepts</div>
                <?php if (empty($threats)): ?>
                    <div class="threat-item">> Scanning perimeter...</div>
                    <div class="threat-item">> No active anomalies detected.</div>
                <?php else: ?>
                    <?php foreach ($threats as $t): ?>
                        <div class="threat-item">> [<?= htmlspecialchars($t['timestamp']) ?>] THREAT NEUTRALIZED: <?= htmlspecialchars($t['ip']) ?> attempted to access <?= htmlspecialchars($t['threat_type']) ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Main Content Area -->
        <div>
            <!-- Overview Dashboard landing page -->
            <div id="view-overview" class="view-section active panel">
                <div class="panel-title">Nexus Telemetry Overview</div>
                <p style="margin-bottom: 2rem; opacity: 0.8; font-size: 0.9rem;">
                    Welcome to the Central Intelligence security perimeter. Direct access modules below:
                </p>
                
                <div class="overview-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                    
                    <!-- Card 1: Nexus Census -->
                    <div class="panel" style="border-color: rgba(0, 255, 0, 0.4); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="panel-title" style="border-bottom: 1px dashed rgba(0,255,0,0.3); font-size: 1.05rem; color: #0f0;">[01] Nexus Census</div>
                            <div class="stat-row"><span>SHIELD STATUS</span><span class="status-cleared">ONLINE</span></div>
                            <div class="stat-row"><span>TOTAL DEVICES</span><span><?= count($devices) ?></span></div>
                            <div class="stat-row"><span>QUARANTINES</span><span class="status-pit"><?= count(array_filter($devices, fn($d) => $d['status'] === 'pit')) ?></span></div>
                        </div>
                        <button onclick="switchView('nexus', document.querySelector('.menu-item-nexus'))" style="margin-top: 1.5rem; width: 100%; text-align: center;">ACCESS CENSUS</button>
                    </div>

                    <!-- Card 2: Network Monitor -->
                    <div class="panel" style="border-color: rgba(0, 255, 0, 0.4); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="panel-title" style="border-bottom: 1px dashed rgba(0,255,0,0.3); font-size: 1.05rem; color: #0f0;">[02] Traffic Interceptor</div>
                            <p style="font-size: 0.85rem; line-height: 1.4; opacity: 0.9; margin-bottom: 1rem;">Spike scanner capturing traffic flows exceeding 10MB across network interfaces.</p>
                        </div>
                        <button onclick="switchView('network', document.querySelector('.menu-item-network')); loadSpikes(1);" style="margin-top: 1.5rem; width: 100%; text-align: center;">ANALYZE TRAFFIC</button>
                    </div>

                    <!-- Card 3: Silver Fox State -->
                    <div class="panel" style="border-color: rgba(0, 255, 0, 0.4); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="panel-title" style="border-bottom: 1px dashed rgba(0,255,0,0.3); font-size: 1.05rem; color: #0f0;">[03] Silver Fox State</div>
                            <p style="font-size: 0.85rem; line-height: 1.4; opacity: 0.9; margin-bottom: 1rem;">Vault audit logs, state locks, database mutations, and administrative logins.</p>
                        </div>
                        <button onclick="switchView('state', document.querySelector('.menu-item-state')); loadStateLogs(1);" style="margin-top: 1.5rem; width: 100%; text-align: center;">AUDIT STATE LOGS</button>
                    </div>

                    <!-- Card 4: Service Pulse -->
                    <div class="panel" style="border-color: rgba(0, 255, 0, 0.4); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="panel-title" style="border-bottom: 1px dashed rgba(0,255,0,0.3); font-size: 1.05rem; color: #0f0;">[04] Service Pulse</div>
                            <div class="stat-row"><span>ACTIVE COMPUTE</span><span style="color:#0f0;">▲ <?= $services_up ?> UP</span></div>
                            <div class="stat-row"><span>DOWN NODES</span><span style="color:<?= $services_down > 0 ? '#f00' : '#888'; ?>;">▼ <?= $services_down ?> DOWN</span></div>
                        </div>
                        <button onclick="switchView('pulse', document.querySelector('.menu-item-pulse'))" style="margin-top: 1.5rem; width: 100%; text-align: center;">MONITOR SERVICES</button>
                    </div>

                    <!-- Card 5: Bannai AI Telemetry -->
                    <div class="panel" style="border-color: rgba(0, 255, 0, 0.4); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="panel-title" style="border-bottom: 1px dashed rgba(0,255,0,0.3); font-size: 1.05rem; color: #0f0;">[05] Bannai Private AI</div>
                            <p style="font-size: 0.85rem; line-height: 1.4; opacity: 0.9; margin-bottom: 1rem;">Ollama local daemon and compute runner usage. Dynamic model load/unload controller.</p>
                        </div>
                        <button onclick="switchView('bannai', document.querySelector('.menu-item-bannai')); loadBannaiStats();" style="margin-top: 1.5rem; width: 100%; text-align: center;">MANAGE LOCAL AI</button>
                    </div>

                    <!-- Card 6: Cannai AI Telemetry -->
                    <div class="panel" style="border-color: rgba(0, 255, 0, 0.4); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div class="panel-title" style="border-bottom: 1px dashed rgba(0,255,0,0.3); font-size: 1.05rem; color: #0f0;">[06] Cannai Cloud AI</div>
                            <p style="font-size: 0.85rem; line-height: 1.4; opacity: 0.9; margin-bottom: 1rem;">Groq cloud LPU API telemetry and connectivity status. Always-warm models view.</p>
                        </div>
                        <button onclick="switchView('cannai', document.querySelector('.menu-item-cannai')); loadCannaiStats();" style="margin-top: 1.5rem; width: 100%; text-align: center;">MANAGE CLOUD AI</button>
                    </div>

                </div>
            </div>

            <!-- Main Census View -->
            <div id="view-nexus" class="view-section panel">
            <div class="panel-title">Entity Census</div>
            <table>
                <thead>
                    <tr>
                        <th>IP Address</th>
                        <th>Entity Name</th>
                        <th>Status</th>
                        <th>Strikes</th>
                        <th>Last Seen</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($devices as $dev): ?>
                    <tr>
                        <td><?= htmlspecialchars($dev['ip']) ?></td>
                        <td><?= htmlspecialchars($dev['name']) ?: 'Unknown' ?></td>
                        <td class="status-<?= htmlspecialchars($dev['status']) ?>">
                            <?= strtoupper(htmlspecialchars($dev['status'])) ?>
                        </td>
                        <td><?= (int)$dev['strikes'] ?></td>
                        <td><?= htmlspecialchars($dev['last_seen']) ?></td>
                        <td>
                            <?php if ($dev['status'] === 'pit' || $dev['strikes'] > 0 || $dev['status'] === 'warning'): ?>
                                <button class="btn-action" onclick="action('pardon', '<?= $dev['ip'] ?>')">PARDON</button>
                            <?php endif; ?>
                            
                            <?php if ($dev['status'] !== 'pit'): ?>
                                <button class="btn-action btn-danger" onclick="action('quarantine', '<?= $dev['ip'] ?>')">QUARANTINE</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <!-- Service Pulse Full View -->
            <div id="view-pulse" class="view-section panel">
                <div class="panel-title" style="display:flex; align-items:center; justify-content:space-between;">
                    <span>Service Pulse — Ecosystem Health Check</span>
                    <button class="btn-pulse-refresh" id="pulse-refresh-btn2" onclick="refreshPulse()">⟳ Refresh All</button>
                </div>
                <div class="pulse-summary" style="margin-bottom:1rem;">
                    <span style="color:var(--accent-green);">▲ <?= $services_up ?> ONLINE</span>
                    <span style="color:<?= $services_down > 0 ? 'var(--accent-red)' : 'var(--text-secondary)'; ?>;">▼ <?= $services_down ?> OFFLINE</span>
                    <span style="color:rgba(0,230,118,0.4); margin-left:auto; font-size:0.75rem;">Last checked: <span id="pulse-ts"><?= date('H:i:s') ?></span></span>
                </div>
                <div class="pulse-view-grid" id="pulse-cards">
                <?php foreach ($service_pulse as $svc): ?>
                    <div class="pulse-card <?= $svc['up'] ? '' : 'down' ?>" data-svc="<?= htmlspecialchars($svc['label']) ?>">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <span class="pulse-dot <?= $svc['up'] ? 'up' : 'down' ?>"></span>
                            <span class="pulse-card-name"><?= htmlspecialchars($svc['label']) ?></span>
                        </div>
                        <div class="pulse-card-port">127.0.0.1:<?= $svc['port'] ?></div>
                        <div class="pulse-card-status">
                            <span class="pulse-badge <?= $svc['up'] ? 'up' : 'down' ?>"><?= $svc['up'] ? 'ONLINE' : 'OFFLINE' ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>

            <!-- State Monitor View -->
            <div id="view-state" class="view-section panel" style="border-color:var(--accent-amber);">
                <div class="panel-title" style="color:var(--accent-amber); border-color:rgba(255,179,0,0.15);">Silver Fox State Monitor</div>
                <table style="border-collapse:collapse; width:100%;">
                    <thead>
                        <tr>
                            <th style="color:var(--accent-amber);">Timestamp</th>
                            <th style="color:var(--accent-amber);">Action</th>
                            <th style="color:var(--accent-amber);">Entity</th>
                            <th style="color:var(--accent-amber);">IP Address</th>
                            <th style="color:var(--accent-amber);">Note</th>
                        </tr>
                    </thead>
                    <tbody id="state-table-body">
                        <!-- State logs loaded via AJAX -->
                    </tbody>
                </table>
                <!-- Pagination -->
                <div id="state-pagination" style="display:flex; justify-content:center; align-items:center; gap:10px; margin-top:1.5rem; font-size:0.85rem;">
                </div>
            </div>

            <!-- Network Monitor View -->
            <div id="view-network" class="view-section panel" style="border-color:var(--accent-green);">
                <div class="panel-title" style="display:flex; justify-content:space-between; align-items:center;">
                    <span>Network Spike Interceptor</span>
                    <span style="font-size:0.8rem; color:var(--text-secondary);">Threshold: &gt;10MB</span>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Time (Local)</th>
                            <th>Interface</th>
                            <th>Data Size</th>
                            <th>Severity</th>
                            <th>Captured Targets</th>
                        </tr>
                    </thead>
                    <tbody id="spikes-table-body">
                        <!-- Spikes loaded via AJAX -->
                    </tbody>
                </table>
                <!-- Pagination -->
                <div id="spikes-pagination" style="display:flex; justify-content:center; align-items:center; gap:10px; margin-top:1.5rem; font-size:0.85rem;">
                </div>
            </div>

            <!-- Bannai Monitor View -->
            <div id="view-bannai" class="view-section panel" style="border-color:var(--accent-green);">
                <div class="panel-title" style="display:flex; justify-content:space-between; align-items:center;">
                    <span>Bannai Private AI Telemetry & Controller</span>
                    <span style="font-size:0.8rem; color:var(--text-secondary);" id="bannai-node-status">Status: Checking...</span>
                </div>
                
                <!-- Bannai System Resources -->
                <div class="pulse-view-grid" style="grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem; display: grid;">
                    <div class="pulse-card">
                        <div style="font-weight:bold; font-size:1.05rem; border-bottom:1px solid rgba(0,230,118,0.2); padding-bottom:5px; margin-bottom:8px; color:#fff;">OLLAMA DAEMON</div>
                        <div class="stat-row"><span>PID</span><span class="stat-val" id="bannai-daemon-pid">--</span></div>
                        <div class="stat-row"><span>CPU / RAM</span><span class="stat-val" id="bannai-daemon-usage">--% / -- MB</span></div>
                    </div>
                    <div class="pulse-card">
                        <div style="font-weight:bold; font-size:1.05rem; border-bottom:1px solid rgba(0,230,118,0.2); padding-bottom:5px; margin-bottom:8px; color:#fff;">OLLAMA COMPUTE RUNNER</div>
                        <div class="stat-row"><span>PID</span><span class="stat-val" id="bannai-runner-pid">--</span></div>
                        <div class="stat-row"><span>CPU / RAM</span><span class="stat-val" style="color:var(--accent-amber);" id="bannai-runner-usage">--% / -- MB</span></div>
                    </div>
                </div>

                <!-- Model Execution Manager -->
                <div class="panel-title" style="font-size:0.95rem; margin-top:1.5rem; margin-bottom:1rem; border-color:rgba(0,230,118,0.2);">Model Execution Manager</div>
                <div id="bannai-models-list">
                    <div style="text-align:center; padding:20px; opacity:0.5;">Awaiting telemetry handshake...</div>
                </div>

                <!-- Telemetry Logs -->
                <div class="panel-title" style="font-size:0.95rem; margin-top:1.5rem; margin-bottom:1rem; border-color:rgba(0,230,118,0.2);">System Telemetry Log</div>
                <div style="background:rgba(0,0,0,0.3); border:1px solid rgba(0,230,118,0.15) !important; height:120px; padding:10px; overflow-y:auto; font-size:0.78rem; font-family:var(--font-mono); color:var(--text-secondary); border-radius:6px;" id="bannai-log-box">
                    <div>[SYSTEM] Telemetry client initialized.</div>
                </div>
            </div>

            <!-- Cannai Monitor View -->
            <div id="view-cannai" class="view-section panel" style="border-color:var(--accent-green);">
                <div class="panel-title" style="display:flex; justify-content:space-between; align-items:center;">
                    <span>Cannai Cloud AI Telemetry & Controller</span>
                    <span style="font-size:0.8rem; color:var(--text-secondary);" id="cannai-node-status">Status: Checking...</span>
                </div>
                
                <!-- Cannai Gateway Info -->
                <div class="pulse-view-grid" style="grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem; display: grid;">
                    <div class="pulse-card">
                        <div style="font-weight:bold; font-size:1.05rem; border-bottom:1px solid rgba(0,230,118,0.2); padding-bottom:5px; margin-bottom:8px; color:#fff;">GROQ API GATEWAY</div>
                        <div class="stat-row"><span>GATEWAY</span><span class="stat-val">api.groq.com</span></div>
                        <div class="stat-row"><span>STATUS</span><span class="stat-val" id="cannai-gateway-status">--</span></div>
                    </div>
                    <div class="pulse-card">
                        <div style="font-weight:bold; font-size:1.05rem; border-bottom:1px solid rgba(0,230,118,0.2); padding-bottom:5px; margin-bottom:8px; color:#fff;">COMPUTE ENGINE</div>
                        <div class="stat-row"><span>ENGINE</span><span class="stat-val">Groq Cloud LPU</span></div>
                        <div class="stat-row"><span>TYPE</span><span class="stat-val" style="color:var(--accent-amber);">ASIC Acceleration</span></div>
                    </div>
                </div>

                <!-- Model Execution Manager -->
                <div class="panel-title" style="font-size:0.95rem; margin-top:1.5rem; margin-bottom:1rem; border-color:rgba(0,230,118,0.2);">Model Execution Manager</div>
                <div id="cannai-models-list">
                    <div style="text-align:center; padding:20px; opacity:0.5;">Awaiting telemetry handshake...</div>
                </div>

                <!-- Telemetry Logs -->
                <div class="panel-title" style="font-size:0.95rem; margin-top:1.5rem; margin-bottom:1rem; border-color:rgba(0,230,118,0.2);">System Telemetry Log</div>
                <div style="background:rgba(0,0,0,0.3); border:1px solid rgba(0,230,118,0.15) !important; height:120px; padding:10px; overflow-y:auto; font-size:0.78rem; font-family:var(--font-mono); color:var(--text-secondary); border-radius:6px;" id="cannai-log-box">
                    <div>[SYSTEM] Telemetry client initialized.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let bannaiInterval = null;
    let cannaiInterval = null;
    const BANNAI_API = 'http://mphatic.local:11500/api.php';
    const CANNAI_API = 'http://mphatic.local:11600/api.php';

    function switchView(view, el) {
        document.querySelectorAll('.view-section').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.menu-item').forEach(el => el.classList.remove('active'));
        document.getElementById('view-' + view).classList.add('active');
        el.classList.add('active');
        document.getElementById('side-menu').style.display = 'none';

        if (view !== 'bannai' && bannaiInterval) {
            clearInterval(bannaiInterval);
            bannaiInterval = null;
        }
        if (view !== 'cannai' && cannaiInterval) {
            clearInterval(cannaiInterval);
            cannaiInterval = null;
        }
    }

    function refreshPulse() {
        const btns = document.querySelectorAll('#pulse-refresh-btn, #pulse-refresh-btn2');
        btns.forEach(b => { b.disabled = true; b.textContent = '⟳ Scanning...'; });

        let fd = new URLSearchParams();
        fd.append('action', 'service_pulse');

        fetch('ci.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: fd.toString()
        })
        .then(r => r.json())
        .then(data => {
            let up = 0, down = 0;

            data.forEach(svc => {
                const state  = svc.up ? 'up' : 'down';
                const label  = svc.up ? 'ONLINE'  : 'DOWN';
                const label2 = svc.up ? 'ONLINE'  : 'OFFLINE';

                // Update sidebar row
                const row = document.querySelector(`#pulse-rows .pulse-row[data-svc="${svc.label}"]`);
                if (row) {
                    row.querySelector('.pulse-dot').className   = `pulse-dot ${state}`;
                    row.querySelector('.pulse-badge').className = `pulse-badge ${state}`;
                    row.querySelector('.pulse-badge').textContent = label;
                }

                // Update full-view card
                const card = document.querySelector(`#pulse-cards .pulse-card[data-svc="${svc.label}"]`);
                if (card) {
                    card.className = `pulse-card ${svc.up ? '' : 'down'}`;
                    card.querySelector('.pulse-dot').className   = `pulse-dot ${state}`;
                    card.querySelector('.pulse-badge').className = `pulse-badge ${state}`;
                    card.querySelector('.pulse-badge').textContent = label2;
                }

                svc.up ? up++ : down++;
            });

            // Update summaries
            document.querySelectorAll('.pulse-summary').forEach(el => {
                el.children[0].textContent = `▲ ${up} UP`;
                el.children[0].style.color = '#0f0';
                el.children[1].textContent = `▼ ${down} DOWN`;
                el.children[1].style.color = down > 0 ? '#f00' : '#888';
            });

            const tsEl = document.getElementById('pulse-ts');
            if (tsEl) tsEl.textContent = new Date().toLocaleTimeString('en-US', { hour12: false });

            btns.forEach(b => { b.disabled = false; b.textContent = '⟳ Refresh'; });
            document.getElementById('pulse-refresh-btn2') &&
                (document.getElementById('pulse-refresh-btn2').textContent = '⟳ Refresh All');
        })
        .catch(() => {
            btns.forEach(b => { b.disabled = false; b.textContent = '⟳ Refresh'; });
        });
    }

    setInterval(() => {
        let d = new Date();
        document.getElementById('clock').innerText = d.toLocaleTimeString('en-US', { hour12: false });
    }, 1000);

    function toggleLockdown(state) {
        if (state === 1 && !confirm('INITIATE GLOBAL LOCKDOWN? All external connections will be severed.')) return;
        
        let fd = new URLSearchParams();
        fd.append('action', 'toggle_lockdown');
        fd.append('state', state);

        fetch('ci.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: fd.toString()
        }).then(r=>r.json()).then(res => {
            if (res.status === 'success') location.reload();
        });
    }

    function action(type, ip) {
        if (type === 'quarantine' && !confirm('Force entity ' + ip + ' into the Bottomless Pit?')) return;
        
        let fd = new URLSearchParams();
        fd.append('action', type);
        fd.append('ip', ip);

        fetch('ci.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: fd.toString()
        }).then(r=>r.json()).then(res => {
            if (res.status === 'success') location.reload();
        });
    }

    function logout() {
        let fd = new URLSearchParams();
        fd.append('action', 'logout');
        fetch('ci.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: fd.toString()
        }).then(() => {
            window.location.href = 'index.php';
        });
    }

    let currentStatePage = 1;

    function loadStateLogs(page) {
        currentStatePage = page;
        const tbody = document.getElementById('state-table-body');
        const pagination = document.getElementById('state-pagination');
        
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:#888;">&gt; Intercepting state transmissions...</td></tr>';
        
        let fd = new URLSearchParams();
        fd.append('action', 'get_state_logs');
        fd.append('page', page);
        
        fetch('ci.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: fd.toString()
        })
        .then(r => r.json())
        .then(data => {
            tbody.innerHTML = '';
            if (!data.logs || data.logs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:#888;">&gt; No state activity logged.</td></tr>';
                pagination.innerHTML = '';
                return;
            }
            
            data.logs.forEach(sa => {
                const tr = document.createElement('tr');
                
                let color = '#e0e5ed';
                if (sa.action.includes('SUCCESS')) color = '#0f0';
                if (sa.action.includes('FAIL') || sa.action.includes('SEAL')) color = '#f00';
                if (sa.action === 'HACK_ATTEMPT') color = '#f90';
                
                tr.style.color = color;
                
                const escapeHTML = str => str ? str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') : '';
                
                tr.innerHTML = `
                    <td>${escapeHTML(sa.ts)}</td>
                    <td><strong>${escapeHTML(sa.action)}</strong></td>
                    <td>${escapeHTML(sa.entity)}</td>
                    <td>${escapeHTML(sa.ip)}</td>
                    <td>${escapeHTML(sa.note)}</td>
                `;
                tbody.appendChild(tr);
            });
            
            // Build pagination buttons
            pagination.innerHTML = '';
            
            const prevBtn = document.createElement('button');
            prevBtn.className = 'pagination-btn-orange';
            prevBtn.textContent = '◀';
            prevBtn.disabled = data.current_page <= 1;
            prevBtn.onclick = () => loadStateLogs(data.current_page - 1);
            pagination.appendChild(prevBtn);
            
            const indicator = document.createElement('span');
            indicator.style.color = '#c9951a';
            indicator.style.margin = '0 10px';
            indicator.textContent = `Page ${data.current_page} of ${data.total_pages || 1}`;
            pagination.appendChild(indicator);
            
            const nextBtn = document.createElement('button');
            nextBtn.className = 'pagination-btn-orange';
            nextBtn.textContent = '▶';
            nextBtn.disabled = data.current_page >= data.total_pages;
            nextBtn.onclick = () => loadStateLogs(data.current_page + 1);
            pagination.appendChild(nextBtn);
        })
        .catch(err => {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:#f00;">&gt; Error querying state logs.</td></tr>';
            pagination.innerHTML = '';
        });
    }

    function formatLocalTime(utcString) {
        if (!utcString) return 'Unknown';
        // Format YYYY-MM-DD HH:MM:SS in UTC to local time
        const t = utcString.replace(" ", "T") + "Z";
        const date = new Date(t);
        if (isNaN(date.getTime())) return utcString;
        
        const pad = n => n < 10 ? '0' + n : n;
        return date.getFullYear() + '-' + 
               pad(date.getMonth() + 1) + '-' + 
               pad(date.getDate()) + ' ' + 
               pad(date.getHours()) + ':' + 
               pad(date.getMinutes()) + ':' + 
               pad(date.getSeconds());
    }

    let currentSpikesPage = 1;

    function formatBytes(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    function loadSpikes(page) {
        currentSpikesPage = page;
        const tbody = document.getElementById('spikes-table-body');
        const pagination = document.getElementById('spikes-pagination');
        
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:#888;">&gt; Intercepting data spikes...</td></tr>';
        
        let fd = new URLSearchParams();
        fd.append('action', 'get_spikes');
        fd.append('page', page);
        
        fetch('ci.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: fd.toString()
        })
        .then(r => r.json())
        .then(data => {
            tbody.innerHTML = '';
            if (!data.spikes || data.spikes.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:#888;">&gt; No data spike events logged. Monitoring interface...</td></tr>';
                pagination.innerHTML = '';
                return;
            }
            
            data.spikes.forEach(s => {
                const tr = document.createElement('tr');
                const timeStr = formatLocalTime(s.timestamp);
                const sizeStr = formatBytes(s.bytes);
                const sevClass = 'sev-' + s.severity;
                const sevLabel = s.severity.toUpperCase();
                const destinations = s.destinations || 'Unknown';
                
                tr.innerHTML = `
                    <td>${timeStr}</td>
                    <td>${s.interface || 'Unknown'}</td>
                    <td>${sizeStr}</td>
                    <td class="${sevClass}">${sevLabel}</td>
                    <td style="word-break: break-all;">${destinations}</td>
                `;
                tbody.appendChild(tr);
            });
            
            // Build pagination buttons
            pagination.innerHTML = '';
            
            const prevBtn = document.createElement('button');
            prevBtn.className = 'pagination-btn';
            prevBtn.textContent = '◀';
            prevBtn.disabled = data.current_page <= 1;
            prevBtn.onclick = () => loadSpikes(data.current_page - 1);
            pagination.appendChild(prevBtn);
            
            const indicator = document.createElement('span');
            indicator.style.color = '#0f0';
            indicator.style.margin = '0 10px';
            indicator.textContent = `Page ${data.current_page} of ${data.total_pages || 1}`;
            pagination.appendChild(indicator);
            
            const nextBtn = document.createElement('button');
            nextBtn.className = 'pagination-btn';
            nextBtn.textContent = '▶';
            nextBtn.disabled = data.current_page >= data.total_pages;
            nextBtn.onclick = () => loadSpikes(data.current_page + 1);
            pagination.appendChild(nextBtn);
        })
        .catch(err => {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:#f00;">&gt; Error querying network spikes data.</td></tr>';
            pagination.innerHTML = '';
        });
    }

    function addBannaiLog(text) {
        const box = document.getElementById('bannai-log-box');
        if (!box) return;
        const line = document.createElement('div');
        const now = new Date();
        const timeStr = now.toTimeString().split(' ')[0];
        line.textContent = `[${timeStr}] ${text}`;
        box.appendChild(line);
        box.scrollTop = box.scrollHeight;
    }

    async function refreshBannaiTelemetry() {
        try {
            const res = await fetch(`${BANNAI_API}?action=monitor_stats`);
            if (!res.ok) throw new Error(`HTTP Error ${res.status}`);
            const data = await res.json();

            document.getElementById('bannai-daemon-pid').textContent = data.daemon_pid || 'NOT RUNNING';
            document.getElementById('bannai-runner-pid').textContent = data.runner_pid || 'INACTIVE';
            document.getElementById('bannai-daemon-usage').textContent = `${data.daemon_cpu_pct}% / ${formatBytes(data.daemon_ram)}`;
            document.getElementById('bannai-runner-usage').textContent = `${data.runner_cpu_pct}% / ${formatBytes(data.runner_ram)}`;

            const statusEl = document.getElementById('bannai-node-status');
            if (statusEl) {
                statusEl.textContent = data.ollama_online ? 'Status: ONLINE' : 'Status: OFFLINE';
                statusEl.style.color = data.ollama_online ? '#0f0' : '#f00';
            }

            renderBannaiModels(data.models);
        } catch (e) {
            console.error("Bannai telemetry query failed:", e);
            addBannaiLog(`TELEMETRY ERROR: ${e.message}`);
            const statusEl = document.getElementById('bannai-node-status');
            if (statusEl) {
                statusEl.textContent = 'Status: CONNECTION ERROR';
                statusEl.style.color = '#f00';
            }
        }
    }

    function renderBannaiModels(models) {
        const container = document.getElementById('bannai-models-list');
        if (!container) return;
        if (!models || models.length === 0) {
            container.innerHTML = `<div style="text-align:center; padding: 20px; opacity:0.5;">No models registered in Ollama.</div>`;
            return;
        }

        container.innerHTML = '';
        models.forEach(model => {
            const row = document.createElement('div');
            row.style.border = '1px solid rgba(0, 255, 0, 0.2)';
            row.style.background = 'rgba(0, 15, 0, 0.3)';
            row.style.padding = '12px 15px';
            row.style.marginBottom = '10px';
            row.style.display = 'flex';
            row.style.justifyContent = 'space-between';
            row.style.alignItems = 'center';

            const statusText = model.running ? 'ONLINE / ACTIVE' : 'OFFLINE / HIBERNATING';
            const badgeClass = model.running ? 'pulse-badge up' : 'pulse-badge down';
            
            let extra = '';
            if (model.running) {
                extra = ` &bull; RAM: ${formatBytes(model.ram)}`;
            }

            row.innerHTML = `
                <div>
                    <div style="font-weight:bold; font-size:0.95rem; margin-bottom:4px; display:flex; align-items:center; gap:8px;">
                        <span>${model.name}</span>
                        <span class="${badgeClass}" style="font-size:0.7rem;">${statusText}</span>
                    </div>
                    <div style="font-size:0.75rem; opacity:0.7; color:rgba(0,255,0,0.7);">
                        Size: ${formatBytes(model.size)} &bull; Context: ${model.ctx_length || 4096}${extra}
                    </div>
                </div>
                <div>
                    <button class="btn-action" onclick="controlBannaiModel('${model.name}', 'load')" ${model.running ? 'disabled' : ''}>Activate</button>
                    <button class="btn-action btn-danger" onclick="controlBannaiModel('${model.name}', 'unload')" ${!model.running ? 'disabled' : ''}>Evict</button>
                </div>
            `;
            container.appendChild(row);
        });
    }

    async function controlBannaiModel(modelName, action) {
        addBannaiLog(`Command: [${action.toUpperCase()}] model: ${modelName}`);
        try {
            const endpoint = action === 'load' ? 'model_load' : 'model_unload';
            const res = await fetch(`${BANNAI_API}?action=${endpoint}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ model: modelName })
            });
            const data = await res.json();
            if (data.ok) {
                addBannaiLog(`SUCCESS: ${modelName} command executed.`);
            } else {
                addBannaiLog(`FAILURE: ${data.error || 'Unknown error'}`);
            }
            refreshBannaiTelemetry();
        } catch (e) {
            addBannaiLog(`ACTION ERROR: ${e.message}`);
        }
    }

    window.controlBannaiModel = controlBannaiModel;

    function loadBannaiStats() {
        refreshBannaiTelemetry();
        if (bannaiInterval) clearInterval(bannaiInterval);
        bannaiInterval = setInterval(refreshBannaiTelemetry, 4000);
    }
    window.loadBannaiStats = loadBannaiStats;

    function addCannaiLog(text) {
        const box = document.getElementById('cannai-log-box');
        if (!box) return;
        const line = document.createElement('div');
        const now = new Date();
        const timeStr = now.toTimeString().split(' ')[0];
        line.textContent = `[${timeStr}] ${text}`;
        box.appendChild(line);
        box.scrollTop = box.scrollHeight;
    }

    async function refreshCannaiTelemetry() {
        try {
            const res = await fetch(`${CANNAI_API}?action=monitor_stats`);
            if (!res.ok) throw new Error(`HTTP Error ${res.status}`);
            const data = await res.json();

            document.getElementById('cannai-gateway-status').textContent = data.groq_online ? 'CONNECTED / ONLINE' : 'DISCONNECTED / OFFLINE';
            document.getElementById('cannai-gateway-status').style.color = data.groq_online ? '#0f0' : '#f00';

            const statusEl = document.getElementById('cannai-node-status');
            if (statusEl) {
                statusEl.textContent = data.groq_online ? 'Status: ONLINE' : 'Status: OFFLINE';
                statusEl.style.color = data.groq_online ? '#0f0' : '#f00';
            }

            renderCannaiModels(data.models);
        } catch (e) {
            console.error("Cannai telemetry query failed:", e);
            addCannaiLog(`TELEMETRY ERROR: ${e.message}`);
            const statusEl = document.getElementById('cannai-node-status');
            if (statusEl) {
                statusEl.textContent = 'Status: CONNECTION ERROR';
                statusEl.style.color = '#f00';
            }
        }
    }

    function renderCannaiModels(models) {
        const container = document.getElementById('cannai-models-list');
        if (!container) return;
        if (!models || models.length === 0) {
            container.innerHTML = `<div style="text-align:center; padding: 20px; opacity:0.5;">No models registered in Cannai.</div>`;
            return;
        }

        container.innerHTML = '';
        models.forEach(model => {
            const row = document.createElement('div');
            row.style.border = '1px solid rgba(0, 255, 0, 0.2)';
            row.style.background = 'rgba(0, 15, 0, 0.3)';
            row.style.padding = '12px 15px';
            row.style.marginBottom = '10px';
            row.style.display = 'flex';
            row.style.justifyContent = 'space-between';
            row.style.alignItems = 'center';

            const statusText = 'ONLINE / ALWAYS WARM';
            const badgeClass = 'pulse-badge up';

            row.innerHTML = `
                <div>
                    <div style="font-weight:bold; font-size:0.95rem; margin-bottom:4px; display:flex; align-items:center; gap:8px;">
                        <span>${model.name}</span>
                        <span class="${badgeClass}" style="font-size:0.7rem;">${statusText}</span>
                    </div>
                    <div style="font-size:0.75rem; opacity:0.7; color:rgba(0,255,0,0.7);">
                        Context: ${model.ctx_length || 128000} &bull; Host: Cloud LPU
                    </div>
                </div>
                <div>
                    <button class="btn-action" disabled>Activate</button>
                    <button class="btn-action btn-danger" disabled>Evict</button>
                </div>
            `;
            container.appendChild(row);
        });
    }

    function loadCannaiStats() {
        refreshCannaiTelemetry();
        if (cannaiInterval) clearInterval(cannaiInterval);
        cannaiInterval = setInterval(refreshCannaiTelemetry, 4000);
    }
    window.loadCannaiStats = loadCannaiStats;
</script>
</body>
</html>
