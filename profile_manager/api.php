<?php
declare(strict_types=1);

require_once('/var/www/html/ci_guard.php');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$REGISTRY_FILE = __DIR__ . '/registry.json';
$STATE_DIR     = '/var/www/html/state';
$STATE_FILE    = $STATE_DIR . '/profile_manager_state.json';
$AUDIT_FILE    = $STATE_DIR . '/profile_manager_audit.json';
$GH_CACHE_FILE = $STATE_DIR . '/profile_manager_github.json';
$PRIVATE_FILE  = '/home/mphatic/.config/mphatic-gateway/profile_manager_private.json';

if (!is_dir($STATE_DIR)) {
    @mkdir($STATE_DIR, 0775, true);
}

function pm_read_json(string $path, array $default = []): array {
    if (!is_file($path)) {
        return $default;
    }
    $raw = @file_get_contents($path);
    if (!is_string($raw) || trim($raw) === '') {
        return $default;
    }
    $dec = json_decode($raw, true);
    return is_array($dec) ? $dec : $default;
}

function pm_write_json(string $path, array $data): bool {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        return false;
    }
    $ok = @file_put_contents($path, $json) !== false;
    if ($ok) {
        @chmod($path, 0666);
    }
    return $ok;
}

function pm_parse_probe(string $url, string $raw, int $ms, array $privateLeakPatterns = []): array {
    $pos = strrpos($raw, "\n__PM_META__");
    if ($pos === false) {
        return [
            'ok'            => false,
            'http_code'     => 0,
            'latency_ms'    => $ms,
            'final_url'     => $url,
            'title'         => '',
            'error'         => trim(substr($raw, 0, 180)) ?: 'Connection failed',
            'checked_at'    => gmdate('Y-m-d\TH:i:s\Z'),
        ];
    }

    $body = substr($raw, 0, $pos);
    $meta = trim(substr($raw, $pos + strlen("\n__PM_META__")));
    $parts = explode('|', $meta, 2);
    $code = (int)($parts[0] ?? 0);
    $finalUrl = $parts[1] ?? $url;

    $title = '';
    if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $body, $m)) {
        $title = trim(html_entity_decode(preg_replace('/\s+/', ' ', strip_tags($m[1])), ENT_QUOTES, 'UTF-8'));
    }

    $jsonLdCount = 0;
    $sameAsCount = 0;
    if (preg_match_all('/<script[^>]+application\/ld\+json[^>]*>(.*?)<\/script>/is', $body, $lm)) {
        foreach ($lm[1] as $block) {
            $parsed = json_decode(trim($block), true);
            if (is_array($parsed)) {
                $jsonLdCount++;
                $walk = function ($node) use (&$walk, &$sameAsCount) {
                    if (!is_array($node)) return;
                    if (isset($node['sameAs'])) {
                        $sameAsCount += is_array($node['sameAs']) ? count($node['sameAs']) : 1;
                    }
                    foreach ($node as $v) {
                        if (is_array($v)) $walk($v);
                    }
                };
                $walk($parsed);
            }
        }
    }

    $emails = [];
    if (preg_match_all('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', $body, $em)) {
        $emails = array_values(array_unique(array_filter($em[0], function ($e) {
            $low = strtolower($e);
            return strpos($low, 'example.com') === false && strpos($low, 'sentry.io') === false && strpos($low, 'company.com') === false;
        })));
    }

    $deadOrgEmail   = (bool)preg_match('/idevmight29k\.org/i', $body);
    $linksMphathisi = (bool)preg_match('/href=["\']https?:\/\/(?:www\.)?mphathisi\.com/i', $body);
    $linksGithub    = (bool)preg_match('/href=["\']https?:\/\/github\.com\/theteqmaster-cyber/i', $body);
    $linksIdm29k    = (bool)preg_match('/idevmight29k\.vercel\.app|idevmight29kblog\.vercel\.app/i', $body);
    $mentionsMpas   = (bool)preg_match('/\bm\.?p\.?a\.?s\.?\b/i', $body);
    $mentionsName   = (bool)preg_match('/mphathisi\s+ndlovu/i', $body);
    $privateEmailLeaked = false;
    foreach ($privateLeakPatterns as $pat) {
        if ($pat !== '' && stripos($body, (string)$pat) !== false) {
            $privateEmailLeaked = true;
            break;
        }
    }

    return [
        'ok'                   => ($code >= 200 && $code < 400),
        'http_code'            => $code,
        'latency_ms'           => $ms,
        'final_url'            => $finalUrl,
        'title'                => (string)preg_replace('/^(.{0,100}).*$/us', '$1', $title),
        'bytes'                => strlen($body),
        'jsonld_blocks'        => $jsonLdCount,
        'same_as_count'        => $sameAsCount,
        'visible_emails'       => array_slice($emails, 0, 6),
        'links_mphathisi_com'  => $linksMphathisi,
        'links_github'         => $linksGithub,
        'links_idevmight29k'   => $linksIdm29k,
        'mentions_mpas'        => $mentionsMpas,
        'mentions_full_name'   => $mentionsName,
        'dead_org_email'       => $deadOrgEmail,
        'private_email_leaked' => $privateEmailLeaked,
        'checked_at'           => gmdate('Y-m-d\TH:i:s\Z'),
    ];
}

function pm_probe_batch(array $targets, array $privateLeakPatterns = []): array {
    $results = [];
    $chunks = array_chunk($targets, 10, true);
    foreach ($chunks as $chunk) {
        $procs = [];
        foreach ($chunk as $pid => $url) {
            $cmd = sprintf(
                'curl -4 -sS -L --connect-timeout 5 --max-time 8 -A %s -w %s %s 2>&1',
                escapeshellarg('Mozilla/5.0 (MphaticProfileManager/1.0)'),
                escapeshellarg("\n__PM_META__%{http_code}|%{url_effective}"),
                escapeshellarg($url)
            );
            $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']];
            $proc = @proc_open($cmd, $spec, $pipes);
            if (is_resource($proc)) {
                fclose($pipes[0]);
                stream_set_blocking($pipes[1], false);
                $procs[$pid] = [
                    'proc'    => $proc,
                    'out'     => $pipes[1],
                    'buf'     => '',
                    'url'     => $url,
                    'started' => microtime(true),
                ];
            }
        }
        while (!empty($procs)) {
            foreach ($procs as $pid => &$p) {
                $chunkOut = stream_get_contents($p['out']);
                if (is_string($chunkOut) && $chunkOut !== '') {
                    $p['buf'] .= $chunkOut;
                }
                $st = proc_get_status($p['proc']);
                if (!$st['running']) {
                    $rem = stream_get_contents($p['out']);
                    if (is_string($rem)) $p['buf'] .= $rem;
                    fclose($p['out']);
                    proc_close($p['proc']);
                    $ms = (int)round((microtime(true) - $p['started']) * 1000);
                    $results[$pid] = pm_parse_probe($p['url'], $p['buf'], $ms, $privateLeakPatterns);
                    unset($procs[$pid]);
                }
            }
            unset($p);
            if (!empty($procs)) {
                usleep(30000);
            }
        }
    }
    return $results;
}

$action   = (string)($_GET['action'] ?? 'overview');
$registry = pm_read_json($REGISTRY_FILE, []);
$private  = pm_read_json($PRIVATE_FILE, ['private_contacts' => [], 'private_leak_patterns' => []]);
if (!empty($private['private_contacts']) && is_array($private['private_contacts'])) {
    $registry['contacts'] = array_merge($registry['contacts'] ?? [], $private['private_contacts']);
}
$privateLeakPatterns = is_array($private['private_leak_patterns'] ?? null) ? $private['private_leak_patterns'] : [];
$state = pm_read_json($STATE_FILE, [
    'checklist_done'    => [],
    'social_status'     => [],
    'social_notes'      => [],
    'custom_properties' => [],
    'custom_socials'    => [],
    'updated_at'        => null,
]);
$audit = pm_read_json($AUDIT_FILE, ['results' => [], 'last_full_run' => null]);

if ($action === 'overview') {
    $ghCache = pm_read_json($GH_CACHE_FILE, []);
    echo json_encode([
        'ok'       => true,
        'registry' => $registry,
        'state'    => $state,
        'audit'    => $audit,
        'github'   => $ghCache,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($action === 'github_stats') {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $userRaw = (string)@shell_exec('curl -4 -sS --connect-timeout 5 --max-time 10 -A "MphaticProfileManager/1.0" "https://api.github.com/users/theteqmaster-cyber" 2>/dev/null');
    $userJson = json_decode($userRaw, true) ?: [];

    // Fetch first ~18KB of GitHub public contribution header (contains exact 365-day total in <1s)
    $contribRaw = (string)@shell_exec('curl -4 -sS --connect-timeout 5 --max-time 10 -r 0-20000 -A "Mozilla/5.0" "https://github.com/users/theteqmaster-cyber/contributions" 2>/dev/null');
    $publicContribs = 0;
    if (preg_match('/([0-9,]+)\s+contributions?\s+in\s+the\s+last\s+year/is', $contribRaw, $cm)) {
        $publicContribs = (int)str_replace(',', '', $cm[1]);
    }

    $ghData = [
        'ok'                       => ($publicContribs > 0 || !empty($userJson['public_repos'])),
        'login'                    => (string)($userJson['login'] ?? 'theteqmaster-cyber'),
        'public_repos'             => (int)($userJson['public_repos'] ?? 0),
        'followers'                => (int)($userJson['followers'] ?? 0),
        'public_contributions_365' => $publicContribs,
        'known_private_2026'       => 169,
        'goal'                     => 1000,
        'fetched_at'               => gmdate('Y-m-d\TH:i:s\Z'),
    ];
    pm_write_json($GH_CACHE_FILE, $ghData);
    echo json_encode($ghData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($action === 'probe') {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    @set_time_limit(120);
    $rawBody = file_get_contents('php://input');
    $payload = is_string($rawBody) && $rawBody !== '' ? (json_decode($rawBody, true) ?: []) : [];
    $targetId = (string)($payload['id'] ?? $_GET['id'] ?? 'all');

    $allProps = array_merge($registry['properties'] ?? [], $state['custom_properties'] ?? []);
    if (!isset($audit['results']) || !is_array($audit['results'])) {
        $audit['results'] = [];
    }

    $targets = [];
    foreach ($allProps as $prop) {
        $pid = (string)($prop['id'] ?? '');
        $url = (string)($prop['url'] ?? '');
        if ($pid === '' || $url === '') continue;
        if ($targetId !== 'all' && $pid !== $targetId) continue;
        $targets[$pid] = $url;
    }
    $probed = pm_probe_batch($targets, $privateLeakPatterns);
    foreach ($probed as $pid => $res) {
        $audit['results'][$pid] = $res;
    }

    if ($targetId === 'all') {
        $audit['last_full_run'] = gmdate('Y-m-d\TH:i:s\Z');
    }
    pm_write_json($AUDIT_FILE, $audit);

    echo json_encode([
        'ok'      => true,
        'probed'  => $probed,
        'audit'   => $audit,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($action === 'save_state' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $rawBody = file_get_contents('php://input');
    $payload = is_string($rawBody) ? json_decode($rawBody, true) : null;
    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload']);
        exit;
    }

    if (isset($payload['checklist_done']) && is_array($payload['checklist_done'])) {
        $state['checklist_done'] = $payload['checklist_done'];
    }
    if (isset($payload['social_status']) && is_array($payload['social_status'])) {
        $state['social_status'] = $payload['social_status'];
    }
    if (isset($payload['social_notes']) && is_array($payload['social_notes'])) {
        $state['social_notes'] = $payload['social_notes'];
    }
    if (isset($payload['add_property']) && is_array($payload['add_property'])) {
        $p = $payload['add_property'];
        $name = trim((string)($p['name'] ?? ''));
        $url  = trim((string)($p['url'] ?? ''));
        if ($name !== '' && filter_var($url, FILTER_VALIDATE_URL)) {
            $id = 'custom_' . preg_replace('/[^a-z0-9]+/', '_', strtolower($name)) . '_' . substr((string)time(), -4);
            $tier = max(1, min(3, (int)($p['tier'] ?? 3)));
            $tierLabels = [1 => 'Tier 1 · Executive Hub', 2 => 'Tier 2 · Proof & SEO Engine', 3 => 'Tier 3 · Live Apps & Demos'];
            $state['custom_properties'][] = [
                'id'         => $id,
                'name'       => $name,
                'tier'       => $tier,
                'tier_label' => $tierLabels[$tier],
                'url'        => $url,
                'repo'       => trim((string)($p['repo'] ?? '')),
                'purpose'    => trim((string)($p['purpose'] ?? 'Custom tracked web property')),
                'data_shown' => trim((string)($p['data_shown'] ?? 'Pending live inspection')),
                'custom'     => true,
            ];
        }
    }
    if (isset($payload['delete_property_id']) && is_string($payload['delete_property_id'])) {
        $delId = $payload['delete_property_id'];
        $state['custom_properties'] = array_values(array_filter(
            $state['custom_properties'] ?? [],
            fn($item) => ($item['id'] ?? '') !== $delId
        ));
    }

    $state['updated_at'] = gmdate('Y-m-d\TH:i:s\Z');
    pm_write_json($STATE_FILE, $state);

    echo json_encode(['ok' => true, 'state' => $state], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Unknown action']);
