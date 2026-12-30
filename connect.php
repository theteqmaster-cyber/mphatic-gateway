<?php
require_once('/var/www/html/ci_guard.php');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Connect Hub — Gateway &amp; Wakina</title>
  <style>
    :root {
      --bg: #070b14;
      --surface: rgba(15, 23, 42, 0.88);
      --card: rgba(19, 28, 48, 0.82);
      --border: rgba(255, 255, 255, 0.09);
      --text: #f8fafc;
      --muted: #94a3b8;
      --emerald: #10b981;
      --sky: #38bdf8;
      --indigo: #6366f1;
      --amber: #f59e0b;
      --rose: #f43f5e;
      --purple: #a855f7;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      min-height: 100vh;
      background: var(--bg);
      background-image:
        radial-gradient(at 12% 0%, rgba(16, 185, 129, 0.14) 0px, transparent 46%),
        radial-gradient(at 90% 10%, rgba(56, 189, 248, 0.12) 0px, transparent 48%),
        radial-gradient(at 50% 100%, rgba(99, 102, 241, 0.1) 0px, transparent 50%);
      color: var(--text);
      font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      -webkit-font-smoothing: antialiased;
    }
    a { color: inherit; text-decoration: none; }

    /* Top Sticky Bar */
    .topbar {
      position: sticky; top: 0; z-index: 30;
      display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
      padding: 14px 26px;
      background: rgba(7, 11, 20, 0.84);
      backdrop-filter: blur(14px);
      border-bottom: 1px solid var(--border);
    }
    .topbar-left { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .topbar-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

    .btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 7px;
      padding: 8px 14px; border-radius: 10px; font-size: 0.8rem; font-weight: 700;
      background: rgba(255, 255, 255, 0.06); border: 1px solid var(--border); color: var(--text);
      cursor: pointer; transition: 0.16s; white-space: nowrap;
    }
    .btn:hover { background: rgba(255, 255, 255, 0.12); border-color: rgba(255, 255, 255, 0.2); }
    .btn.emerald { background: #10b981; color: #041510; border-color: #34d399; box-shadow: 0 4px 16px rgba(16, 185, 129, 0.35); }
    .btn.emerald:hover { filter: brightness(1.08); }
    .btn.emerald-soft { background: rgba(16, 185, 129, 0.16); color: #34d399; border-color: rgba(16, 185, 129, 0.45); }
    .btn.sky-soft { background: rgba(56, 189, 248, 0.15); color: #7dd3fc; border-color: rgba(56, 189, 248, 0.4); }
    .btn.sm { padding: 6px 11px; font-size: 0.74rem; border-radius: 8px; }

    .pill {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 4px 11px; border-radius: 999px; font-size: 0.7rem; font-weight: 800;
      background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4);
    }
    .pill.off { background: rgba(244, 63, 94, 0.15); color: #fda4af; border-color: rgba(244, 63, 94, 0.4); }
    .pill.sky { background: rgba(56, 189, 248, 0.15); color: #7dd3fc; border-color: rgba(56, 189, 248, 0.4); }
    .dot {
      width: 7px; height: 7px; border-radius: 50%; background: var(--emerald);
      box-shadow: 0 0 8px var(--emerald); display: inline-block;
    }
    .dot.off { background: var(--rose); box-shadow: none; }

    .wrap { max-width: 1180px; margin: 0 auto; padding: 24px 22px 48px; display: flex; flex-direction: column; gap: 22px; }

    .section-hdr {
      display: flex; align-items: baseline; justify-content: space-between; gap: 12px; flex-wrap: wrap;
      margin-bottom: 12px;
    }
    .section-hdr h2 { font-size: 1.02rem; font-weight: 800; letter-spacing: -0.01em; color: #e2e8f0; }
    .section-hdr small { font-size: 0.78rem; color: var(--muted); }

    /* Hero Master Pi 4 Card */
    .pi-hero {
      background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(15, 23, 42, 0.94) 55%, rgba(56, 189, 248, 0.12));
      border: 1px solid rgba(52, 211, 153, 0.48);
      border-radius: 20px;
      padding: 22px 24px;
      box-shadow: 0 20px 44px -18px rgba(0, 0, 0, 0.7), 0 0 32px -12px rgba(16, 185, 129, 0.25);
    }
    .pi-hero.offline {
      background: linear-gradient(135deg, rgba(245, 158, 11, 0.12), rgba(15, 23, 42, 0.95));
      border-color: rgba(245, 158, 11, 0.35);
      box-shadow: none;
    }
    .pi-flex { display: flex; align-items: center; justify-content: space-between; gap: 22px; flex-wrap: wrap; }
    .pi-qr {
      width: 152px; height: 152px; padding: 9px; background: #fff; border-radius: 16px;
      box-shadow: 0 12px 28px rgba(0, 0, 0, 0.45); flex-shrink: 0;
      display: flex; align-items: center; justify-content: center;
    }
    .pi-qr svg { width: 100%; height: 100%; display: block; }
    .pi-live-url {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 8px 13px; border-radius: 10px;
      background: rgba(0, 0, 0, 0.38); border: 1px solid rgba(52, 211, 153, 0.35);
      font-family: ui-monospace, monospace; font-size: 0.95rem; font-weight: 800; color: #6ee7b7;
      margin: 10px 0 12px; transition: 0.15s;
    }
    .pi-live-url:hover { background: rgba(16, 185, 129, 0.18); color: #fff; border-color: #34d399; }
    .pi-quick-links { display: flex; gap: 7px; flex-wrap: wrap; margin-top: 10px; }
    .pi-qlink {
      padding: 5px 10px; border-radius: 8px; font-size: 0.74rem; font-weight: 700;
      background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.1);
      color: #cbd5e1; transition: 0.14s;
    }
    .pi-qlink:hover { background: rgba(56, 189, 248, 0.18); border-color: rgba(56, 189, 248, 0.45); color: #fff; }

    /* 3 Gateway Channel Cards */
    .channels-grid {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 18px;
    }
    .ch-card {
      background: var(--card); border: 1px solid var(--border); border-radius: 18px;
      padding: 18px 20px; display: flex; flex-direction: column; justify-content: space-between;
    }
    .ch-qr {
      width: 196px; height: 196px; margin: 14px auto; padding: 10px; background: #fff;
      border-radius: 16px; box-shadow: 0 12px 28px rgba(0, 0, 0, 0.45);
      display: flex; align-items: center; justify-content: center;
    }
    .ch-qr svg { width: 100%; height: 100%; display: block; }
    .ch-url {
      display: block; text-align: center; padding: 8px 10px; border-radius: 9px;
      background: rgba(0, 0, 0, 0.36); border: 1px solid rgba(255, 255, 255, 0.08);
      font-family: ui-monospace, monospace; font-size: 0.82rem; font-weight: 700;
      word-break: break-all; transition: 0.15s;
    }
    .ch-url:hover { border-color: rgba(56, 189, 248, 0.5); color: #7dd3fc; }

    /* Diagnostics Strip */
    .diag-strip {
      background: rgba(15, 23, 42, 0.9); border: 1px solid rgba(56, 189, 248, 0.28);
      border-radius: 14px; padding: 13px 16px; font-size: 0.8rem; color: #cbd5e1; line-height: 1.5;
    }

    /* Native APKs Grid */
    .apks-grid {
      display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 14px;
    }
    .apk-card {
      border-radius: 16px; padding: 15px 18px;
      display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;
    }
    .apk-qr {
      width: 86px; height: 86px; padding: 6px; background: #fff; border-radius: 12px; flex-shrink: 0;
    }
    .apk-qr svg { width: 100%; height: 100%; display: block; }

    /* Toast */
    .toast {
      position: fixed; right: 20px; bottom: 20px; z-index: 80;
      background: rgba(15, 23, 42, 0.96); border: 1px solid rgba(16, 185, 129, 0.5);
      color: #6ee7b7; padding: 10px 16px; border-radius: 11px; font-size: 0.82rem; font-weight: 700;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.55);
      opacity: 0; pointer-events: none; transform: translateY(10px); transition: 0.2s;
    }
    .toast.show { opacity: 1; transform: translateY(0); }

    @media (max-width: 600px) {
      .topbar { padding: 12px 14px; }
      .wrap { padding: 16px 14px 36px; }
      .apks-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-left">
      <a href="/" class="btn">← Back to Gateway</a>
      <div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
          <h1 style="font-size:1.15rem;font-weight:800;letter-spacing:-0.02em">📱 Gateway &amp; Master Pi Connect</h1>
          <span class="pill" id="livePill"><span class="dot" id="liveDot"></span><span id="livePillTxt">SCANNING...</span></span>
        </div>
      </div>
    </div>
    <div class="topbar-right">
      <button type="button" id="qpassBtn" class="btn emerald-soft" title="Scan QR to sign straight into Gateway without typing password">
        <span class="dot" id="qpassDot"></span>
        <span id="qpassLbl">⚡ 1-Scan Instant Login: ON</span>
      </button>
      <button type="button" id="btnRefresh" class="btn sky-soft">↻ Refresh Now</button>
    </div>
  </header>

  <main class="wrap">
    <!-- 1. PROMINENT MASTER PI 4 LIVE NODE CARD -->
    <section>
      <div class="section-hdr">
        <h2>🍓 Master Pi 4 — Headless Node (Live QR &amp; Direct Link)</h2>
        <small>Auto-discovered via UDP :45458 • Zero <code>.local</code> needed on phones</small>
      </div>
      <div id="masterPiCard" class="pi-hero">
        <div style="color:var(--muted);font-size:0.86rem">Discovering Master Pi 4 on local Wi-Fi...</div>
      </div>
    </section>

    <!-- 2. GATEWAY CHANNELS (LAN IP / mDNS / CLOUD TUNNEL) -->
    <section>
      <div class="section-hdr">
        <h2>🌐 Laptop Gateway Channels</h2>
        <small>Point your phone camera at any active QR code or click a live link directly</small>
      </div>
      <div id="channelsGrid" class="channels-grid"></div>
    </section>

    <!-- 3. LIVE ARP / ANDROID DIAGNOSTICS -->
    <div id="diagStrip" class="diag-strip" style="display:none"></div>

    <!-- 3b. 1-SCAN NATIVE APK INSTANT PAIR (UNIVERSAL GATEWAY QR + ZWANANE P2P QR) -->
    <section id="appPairSection" style="display:none">
      <div class="section-hdr">
        <h2>📷 1-Scan Native APK Pair QRs (Zero Typing)</h2>
        <small>Scan from inside MFlix, MShare, mRead, MSpot, or Zwanane APK to pair &amp; re-bind LAN IP instantly</small>
      </div>
      <div id="appPairGrid" class="apks-grid"></div>
    </section>

    <!-- 4. NATIVE ANDROID FLUTTER APKS -->
    <section id="apksSection" style="display:none">
      <div class="section-hdr">
        <h2>📦 Native Android Flutter APKs (Local Wi-Fi Installers)</h2>
        <small>Scan QR or open link on your phone to install directly over LAN</small>
      </div>
      <div id="apksGrid" class="apks-grid"></div>
    </section>
  </main>

  <div class="toast" id="toast"></div>

  <script>
    let instantPass = true;
    let toastTmr = null;

    const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[m]));

    function showToast(msg) {
      const el = document.getElementById('toast');
      el.textContent = msg;
      el.classList.add('show');
      clearTimeout(toastTmr);
      toastTmr = setTimeout(() => el.classList.remove('show'), 2500);
    }

    function copyUrl(url) {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).catch(() => {});
      } else {
        const ta = document.createElement('textarea');
        ta.value = url; document.body.appendChild(ta); ta.select();
        document.execCommand('copy'); document.body.removeChild(ta);
      }
      showToast('✓ Copied: ' + url);
    }

    function renderMasterPi(pi) {
      const box = document.getElementById('masterPiCard');
      if (pi && pi.online) {
        box.className = 'pi-hero';
        const url = pi.url || ('http://' + pi.lan_ip);
        const btLabel = pi.bt_connected
          ? `BT3401 ${pi.bt_battery != null ? pi.bt_battery + '%' : 'ON'}`
          : 'BT3401 OFF';
        const tempLabel = pi.temp_c != null ? `${pi.temp_c}°C` : '';
        const wifiLabel = pi.wifi_ssid ? `Wi-Fi: ${pi.wifi_ssid}` : '';
        const nowPl = pi.now_playing ? `<div style="margin-top:6px;font-size:0.8rem;color:#a5b4fc;font-weight:600">♫ Now Playing: ${esc(pi.now_playing)}</div>` : '';

        box.innerHTML = `
          <div class="pi-flex">
            <div style="display:flex;align-items:center;gap:20px;flex:1;min-width:280px;flex-wrap:wrap">
              ${pi.qr_svg ? `<div class="pi-qr" title="Scan to open Master Pi on your phone">${pi.qr_svg}</div>` : ''}
              <div style="flex:1;min-width:220px">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px">
                  <span class="pill"><span class="dot"></span>WAKINA ONLINE</span>
                  <span class="pill sky">${esc(btLabel)}${tempLabel ? ' • ' + esc(tempLabel) : ''}${wifiLabel ? ' • ' + esc(wifiLabel) : ''}</span>
                </div>
                <div style="font-size:1.15rem;font-weight:800;color:#fff">Wakina — Headless Edge Hub (Write, Voice, Okum BT3401, QLinker &amp; IMX500)</div>
                <a href="${esc(url)}" target="_blank" rel="noopener" class="pi-live-url" title="Click to open Wakina Dashboard">
                  <span>🔗 ${esc(url)}</span>
                  <span style="font-size:0.78rem">↗</span>
                </a>
                ${nowPl}
                <div class="pi-quick-links">
                  <a class="pi-qlink" href="${esc(url)}/" target="_blank" rel="noopener">🏠 Home</a>
                  <a class="pi-qlink" href="${esc(url)}/write" target="_blank" rel="noopener">✍ Wakina Write</a>
                  <a class="pi-qlink" href="${esc(url)}/voice" target="_blank" rel="noopener">🎙 Wakina Voice</a>
                  <a class="pi-qlink" href="${esc(url)}/music" target="_blank" rel="noopener">♫ Okum Music</a>
                  <a class="pi-qlink" href="${esc(url)}/qlinker" target="_blank" rel="noopener">💬 QLinker</a>
                  <a class="pi-qlink" href="${esc(url)}/mread" target="_blank" rel="noopener">🧠 mRead AI</a>
                  <a class="pi-qlink" href="${esc(url)}/pi-library" target="_blank" rel="noopener">📚 Library</a>
                  <a class="pi-qlink" href="${esc(url)}/camera" target="_blank" rel="noopener">📷 Camera</a>
                </div>
              </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;min-width:160px">
              <a href="${esc(url)}" target="_blank" rel="noopener" class="btn emerald">↗ Open Wakina</a>
              <button type="button" class="btn" onclick="copyUrl('${esc(url)}')">📋 Copy Live URL</button>
            </div>
          </div>
        `;
      } else {
        box.className = 'pi-hero offline';
        const lastHtml = (pi && pi.url)
          ? `Last seen at <a href="${esc(pi.url)}" target="_blank" rel="noopener" style="color:#fcd34d;text-decoration:underline;font-family:monospace">${esc(pi.url)}</a>.`
          : 'Waiting for Wakina UDP :45458 beacon on local Wi-Fi.';
        box.innerHTML = `
          <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap">
            <div>
              <span class="pill off"><span class="dot off"></span>WAKINA OFFLINE</span>
              <div style="font-size:0.98rem;font-weight:700;margin-top:8px">Wakina Edge Node not detected on local Wi-Fi right now</div>
              <div style="font-size:0.82rem;color:#cbd5e1;margin-top:3px">${lastHtml} Make sure Wakina is powered on and joined to the router.</div>
            </div>
            <button type="button" class="btn" onclick="fetchConnect()">↻ Re-Scan Wakina</button>
          </div>
        `;
      }
    }

    function renderChannels(channels) {
      const grid = document.getElementById('channelsGrid');
      if (!channels) return;
      const order = ['lan', 'mdns', 'tunnel'];
      const accents = {
        lan:    { color: '#38bdf8', bg: 'rgba(56, 189, 248, 0.14)', border: 'rgba(56, 189, 248, 0.38)' },
        mdns:   { color: '#fbbf24', bg: 'rgba(245, 158, 11, 0.14)', border: 'rgba(245, 158, 11, 0.38)' },
        tunnel: { color: '#34d399', bg: 'rgba(16, 185, 129, 0.14)', border: 'rgba(16, 185, 129, 0.38)' }
      };

      grid.innerHTML = order.map(key => {
        const ch = channels[key];
        if (!ch) return '';
        const acc = accents[key] || accents.lan;
        const ok = !!ch.online;
        const pill = ok
          ? `<span class="pill"><span class="dot"></span>ONLINE</span>`
          : `<span class="pill off"><span class="dot off"></span>OFFLINE</span>`;

        const qr = (ok && ch.qr_svg)
          ? `<div class="ch-qr">${ch.qr_svg}</div>`
          : `<div class="ch-qr" style="background:rgba(244,63,94,0.08);border:1px dashed rgba(244,63,94,0.4);flex-direction:column;color:#fda4af;text-align:center;padding:16px">
               <div style="font-size:1.8rem;margin-bottom:6px">⚠️</div>
               <div style="font-size:0.78rem;font-weight:700">Channel Unavailable</div>
               <div style="font-size:0.7rem;color:#94a3b8;margin-top:4px">${esc(ch.detail)}</div>
             </div>`;

        const actions = ok
          ? `<div style="display:flex;gap:8px;margin-top:12px">
               <a href="${esc(ch.scan_url)}" target="_blank" rel="noopener" class="btn" style="flex:1;background:${acc.bg};color:${acc.color};border-color:${acc.border}">↗ Open Link</a>
               <button type="button" class="btn" onclick="copyUrl('${esc(ch.base_url)}')">📋 Copy</button>
             </div>`
          : `<div style="margin-top:12px;text-align:center;font-size:0.75rem;color:#64748b;padding:8px;border:1px solid var(--border);border-radius:9px">Waiting for connection...</div>`;

        const a17Tip = (key === 'mdns') ? `
          <div style="margin-top:10px;padding:8px 10px;background:rgba(245,158,11,0.09);border:1px solid rgba(245,158,11,0.25);border-radius:10px;font-size:0.7rem;color:#fde68a;line-height:1.45">
            <b>📱 Galaxy A17 Tip:</b> Prefer the <b>Local Wi-Fi IP</b> card on the left if Android Private DNS blocks <code>.local</code>.
          </div>` : '';

        return `
          <div class="ch-card" style="border-color:${ok ? acc.border : 'rgba(244,63,94,0.26)'}">
            <div>
              <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px">
                <span style="font-size:0.66rem;font-weight:800;letter-spacing:0.06em;color:${acc.color};text-transform:uppercase">${esc(ch.badge)}</span>
                ${pill}
              </div>
              <h3 style="font-size:1.05rem;font-weight:800;margin-bottom:4px">${esc(ch.title)}</h3>
              <div style="font-size:0.75rem;color:var(--muted)">${esc(ch.detail)}</div>
              ${qr}
              ${ok
                ? `<a href="${esc(ch.scan_url)}" target="_blank" rel="noopener" class="ch-url" style="color:#fff">${esc(ch.base_url)}</a>`
                : `<div class="ch-url" style="color:#64748b">${esc(ch.base_url)}</div>`}
              ${a17Tip}
            </div>
            ${actions}
          </div>
        `;
      }).join('');
    }

    function renderDiagnostics(diag, ssid) {
      const strip = document.getElementById('diagStrip');
      if (!diag) { strip.style.display = 'none'; return; }
      const peers = Array.isArray(diag.phone_peers) ? diag.phone_peers : [];
      const peerBadges = peers.length
        ? peers.map(p => `<span style="padding:2px 7px;border-radius:6px;background:rgba(16,185,129,0.16);color:#34d399;border:1px solid rgba(16,185,129,0.4);font-family:monospace;font-weight:700">${esc(p.ip)} (${esc(p.state)})</span>`).join(' ')
        : `<span style="color:#fbbf24;font-weight:700">No peer ARP yet — keep phone on "${esc(ssid || 'same Wi-Fi')}"</span>`;

      let conflictHtml = '';
      if (diag.android_conflict && diag.fix_cmd) {
        window._avahiFix = diag.fix_cmd;
        conflictHtml = `
          <div style="margin-top:8px;padding-top:8px;border-top:1px solid rgba(255,255,255,0.08);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
            <span style="color:#fcd34d">⚠️ Avahi broadcasting Docker/IPv6 (<code>${esc(diag.mdns_v4 || '172.x')}</code>) — scan Local Wi-Fi IP card above or apply Avahi fix.</span>
            <button type="button" class="btn sm" style="color:#fbbf24;border-color:rgba(245,158,11,0.45)" onclick="copyUrl(window._avahiFix)">🛠️ Copy Fix</button>
          </div>`;
      }

      strip.style.display = 'block';
      strip.innerHTML = `
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
          <div><b style="color:#38bdf8">📡 Live Layer-2 ARP Keep-Alive:</b> Active on <code>${esc(ssid || 'LAN')}</code> • Detected LAN Peers: ${peerBadges}</div>
          <button type="button" class="btn sm sky-soft" onclick="fetch('connect_api.php?force_arp=1&pass='+(instantPass?'1':'0')).then(()=>fetchConnect())">🔄 Pulse ARP Now</button>
        </div>
        ${conflictHtml}
      `;
    }

    function renderAppPairQrs(data) {
      const sec = document.getElementById('appPairSection');
      const grid = document.getElementById('appPairGrid');
      const cards = [];
      const up = data.universal_pair;
      if (up && up.online && up.qr_svg) {
        cards.push(`
          <div class="apk-card" style="background:linear-gradient(135deg,rgba(16,185,129,0.22),rgba(15,23,42,0.95));border:1px solid rgba(52,211,153,0.48)">
            <div style="display:flex;align-items:center;gap:14px;flex:1;min-width:220px">
              <div class="apk-qr" style="width:118px;height:118px">${up.qr_svg}</div>
              <div style="min-width:0">
                <div style="font-size:0.65rem;font-weight:800;color:#6ee7b7;margin-bottom:3px">UNIVERSAL APP PAIR QR • SIGNED LAN TICKET</div>
                <div style="font-size:0.98rem;font-weight:800;color:#fff">MFlix • MShare • mRead • MSpot</div>
                <div style="font-size:0.75rem;color:#cbd5e1;margin-top:3px;line-height:1.45">Open any of these 4 APKs and tap <b>Scan PC QR</b> — pairs automatically over Wi-Fi (<code>${esc(up.lan_ip)}</code>) with zero password or IP typing.</div>
              </div>
            </div>
          </div>
        `);
      }
      const zw = data.zwanane_desktop;
      if (zw && zw.online && zw.pair_qr_svg) {
        cards.push(`
          <div class="apk-card" style="background:linear-gradient(135deg,rgba(99,102,241,0.24),rgba(15,23,42,0.95));border:1px solid rgba(129,140,248,0.5)">
            <div style="display:flex;align-items:center;gap:14px;flex:1;min-width:220px">
              <div class="apk-qr" style="width:118px;height:118px">${zw.pair_qr_svg}</div>
              <div style="min-width:0">
                <div style="font-size:0.65rem;font-weight:800;color:#a5b4fc;margin-bottom:3px">ZWANANE P2P MESH ONLINE • :41821</div>
                <div style="font-size:0.98rem;font-weight:800;color:#fff">Zwanane Desktop (${esc(zw.name || 'Linux')})</div>
                <div style="font-size:0.75rem;color:#cbd5e1;margin-top:3px;line-height:1.45">Tap the mesh pill in <b>Zwanane Android</b> → <b>Scan Peer QR</b> to link directly to <code>${esc(zw.lan_ip)}:41821</code> even on campus Wi-Fi.</div>
              </div>
            </div>
          </div>
        `);
      }
      if (!cards.length) { sec.style.display = 'none'; return; }
      sec.style.display = 'block';
      grid.innerHTML = cards.join('');
    }

    function renderApks(data) {
      const specs = [
        { key: 'masterpi_apk', title: '✦ Wakina Mobile v6', desc: 'Wakina remote & edge hub: Wakina Write, MSpot-grade Music remote, Groq Voice, QLinker, mRead, Library & IMX500.', bg: 'linear-gradient(135deg,rgba(56,189,248,0.3),rgba(168,85,247,0.22),rgba(15,23,42,0.95))', bd: 'rgba(56,189,248,0.55)', accent: '#7dd3fc', btn: '#0284c7' },
        { key: 'mboard_apk',   title: '✎ mBoard Pad v2.1',  desc: 'Origin-synced offline diary slate, Lock Zoom, infinite red margins, vector A4 PDF export & reviews.', bg: 'linear-gradient(135deg,rgba(180,122,42,0.34),rgba(24,20,16,0.95))', bd: 'rgba(244,211,148,0.52)', accent: '#fde68a', btn: '#d97706' },
        { key: 'zwanane_apk',  title: '✦ Zwanane Mobile',   desc: 'Decentralized P2P notes, vaults, Timio & Focus Room with QR mesh connect.', bg: 'linear-gradient(135deg,rgba(79,70,229,0.34),rgba(15,23,42,0.95))', bd: 'rgba(129,140,248,0.5)', accent: '#c7d2fe', btn: '#4f46e5' },
        { key: 'mread_apk',    title: "🧠 Cannai's mRead",  desc: 'Autonomous study AI grounded in iLearn notes with 1-scan QR LAN sync.', bg: 'linear-gradient(135deg,rgba(6,95,70,0.34),rgba(15,23,42,0.95))', bd: 'rgba(52,211,153,0.48)', accent: '#6ee7b7', btn: '#059669' },
        { key: 'mspot_apk',  title: '🎵 MSpot Mobile v1.5',  desc: 'Offline LAN music, Smart Flow, persistent queue, category-first shuffle, silky swipe & feedback sync.', bg: 'linear-gradient(135deg,rgba(88,28,135,0.34),rgba(17,24,39,0.94))', bd: 'rgba(168,85,247,0.45)', accent: '#c084fc', btn: '#9333ea' },
        { key: 'ilearn_apk', title: '📚 iLearn Mobile', desc: 'Notes, courses, PDFs & offline reader.', bg: 'linear-gradient(135deg,rgba(6,78,59,0.34),rgba(17,24,39,0.94))', bd: 'rgba(16,185,129,0.45)', accent: '#34d399', btn: '#059669' },
        { key: 'mflix_apk',  title: '🎬 MFlix Mobile',  desc: 'LAN movies & anime streaming with 1-scan QR pairing.', bg: 'linear-gradient(135deg,rgba(127,29,29,0.34),rgba(17,24,39,0.94))', bd: 'rgba(239,68,68,0.45)', accent: '#f87171', btn: '#dc2626' },
        { key: 'mshare_apk', title: '⚡ MShare Mobile', desc: 'Instant LAN file drops, room sync & 1-scan QR pairing.', bg: 'linear-gradient(135deg,rgba(88,28,135,0.36),rgba(17,24,39,0.94))', bd: 'rgba(139,92,246,0.5)', accent: '#c4b5fd', btn: '#7c3aed' },
        { key: 'mspin_apk',  title: '🌀 MSpin Mobile',  desc: 'Offline worked exam solutions & formulas.', bg: 'linear-gradient(135deg,rgba(14,116,144,0.34),rgba(15,23,42,0.95))', bd: 'rgba(56,189,248,0.48)', accent: '#7dd3fc', btn: '#0284c7' },
      ];
      const available = specs.filter(s => data[s.key] && data[s.key].available);
      const sec = document.getElementById('apksSection');
      if (!available.length) { sec.style.display = 'none'; return; }
      sec.style.display = 'block';
      document.getElementById('apksGrid').innerHTML = available.map(s => {
        const info = data[s.key];
        return `
          <div class="apk-card" style="background:${s.bg};border:1px solid ${s.bd}">
            <div style="display:flex;align-items:center;gap:14px;flex:1;min-width:220px">
              ${info.qr_svg ? `<div class="apk-qr">${info.qr_svg}</div>` : ''}
              <div style="min-width:0">
                <div style="font-size:0.65rem;font-weight:800;color:${s.accent};margin-bottom:3px">FLUTTER APK • ${esc(info.size_mb)} MB</div>
                <div style="font-size:0.96rem;font-weight:800;color:#fff">${s.title}</div>
                <div style="font-size:0.75rem;color:#cbd5e1;margin-top:2px">${s.desc}</div>
              </div>
            </div>
            <div style="display:flex;gap:7px">
              <a href="${esc(info.url)}" class="btn sm" style="background:${s.btn};color:#fff;border-color:transparent">⬇ APK</a>
              <button type="button" class="btn sm" onclick="copyUrl('${esc(info.url)}')">📋</button>
            </div>
          </div>
        `;
      }).join('');
    }

    async function fetchConnect() {
      try {
        const r = await fetch('connect_api.php?pass=' + (instantPass ? '1' : '0'), { cache: 'no-store' });
        const d = await r.json();
        if (!d || !d.success) return;

        const piTag = (d.master_pi && d.master_pi.online) ? ' • PI ONLINE' : '';
        const ssidTag = d.wifi_ssid ? ` • WI-FI: ${d.wifi_ssid.toUpperCase()}` : '';
        document.getElementById('livePillTxt').textContent = `REAL-TIME • ${d.online_count}/${d.total_count} ONLINE${piTag}${ssidTag}`;

        renderMasterPi(d.master_pi || null);
        renderChannels(d.channels || null);
        renderDiagnostics(d.diagnostics || null, d.wifi_ssid || '');
        renderAppPairQrs(d);
        renderApks(d);
      } catch {}
    }

    document.getElementById('qpassBtn').onclick = () => {
      instantPass = !instantPass;
      const btn = document.getElementById('qpassBtn');
      const dot = document.getElementById('qpassDot');
      const lbl = document.getElementById('qpassLbl');
      if (instantPass) {
        btn.className = 'btn emerald-soft';
        dot.className = 'dot';
        lbl.textContent = '⚡ 1-Scan Instant Login: ON';
      } else {
        btn.className = 'btn';
        dot.className = 'dot off';
        lbl.textContent = '🔒 Standard Link Only: OFF';
      }
      fetchConnect();
    };
    document.getElementById('btnRefresh').onclick = () => { showToast('Refreshing live status...'); fetchConnect(); };

    fetchConnect();
    setInterval(fetchConnect, 4000);
  </script>
</body>
</html>

