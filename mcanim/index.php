<?php
require_once('/var/www/html/ci_guard.php');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>MC Anim — 7-Agent Anime Command &amp; Seagate Studio</title>
<style>
  :root {
    --bg: #07090f;
    --bg-elev: #0f131f;
    --card: rgba(17, 21, 34, 0.88);
    --card-solid: #111624;
    --border: rgba(255, 255, 255, 0.08);
    --border-hi: rgba(225, 29, 72, 0.45);
    --crimson: #e11d48;
    --crimson-soft: rgba(225, 29, 72, 0.16);
    --rose: #fb7185;
    --cyan: #22d3ee;
    --sky: #38bdf8;
    --emerald: #10b981;
    --amber: #f59e0b;
    --purple: #a855f7;
    --text: #f8fafc;
    --muted: #94a3b8;
    --dim: #64748b;
  }

  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body {
    min-height: 100%;
    background: var(--bg);
    color: var(--text);
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, sans-serif;
    -webkit-font-smoothing: antialiased;
    overflow-x: hidden;
  }
  body {
    background-image:
      radial-gradient(circle at 12% 0%, rgba(225, 29, 72, 0.16) 0%, transparent 42%),
      radial-gradient(circle at 90% 8%, rgba(56, 189, 248, 0.10) 0%, transparent 40%),
      radial-gradient(circle at 50% 95%, rgba(168, 85, 247, 0.08) 0%, transparent 45%);
    background-attachment: fixed;
  }

  /* ── TOP CINEMA BAR ── */
  .topbar {
    position: sticky;
    top: 0;
    z-index: 40;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    padding: 11px 22px;
    background: rgba(7, 9, 15, 0.90);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border-bottom: 1px solid var(--border);
  }
  .brand {
    display: flex;
    align-items: center;
    gap: 11px;
    text-decoration: none;
    color: var(--text);
  }
  .brand-orb {
    width: 38px;
    height: 38px;
    border-radius: 12px;
    background: linear-gradient(135deg, #e11d48, #9f1239);
    display: grid;
    place-items: center;
    font-size: 1.15rem;
    box-shadow: 0 0 22px rgba(225, 29, 72, 0.35);
    flex-shrink: 0;
  }
  .brand-title { font-size: 1.05rem; font-weight: 900; letter-spacing: -0.02em; }
  .brand-title span { color: var(--rose); }
  .brand-sub { font-size: 0.69rem; color: var(--muted); display: block; margin-top: 1px; }

  .nav-tabs {
    display: flex;
    align-items: center;
    gap: 5px;
    background: rgba(255, 255, 255, 0.035);
    border: 1px solid var(--border);
    padding: 4px;
    border-radius: 14px;
    flex-wrap: wrap;
  }
  .nav-tab {
    border: none;
    background: transparent;
    color: var(--muted);
    padding: 7px 13px;
    border-radius: 10px;
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.15s;
    font-family: inherit;
  }
  .nav-tab:hover { color: var(--text); background: rgba(255, 255, 255, 0.05); }
  .nav-tab.active {
    background: linear-gradient(135deg, rgba(225, 29, 72, 0.92), rgba(190, 18, 60, 0.92));
    color: #fff;
    box-shadow: 0 4px 16px rgba(225, 29, 72, 0.32);
  }
  .tab-badge {
    font-size: 0.64rem;
    font-weight: 800;
    padding: 1px 6px;
    border-radius: 999px;
    background: rgba(0, 0, 0, 0.32);
    color: #fff;
  }

  .status-strip {
    display: flex;
    align-items: center;
    gap: 7px;
    flex-wrap: wrap;
  }

  /* ── BUTTONS, PILLS, INPUTS ── */
  .pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border-radius: 999px;
    font-size: 0.71rem;
    font-weight: 700;
    border: 1px solid var(--border);
    background: rgba(255, 255, 255, 0.04);
    color: var(--muted);
    white-space: nowrap;
  }
  .pill.crimson { background: var(--crimson-soft); border-color: rgba(225, 29, 72, 0.45); color: #fda4af; }
  .pill.ok { background: rgba(16, 185, 129, 0.14); border-color: rgba(16, 185, 129, 0.4); color: #6ee7b7; }
  .pill.sky { background: rgba(56, 189, 248, 0.14); border-color: rgba(56, 189, 248, 0.4); color: #7dd3fc; }
  .pill.warn { background: rgba(245, 158, 11, 0.14); border-color: rgba(245, 158, 11, 0.42); color: #fcd34d; }
  .pill.purple { background: rgba(168, 85, 247, 0.15); border-color: rgba(168, 85, 247, 0.42); color: #d8b4fe; }
  .pill.btn-pill { cursor: pointer; font-family: inherit; transition: all 0.14s; text-decoration: none; }
  .pill.btn-pill:hover { border-color: rgba(255, 255, 255, 0.25); color: var(--text); }

  .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 10px;
    border: 1px solid var(--border);
    background: rgba(255, 255, 255, 0.06);
    color: var(--text);
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    font-family: inherit;
    text-decoration: none;
    transition: all 0.15s;
    white-space: nowrap;
  }
  .btn:hover { background: rgba(255, 255, 255, 0.12); border-color: rgba(255, 255, 255, 0.2); }
  .btn:disabled { opacity: 0.55; cursor: not-allowed; }
  .btn.crimson {
    background: linear-gradient(135deg, #e11d48, #be123c);
    border-color: rgba(251, 113, 133, 0.45);
    color: #fff;
    box-shadow: 0 6px 20px rgba(225, 29, 72, 0.28);
  }
  .btn.crimson:hover { filter: brightness(1.08); }
  .btn.emerald { background: rgba(16, 185, 129, 0.18); border-color: rgba(16, 185, 129, 0.45); color: #6ee7b7; }
  .btn.emerald:hover { background: rgba(16, 185, 129, 0.28); }
  .btn.sky { background: rgba(56, 189, 248, 0.16); border-color: rgba(56, 189, 248, 0.42); color: #7dd3fc; }
  .btn.danger { background: rgba(225, 29, 72, 0.14); border-color: rgba(225, 29, 72, 0.35); color: #fda4af; }
  .btn.xs { padding: 5px 10px; font-size: 0.72rem; border-radius: 8px; }

  .input {
    background: rgba(7, 9, 15, 0.85);
    border: 1px solid rgba(255, 255, 255, 0.13);
    color: var(--text);
    padding: 9px 12px;
    border-radius: 10px;
    font-size: 0.82rem;
    font-family: inherit;
    outline: none;
    transition: border-color 0.15s;
  }
  .input:focus { border-color: var(--crimson); }

  /* ── MAIN CONTAINER & PANELS ── */
  .wrap {
    max-width: 1420px;
    margin: 0 auto;
    padding: 20px 22px 60px;
  }
  .page { display: none; flex-direction: column; gap: 18px; }
  .page.active { display: flex; }

  .panel {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 18px 20px;
    backdrop-filter: blur(12px);
  }
  .panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 14px;
  }
  .panel-head h2 {
    font-size: 1rem;
    font-weight: 800;
    letter-spacing: -0.015em;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  /* ── CINEMA HERO BANNER (MFLIX STYLE) ── */
  .cinema-hero {
    position: relative;
    border-radius: 22px;
    overflow: hidden;
    border: 1px solid rgba(225, 29, 72, 0.32);
    background: linear-gradient(125deg, #160b14 0%, #0d1220 60%, #090c14 100%);
    padding: 24px 26px;
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(260px, 0.85fr);
    gap: 20px;
    align-items: center;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
  }
  .hero-backdrop {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center 22%;
    opacity: 0.22;
    filter: blur(8px) saturate(1.25);
    pointer-events: none;
  }
  .hero-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, rgba(7, 9, 15, 0.94) 0%, rgba(7, 9, 15, 0.72) 55%, rgba(7, 9, 15, 0.88) 100%);
    pointer-events: none;
  }
  .hero-content, .hero-stats-col { position: relative; z-index: 2; }
  .hero-kicker {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-size: 0.69rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--rose);
    margin-bottom: 8px;
  }
  .hero-title {
    font-size: clamp(1.45rem, 2.5vw, 2rem);
    font-weight: 900;
    letter-spacing: -0.03em;
    line-height: 1.15;
    margin-bottom: 8px;
  }
  .hero-sub { font-size: 0.86rem; color: #cbd5e1; line-height: 1.5; margin-bottom: 16px; max-width: 640px; }
  .hero-actions { display: flex; gap: 9px; flex-wrap: wrap; }

  .hero-stat-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
  }
  .hero-stat {
    background: rgba(7, 9, 15, 0.68);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 14px;
    padding: 12px 14px;
  }
  .hero-stat small { display: block; font-size: 0.67rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 3px; }
  .hero-stat strong { font-size: 1.25rem; font-weight: 900; }

  /* ── LIVE ANILIST AUTOCOMPLETE TRACK BAR ── */
  .track-bar-wrap { position: relative; }
  .track-results {
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    right: 0;
    z-index: 35;
    background: #101524;
    border: 1px solid rgba(225, 29, 72, 0.42);
    border-radius: 14px;
    box-shadow: 0 22px 50px rgba(0, 0, 0, 0.65);
    overflow: hidden;
    display: none;
  }
  .track-results.open { display: block; }
  .ac-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 9px 12px;
    border-bottom: 1px solid var(--border);
    cursor: pointer;
    transition: background 0.12s;
  }
  .ac-row:hover { background: rgba(225, 29, 72, 0.12); }
  .ac-row img { width: 34px; height: 48px; object-fit: cover; border-radius: 6px; background: #1e293b; flex-shrink: 0; }

  /* ── WEEKLY AIRING CALENDAR ── */
  .week-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(135px, 1fr));
    gap: 10px;
    overflow-x: auto;
  }
  .day-col {
    background: rgba(7, 9, 15, 0.55);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 10px;
    min-height: 125px;
    display: flex;
    flex-direction: column;
    gap: 7px;
  }
  .day-col.today {
    border-color: rgba(225, 29, 72, 0.62);
    background: rgba(225, 29, 72, 0.08);
  }
  .day-hdr {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.74rem;
    font-weight: 800;
    color: var(--muted);
    padding-bottom: 5px;
    border-bottom: 1px solid var(--border);
  }
  .day-col.today .day-hdr { color: var(--rose); }
  .day-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px;
    border-radius: 9px;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid var(--border);
    cursor: pointer;
    transition: border-color 0.14s;
  }
  .day-item:hover { border-color: rgba(225, 29, 72, 0.5); }
  .day-item img { width: 28px; height: 38px; border-radius: 5px; object-fit: cover; flex-shrink: 0; }

  /* ── MFLIX POSTER VAULT GRID ── */
  .poster-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
    gap: 16px;
  }
  .poster-card {
    position: relative;
    border-radius: 16px;
    overflow: hidden;
    background: var(--card-solid);
    border: 1px solid var(--border);
    cursor: pointer;
    display: flex;
    flex-direction: column;
    transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
  }
  .poster-card:hover {
    transform: translateY(-4px);
    border-color: rgba(225, 29, 72, 0.65);
    box-shadow: 0 18px 38px rgba(225, 29, 72, 0.22);
  }
  .poster-art {
    position: relative;
    width: 100%;
    aspect-ratio: 3 / 4;
    background: linear-gradient(155deg, #1e1022, #0f172a);
    overflow: hidden;
  }
  .poster-art img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.3s ease;
  }
  .poster-card:hover .poster-art img { transform: scale(1.04); }
  .poster-mono {
    width: 100%;
    height: 100%;
    display: grid;
    place-items: center;
    font-size: 2.2rem;
    font-weight: 900;
    color: rgba(251, 113, 133, 0.45);
  }
  .poster-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(7, 9, 15, 0.96) 0%, rgba(7, 9, 15, 0.15) 55%, rgba(7, 9, 15, 0.45) 100%);
  }
  .poster-top-tags {
    position: absolute;
    top: 9px;
    left: 9px;
    right: 9px;
    display: flex;
    justify-content: space-between;
    gap: 5px;
    align-items: flex-start;
  }
  .poster-body {
    padding: 12px 13px 13px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1;
  }
  .poster-title {
    font-size: 0.9rem;
    font-weight: 800;
    line-height: 1.25;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
  .prog-track { height: 5px; border-radius: 999px; background: rgba(255, 255, 255, 0.09); overflow: hidden; }
  .prog-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--crimson), #f43f5e); }

  /* ── FULL EPISODE MATRIX PILLS ── */
  .ep-matrix {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }
  .ep-btn {
    min-width: 38px;
    height: 34px;
    padding: 0 8px;
    border-radius: 9px;
    border: 1px solid var(--border);
    background: rgba(255, 255, 255, 0.04);
    color: var(--muted);
    font-size: 0.75rem;
    font-weight: 800;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    cursor: pointer;
    transition: all 0.14s;
  }
  .ep-btn:hover { transform: translateY(-1px); border-color: rgba(255, 255, 255, 0.35); color: #fff; }
  .ep-btn.watched { background: rgba(168, 85, 247, 0.24); border-color: rgba(168, 85, 247, 0.6); color: #e9d5ff; }
  .ep-btn.owned { background: rgba(16, 185, 129, 0.20); border-color: rgba(16, 185, 129, 0.55); color: #6ee7b7; }
  .ep-btn.partial { background: rgba(245, 158, 11, 0.22); border-color: rgba(245, 158, 11, 0.6); color: #fde68a; }
  .ep-btn.missing { background: rgba(225, 29, 72, 0.20); border-color: rgba(225, 29, 72, 0.58); color: #fda4af; }
  .ep-btn.selected { box-shadow: 0 0 0 2.5px #fff; }

  /* ── COLLECTOR / VERIFIER LINK CARDS & SEAGATE ROWS ── */
  .link-card {
    background: rgba(7, 9, 15, 0.65);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 12px 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
  }
  .link-card.verified { border-color: rgba(16, 185, 129, 0.45); }
  .link-card.warn_1x { border-color: rgba(245, 158, 11, 0.48); }
  .link-card.failed { border-color: rgba(225, 29, 72, 0.5); opacity: 0.85; }

  .sg-row {
    background: rgba(7, 9, 15, 0.62);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 12px 14px;
    display: flex;
    flex-direction: column;
    gap: 7px;
  }

  /* ── 7-AGENT CARDS & PROPOSALS ── */
  .agent-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(255px, 1fr));
    gap: 12px;
  }
  .agent-card {
    background: rgba(7, 9, 15, 0.64);
    border: 1px solid var(--border);
    border-top: 3px solid var(--crimson);
    border-radius: 15px;
    padding: 13px 14px;
    display: flex;
    flex-direction: column;
    gap: 7px;
  }
  .prop-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 14px;
  }
  .prop-card {
    background: rgba(7, 9, 15, 0.72);
    border: 1px solid var(--border);
    border-radius: 16px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
  }
  .prop-body { padding: 14px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
  .diff-box {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    font-size: 0.71rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  }
  .diff-col { background: rgba(255, 255, 255, 0.03); border: 1px solid var(--border); border-radius: 9px; padding: 8px; word-break: break-word; }

  table { width: 100%; border-collapse: collapse; font-size: 0.77rem; }
  th, td { padding: 8px 10px; border-bottom: 1px solid var(--border); text-align: left; }
  th { color: var(--muted); font-size: 0.69rem; text-transform: uppercase; letter-spacing: 0.05em; }

  /* ── SERIES DETAIL MODAL ── */
  .modal-bg {
    position: fixed;
    inset: 0;
    z-index: 80;
    background: rgba(4, 6, 12, 0.80);
    backdrop-filter: blur(8px);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 18px;
  }
  .modal-bg.open { display: flex; }
  .modal-card {
    width: 100%;
    max-width: 820px;
    max-height: 88vh;
    overflow-y: auto;
    background: #0d111d;
    border: 1px solid rgba(225, 29, 72, 0.42);
    border-radius: 22px;
    box-shadow: 0 28px 70px rgba(0, 0, 0, 0.75);
    display: flex;
    flex-direction: column;
  }

  .toast {
    position: fixed;
    left: 50%;
    bottom: 22px;
    transform: translateX(-50%) translateY(14px);
    z-index: 120;
    background: #141928;
    border: 1px solid rgba(225, 29, 72, 0.55);
    color: #fff;
    padding: 10px 18px;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 700;
    box-shadow: 0 14px 36px rgba(0, 0, 0, 0.6);
    opacity: 0;
    pointer-events: none;
    transition: all 0.2s ease;
  }
  .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

  .empty-box {
    text-align: center;
    padding: 32px 18px;
    color: var(--muted);
    border: 1px dashed rgba(255, 255, 255, 0.14);
    border-radius: 14px;
    font-size: 0.82rem;
    line-height: 1.5;
  }

  @media (max-width: 900px) {
    .cinema-hero { grid-template-columns: 1fr; }
    .topbar { padding: 10px 14px; }
    .wrap { padding: 14px 14px 48px; }
  }
</style>
</head>
<body>
  <header class="topbar">
    <a href="/mcanim/" class="brand">
      <div class="brand-orb">⛩️</div>
      <div>
        <div class="brand-title">MC <span>Anim</span></div>
        <span class="brand-sub">7-Agent Anime Command • Kiri × Seagate Studio</span>
      </div>
    </a>

    <nav class="nav-tabs" id="mainNavTabs">
      <button type="button" class="nav-tab active" data-page="radar">📡 Radar</button>
      <button type="button" class="nav-tab" data-page="vault">🗂 Vault <span class="tab-badge" id="badgeVault">0</span></button>
      <button type="button" class="nav-tab" data-page="seagate">🔗 Seagate Bay <span class="tab-badge" id="badgeSeagate">0</span></button>
      <button type="button" class="nav-tab" data-page="agents">🤖 Agents <span class="tab-badge" id="badgeApprovals">0</span></button>
      <button type="button" class="nav-tab" data-page="discover">🔭 Discover</button>
    </nav>

    <div class="status-strip">
      <button type="button" class="pill btn-pill" id="seagateTopPill" onclick="wakeSeagateRpc()" title="Click to connect or wake Seagate aria2c RPC">⚡ Seagate: --</button>
      <span class="pill sky" id="netTopPill">📡 Net: --</span>
      <a href="/mflix/" class="pill btn-pill crimson">▶ MFlix</a>
      <a href="/mcrcore/" class="pill btn-pill">MCR Core</a>
      <a href="/" class="pill btn-pill">← Gateway</a>
    </div>
  </header>

  <main class="wrap">
    <!-- ==================== PAGE 1: RADAR (HOME & AIRING CALENDAR) ==================== -->
    <section class="page active" id="page-radar">
      <div class="cinema-hero" id="radarHero">
        <div class="hero-backdrop" id="heroBackdrop"></div>
        <div class="hero-scrim"></div>
        <div class="hero-content">
          <div class="hero-kicker"><span>●</span><span id="heroKickerText">ANIRADAR LIVE COMMAND</span></div>
          <h1 class="hero-title" id="heroTitle">MC Anim Studio</h1>
          <p class="hero-sub" id="heroSub">Tracking your airing series, sanitizing MFlix metadata, and routing verified direct MP4s straight into Kiri × Seagate at 8x split.</p>
          <div class="hero-actions">
            <button type="button" class="btn crimson" onclick="runFullAnimeSync()">▶ Sync Radar + Scout + Progress</button>
            <button type="button" class="btn" onclick="importFromMflix()">📥 Import MFlix Library</button>
            <button type="button" class="btn sky" onclick="switchPage('seagate')">🔗 Paste Manual Links</button>
          </div>
        </div>
        <div class="hero-stats-col">
          <div class="hero-stat-grid" id="heroStatsGrid"></div>
        </div>
      </div>

      <!-- Smart AniList Track Bar -->
      <div class="panel">
        <div class="panel-head" style="margin-bottom:10px">
          <h2>➕ Track New Anime (Live AniList Autocomplete)</h2>
          <span style="font-size:0.74rem;color:var(--muted)">Pick an exact AniList match or submit any raw title — AniScout sanitizes typos automatically</span>
        </div>
        <form id="trackForm" class="track-bar-wrap" style="display:flex;gap:8px;flex-wrap:wrap">
          <input id="trackQuery" class="input" placeholder="Search AniList or type anime title (e.g. Solo Leveling, Frieren, DanDaDan)..." style="flex:1;min-width:250px" autocomplete="off" required />
          <select id="trackStatusSel" class="input">
            <option value="tracking">Tracking (Airing / Hunting)</option>
            <option value="watching">Watching</option>
            <option value="paused">Paused</option>
          </select>
          <button type="submit" class="btn crimson">+ Track</button>
          <div class="track-results" id="trackAutocomplete"></div>
        </form>
      </div>

      <!-- 7-Day Weekly Airing Calendar -->
      <div class="panel">
        <div class="panel-head">
          <h2>📅 Weekly Airing Schedule (Mon – Sun)</h2>
          <button type="button" class="btn xs" onclick="runOneAgent('aniradar')">↻ Poll AniList Airing Times</button>
        </div>
        <div class="week-grid" id="weeklyCalendarGrid"></div>
      </div>
    </section>

    <!-- ==================== PAGE 2: SERIES VAULT & EPISODE MATRIX ==================== -->
    <section class="page" id="page-vault">
      <div class="panel">
        <div class="panel-head">
          <h2>🗂 Series Vault &amp; Complete Episode Matrix</h2>
          <div style="display:flex;gap:7px;flex-wrap:wrap;align-items:center">
            <input id="vaultSearch" class="input" placeholder="Filter tracked anime..." style="width:200px;padding:6px 10px" />
            <select id="vaultFilter" class="input" style="padding:6px 10px">
              <option value="all">All Tracked</option>
              <option value="releasing">Airing / Releasing</option>
              <option value="missing">Has Missing Episodes</option>
              <option value="watching">Watching</option>
              <option value="tracking">Tracking</option>
              <option value="completed">Completed</option>
            </select>
            <button type="button" class="btn xs crimson" onclick="runFullAnimeSync()">↻ Refresh Vault</button>
          </div>
        </div>
        <div class="poster-grid" id="vaultPosterGrid"></div>
      </div>
    </section>

    <!-- ==================== PAGE 3: LINK COLLECTOR & SEAGATE BAY ==================== -->
    <section class="page" id="page-seagate">
      <!-- TOP: On-Demand AniCollector -> AniVerifier -> Seagate -->
      <div class="panel" style="border-color:rgba(225,29,72,0.34)">
        <div class="panel-head">
          <h2>🔗 Manual Link Intake: <span style="color:#f43f5e">AniCollector</span> → <span style="color:#22d3ee">AniVerifier</span> → <span style="color:#10b981">Seagate</span></h2>
          <span class="pill crimson">On-Demand • 0 LLM Tokens</span>
        </div>
        <p style="font-size:0.79rem;color:var(--muted);margin-bottom:10px;line-height:1.45">
          Paste 1, 2, or a batch of links (direct MP4/MKV/ZIP URLs, AnimeHeaven pages, or magnets). <b>AniCollector</b> extracts &amp; resolves them neatly, <b>AniVerifier</b> probes HTTP status, MIME type, byte size &amp; Range support (8x vs Safe 1x), and ONLY verified links are handed over to <b>Seagate</b>.
        </p>
        <textarea id="manualLinksInput" class="input" rows="4" style="width:100%;resize:vertical;font-family:ui-monospace,monospace;font-size:0.78rem;margin-bottom:10px" placeholder="Paste download links here (one per line or inside messy text)..."></textarea>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <select id="manualDestSel" class="input" style="padding:7px 10px">
              <option value="anime">🎬 Save to ~/Downloads/Kiri/Anime</option>
              <option value="seagate">💾 Save to ~/Downloads/Seagate</option>
            </select>
            <label style="display:inline-flex;align-items:center;gap:6px;font-size:0.77rem;color:#cbd5e1;cursor:pointer">
              <input type="checkbox" id="manualAutoSendChk" />
              Auto-send verified links straight to Seagate
            </label>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button type="button" class="btn" onclick="document.getElementById('manualLinksInput').value='';renderCollectedBatch(null)">Clear</button>
            <button type="button" class="btn crimson" id="btnCollectVerify" onclick="runCollectAndVerify()">🔍 Collect &amp; Verify Links</button>
          </div>
        </div>
        <div id="collectedBatchArea" style="margin-top:14px"></div>
      </div>

      <!-- MIDDLE: Live Seagate aria2c JSON-RPC Transfer Monitor -->
      <div class="panel">
        <div class="panel-head">
          <h2>⚡ Live Kiri × Seagate Download Engine</h2>
          <div style="display:flex;gap:7px;flex-wrap:wrap;align-items:center">
            <span class="pill" id="seagateModeBadge">Checking RPC...</span>
            <span class="pill sky" id="seagateSpeedBadge">0.0 MB/s</span>
            <button type="button" class="btn xs emerald" onclick="seagateCtrl('resume_all')">▶ Start All</button>
            <button type="button" class="btn xs" onclick="seagateCtrl('pause_all')">⏸ Pause All</button>
            <button type="button" class="btn xs" onclick="seagateCtrl('purge_done')">🧹 Clear Done</button>
            <select id="seagateCapSel" class="input" style="padding:4px 8px;font-size:0.72rem" onchange="seagateCtrl('speed_cap','',this.value)">
              <option value="0">Cap: Max</option>
              <option value="10M">Cap: 10M</option>
              <option value="5M">Cap: 5M</option>
              <option value="2M">Cap: 2M</option>
              <option value="1M">Cap: 1M</option>
            </select>
            <button type="button" class="btn xs sky" onclick="wakeSeagateRpc()">↻ Wake / Refresh</button>
          </div>
        </div>
        <div id="seagateRowsList" style="display:flex;flex-direction:column;gap:9px"></div>
      </div>

      <!-- BOTTOM: Kiri Disk Staging & AniArchivist -->
      <div class="panel">
        <div class="panel-head">
          <h2>📦 Kiri Disk Staging &amp; Stalled .aria2 Partials</h2>
          <div style="display:flex;gap:7px;flex-wrap:wrap">
            <button type="button" class="btn xs sky" onclick="runOneAgent('anidispatch')">▶ Verify Stalled via AniDispatch</button>
            <button type="button" class="btn xs emerald" onclick="runOneAgent('aniarchivist')">📦 Organize to MFlix via AniArchivist</button>
          </div>
        </div>
        <div id="diskStagingArea"></div>
      </div>
    </section>

    <!-- ==================== PAGE 4: 7-AGENT OPERATIONS & APPROVALS ==================== -->
    <section class="page" id="page-agents">
      <div class="panel">
        <div class="panel-head">
          <h2>🤖 7-Agent Anime Command Fleet</h2>
          <span style="font-size:0.74rem;color:var(--muted)">5 Scheduled Drip Specialists + 2 On-Demand Intake/Verification Specialists</span>
        </div>
        <div class="agent-grid" id="sevenAgentGrid"></div>
      </div>

      <div class="panel">
        <div class="panel-head">
          <h2>📬 Anime Approvals Inbox <span class="pill crimson" id="agentsPropCount">0</span></h2>
          <div style="display:flex;gap:7px;align-items:center">
            <select id="agentsPropFilter" class="input" style="padding:5px 9px;font-size:0.74rem" onchange="renderAgentsPage()">
              <option value="">All 7 Agents</option>
              <option value="aniradar">AniRadar</option>
              <option value="aniscout">AniScout</option>
              <option value="anidispatch">AniDispatch</option>
              <option value="aniarchivist">AniArchivist</option>
              <option value="anicurator">AniCurator</option>
            </select>
            <button type="button" class="btn xs" onclick="refreshStudio()">↻ Refresh</button>
          </div>
        </div>
        <div class="prop-grid" id="animeApprovalsGrid"></div>
      </div>

      <div class="panel">
        <div class="panel-head">
          <h2>↩ Applied History (1-Click Rollback) &amp; 7-Agent Execution Traces</h2>
        </div>
        <div style="overflow-x:auto;margin-bottom:16px">
          <table>
            <thead><tr><th>When</th><th>Agent</th><th>Change Applied</th><th>Status</th><th>Rollback</th></tr></thead>
            <tbody id="animeAppliedBody"></tbody>
          </table>
        </div>
        <div style="overflow-x:auto">
          <table>
            <thead><tr><th>Time</th><th>Agent</th><th>Trigger</th><th>Status</th><th>Scanned</th><th>Proposals</th><th>Summary</th></tr></thead>
            <tbody id="animeRunsBody"></tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- ==================== PAGE 5: SEASONAL DISCOVERY & MFLIX WISHLIST ==================== -->
    <section class="page" id="page-discover">
      <div class="panel">
        <div class="panel-head">
          <h2>🔭 AniList Seasonal Discovery (6h Low-Data Cache)</h2>
          <div style="display:flex;gap:7px;flex-wrap:wrap;align-items:center">
            <button type="button" class="btn xs crimson" data-dmode="season" onclick="loadDiscover('season',false)">🌸 Current Season</button>
            <button type="button" class="btn xs" data-dmode="trending" onclick="loadDiscover('trending',false)">🔥 Trending</button>
            <button type="button" class="btn xs" data-dmode="upcoming" onclick="loadDiscover('upcoming',false)">⏳ Upcoming</button>
            <button type="button" class="btn xs sky" onclick="loadDiscover(discoverMode,true)">↻ Live Refresh</button>
          </div>
        </div>
        <div class="poster-grid" id="discoverGrid"></div>
      </div>

      <div class="panel">
        <div class="panel-head">
          <h2>🎯 MFlix Anime Wishlist Bridge</h2>
          <span style="font-size:0.74rem;color:var(--muted)">Promote wishlisted anime from MFlix straight into MC Anim's 7-agent tracker</span>
        </div>
        <div id="mflixWishlistArea"></div>
      </div>
    </section>
  </main>

  <!-- ── FULL SERIES DETAIL & EPISODE MATRIX MODAL ── -->
  <div class="modal-bg" id="seriesModalBg">
    <div class="modal-card" id="seriesModalCard"></div>
  </div>

  <div class="toast" id="toast"></div>

<script>
(() => {
  const apiUrl = (path, qs = '') => `/mcrcore/api.php?path=${encodeURIComponent(path)}${qs ? '&' + qs : ''}`;
  const previewUrl = rel => {
    if (!rel) return '';
    if (rel.startsWith('/api/preview?')) return `/mcrcore/api.php?path=/api/preview&${rel.split('?')[1]}`;
    return rel;
  };
  const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

  let toastTimer = null;
  function toast(msg) {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 3200);
  }

  async function apiGet(path, qs = '') {
    const r = await fetch(apiUrl(path, qs), { cache: 'no-store' });
    return await r.json();
  }
  async function apiPost(path, body = {}) {
    try {
      const r = await fetch(apiUrl(path), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-MCR-Action': '1' },
        body: JSON.stringify(body),
      });
      return await r.json();
    } catch (e) {
      return { ok: false, error: e.message || String(e) };
    }
  }

  function fmtBytes(b) {
    const n = Number(b || 0);
    if (n <= 0) return '0 B';
    const u = ['B', 'KB', 'MB', 'GB'];
    let i = 0, v = n;
    while (v >= 1024 && i < u.length - 1) { v /= 1024; i++; }
    return `${v.toFixed(i >= 2 ? 1 : 0)} ${u[i]}`;
  }
  function fmtSpeed(bps) {
    const n = Number(bps || 0);
    if (n <= 0) return '0.0 MB/s';
    return n >= 1048576 ? `${(n / 1048576).toFixed(2)} MB/s` : `${(n / 1024).toFixed(0)} KB/s`;
  }
  function fmtEta(sec) {
    const s = Number(sec || -1);
    if (s < 0) return '—';
    const m = Math.floor(s / 60), r = s % 60;
    return m > 0 ? `${m}m ${r}s` : `${r}s`;
  }
  function fmtCountdown(epoch) {
    if (!epoch) return '';
    const d = Number(epoch) - Math.floor(Date.now() / 1000);
    if (d <= 0) return 'Airing now';
    const days = Math.floor(d / 86400);
    const hrs = Math.floor((d % 86400) / 3600);
    return days > 0 ? `in ${days}d ${hrs}h` : `in ${hrs}h`;
  }

  let studio = null;
  let activePage = 'radar';
  let discoverMode = 'season';
  let discoverLoaded = false;
  let collectedBatch = null;
  let openSeriesId = null;
  let selectedEpForModal = null;

  // ── PAGE NAVIGATION ──
  window.switchPage = function(pg) {
    activePage = pg;
    document.querySelectorAll('.nav-tab').forEach(b => b.classList.toggle('active', b.dataset.page === pg));
    document.querySelectorAll('.page').forEach(el => el.classList.toggle('active', el.id === `page-${pg}`));
    if (pg === 'discover' && !discoverLoaded) loadDiscover(discoverMode, false);
    if (pg === 'seagate') pollSeagateOnly();
  };
  document.querySelectorAll('.nav-tab').forEach(b => b.onclick = () => switchPage(b.dataset.page));

  // ── TOP STATUS & BADGES ──
  function renderTopBar() {
    if (!studio) return;
    const wl = studio.watchlist || [];
    const props = studio.proposals || [];
    const sg = studio.seagate || {};
    const net = studio.network || {};
    const activeDl = ((sg.counts && sg.counts.active) || 0) + ((sg.counts && sg.counts.waiting) || 0);

    document.getElementById('badgeVault').textContent = String(wl.length);
    document.getElementById('badgeSeagate').textContent = String(activeDl);
    document.getElementById('badgeApprovals').textContent = String(props.length);

    const netPill = document.getElementById('netTopPill');
    const tier = (net.tier || 'offline').toUpperCase();
    netPill.textContent = `📡 ${tier} (${net.mbps || 0} Mbps)`;
    netPill.className = 'pill ' + (tier === 'FAST' ? 'ok' : (tier === 'NORMAL' ? 'sky' : 'warn'));

    const sgPill = document.getElementById('seagateTopPill');
    if (sg.connected) {
      sgPill.className = 'pill btn-pill ok';
      const spd = sg.total_speed_bps > 0 ? ` • ${fmtSpeed(sg.total_speed_bps)}` : '';
      sgPill.textContent = `⚡ Seagate ${sg.mode === 'kiri_gui' ? 'Kiri' : 'RPC'}${spd}`;
    } else {
      sgPill.className = 'pill btn-pill warn';
      sgPill.textContent = '⚡ Wake Seagate RPC';
    }
  }

  // ── PAGE 1: RADAR ──
  function renderRadarPage() {
    if (!studio) return;
    const wl = studio.watchlist || [];
    const releasing = wl.filter(x => x.airing_status === 'releasing').sort((a, b) => (a.next_airing_at || 9e15) - (b.next_airing_at || 9e15));
    const featured = releasing[0] || wl[0];
    const totalOwned = wl.reduce((s, x) => s + (x.owned_episodes || []).length, 0);
    const totalMissing = wl.reduce((s, x) => s + (x.missing_episodes || []).length, 0);
    const sg = studio.seagate || {};
    const activeDl = ((sg.counts && sg.counts.active) || 0);

    const bg = document.getElementById('heroBackdrop');
    if (featured && (featured.poster_preview || featured.poster_url)) {
      bg.style.backgroundImage = `url('${previewUrl(featured.poster_preview) || featured.poster_url}')`;
    }
    if (featured && featured.airing_status === 'releasing') {
      document.getElementById('heroKickerText').textContent = `NEXT AIRING DROP • ${featured.season_label || 'ONGOING'}`;
      document.getElementById('heroTitle').textContent = `${featured.canonical_title}${featured.next_airing_ep ? ` — Ep ${featured.next_airing_ep}` : ''}`;
      document.getElementById('heroSub').textContent = featured.next_airing_at
        ? `Episode ${featured.next_airing_ep} drops ${fmtCountdown(featured.next_airing_at)}. You own ${(featured.owned_episodes||[]).length}/${featured.aired_episodes||'?'} aired episodes locally in MFlix.`
        : `Currently airing — ${(featured.owned_episodes||[]).length} episode(s) owned locally.`;
    } else {
      document.getElementById('heroKickerText').textContent = 'MC ANIM • 7-AGENT COMMAND STUDIO';
      document.getElementById('heroTitle').textContent = `${wl.length} Tracked Anime in Your Vault`;
      document.getElementById('heroSub').textContent = `${totalOwned} episodes indexed across MFlix & Kiri • ${totalMissing} aired missing episode(s) ready for verified Seagate download.`;
    }

    document.getElementById('heroStatsGrid').innerHTML = `
      <div class="hero-stat"><small>Tracked Series</small><strong style="color:var(--rose)">${wl.length}</strong></div>
      <div class="hero-stat"><small>Owned Episodes</small><strong style="color:var(--emerald)">${totalOwned}</strong></div>
      <div class="hero-stat"><small>Missing Aired</small><strong style="color:${totalMissing?'var(--amber)':'var(--muted)'}">${totalMissing}</strong></div>
      <div class="hero-stat"><small>Seagate Active</small><strong style="color:var(--cyan)">${activeDl} <span style="font-size:0.72rem;font-weight:600;color:var(--muted)">${fmtSpeed(sg.total_speed_bps)}</span></strong></div>
    `;

    // Weekly Airing Calendar
    const sched = studio.weekly_schedule || {};
    const days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    const todayIdx = (new Date().getDay() + 6) % 7;
    document.getElementById('weeklyCalendarGrid').innerHTML = days.map((d, idx) => {
      const list = sched[d] || [];
      return `
        <div class="day-col ${idx === todayIdx ? 'today' : ''}">
          <div class="day-hdr"><span>${d}${idx === todayIdx ? ' • TODAY' : ''}</span><span>${list.length}</span></div>
          ${list.length ? list.map(ev => `
            <div class="day-item" onclick="openSeriesModal('${esc(ev.id)}')">
              ${ev.poster_preview ? `<img src="${esc(previewUrl(ev.poster_preview))}" alt="" />` : ''}
              <div style="min-width:0">
                <div style="font-size:0.74rem;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(ev.title)}</div>
                <div style="font-size:0.67rem;color:var(--rose)">Ep ${ev.episode || '?'} • ${esc(ev.time_str)}</div>
              </div>
            </div>
          `).join('') : '<div style="font-size:0.7rem;color:var(--dim);margin:auto;text-align:center">No scheduled drops</div>'}
        </div>
      `;
    }).join('');
  }

  // Live AniList Autocomplete on Track Input
  let acTimer = null;
  const trackInp = document.getElementById('trackQuery');
  const acBox = document.getElementById('trackAutocomplete');
  trackInp.addEventListener('input', () => {
    const q = trackInp.value.trim();
    clearTimeout(acTimer);
    if (q.length < 3) { acBox.classList.remove('open'); return; }
    acTimer = setTimeout(async () => {
      const r = await apiGet('/api/anime/search', `q=${encodeURIComponent(q)}`);
      const res = (r && r.results) || [];
      if (!res.length) { acBox.classList.remove('open'); return; }
      acBox.innerHTML = res.map(x => `
        <div class="ac-row" onclick="quickTrackTitle('${esc(x.title).replace(/'/g, "\\'")}')">
          ${x.poster ? `<img src="${esc(x.poster)}" alt="" />` : ''}
          <div style="flex:1;min-width:0">
            <div style="font-size:0.84rem;font-weight:800">${esc(x.title)}</div>
            <div style="font-size:0.7rem;color:var(--muted)">${esc(x.format)} • ${esc(x.season || x.status)} • ${x.episodes ? x.episodes + ' eps' : 'Ongoing'}${x.score ? ` • ★ ${x.score}%` : ''}</div>
          </div>
          <span class="btn xs crimson">+ Track</span>
        </div>
      `).join('');
      acBox.classList.add('open');
    }, 340);
  });
  document.addEventListener('click', e => {
    if (!e.target.closest('.track-bar-wrap')) acBox.classList.remove('open');
  });

  window.quickTrackTitle = async function(title) {
    acBox.classList.remove('open');
    trackInp.value = '';
    const st = document.getElementById('trackStatusSel').value || 'tracking';
    const r = await apiPost('/api/anime/watchlist/add', { raw_title: title, track_status: st });
    toast(r.ok ? `⛩️ Tracking "${title}"! Syncing AniList...` : (r.error || 'Add failed'));
    await refreshStudio();
  };
  document.getElementById('trackForm').onsubmit = async (e) => {
    e.preventDefault();
    const q = trackInp.value.trim();
    if (!q) return;
    await quickTrackTitle(q);
  };

  // ── PAGE 2: SERIES VAULT & FULL EPISODE MATRIX ──
  function renderVaultPage() {
    if (!studio) return;
    const q = (document.getElementById('vaultSearch').value || '').trim().toLowerCase();
    const flt = document.getElementById('vaultFilter').value || 'all';
    const items = (studio.watchlist || []).filter(a => {
      if (q && !(a.canonical_title + ' ' + a.raw_title).toLowerCase().includes(q)) return false;
      if (flt === 'releasing' && a.airing_status !== 'releasing') return false;
      if (flt === 'missing' && !(a.missing_episodes || []).length) return false;
      if (['watching', 'tracking', 'completed'].includes(flt) && a.track_status !== flt) return false;
      return true;
    });

    const grid = document.getElementById('vaultPosterGrid');
    if (!items.length) {
      grid.innerHTML = '<div class="empty-box" style="grid-column:1/-1">No anime match this filter. Track a show on Radar or click Import MFlix!</div>';
      return;
    }

    grid.innerHTML = items.map(a => {
      const owned = (a.owned_episodes || []).length;
      const missing = (a.missing_episodes || []).length;
      const tot = Number(a.total_episodes || a.aired_episodes || owned || 1);
      const watched = Number(a.watched_episodes || 0);
      const pct = Math.min(100, Math.round((watched / Math.max(1, tot)) * 100));
      const posterSrc = previewUrl(a.poster_preview) || a.poster_url || '';
      const mono = (a.canonical_title || 'A').slice(0, 2).toUpperCase();
      return `
        <div class="poster-card" onclick="openSeriesModal('${esc(a.id)}')">
          <div class="poster-art">
            ${posterSrc ? `<img loading="lazy" src="${esc(posterSrc)}" alt="${esc(a.canonical_title)}" />` : `<div class="poster-mono">${esc(mono)}</div>`}
            <div class="poster-scrim"></div>
            <div class="poster-top-tags">
              ${a.airing_status === 'releasing'
                ? `<span class="pill ok" style="padding:2px 7px;font-size:0.63rem">● AIRING</span>`
                : `<span class="pill" style="padding:2px 7px;font-size:0.63rem;background:rgba(7,9,15,0.75)">${esc(a.track_status.toUpperCase())}</span>`}
              ${missing > 0 ? `<span class="pill crimson" style="padding:2px 7px;font-size:0.63rem">-${missing} miss</span>` : '<span class="pill ok" style="padding:2px 7px;font-size:0.63rem">✓ Full</span>'}
            </div>
          </div>
          <div class="poster-body">
            <div class="poster-title">${esc(a.canonical_title)}</div>
            <div style="display:flex;justify-content:space-between;font-size:0.71rem;color:var(--muted)">
              <span>Owned <b style="color:var(--emerald)">${owned}/${a.aired_episodes || a.total_episodes || '?'}</b></span>
              <span>Watched <b style="color:#d8b4fe">${watched}</b></span>
            </div>
            <div class="prog-track"><div class="prog-fill" style="width:${pct}%"></div></div>
          </div>
        </div>
      `;
    }).join('');
  }
  document.getElementById('vaultSearch').oninput = renderVaultPage;
  document.getElementById('vaultFilter').onchange = renderVaultPage;

  // Full Series Detail Drawer / Modal
  window.openSeriesModal = function(id) {
    openSeriesId = id;
    selectedEpForModal = null;
    renderSeriesModal();
    document.getElementById('seriesModalBg').classList.add('open');
  };
  window.closeSeriesModal = function() {
    openSeriesId = null;
    selectedEpForModal = null;
    document.getElementById('seriesModalBg').classList.remove('open');
  };
  document.getElementById('seriesModalBg').onclick = e => {
    if (e.target.id === 'seriesModalBg') closeSeriesModal();
  };

  function renderSeriesModal() {
    if (!openSeriesId || !studio) return;
    const a = (studio.watchlist || []).find(x => x.id === openSeriesId);
    if (!a) { closeSeriesModal(); return; }
    const ownedSet = new Set(a.owned_episodes || []);
    const partSet = new Set(a.partial_episodes || []);
    const watchedSet = new Set(a.watched_ep_list || []);
    const mflixIds = a.mflix_ep_ids || {};
    const aired = Number(a.aired_episodes || 0);
    const total = Number(a.total_episodes || aired || Math.max(0, ...(a.owned_episodes || [0]), ...(a.partial_episodes || [0])));
    const maxEp = Math.max(total, aired, 1);
    const posterSrc = previewUrl(a.poster_preview) || a.poster_url || '';

    let epHtml = '';
    for (let ep = 1; ep <= maxEp; ep++) {
      let cls = '';
      if (watchedSet.has(ep)) cls = 'watched';
      else if (ownedSet.has(ep)) cls = 'owned';
      else if (partSet.has(ep)) cls = 'partial';
      else if (ep <= aired || aired === 0) cls = 'missing';
      const isSel = selectedEpForModal === ep ? 'selected' : '';
      epHtml += `<button type="button" class="ep-btn ${cls} ${isSel}" onclick="selectModalEp(${ep})">${String(ep).padStart(2, '0')}</button>`;
    }

    let actionStrip = '<div style="font-size:0.76rem;color:var(--muted)">Click any episode pill above to watch in MFlix, stage a Tier 1 approval card, or direct-download into Seagate.</div>';
    if (selectedEpForModal !== null) {
      const ep = selectedEpForModal;
      const isOwned = ownedSet.has(ep);
      const mid = mflixIds[String(ep)];
      actionStrip = `
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:12px 14px;border-radius:14px;background:rgba(225,29,72,0.10);border:1px solid rgba(225,29,72,0.38)">
          <div>
            <b style="font-size:0.88rem">Episode ${ep}</b>
            <div style="font-size:0.74rem;color:#cbd5e1">${isOwned ? 'Available locally in MFlix library' : (partSet.has(ep) ? 'Stalled .aria2 partial in ~/Downloads/Kiri/Anime' : 'Missing locally — ready for Kiri + AniVerifier')}</div>
          </div>
          <div style="display:flex;gap:7px;flex-wrap:wrap">
            ${isOwned ? `<a class="btn xs emerald" href="/mflix/${mid ? `?play=${mid}` : ''}" target="_blank">▶ Watch in MFlix</a>` : ''}
            <button type="button" class="btn xs sky" onclick="triggerEpisodeAction('${esc(a.id)}',${ep},'stage',this)">📋 Stage Approval Card</button>
            <button type="button" class="btn xs crimson" onclick="triggerEpisodeAction('${esc(a.id)}',${ep},'direct',this)">⚡ Direct Download → Seagate</button>
          </div>
        </div>
      `;
    }

    document.getElementById('seriesModalCard').innerHTML = `
      <div style="position:relative;padding:20px 22px;border-bottom:1px solid var(--border);background:linear-gradient(125deg,#180c15,#0d1220)">
        <div style="display:flex;gap:16px;align-items:flex-start">
          ${posterSrc ? `<img src="${esc(posterSrc)}" style="width:88px;height:124px;object-fit:cover;border-radius:12px;border:1px solid rgba(255,255,255,0.15);flex-shrink:0" />` : ''}
          <div style="flex:1;min-width:0">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px">
              <h2 style="font-size:1.25rem;font-weight:900">${esc(a.canonical_title)}</h2>
              <button type="button" class="btn xs" onclick="closeSeriesModal()">✕</button>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin:7px 0 10px">
              <span class="pill ${a.airing_status==='releasing'?'ok':'sky'}">${esc((a.airing_status || 'unknown').toUpperCase())}</span>
              ${a.season_label ? `<span class="pill">${esc(a.season_label)}</span>` : ''}
              ${a.next_airing_ep ? `<span class="pill crimson">Next Ep ${a.next_airing_ep} ${fmtCountdown(a.next_airing_at)}</span>` : ''}
              <span class="pill ok">${ownedSet.size} Owned</span>
              <span class="pill purple">${a.watched_episodes || 0} Watched</span>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
              <select class="input" style="padding:5px 9px;font-size:0.75rem" onchange="patchWatchStatus('${esc(a.id)}',this.value)">
                <option value="tracking" ${a.track_status==='tracking'?'selected':''}>Tracking</option>
                <option value="watching" ${a.track_status==='watching'?'selected':''}>Watching</option>
                <option value="paused" ${a.track_status==='paused'?'selected':''}>Paused</option>
                <option value="completed" ${a.track_status==='completed'?'selected':''}>Completed</option>
              </select>
              <button type="button" class="btn xs" onclick="editWatchedModal('${esc(a.id)}',${a.watched_episodes||0})">✎ Set Watched</button>
              <button type="button" class="btn xs danger" onclick="removeTracked('${esc(a.id)}','${esc(a.canonical_title).replace(/'/g,"\\'")}')">🗑 Remove</button>
            </div>
          </div>
        </div>
      </div>
      <div style="padding:18px 22px;display:flex;flex-direction:column;gap:14px">
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;font-size:0.71rem;color:var(--muted)">
          <b>Full Episode Matrix (${maxEp} eps):</b>
          <span class="pill purple" style="padding:2px 7px">Watched</span>
          <span class="pill ok" style="padding:2px 7px">Owned</span>
          <span class="pill warn" style="padding:2px 7px">.aria2 Partial</span>
          <span class="pill crimson" style="padding:2px 7px">Missing</span>
        </div>
        <div class="ep-matrix">${epHtml}</div>
        ${actionStrip}
      </div>
    `;
  }

  window.selectModalEp = function(ep) {
    selectedEpForModal = ep;
    renderSeriesModal();
  };

  window.triggerEpisodeAction = async function(watchId, ep, mode, btnEl) {
    const orig = btnEl.textContent;
    btnEl.disabled = true;
    btnEl.textContent = mode === 'direct' ? '⏳ Verifying & Sending...' : '⏳ Verifying & Staging...';
    const r = await apiPost('/api/anime/dispatch_episode', { watch_id: watchId, episode: ep, mode });
    btnEl.disabled = false;
    btnEl.textContent = orig;
    if (!r.ok) {
      toast('⚠ ' + (r.error || 'Dispatch failed'));
      return;
    }
    if (mode === 'direct') {
      toast(`⚡ Sent ${r.filename} (${r.size_mb || '?'} MB) straight to Seagate!`);
      await refreshStudio();
    } else {
      toast(`📋 Staged approval card for ${r.filename} in Agents Inbox!`);
      await refreshStudio();
    }
  };

  window.patchWatchStatus = async function(id, status) {
    await apiPost('/api/anime/watchlist/update', { id, track_status: status });
    toast(`Status updated → ${status}`);
    await refreshStudio();
  };
  window.editWatchedModal = async function(id, cur) {
    const v = prompt('Episodes watched so far:', String(cur));
    if (v === null) return;
    await apiPost('/api/anime/watchlist/update', { id, watched_episodes: Math.max(0, parseInt(v, 10) || 0) });
    await refreshStudio();
  };
  window.removeTracked = async function(id, title) {
    if (!confirm(`Stop tracking "${title}" in MC Anim? (Local video files are NOT deleted.)`)) return;
    await apiPost('/api/anime/watchlist/delete', { id });
    closeSeriesModal();
    toast(`Removed "${title}"`);
    await refreshStudio();
  };

  // ── PAGE 3: ANICOLLECTOR -> ANIVERIFIER -> LIVE SEAGATE BAY ──
  window.runCollectAndVerify = async function() {
    const raw = (document.getElementById('manualLinksInput').value || '').trim();
    if (!raw) { toast('Paste at least 1 link first!'); return; }
    const dest = document.getElementById('manualDestSel').value || 'anime';
    const autoSend = !!document.getElementById('manualAutoSendChk').checked;
    const btn = document.getElementById('btnCollectVerify');
    btn.disabled = true;
    btn.textContent = '⏳ Collecting & Verifying...';
    const r = await apiPost('/api/anime/collect_verify', { links: raw, dest, auto_send: autoSend });
    btn.disabled = false;
    btn.textContent = '🔍 Collect & Verify Links';
    if (!r.ok) {
      toast('⚠ ' + (r.error || 'Collection failed'));
      return;
    }
    collectedBatch = r;
    renderCollectedBatch(r);
    const s = r.summary || {};
    toast(autoSend && r.auto_sent_count > 0
      ? `⚡ Verified ${s.verified + s.warn_1x}/${s.total} & sent ${r.auto_sent_count} straight to Seagate!`
      : `✓ AniCollector → AniVerifier: ${s.verified} 8x, ${s.warn_1x} Safe-1x, ${s.failed} blocked`);
    await pollSeagateOnly();
  };

  window.renderCollectedBatch = function(batch) {
    const box = document.getElementById('collectedBatchArea');
    if (!batch || !(batch.items || []).length) { box.innerHTML = ''; return; }
    const s = batch.summary || {};
    const validCount = (s.verified || 0) + (s.warn_1x || 0);
    box.innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px">
        <div style="display:flex;gap:7px;flex-wrap:wrap;align-items:center;font-size:0.76rem">
          <b>Pipeline Verdict:</b>
          <span class="pill ok">✅ ${s.verified || 0} Ready (8x)</span>
          <span class="pill warn">⚠ ${s.warn_1x || 0} Safe 1x</span>
          <span class="pill crimson">✕ ${s.failed || 0} Blocked</span>
        </div>
        ${validCount > 0 ? `<button type="button" class="btn xs emerald" onclick="sendAllVerifiedToSeagate()">⬇ Send All ${validCount} Verified to Seagate</button>` : ''}
      </div>
      <div style="display:flex;flex-direction:column;gap:9px">
        ${batch.items.map((it, idx) => {
          const ok = it.verdict === 'verified' || it.verdict === 'warn_1x';
          const badge = it.verdict === 'verified'
            ? '<span class="pill ok">✅ VERIFIED • 8x Split</span>'
            : (it.verdict === 'warn_1x' ? '<span class="pill warn">⚠ VERIFIED • Safe 1x</span>' : '<span class="pill crimson">❌ BLOCKED</span>');
          const sentTag = it.seagate_result && it.seagate_result.ok
            ? `<span class="pill sky">⚡ Queued (GID ${esc(it.seagate_result.gid)})</span>`
            : '';
          return `
            <div class="link-card ${esc(it.verdict)}">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
                  ${badge}
                  <span class="pill">${esc(it.host || 'direct')}</span>
                  ${it.size_mb ? `<span class="pill sky">${it.size_mb} MB</span>` : ''}
                  ${sentTag}
                </div>
                ${ok ? `<button type="button" class="btn xs emerald" onclick="sendOneVerifiedToSeagate(${idx},this)">⬇ Send to Seagate</button>` : ''}
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                <input class="input" id="colFname_${idx}" value="${esc(it.filename || '')}" style="flex:1;min-width:200px;padding:5px 9px;font-size:0.78rem" ${ok ? '' : 'disabled'} />
                <select class="input" id="colDest_${idx}" style="padding:5px 8px;font-size:0.75rem" ${ok ? '' : 'disabled'}>
                  <option value="anime" ${(it.dest||'anime')==='anime'?'selected':''}>Kiri/Anime</option>
                  <option value="seagate" ${it.dest==='seagate'?'selected':''}>Seagate</option>
                </select>
              </div>
              <div style="font-size:0.72rem;color:#cbd5e1">${esc(it.verify_reason || it.collector_note || '')}</div>
              <div style="font-size:0.68rem;color:var(--dim);word-break:break-all">${esc(it.direct_url)}</div>
            </div>
          `;
        }).join('')}
      </div>
    `;
  };

  window.sendOneVerifiedToSeagate = async function(idx, btnEl) {
    if (!collectedBatch || !collectedBatch.items[idx]) return;
    const it = collectedBatch.items[idx];
    const fname = (document.getElementById(`colFname_${idx}`)?.value || it.filename || '').trim();
    const dest = document.getElementById(`colDest_${idx}`)?.value || it.dest || 'anime';
    if (btnEl) { btnEl.disabled = true; btnEl.textContent = '⏳ Sending...'; }
    const r = await apiPost('/api/anime/seagate/add', {
      url: it.direct_url,
      filename: fname,
      dest,
      referer: it.referer || '',
      single_stream: !!it.single_stream,
      meta: { category: dest, via: 'anicollector_aniverifier' },
    });
    if (r.ok) {
      it.seagate_result = r;
      toast(`⚡ Queued "${r.filename}" in Seagate (${r.streams}x)!`);
      renderCollectedBatch(collectedBatch);
      await pollSeagateOnly();
    } else {
      toast('⚠ ' + (r.error || 'Seagate rejected link'));
      if (btnEl) { btnEl.disabled = false; btnEl.textContent = '⬇ Send to Seagate'; }
    }
  };

  window.sendAllVerifiedToSeagate = async function() {
    if (!collectedBatch) return;
    let sent = 0;
    for (let i = 0; i < collectedBatch.items.length; i++) {
      const it = collectedBatch.items[i];
      if ((it.verdict === 'verified' || it.verdict === 'warn_1x') && !(it.seagate_result && it.seagate_result.ok)) {
        await sendOneVerifiedToSeagate(i, null);
        if (it.seagate_result && it.seagate_result.ok) sent++;
      }
    }
    toast(`⚡ Handed off ${sent} verified link(s) to Seagate!`);
  };

  function renderSeagatePage() {
    if (!studio) return;
    const sg = studio.seagate || {};
    const badge = document.getElementById('seagateModeBadge');
    const spd = document.getElementById('seagateSpeedBadge');
    if (sg.connected) {
      badge.className = 'pill ok';
      badge.textContent = sg.mode === 'kiri_gui'
        ? `🟢 Connected to Kiri GUI RPC (:${sg.rpc_port})`
        : `🔵 Connected to Headless Seagate RPC (:${sg.rpc_port})`;
    } else {
      badge.className = 'pill warn';
      badge.textContent = '⚪ Seagate RPC Standby (Click Wake or Send a Link)';
    }
    spd.textContent = `${fmtSpeed(sg.total_speed_bps)} • ${(sg.overall_pct || 0).toFixed(1)}%`;

    const rows = sg.rows || [];
    const listEl = document.getElementById('seagateRowsList');
    if (!rows.length) {
      listEl.innerHTML = '<div class="empty-box">Seagate queue is clear. Paste links above (AniCollector → AniVerifier) or click any missing episode in Vault to start an 8x download!</div>';
    } else {
      listEl.innerHTML = rows.map(r => {
        const stCls = r.status === 'active' ? 'ok' : (r.status === 'error' ? 'crimson' : (r.status === 'complete' ? 'sky' : 'warn'));
        return `
          <div class="sg-row">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
              <div style="min-width:0">
                <b style="font-size:0.84rem">${esc(r.filename)}</b>
                <div style="font-size:0.69rem;color:var(--muted)">${esc(r.dir)} • ${fmtBytes(r.completed_bytes)} / ${fmtBytes(r.total_bytes)}${r.error_message ? ` • <span style="color:#fda4af">Err ${esc(r.error_code)}: ${esc(r.error_message)}</span>` : ''}</div>
              </div>
              <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
                <span class="pill ${stCls}">${esc(r.status.toUpperCase())} ${r.pct}%</span>
                ${r.status === 'active' ? `<span class="pill sky">${fmtSpeed(r.speed_bps)} • ETA ${fmtEta(r.eta_sec)}</span>` : ''}
                ${r.status === 'active' ? `<button type="button" class="btn xs" onclick="seagateCtrl('pause','${esc(r.gid)}')">⏸</button>` : ''}
                ${r.status === 'paused' ? `<button type="button" class="btn xs emerald" onclick="seagateCtrl('resume','${esc(r.gid)}')">▶</button>` : ''}
                ${r.status === 'error' ? `<button type="button" class="btn xs sky" onclick="seagateCtrl('retry_1x','${esc(r.gid)}')">🔁 Retry 1x Safe</button>` : ''}
                <button type="button" class="btn xs danger" onclick="seagateCtrl('remove','${esc(r.gid)}')">✕</button>
              </div>
            </div>
            <div class="prog-track"><div class="prog-fill" style="width:${Math.min(100, r.pct || 0)}%"></div></div>
          </div>
        `;
      }).join('');
    }

    // Disk staging (partials + completed)
    const done = studio.kiri_completed || [];
    const part = studio.kiri_partials || [];
    document.getElementById('diskStagingArea').innerHTML = (done.length || part.length) ? `
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px">
        <div class="sg-row">
          <b style="font-size:0.8rem;color:var(--amber)">⏳ Stalled .aria2 Partials (${part.length})</b>
          ${part.length ? part.map(p => `<div style="font-size:0.74rem;color:#cbd5e1">• <code>${esc(p.name)}</code> (${p.size_mb} MB • ${p.age_hours}h old)</div>`).join('') : '<div style="font-size:0.73rem;color:var(--dim)">None</div>'}
        </div>
        <div class="sg-row">
          <b style="font-size:0.8rem;color:var(--emerald)">✓ Completed in ~/Downloads/Kiri/Anime (${done.length})</b>
          ${done.length ? done.map(p => `<div style="font-size:0.74rem;color:#cbd5e1">• <code>${esc(p.name)}</code> (${p.size_mb} MB)</div>`).join('') : '<div style="font-size:0.73rem;color:var(--dim)">All organized cleanly into MFlix SSD</div>'}
        </div>
      </div>
    ` : '<div class="empty-box">No waiting files or stalled .aria2 partials on disk — ~/Downloads/Kiri/Anime is spotless!</div>';
  }

  window.wakeSeagateRpc = async function() {
    toast('Connecting to Kiri × Seagate JSON-RPC...');
    const r = await apiPost('/api/anime/seagate/control', { action: 'wake' });
    toast(r.ok ? `⚡ Seagate RPC online (${r.mode})` : (r.error || 'Could not wake Seagate RPC'));
    await pollSeagateOnly();
  };

  window.seagateCtrl = async function(action, gid = '', speed_cap = '') {
    const r = await apiPost('/api/anime/seagate/control', { action, gid, speed_cap });
    toast(r.ok ? `Seagate: ${action}` : (r.error || 'Control failed'));
    await pollSeagateOnly();
  };

  async function pollSeagateOnly() {
    const r = await apiGet('/api/anime/seagate');
    if (r && r.ok && studio) {
      studio.seagate = r.seagate;
      renderTopBar();
      renderSeagatePage();
    }
  }

  // ── PAGE 4: 7-AGENT OPERATIONS & APPROVALS ──
  window.renderAgentsPage = function() {
    if (!studio) return;
    const ags = studio.agents || [];
    document.getElementById('sevenAgentGrid').innerHTML = ags.map(a => {
      const h = a.health || {};
      const onDemand = Number(a.interval_min || 0) <= 0;
      return `
        <div class="agent-card" style="border-top-color:${esc(a.accent)}">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
            <div>
              <div style="font-weight:900;color:${esc(a.accent)};font-size:0.95rem">${esc(a.name)}</div>
              <div style="font-size:0.68rem;color:var(--muted)">${onDemand ? '⚡ On-Demand' : `💧 Drip every ${a.interval_min}m`} • ${esc(a.min_network)}</div>
            </div>
            <span class="pill" style="padding:2px 7px;font-size:0.63rem">${esc(a.last_status)}</span>
          </div>
          <div style="font-size:0.74rem;color:#cbd5e1;line-height:1.4">${esc(a.title)}</div>
          <div style="display:flex;justify-content:space-between;font-size:0.71rem;color:var(--muted);margin-top:auto;padding-top:6px;border-top:1px solid var(--border)">
            <span>Accuracy: <b style="color:var(--emerald)">${h.approval_pct ?? 100}%</b></span>
            <span>Pending: <b>${a.pending_count}/${a.pending_cap}</b></span>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
            <label style="font-size:0.7rem;color:var(--muted);display:flex;align-items:center;gap:5px">
              <input type="checkbox" ${a.enabled ? 'checked' : ''} onchange="patchAgentPolicy('${esc(a.id)}',{enabled:this.checked})" /> Active
            </label>
            ${onDemand
              ? `<button type="button" class="btn xs sky" onclick="switchPage('seagate')">Open Intake ↗</button>`
              : `<button type="button" class="btn xs crimson" onclick="runOneAgent('${esc(a.id)}')">▶ Run Now</button>`}
          </div>
        </div>
      `;
    }).join('');

    const af = document.getElementById('agentsPropFilter').value || '';
    const props = (studio.proposals || []).filter(p => !af || p.agent_id === af);
    document.getElementById('agentsPropCount').textContent = String(props.length);
    const fmtKv = o => Object.entries(o || {}).map(([k, v]) => `<div><span style="color:var(--dim)">${esc(k)}:</span> ${esc(typeof v === 'object' ? JSON.stringify(v) : v)}</div>`).join('') || '—';

    document.getElementById('animeApprovalsGrid').innerHTML = props.length ? props.map(p => `
      <div class="prop-card">
        <div class="prop-body">
          <div style="display:flex;justify-content:space-between;gap:6px;align-items:center">
            <span class="pill crimson">${esc(p.agent_id.toUpperCase())} → ${esc(p.target_app.toUpperCase())}</span>
            <span class="pill ok">${Math.round((p.confidence || 0.9) * 100)}%</span>
          </div>
          <div style="font-weight:800;font-size:0.9rem">${esc(p.title)}</div>
          <div style="font-size:0.77rem;color:#cbd5e1;line-height:1.42">${esc(p.summary)}</div>
          ${p.verify_note ? `<div style="font-size:0.72rem;color:#7dd3fc;background:rgba(56,189,248,0.08);padding:7px 9px;border-radius:8px">🔍 ${esc(p.verify_note)}</div>` : ''}
          <div class="diff-box">
            <div class="diff-col"><b>Before</b>${fmtKv(p.before)}</div>
            <div class="diff-col"><b>After</b>${fmtKv(p.after)}</div>
          </div>
          <div style="display:flex;gap:7px;margin-top:auto;padding-top:6px">
            <button type="button" class="btn xs emerald" style="flex:1" onclick="decideProp('${esc(p.id)}','approve',this)">✓ Authorize &amp; Apply</button>
            <button type="button" class="btn xs danger" onclick="decideProp('${esc(p.id)}','reject',this)">✕ Skip</button>
          </div>
        </div>
      </div>
    `).join('') : '<div class="empty-box" style="grid-column:1/-1">🌿 Zero pending anime approvals — all caught up!</div>';

    const app = studio.applied || [];
    document.getElementById('animeAppliedBody').innerHTML = app.length ? app.map(p => `
      <tr>
        <td style="font-family:monospace;color:var(--muted)">${esc((p.applied_at || '').slice(5,16).replace('T',' '))}</td>
        <td><b>${esc(p.agent_id)}</b></td>
        <td>${esc(p.title)}</td>
        <td><span class="pill ok">${esc(p.status)}</span></td>
        <td>${p.has_rollback ? `<button type="button" class="btn xs danger" onclick="rollbackProp('${esc(p.id)}')">↩ Rollback</button>` : '—'}</td>
      </tr>
    `).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:14px">No applied anime actions yet.</td></tr>';

    const runs = studio.runs || [];
    document.getElementById('animeRunsBody').innerHTML = runs.length ? runs.map(r => `
      <tr>
        <td style="font-family:monospace;color:var(--muted)">${esc((r.started_at || '').slice(5,16).replace('T',' '))}</td>
        <td><b>${esc(r.agent_id)}</b></td>
        <td>${esc(r.trigger_type)}</td>
        <td><span class="pill ${r.status==='completed'?'ok':(r.status==='error'?'crimson':'warn')}">${esc(r.status)}</span></td>
        <td>${r.items_scanned}</td>
        <td>${r.proposals_created}</td>
        <td style="color:#cbd5e1">${esc(r.summary || r.error)}</td>
      </tr>
    `).join('') : '<tr><td colspan="7" style="text-align:center;color:var(--muted);padding:14px">No anime agent runs logged yet.</td></tr>';
  };

  window.patchAgentPolicy = async function(id, patch) {
    const r = await apiPost('/api/agents/update', { id, ...patch });
    toast(r.ok ? `Updated ${id}` : (r.error || 'Update failed'));
    await refreshStudio();
  };
  window.decideProp = async function(id, action, btnEl) {
    if (btnEl) { btnEl.disabled = true; btnEl.textContent = '⏳...'; }
    const r = await apiPost(`/api/proposals/${action}`, { id });
    toast(r.ok ? (action === 'approve' ? '✓ Applied cleanly!' : 'Skipped') : (r.error || 'Failed'));
    await refreshStudio();
  };
  window.rollbackProp = async function(id) {
    if (!confirm('Roll back this authorized anime action?')) return;
    const r = await apiPost('/api/proposals/rollback', { id });
    toast(r.ok ? '↩ Rolled back cleanly!' : (r.error || 'Rollback failed'));
    await refreshStudio();
  };

  // ── PAGE 5: SEASONAL DISCOVERY & MFLIX WISHLIST ──
  window.loadDiscover = async function(mode = 'season', force = false) {
    discoverMode = mode;
    discoverLoaded = true;
    document.querySelectorAll('[data-dmode]').forEach(b => {
      b.className = 'btn xs ' + (b.dataset.dmode === mode ? 'crimson' : '');
    });
    const grid = document.getElementById('discoverGrid');
    grid.innerHTML = '<div class="empty-box" style="grid-column:1/-1">Loading AniList seasonal feed...</div>';
    const d = await apiGet('/api/anime/discover', `mode=${encodeURIComponent(mode)}&force=${force ? '1' : '0'}`);
    const items = (d && d.items) || [];
    const trackedNorm = new Set((studio?.watchlist || []).flatMap(x => [(x.canonical_title||'').toLowerCase(), (x.raw_title||'').toLowerCase()]));
    if (!items.length) {
      grid.innerHTML = `<div class="empty-box" style="grid-column:1/-1">${esc(d?.error || 'Could not reach AniList (offline).')}</div>`;
      return;
    }
    grid.innerHTML = items.map(x => {
      const isTrk = trackedNorm.has((x.title || '').toLowerCase());
      return `
        <div class="poster-card" style="cursor:default">
          <div class="poster-art">
            ${x.poster ? `<img loading="lazy" src="${esc(x.poster)}" alt="${esc(x.title)}" />` : ''}
            <div class="poster-scrim"></div>
            <div class="poster-top-tags">
              ${x.score ? `<span class="pill ok" style="padding:2px 7px;font-size:0.64rem">★ ${x.score}%</span>` : '<span></span>'}
              <span class="pill" style="padding:2px 7px;font-size:0.63rem;background:rgba(7,9,15,0.78)">${x.episodes ? x.episodes + ' eps' : esc(x.format)}</span>
            </div>
          </div>
          <div class="poster-body">
            <div class="poster-title">${esc(x.title)}</div>
            <div style="font-size:0.69rem;color:var(--muted)">${esc((x.genres || []).join(' • '))}</div>
            <div style="margin-top:auto;padding-top:6px">
              ${isTrk
                ? '<span class="pill ok" style="width:100%;justify-content:center">✓ Tracked in MC Anim</span>'
                : `<button type="button" class="btn xs crimson" style="width:100%" onclick="quickTrackTitle('${esc(x.title).replace(/'/g,"\\'")}')">+ Track in MC Anim</button>`}
            </div>
          </div>
        </div>
      `;
    }).join('');
  };

  function renderMflixWishlist() {
    if (!studio) return;
    const wl = studio.mflix_wishlist || [];
    const trackedNorm = new Set((studio.watchlist || []).flatMap(x => [(x.canonical_title||'').toLowerCase(), (x.raw_title||'').toLowerCase()]));
    const box = document.getElementById('mflixWishlistArea');
    if (!wl.length) {
      box.innerHTML = '<div class="empty-box">No anime currently sitting in your MFlix wishlist.</div>';
      return;
    }
    box.innerHTML = `<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:10px">` +
      wl.map(w => {
        const isTrk = trackedNorm.has((w.title || '').toLowerCase());
        return `
          <div class="sg-row">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
              <b style="font-size:0.86rem">${esc(w.title)}</b>
              <span class="pill ${w.status==='available'?'ok':'warn'}">${esc(w.status)}</span>
            </div>
            <div style="font-size:0.72rem;color:var(--muted)">${esc(w.year || 'Anime')} • ${esc((w.overview || 'MFlix Wishlist').slice(0, 80))}</div>
            ${isTrk
              ? '<span class="pill ok">✓ Already Tracked</span>'
              : `<button type="button" class="btn xs crimson" onclick="quickTrackTitle('${esc(w.title).replace(/'/g,"\\'")}')">+ Promote to MC Anim</button>`}
          </div>
        `;
      }).join('') + '</div>';
  }

  // ── GLOBAL PIPELINE ACTIONS ──
  window.runOneAgent = async function(agentId) {
    toast(`Waking ${agentId}...`);
    const r = await apiPost('/api/agents/run', { agent_id: agentId, ignore_cap: true });
    toast(r.ok ? `${agentId}: ${r.summary}` : (r.error || 'Agent run failed'));
    await refreshStudio();
  };
  window.runFullAnimeSync = async function() {
    toast('Running AniRadar → AniScout → AniCurator...');
    await apiPost('/api/agents/run', { agent_id: 'aniradar', ignore_cap: true });
    await apiPost('/api/agents/run', { agent_id: 'aniscout', ignore_cap: true });
    await apiPost('/api/agents/run', { agent_id: 'anicurator', ignore_cap: true });
    toast('⛩️ Full Anime Radar, Sanitizer & Progress Synced!');
    await refreshStudio();
  };
  window.importFromMflix = async function() {
    toast('Importing MFlix anime series & Kiri downloads...');
    const r = await apiPost('/api/anime/watchlist/import_mflix', {});
    toast(r.ok ? `📥 Imported ${r.imported} new series (${r.total_tracked} tracked)` : (r.error || 'Import failed'));
    await refreshStudio();
  };

  window.refreshStudio = async function() {
    const d = await apiGet('/api/anime/studio');
    if (!d || !d.ok) {
      toast('⚠ MCR Core daemon unreachable');
      return;
    }
    studio = d;
    renderTopBar();
    renderRadarPage();
    renderVaultPage();
    renderSeagatePage();
    renderAgentsPage();
    renderMflixWishlist();
    if (openSeriesId) renderSeriesModal();
  };

  refreshStudio();
  setInterval(() => {
    if (activePage === 'seagate') pollSeagateOnly();
  }, 4000);
})();
</script>
</body>
</html>
