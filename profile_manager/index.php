<?php
require_once('/var/www/html/ci_guard.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Profile Manager Studio — Mphatic Gateway</title>
  <style>
    :root {
      --bg: #070b14;
      --surface: rgba(13, 19, 34, 0.9);
      --surface-2: rgba(18, 27, 47, 0.85);
      --border: rgba(148, 163, 184, 0.14);
      --border-hi: rgba(52, 211, 153, 0.42);
      --text: #f1f5f9;
      --muted: #94a3b8;
      --emerald: #34d399;
      --sky: #38bdf8;
      --amber: #fbbf24;
      --rose: #fb7185;
      --violet: #a78bfa;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background:
        radial-gradient(circle at 12% 8%, rgba(16, 185, 129, 0.12), transparent 36%),
        radial-gradient(circle at 88% 12%, rgba(56, 189, 248, 0.10), transparent 38%),
        radial-gradient(circle at 50% 95%, rgba(139, 92, 246, 0.09), transparent 42%),
        var(--bg);
      color: var(--text);
      min-height: 100vh;
      line-height: 1.5;
    }
    a { color: inherit; text-decoration: none; }
    .shell { max-width: 1320px; margin: 0 auto; padding: 24px 20px 64px; }

    /* Header */
    .topbar {
      display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
      gap: 16px; padding-bottom: 20px; border-bottom: 1px solid var(--border); margin-bottom: 22px;
    }
    .brand-row { display: flex; align-items: center; gap: 14px; }
    .back-pill {
      display: inline-flex; align-items: center; gap: 6px; padding: 8px 13px;
      border-radius: 10px; background: var(--surface); border: 1px solid var(--border);
      font-size: 0.82rem; font-weight: 600; color: var(--muted); transition: all 0.2s;
    }
    .back-pill:hover { color: #fff; border-color: var(--sky); }
    .studio-title h1 { font-size: 1.45rem; font-weight: 800; letter-spacing: -0.02em; display: flex; align-items: center; gap: 10px; }
    .studio-badge {
      font-size: 0.66rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase;
      padding: 3px 9px; border-radius: 999px;
      background: rgba(16, 185, 129, 0.16); color: var(--emerald); border: 1px solid rgba(52, 211, 153, 0.4);
    }
    .studio-title p { font-size: 0.84rem; color: var(--muted); margin-top: 2px; }
    .top-actions { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }

    .btn {
      display: inline-flex; align-items: center; gap: 7px; padding: 9px 15px; border-radius: 10px;
      font-size: 0.82rem; font-weight: 650; border: 1px solid var(--border); cursor: pointer;
      background: var(--surface-2); color: var(--text); transition: all 0.18s;
    }
    .btn:hover { border-color: rgba(148, 163, 184, 0.4); transform: translateY(-1px); }
    .btn-primary {
      background: linear-gradient(135deg, #059669, #0284c7); border-color: rgba(56, 189, 248, 0.45);
      color: #fff; box-shadow: 0 4px 18px rgba(16, 185, 129, 0.25);
    }
    .btn-primary:hover { filter: brightness(1.08); }
    .btn:disabled { opacity: 0.55; cursor: wait; transform: none; }

    /* KPI Strip */
    .kpi-grid {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
      gap: 14px; margin-bottom: 22px;
    }
    .kpi-card {
      background: var(--surface); border: 1px solid var(--border); border-radius: 14px;
      padding: 16px 18px; backdrop-filter: blur(12px);
    }
    .kpi-label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); font-weight: 700; }
    .kpi-value { font-size: 1.65rem; font-weight: 800; margin-top: 6px; letter-spacing: -0.02em; }
    .kpi-sub { font-size: 0.76rem; color: var(--muted); margin-top: 4px; }

    /* Tabs */
    .tabs {
      display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 22px;
      padding: 6px; background: rgba(10, 15, 28, 0.8); border: 1px solid var(--border); border-radius: 13px;
    }
    .tab-btn {
      padding: 8px 15px; border-radius: 9px; border: 1px solid transparent; background: transparent;
      color: var(--muted); font-size: 0.82rem; font-weight: 650; cursor: pointer; transition: all 0.16s;
    }
    .tab-btn:hover { color: #fff; }
    .tab-btn.active {
      background: rgba(52, 211, 153, 0.14); color: var(--emerald);
      border-color: rgba(52, 211, 153, 0.35);
    }
    .panel { display: none; }
    .panel.active { display: block; }

    /* Cards & Grids */
    .tier-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(310px, 1fr)); gap: 16px; }
    .card {
      background: var(--surface); border: 1px solid var(--border); border-radius: 16px;
      padding: 20px; transition: border-color 0.2s;
    }
    .card:hover { border-color: rgba(148, 163, 184, 0.28); }
    .card h2 { font-size: 1.02rem; font-weight: 750; margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .muted { color: var(--muted); font-size: 0.84rem; }

    .pill {
      display: inline-flex; align-items: center; gap: 5px; font-size: 0.68rem; font-weight: 750;
      padding: 2px 8px; border-radius: 999px; border: 1px solid transparent; white-space: nowrap;
    }
    .pill-green { background: rgba(16, 185, 129, 0.15); color: #6ee7b7; border-color: rgba(52, 211, 153, 0.35); }
    .pill-sky { background: rgba(56, 189, 248, 0.15); color: #7dd3fc; border-color: rgba(56, 189, 248, 0.35); }
    .pill-amber { background: rgba(251, 191, 36, 0.15); color: #fde68a; border-color: rgba(251, 191, 36, 0.35); }
    .pill-rose { background: rgba(251, 113, 133, 0.16); color: #fda4af; border-color: rgba(251, 113, 133, 0.38); }
    .pill-slate { background: rgba(148, 163, 184, 0.12); color: #cbd5e1; border-color: rgba(148, 163, 184, 0.28); }
    .pill-violet { background: rgba(167, 139, 250, 0.16); color: #ddd6fe; border-color: rgba(167, 139, 250, 0.38); }

    /* Table / List */
    .filter-bar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; align-items: center; }
    .input {
      background: rgba(9, 14, 26, 0.9); border: 1px solid var(--border); color: var(--text);
      padding: 8px 13px; border-radius: 10px; font-size: 0.84rem; outline: none;
    }
    .input:focus { border-color: var(--emerald); }
    .prop-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 14px; }
    .prop-card {
      background: var(--surface); border: 1px solid var(--border); border-radius: 15px;
      padding: 16px 18px; display: flex; flex-direction: column; justify-content: space-between; gap: 12px;
    }
    .prop-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
    .prop-name { font-weight: 750; font-size: 0.98rem; color: #fff; }
    .prop-url { font-family: ui-monospace, SFMono-Regular, monospace; font-size: 0.74rem; color: var(--sky); word-break: break-all; margin-top: 2px; display: inline-block; }
    .prop-url:hover { text-decoration: underline; }
    .signal-row { display: flex; flex-wrap: wrap; gap: 6px; }
    .data-box {
      background: rgba(7, 11, 20, 0.65); border: 1px solid rgba(148, 163, 184, 0.1);
      border-radius: 10px; padding: 9px 11px; font-size: 0.77rem; color: #cbd5e1;
    }
    .data-box strong { color: #f8fafc; }
    .prop-foot { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding-top: 8px; border-top: 1px solid rgba(148, 163, 184, 0.1); font-size: 0.75rem; color: var(--muted); }
    .mini-btn {
      padding: 4px 10px; border-radius: 7px; border: 1px solid var(--border); background: rgba(30, 41, 59, 0.7);
      color: #e2e8f0; font-size: 0.72rem; font-weight: 650; cursor: pointer;
    }
    .mini-btn:hover { border-color: var(--emerald); color: var(--emerald); }

    /* Email Matrix Table */
    .table-wrap { overflow-x: auto; border: 1px solid var(--border); border-radius: 14px; background: var(--surface); }
    table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
    th, td { padding: 13px 16px; text-align: left; border-bottom: 1px solid rgba(148, 163, 184, 0.1); }
    th { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); background: rgba(9, 14, 26, 0.7); }
    tr:last-child td { border-bottom: none; }
    .mono { font-family: ui-monospace, SFMono-Regular, monospace; font-size: 0.8rem; }

    /* Checklist */
    .check-item {
      background: var(--surface); border: 1px solid var(--border); border-radius: 14px;
      padding: 15px 18px; display: flex; gap: 14px; align-items: flex-start; margin-bottom: 12px;
    }
    .check-item.done { opacity: 0.62; border-color: rgba(52, 211, 153, 0.28); }
    .check-box { width: 20px; height: 20px; accent-color: #10b981; cursor: pointer; margin-top: 2px; flex-shrink: 0; }
    .copy-block {
      margin-top: 8px; padding: 8px 11px; border-radius: 9px; background: rgba(7, 11, 20, 0.8);
      border: 1px solid rgba(148, 163, 184, 0.14); font-family: ui-monospace, monospace; font-size: 0.75rem;
      color: #a7f3d0; white-space: pre-wrap; word-break: break-word;
    }

    /* Identity Map Visual */
    .arch-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 14px; margin-bottom: 18px; }
    .tier-box {
      border-radius: 16px; padding: 18px; background: var(--surface); border: 1px solid var(--border);
      position: relative; overflow: hidden;
    }
    .tier-box::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; }
    .tier-1::before { background: linear-gradient(90deg, #34d399, #38bdf8); }
    .tier-2::before { background: linear-gradient(90deg, #38bdf8, #a78bfa); }
    .tier-3::before { background: linear-gradient(90deg, #fbbf24, #fb7185); }

    /* Modal */
    .modal-backdrop {
      position: fixed; inset: 0; background: rgba(2, 6, 23, 0.75); backdrop-filter: blur(6px);
      display: none; align-items: center; justify-content: center; z-index: 90; padding: 16px;
    }
    .modal-backdrop.open { display: flex; }
    .modal {
      width: 100%; max-width: 480px; background: #0d1425; border: 1px solid rgba(148, 163, 184, 0.22);
      border-radius: 18px; padding: 22px; box-shadow: 0 24px 60px rgba(0, 0, 0, 0.65);
    }
    .modal h3 { font-size: 1.05rem; margin-bottom: 14px; }
    .field { margin-bottom: 12px; }
    .field label { display: block; font-size: 0.76rem; color: var(--muted); margin-bottom: 5px; font-weight: 600; }
    .field input, .field select, .field textarea {
      width: 100%; background: #070b14; border: 1px solid var(--border); color: var(--text);
      padding: 9px 12px; border-radius: 10px; font-size: 0.84rem;
    }
    .toast {
      position: fixed; bottom: 22px; right: 22px; padding: 10px 16px; border-radius: 11px;
      background: #064e3b; color: #ecfdf5; border: 1px solid rgba(52, 211, 153, 0.5);
      font-size: 0.82rem; font-weight: 600; box-shadow: 0 12px 30px rgba(0,0,0,0.45);
      opacity: 0; pointer-events: none; transition: opacity 0.22s; z-index: 120;
    }
    .toast.show { opacity: 1; }
  </style>
</head>
<body>
  <div class="shell">
    <header class="topbar">
      <div class="brand-row">
        <a href="/" class="back-pill">← Gateway</a>
        <div class="studio-title">
          <h1>Profile Manager <span class="studio-badge">Identity Studio</span></h1>
          <p>Live visibility into every public profile, what data people see, Schema.org backlinks &amp; account status.</p>
        </div>
      </div>
      <div class="top-actions">
        <button class="btn" id="addPropBtn">+ Track New Profile</button>
        <button class="btn btn-primary" id="runAuditBtn">⚡ Run Live Audit</button>
      </div>
    </header>

    <!-- KPI Strip -->
    <section class="kpi-grid" id="kpiGrid">
      <div class="kpi-card"><div class="kpi-label">Public Properties</div><div class="kpi-value" id="kpiProps">—</div><div class="kpi-sub" id="kpiPropsSub">Loading registry...</div></div>
      <div class="kpi-card"><div class="kpi-label">Live Audit Health</div><div class="kpi-value" id="kpiLive" style="color:var(--emerald)">—</div><div class="kpi-sub" id="kpiLiveSub">Click Run Live Audit</div></div>
      <div class="kpi-card"><div class="kpi-label">JSON-LD &amp; Backlinks</div><div class="kpi-value" id="kpiGraph" style="color:var(--sky)">—</div><div class="kpi-sub" id="kpiGraphSub">Sites linking back to you</div></div>
      <div class="kpi-card"><div class="kpi-label">Email Privacy Guard</div><div class="kpi-value" id="kpiPrivacy" style="color:var(--emerald)">—</div><div class="kpi-sub" id="kpiPrivacySub">Public vs private exposure</div></div>
      <div class="kpi-card"><div class="kpi-label">Social Warmth</div><div class="kpi-value" id="kpiSocials" style="color:var(--amber)">—</div><div class="kpi-sub" id="kpiSocialsSub">@teqmaster27 &amp; GitHub</div></div>
    </section>

    <!-- Navigation Tabs -->
    <nav class="tabs" role="tablist">
      <button class="tab-btn active" data-tab="overview">Overview &amp; Graph</button>
      <button class="tab-btn" data-tab="properties">Public Sites &amp; Live Inspector</button>
      <button class="tab-btn" data-tab="socials">Social Accounts (@teqmaster27)</button>
      <button class="tab-btn" data-tab="contacts">Emails &amp; Data Exposure</button>
      <button class="tab-btn" data-tab="checklist">Action Checklist &amp; Quick Copy</button>
    </nav>

    <!-- TAB 1: Overview & Identity Graph -->
    <section class="panel active" id="panel-overview">
      <div class="arch-row">
        <div class="tier-box tier-1">
          <div class="pill pill-green" style="margin-bottom:10px;">TIER 1 · EXECUTIVE FRONT DOOR</div>
          <h2 style="font-size:1.06rem;margin-bottom:6px;">mphathisi.com &amp; cv.mphathisi.com</h2>
          <p class="muted">Stays calm and uncluttered for recruiters &amp; clients. Carries the root Schema.org <span class="mono">#person</span> anchor unifying Mphathisi Ndlovu, Mphatic, Teqmaster, M.P.A.S, iDevMight29K, NUST CS &amp; @teqmaster27.</p>
          <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">
            <a href="https://www.mphathisi.com" target="_blank" rel="noopener" class="mini-btn">Open mphathisi.com ↗</a>
            <a href="https://cv.mphathisi.com" target="_blank" rel="noopener" class="mini-btn">Open CV ↗</a>
          </div>
        </div>
        <div class="tier-box tier-2">
          <div class="pill pill-sky" style="margin-bottom:10px;">TIER 2 · PROOF &amp; SEO ENGINE</div>
          <h2 style="font-size:1.06rem;margin-bottom:6px;">GitHub + iDevMight29K (5 Sites)</h2>
          <p class="muted">Where your deep technical output lives without flooding mphathisi.com. GitHub Profile README + 100+ repos + 6 indexed iDevMight29K Blog essays feed authority directly back to your root identity.</p>
          <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">
            <a href="https://github.com/theteqmaster-cyber" target="_blank" rel="noopener" class="mini-btn">GitHub ↗</a>
            <a href="https://idevmight29k.vercel.app" target="_blank" rel="noopener" class="mini-btn">iDevMight29K ↗</a>
            <a href="https://idevmight29kblog.vercel.app" target="_blank" rel="noopener" class="mini-btn">Blog ↗</a>
          </div>
        </div>
        <div class="tier-box tier-3">
          <div class="pill pill-amber" style="margin-bottom:10px;">TIER 3 · STANDALONE APPS</div>
          <h2 style="font-size:1.06rem;margin-bottom:6px;">Live Vercel Apps &amp; Subdomains</h2>
          <p class="muted">Every hackathon &amp; utility site (ZimKnows, StudyBreak, Okotunes, EXORNET, Yallo, SafeNet, CS Updates, Quizzit, Heightdra) carries a clean 1-line attribution footer pointing UP to mphathisi.com &amp; GitHub.</p>
          <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">
            <a href="https://uptime-kohl.vercel.app" target="_blank" rel="noopener" class="mini-btn">Uptime Dashboard ↗</a>
          </div>
        </div>
      </div>

      <div class="tier-grid">
        <div class="card">
          <h2><span>Identity Hierarchy (One Unified Story)</span><span class="pill pill-violet">NUST CS Disambiguated</span></h2>
          <div class="data-box" style="line-height:1.8;">
            <div><strong>Root Person:</strong> Mphathisi Ndlovu (Department of Computer Science, NUST Zimbabwe)</div>
            <div><strong>Handles &amp; Aliases:</strong> <span class="mono">Mphatic</span> · <span class="mono">Teqmaster</span> · <span class="mono">@theteqmaster-cyber</span> · <span class="mono">@teqmaster27</span></div>
            <div><strong>Parent Umbrella:</strong> <strong>M.P.A.S</strong> (Architecture, R&amp;D &amp; Local-First Systems)</div>
            <div><strong>Innovation Collective &amp; Journal:</strong> <strong>iDevMight29K</strong> (Team Lead: Mphathisi Ndlovu · PM: Siyabonga P. Khumalo · Research Lead: Vongai Mukwakwambi)</div>
            <div><strong>Public Contact Standard:</strong> <span class="mono">dev@mphathisi.com</span> · <span class="mono">theteqmaster@gmail.com</span> · <span class="mono">+263 787 146 103</span> (contact/CV only)</div>
          </div>
        </div>

        <div class="card">
          <h2><span>Last Live Audit Summary</span><span class="pill pill-slate" id="lastAuditPill">Not run yet</span></h2>
          <div id="auditSummaryBox" class="muted">
            Click <strong>⚡ Run Live Audit</strong> above to fetch all public sites live, verify HTTP 200 status, inspect JSON-LD <span class="mono">sameAs</span>, verify backlinks to <span class="mono">mphathisi.com</span> &amp; GitHub, and confirm zero private email leaks.
          </div>
        </div>
      </div>

      <!-- Road to 1,000 GitHub Contributions Tracker -->
      <div class="card" style="margin-top:16px;border-color:rgba(52,211,153,0.28);">
        <h2>
          <span>🚀 Road to 1,000 GitHub Contributions (@theteqmaster-cyber)</span>
          <div style="display:flex;gap:8px;align-items:center;">
            <span class="pill pill-green" id="ghGoalBadge">Loading...</span>
            <button class="mini-btn" id="refreshGhBtn" onclick="refreshGithubStats(this)">↻ Sync GitHub</button>
          </div>
        </h2>
        <div id="ghTrackerBody" class="muted">Click <strong>↻ Sync GitHub</strong> to fetch your live public contribution total from GitHub.</div>
      </div>
    </section>

    <!-- TAB 2: Public Properties & Live Inspector -->
    <section class="panel" id="panel-properties">
      <div class="filter-bar">
        <input type="search" id="propSearch" class="input" placeholder="Search site, domain, or data shown..." style="min-width:250px;flex:1;" />
        <select id="tierFilter" class="input">
          <option value="all">All Tiers</option>
          <option value="1">Tier 1 · Executive Hub</option>
          <option value="2">Tier 2 · Proof &amp; SEO Engine</option>
          <option value="3">Tier 3 · Live Apps &amp; Demos</option>
        </select>
      </div>
      <div class="prop-list" id="propList"></div>
    </section>

    <!-- TAB 3: Social Accounts -->
    <section class="panel" id="panel-socials">
      <div class="card" style="margin-bottom:16px;">
        <h2><span>Cold-to-Warm Strategy for @teqmaster27</span><span class="pill pill-amber">Smart Rollout</span></h2>
        <p class="muted">Your TikTok, Instagram, and Facebook (<span class="mono">teqmaster27</span>) profiles are wired quietly inside Schema.org <span class="mono">sameAs</span> so Google already connects them to Mphathisi Ndlovu — while staying hidden from hero buttons until each account has a unified bio + at least 1 pinned demo post. Update any account's status below as you warm it up.</p>
      </div>
      <div class="tier-grid" id="socialList"></div>
    </section>

    <!-- TAB 4: Emails & Data Exposure -->
    <section class="panel" id="panel-contacts">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Channel / Address</th>
              <th>Exposure Policy</th>
              <th>Role</th>
              <th>Where People See It</th>
            </tr>
          </thead>
          <tbody id="contactsBody"></tbody>
        </table>
      </div>
    </section>

    <!-- TAB 5: Checklist & Quick Copy -->
    <section class="panel" id="panel-checklist">
      <div id="checklistWrap"></div>
    </section>
  </div>

  <!-- Add Custom Profile Modal -->
  <div class="modal-backdrop" id="addModal">
    <div class="modal">
      <h3>Track a New Public Profile or Site</h3>
      <div class="field"><label>Name</label><input id="fName" placeholder="e.g. LinkedIn or New App" /></div>
      <div class="field"><label>Public URL</label><input id="fUrl" placeholder="https://..." /></div>
      <div class="field"><label>Tier</label>
        <select id="fTier">
          <option value="1">Tier 1 · Executive Hub</option>
          <option value="2">Tier 2 · Proof &amp; SEO Engine</option>
          <option value="3" selected>Tier 3 · Live Apps &amp; Demos</option>
        </select>
      </div>
      <div class="field"><label>GitHub Repo (optional)</label><input id="fRepo" placeholder="https://github.com/theteqmaster-cyber/..." /></div>
      <div class="field"><label>What Data People See</label><textarea id="fData" rows="2" placeholder="Name, links, bio, contact info shown on this profile..."></textarea></div>
      <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
        <button class="btn" id="cancelModalBtn">Cancel</button>
        <button class="btn btn-primary" id="savePropBtn">Save Profile</button>
      </div>
    </div>
  </div>

  <div class="toast" id="toast"></div>

  <script>
    let DATA = { registry: null, state: null, audit: null };

    function esc(s) {
      return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }
    function toast(msg) {
      const el = document.getElementById('toast');
      el.textContent = msg;
      el.classList.add('show');
      clearTimeout(el._t);
      el._t = setTimeout(() => el.classList.remove('show'), 2600);
    }
    function copyText(text) {
      navigator.clipboard.writeText(text).then(() => toast('Copied to clipboard'));
    }

    async function loadAll() {
      const res = await fetch('/profile_manager/api.php?action=overview');
      DATA = await res.json();
      renderAll();
      if (!DATA.github || !DATA.github.public_contributions_365) {
        refreshGithubStats();
      }
    }

    async function refreshGithubStats(btn = null) {
      if (btn) { btn.disabled = true; btn.textContent = '⏳...'; }
      try {
        const res = await fetch('/profile_manager/api.php?action=github_stats');
        const g = await res.json();
        DATA.github = g;
        renderGithubTracker();
        if (btn) toast('Synced live GitHub contribution stats!');
      } catch (e) {
        if (btn) toast('GitHub sync failed: ' + e.message);
      } finally {
        if (btn) { btn.disabled = false; btn.textContent = '↻ Sync GitHub'; }
      }
    }

    function renderGithubTracker() {
      const g = DATA.github || {};
      const pub = Number(g.public_contributions_365 || 0);
      const priv = Number(g.known_private_2026 || 169);
      const goal = Number(g.goal || 1000);
      const combined = pub + priv;
      const pctPub = Math.min(100, Math.round((pub / goal) * 100));
      const pctComb = Math.min(100, Math.round((combined / goal) * 100));
      const badge = document.getElementById('ghGoalBadge');
      const body = document.getElementById('ghTrackerBody');
      if (!pub) {
        badge.textContent = 'Click Sync';
        return;
      }
      badge.textContent = `${pub} Public · ~${combined} Total / ${goal}`;
      badge.className = 'pill ' + (combined >= goal ? 'pill-green' : 'pill-sky');
      body.innerHTML = `
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:10px;margin:10px 0 14px;">
          <div class="data-box"><div><strong>Public (365d Live)</strong></div><div style="font-size:1.3rem;font-weight:800;color:var(--emerald);">${pub}</div><div class="muted">${Math.max(0, goal - pub)} left (public-only)</div></div>
          <div class="data-box"><div><strong>Private 2026 Repos</strong></div><div style="font-size:1.3rem;font-weight:800;color:var(--violet);">+${priv}</div><div class="muted">11 private repos (159 commits)</div></div>
          <div class="data-box"><div><strong>Combined Potential</strong></div><div style="font-size:1.3rem;font-weight:800;color:var(--sky);">${combined} / ${goal}</div><div class="muted">${combined >= goal ? '🎉 Goal crossed!' : (goal - combined) + ' left w/ private enabled'}</div></div>
          <div class="data-box"><div><strong>Public Repos</strong></div><div style="font-size:1.3rem;font-weight:800;color:#fff;">${g.public_repos || '—'}</div><div class="muted">Synced ${esc((g.fetched_at || '').replace('T',' ').slice(0,16))} UTC</div></div>
        </div>
        <div style="background:rgba(15,23,42,0.9);border:1px solid var(--border);border-radius:999px;height:12px;overflow:hidden;position:relative;">
          <div style="position:absolute;inset:0;width:${pctComb}%;background:linear-gradient(90deg,rgba(167,139,250,0.45),rgba(56,189,248,0.55));border-radius:999px;"></div>
          <div style="position:relative;height:100%;width:${pctPub}%;background:linear-gradient(90deg,#10b981,#38bdf8);border-radius:999px;"></div>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:0.74rem;color:var(--muted);margin-top:6px;">
          <span>Green = Public (${pctPub}%) · Purple/Blue = With Private Contributions Enabled (${pctComb}%)</span>
          <a href="https://github.com/theteqmaster-cyber" target="_blank" rel="noopener" style="color:var(--sky);">Open GitHub Graph ↗</a>
        </div>`;
    }

    async function saveState(patch) {
      const res = await fetch('/profile_manager/api.php?action=save_state', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(patch)
      });
      const out = await res.json();
      if (out.ok) {
        DATA.state = out.state;
        renderAll();
      }
    }

    async function probeTarget(id = 'all', btn = null) {
      if (btn) { btn.disabled = true; btn._old = btn.textContent; btn.textContent = id === 'all' ? '⏳ Auditing live sites...' : '⏳...'; }
      try {
        const res = await fetch('/profile_manager/api.php?action=probe', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id })
        });
        const out = await res.json();
        if (out.ok) {
          DATA.audit = out.audit;
          renderAll();
          toast(id === 'all' ? 'Live audit completed across all properties!' : 'Site re-probed!');
        }
      } catch (e) {
        toast('Audit error: ' + e.message);
      } finally {
        if (btn) { btn.disabled = false; btn.textContent = btn._old; }
      }
    }

    function allProperties() {
      return [...(DATA.registry?.properties || []), ...(DATA.state?.custom_properties || [])];
    }

    function renderAll() {
      const props = allProperties();
      const results = DATA.audit?.results || {};
      const contacts = DATA.registry?.contacts || [];
      const socials = DATA.registry?.socials || [];
      const sStatus = DATA.state?.social_status || {};

      // KPIs
      document.getElementById('kpiProps').textContent = props.length;
      const t1 = props.filter(p => p.tier === 1).length;
      const t2 = props.filter(p => p.tier === 2).length;
      const t3 = props.filter(p => p.tier === 3).length;
      document.getElementById('kpiPropsSub').textContent = `T1: ${t1} · T2: ${t2} · T3: ${t3}`;

      const probedList = props.map(p => results[p.id]).filter(Boolean);
      const okCount = probedList.filter(r => r.ok).length;
      document.getElementById('kpiLive').textContent = probedList.length ? `${okCount} / ${probedList.length}` : 'Pending';
      document.getElementById('kpiLiveSub').textContent = DATA.audit?.last_full_run ? `Last run: ${DATA.audit.last_full_run.replace('T',' ').slice(0,16)} UTC` : 'Run live audit to probe HTTP status';

      const linkedCount = probedList.filter(r => r.links_mphathisi_com || r.links_github || r.jsonld_blocks > 0).length;
      document.getElementById('kpiGraph').textContent = probedList.length ? `${linkedCount} / ${probedList.length}` : 'Ready';
      document.getElementById('kpiGraphSub').textContent = probedList.length ? `${probedList.filter(r => r.jsonld_blocks > 0).length} with valid JSON-LD` : 'Backlinks & JSON-LD checks';

      const leaks = probedList.filter(r => r.private_email_leaked || r.dead_org_email).length;
      const pubContacts = contacts.filter(c => c.visibility !== 'private').length;
      const privContacts = contacts.filter(c => c.visibility === 'private').length;
      document.getElementById('kpiPrivacy').textContent = probedList.length ? (leaks === 0 ? 'CLEAN' : `${leaks} Alert`) : `${pubContacts} Pub / ${privContacts} Priv`;
      document.getElementById('kpiPrivacy').style.color = leaks > 0 ? 'var(--rose)' : 'var(--emerald)';
      document.getElementById('kpiPrivacySub').textContent = leaks > 0 ? 'Dead or private email spotted!' : `${pubContacts} public · ${privContacts} kept private`;

      const warmSocials = socials.filter(s => (sStatus[s.id] || s.default_status) === 'active').length;
      document.getElementById('kpiSocials').textContent = `${warmSocials} / ${socials.length} Active`;
      document.getElementById('kpiSocialsSub').textContent = `${socials.length - warmSocials} cold (@teqmaster27)`;

      // Last audit summary box
      const pill = document.getElementById('lastAuditPill');
      const box = document.getElementById('auditSummaryBox');
      if (probedList.length) {
        pill.textContent = `${okCount}/${probedList.length} OK`;
        pill.className = 'pill ' + (okCount === probedList.length ? 'pill-green' : 'pill-amber');
        const deadMails = probedList.filter(r => r.dead_org_email).length;
        const privLeaks = probedList.filter(r => r.private_email_leaked).length;
        const avgMs = Math.round(probedList.reduce((a, b) => a + (b.latency_ms || 0), 0) / probedList.length);
        box.innerHTML = `
          <div class="data-box" style="line-height:1.85;">
            <div><strong>HTTP Reachability:</strong> ${okCount} / ${probedList.length} healthy (avg ${avgMs} ms)</div>
            <div><strong>Reciprocal Backlinks:</strong> ${probedList.filter(r => r.links_mphathisi_com).length} link to <span class="mono">mphathisi.com</span> · ${probedList.filter(r => r.links_github).length} link to <span class="mono">GitHub</span></div>
            <div><strong>Schema.org JSON-LD:</strong> ${probedList.filter(r => r.jsonld_blocks > 0).length} sites verified with structured Person/Org graphs</div>
            <div><strong>Dead @idevmight29k.org Emails:</strong> <span style="color:${deadMails ? 'var(--rose)' : 'var(--emerald)'};font-weight:700;">${deadMails}</span> &middot; <strong>Private Email Leaks:</strong> <span style="color:${privLeaks ? 'var(--rose)' : 'var(--emerald)'};font-weight:700;">${privLeaks}</span></div>
          </div>`;
      }

      renderProperties(props, results);
      renderSocials(socials, sStatus, DATA.state?.social_notes || {});
      renderContacts(contacts);
      renderChecklist(DATA.registry?.checklist || [], DATA.state?.checklist_done || {});
      renderGithubTracker();
    }

    function renderProperties(props, results) {
      const q = (document.getElementById('propSearch').value || '').toLowerCase();
      const tf = document.getElementById('tierFilter').value;
      const filtered = props.filter(p => {
        if (tf !== 'all' && String(p.tier) !== tf) return false;
        if (!q) return true;
        return (p.name + ' ' + p.url + ' ' + p.purpose + ' ' + p.data_shown).toLowerCase().includes(q);
      });

      const list = document.getElementById('propList');
      list.innerHTML = filtered.map(p => {
        const r = results[p.id];
        const statusPill = !r
          ? '<span class="pill pill-slate">Unchecked</span>'
          : (r.ok ? `<span class="pill pill-green">${r.http_code} · ${r.latency_ms}ms</span>` : `<span class="pill pill-rose">ERR ${r.http_code || ''}</span>`);
        const tierPill = p.tier === 1 ? 'pill-green' : (p.tier === 2 ? 'pill-sky' : 'pill-amber');

        let signals = '';
        if (r) {
          if (r.jsonld_blocks > 0) signals += `<span class="pill pill-violet">JSON-LD (${r.same_as_count} sameAs)</span>`;
          if (r.links_mphathisi_com) signals += `<span class="pill pill-green">→ mphathisi.com</span>`;
          if (r.links_github) signals += `<span class="pill pill-sky">→ GitHub</span>`;
          if (r.mentions_mpas) signals += `<span class="pill pill-slate">M.P.A.S</span>`;
          if (r.dead_org_email) signals += `<span class="pill pill-rose">⚠ Dead @idevmight29k.org</span>`;
          if (r.private_email_leaked) signals += `<span class="pill pill-rose">⚠ Private Email Visible</span>`;
          if (r.visible_emails && r.visible_emails.length) {
            signals += `<span class="pill pill-slate">Emails: ${esc(r.visible_emails.join(', '))}</span>`;
          }
        }

        return `
          <article class="prop-card">
            <div>
              <div class="prop-head">
                <div>
                  <div class="prop-name">${esc(p.name)}</div>
                  <a href="${esc(p.url)}" target="_blank" rel="noopener" class="prop-url">${esc(p.url)} ↗</a>
                </div>
                ${statusPill}
              </div>
              <div style="margin:8px 0 10px;display:flex;gap:6px;flex-wrap:wrap;">
                <span class="pill ${tierPill}">${esc(p.tier_label)}</span>
                ${p.repo ? `<a href="${esc(p.repo)}" target="_blank" rel="noopener" class="pill pill-slate">Source Repo ↗</a>` : ''}
              </div>
              <div class="data-box">
                <div><strong>What people see:</strong> ${esc(p.data_shown)}</div>
                ${r && r.title ? `<div style="margin-top:4px;color:var(--muted);"><strong>Live &lt;title&gt;:</strong> ${esc(r.title)}</div>` : ''}
              </div>
              ${signals ? `<div class="signal-row" style="margin-top:10px;">${signals}</div>` : ''}
            </div>
            <div class="prop-foot">
              <span>${esc(p.purpose)}</span>
              <div style="display:flex;gap:6px;">
                <button class="mini-btn" onclick="probeTarget('${esc(p.id)}', this)">Probe</button>
                ${p.custom ? `<button class="mini-btn" style="color:var(--rose);" onclick="deleteCustom('${esc(p.id)}')">Remove</button>` : ''}
              </div>
            </div>
          </article>`;
      }).join('');
    }

    function renderSocials(socials, sStatus, sNotes) {
      const wrap = document.getElementById('socialList');
      wrap.innerHTML = socials.map(s => {
        const cur = sStatus[s.id] || s.default_status;
        const note = sNotes[s.id] ?? s.notes;
        const badge = cur === 'active' ? 'pill-green' : (cur === 'warming' ? 'pill-sky' : 'pill-amber');
        return `
          <div class="card">
            <h2>
              <span>${esc(s.platform)} <span class="mono" style="color:var(--sky);font-size:0.86rem;">${esc(s.handle)}</span></span>
              <span class="pill ${badge}">${esc(cur.toUpperCase())}</span>
            </h2>
            <a href="${esc(s.url)}" target="_blank" rel="noopener" class="prop-url" style="margin-bottom:10px;">${esc(s.url)} ↗</a>
            <div class="data-box" style="margin-bottom:12px;">
              <div><strong>Public visibility:</strong> ${esc(s.data_shown)}</div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;margin-bottom:10px;">
              <span class="muted" style="font-size:0.76rem;">Status:</span>
              <select class="input" style="padding:5px 9px;font-size:0.78rem;" onchange="setSocialStatus('${esc(s.id)}', this.value)">
                <option value="cold" ${cur==='cold'?'selected':''}>Cold (Empty · JSON-LD sameAs only)</option>
                <option value="warming" ${cur==='warming'?'selected':''}>Warming (Bio set · Drafting first post)</option>
                <option value="active" ${cur==='active'?'selected':''}>Active (Live &amp; ready for public buttons)</option>
              </select>
            </div>
            <div class="muted" style="font-size:0.78rem;">${esc(note)}</div>
          </div>`;
      }).join('');
    }

    function renderContacts(contacts) {
      const body = document.getElementById('contactsBody');
      body.innerHTML = contacts.map(c => {
        const pClass = c.visibility === 'public' ? 'pill-green' : (c.visibility === 'selective' ? 'pill-amber' : 'pill-slate');
        const label = c.visibility === 'public' ? 'PUBLIC' : (c.visibility === 'selective' ? 'SELECTIVE PUBLIC' : 'PRIVATE (HIDDEN)');
        return `
          <tr>
            <td class="mono" style="color:#fff;font-weight:600;">${esc(c.value)}</td>
            <td><span class="pill ${pClass}">${label}</span></td>
            <td>${esc(c.role)}</td>
            <td class="muted">${esc((c.shown_on || []).join(' · '))}</td>
          </tr>`;
      }).join('');
    }

    function renderChecklist(items, doneMap) {
      const wrap = document.getElementById('checklistWrap');
      wrap.innerHTML = items.map(it => {
        const done = !!doneMap[it.id];
        return `
          <div class="check-item ${done ? 'done' : ''}">
            <input type="checkbox" class="check-box" ${done ? 'checked' : ''} onchange="toggleCheck('${esc(it.id)}', this.checked)" />
            <div style="flex:1;min-width:0;">
              <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:4px;">
                <span class="pill pill-sky">${esc(it.category)}</span>
                <strong style="font-size:0.93rem;">${esc(it.title)}</strong>
              </div>
              <p class="muted">${esc(it.detail)}</p>
              ${it.copy_text ? `<div class="copy-block">${esc(it.copy_text)}</div>` : ''}
              <div style="display:flex;gap:8px;margin-top:9px;flex-wrap:wrap;">
                ${it.copy_text ? `<button class="mini-btn" onclick="copyText(${JSON.stringify(it.copy_text)})">Copy Text</button>` : ''}
                ${it.action_url ? `<a href="${esc(it.action_url)}" target="_blank" rel="noopener" class="mini-btn">Open Page ↗</a>` : ''}
              </div>
            </div>
          </div>`;
      }).join('');
    }

    function toggleCheck(id, val) {
      const next = { ...(DATA.state?.checklist_done || {}), [id]: val };
      saveState({ checklist_done: next });
      toast(val ? 'Marked done!' : 'Unchecked');
    }
    function setSocialStatus(id, val) {
      const next = { ...(DATA.state?.social_status || {}), [id]: val };
      saveState({ social_status: next });
      toast(`Updated ${id} → ${val}`);
    }
    function deleteCustom(id) {
      saveState({ delete_property_id: id });
      toast('Removed custom profile');
    }

    // Tabs
    document.querySelectorAll('.tab-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('panel-' + btn.dataset.tab).classList.add('active');
      });
    });

    document.getElementById('propSearch').addEventListener('input', () => renderProperties(allProperties(), DATA.audit?.results || {}));
    document.getElementById('tierFilter').addEventListener('change', () => renderProperties(allProperties(), DATA.audit?.results || {}));
    document.getElementById('runAuditBtn').addEventListener('click', e => probeTarget('all', e.currentTarget));

    // Modal
    const modal = document.getElementById('addModal');
    document.getElementById('addPropBtn').addEventListener('click', () => modal.classList.add('open'));
    document.getElementById('cancelModalBtn').addEventListener('click', () => modal.classList.remove('open'));
    document.getElementById('savePropBtn').addEventListener('click', async () => {
      const name = document.getElementById('fName').value.trim();
      const url = document.getElementById('fUrl').value.trim();
      if (!name || !url.startsWith('http')) { toast('Enter a valid name and https:// URL'); return; }
      await saveState({
        add_property: {
          name, url,
          tier: Number(document.getElementById('fTier').value),
          repo: document.getElementById('fRepo').value.trim(),
          data_shown: document.getElementById('fData').value.trim(),
        }
      });
      modal.classList.remove('open');
      ['fName','fUrl','fRepo','fData'].forEach(i => document.getElementById(i).value = '');
      toast('Profile added to registry!');
    });

    loadAll();
  </script>
</body>
</html>
