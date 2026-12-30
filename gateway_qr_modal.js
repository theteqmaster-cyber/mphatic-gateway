/**
 * gateway_qr_modal.js — Non-intrusive, zero-dependency 1-Scan QR Pair & APK Installer modal
 * shared across MFlix, MShare, mRead, and MSpot web UIs.
 *
 * Usage:
 *   GatewayQrModal.open({ app: 'mflix', title: 'MFlix Cinema', accent: '#e50914' });
 */
(function () {
  if (window.GatewayQrModal) return;

  const esc = (s) =>
    String(s ?? '').replace(/[&<>"']/g, (m) => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;',
    }[m]));

  let backdrop = null;
  let state = {
    app: 'gateway',
    title: 'Gateway App',
    accent: '#10b981',
    desc: '',
    mode: 'pair', // 'pair' | 'apk'
    data: null,
  };

  function injectStyles() {
    if (document.getElementById('gwQrModalStyles')) return;
    const style = document.createElement('style');
    style.id = 'gwQrModalStyles';
    style.textContent = `
      .gwqr-backdrop {
        position: fixed; inset: 0; z-index: 99999;
        background: rgba(5, 8, 16, 0.76);
        backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
        display: none; align-items: center; justify-content: center; padding: 18px;
        font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      }
      .gwqr-backdrop.open { display: flex; animation: gwqrFade 0.16s ease-out; }
      @keyframes gwqrFade { from { opacity: 0; } to { opacity: 1; } }
      .gwqr-card {
        width: 100%; max-width: 440px;
        background: #0e1424; color: #f8fafc;
        border: 1px solid rgba(255, 255, 255, 0.13);
        border-radius: 22px; padding: 22px;
        box-shadow: 0 28px 65px rgba(0, 0, 0, 0.72);
        position: relative;
      }
      .gwqr-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
      .gwqr-kicker { font-size: 0.68rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; margin-bottom: 3px; }
      .gwqr-title { font-size: 1.15rem; font-weight: 800; color: #fff; margin: 0; }
      .gwqr-close {
        width: 32px; height: 32px; border-radius: 10px;
        border: 1px solid rgba(255,255,255,0.12); background: rgba(255,255,255,0.06);
        color: #cbd5e1; cursor: pointer; font-size: 1rem; display: grid; place-items: center;
      }
      .gwqr-close:hover { background: rgba(255,255,255,0.14); color: #fff; }
      .gwqr-tabs {
        display: grid; grid-template-columns: 1fr 1fr; gap: 6px;
        padding: 4px; border-radius: 12px; background: rgba(255,255,255,0.05);
        margin-bottom: 16px;
      }
      .gwqr-tab {
        border: none; border-radius: 9px; padding: 8px 10px;
        background: transparent; color: #94a3b8; font-size: 0.78rem; font-weight: 700;
        cursor: pointer; transition: 0.14s; font-family: inherit;
      }
      .gwqr-tab.active { background: rgba(255,255,255,0.14); color: #fff; }
      .gwqr-body { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 12px; }
      .gwqr-frame {
        width: 212px; height: 212px; padding: 10px;
        background: #ffffff; border-radius: 18px;
        box-shadow: 0 14px 32px rgba(0, 0, 0, 0.48);
        display: grid; place-items: center;
      }
      .gwqr-frame svg { width: 100%; height: 100%; display: block; }
      .gwqr-desc { font-size: 0.81rem; color: #cbd5e1; line-height: 1.5; max-width: 36ch; }
      .gwqr-meta {
        width: 100%; padding: 9px 12px; border-radius: 11px;
        background: rgba(0,0,0,0.34); border: 1px solid rgba(255,255,255,0.1);
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.78rem; font-weight: 700; color: #e2e8f0; word-break: break-all;
      }
      .gwqr-ssid { font-size: 0.73rem; color: #94a3b8; }
      .gwqr-actions { width: 100%; display: flex; gap: 8px; flex-wrap: wrap; justify-content: center; margin-top: 4px; }
      .gwqr-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        padding: 8px 13px; border-radius: 10px; font-size: 0.78rem; font-weight: 700;
        border: 1px solid rgba(255,255,255,0.13); background: rgba(255,255,255,0.07);
        color: #f8fafc; cursor: pointer; text-decoration: none; font-family: inherit; transition: 0.14s;
      }
      .gwqr-btn:hover { background: rgba(255,255,255,0.14); }
      .gwqr-toast {
        font-size: 0.74rem; font-weight: 700; color: #34d399; min-height: 1.1em;
      }
    `;
    document.head.appendChild(style);
  }

  function ensureModal() {
    if (backdrop) return;
    injectStyles();
    backdrop = document.createElement('div');
    backdrop.className = 'gwqr-backdrop';
    backdrop.id = 'gwQrBackdrop';
    backdrop.innerHTML = `
      <div class="gwqr-card" role="dialog" aria-modal="true">
        <div class="gwqr-head">
          <div>
            <div class="gwqr-kicker" id="gwqrKicker">INSTANT LAN QR CONNECT</div>
            <h3 class="gwqr-title" id="gwqrTitle">Pair Phone App</h3>
          </div>
          <button type="button" class="gwqr-close" id="gwqrClose" aria-label="Close">✕</button>
        </div>
        <div class="gwqr-tabs">
          <button type="button" class="gwqr-tab active" data-mode="pair">📷 1-Scan Pair APK</button>
          <button type="button" class="gwqr-tab" data-mode="apk">⬇ Install / Update APK</button>
        </div>
        <div class="gwqr-body">
          <div class="gwqr-frame" id="gwqrFrame"><span style="color:#64748b;font-size:0.78rem">Generating QR...</span></div>
          <div class="gwqr-desc" id="gwqrDesc"></div>
          <div class="gwqr-meta" id="gwqrMeta">Detecting Wi-Fi IP...</div>
          <div class="gwqr-ssid" id="gwqrSsid"></div>
          <div class="gwqr-actions">
            <button type="button" class="gwqr-btn" id="gwqrCopyBtn">📋 Copy</button>
            <button type="button" class="gwqr-btn" id="gwqrPulseBtn">🔄 Refresh &amp; Pulse ARP</button>
            <a href="#" class="gwqr-btn" id="gwqrApkBtn" style="display:none">⬇ Download APK</a>
          </div>
          <div class="gwqr-toast" id="gwqrToast"></div>
        </div>
      </div>
    `;
    document.body.appendChild(backdrop);

    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) close();
    });
    document.getElementById('gwqrClose').onclick = close;
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && backdrop.classList.contains('open')) close();
    });

    backdrop.querySelectorAll('.gwqr-tab').forEach((btn) => {
      btn.onclick = () => {
        state.mode = btn.dataset.mode;
        backdrop.querySelectorAll('.gwqr-tab').forEach((b) => b.classList.toggle('active', b === btn));
        render();
      };
    });

    document.getElementById('gwqrCopyBtn').onclick = () => {
      const d = state.data;
      if (!d) return;
      const val = state.mode === 'apk' ? (d.apk_url || '') : (d.lan_ip || '');
      if (!val) return;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(val).catch(() => {});
      }
      setToast('✓ Copied: ' + val);
    };

    document.getElementById('gwqrPulseBtn').onclick = () => {
      setToast('Refreshing Wi-Fi IP & pulsing ARP...');
      fetchQr(true);
    };
  }

  let toastTimer = null;
  function setToast(msg) {
    const el = document.getElementById('gwqrToast');
    if (!el) return;
    el.textContent = msg;
    clearTimeout(toastTimer);
    if (msg) toastTimer = setTimeout(() => { el.textContent = ''; }, 2400);
  }

  function render() {
    const d = state.data;
    const kicker = document.getElementById('gwqrKicker');
    const title = document.getElementById('gwqrTitle');
    const frame = document.getElementById('gwqrFrame');
    const desc = document.getElementById('gwqrDesc');
    const meta = document.getElementById('gwqrMeta');
    const ssid = document.getElementById('gwqrSsid');
    const apkBtn = document.getElementById('gwqrApkBtn');

    kicker.style.color = state.accent || '#10b981';
    title.textContent = `Pair ${state.title}`;

    if (!d) {
      frame.innerHTML = '<span style="color:#64748b;font-size:0.78rem">Generating offline QR...</span>';
      meta.textContent = 'Detecting LAN IP...';
      ssid.textContent = '';
      return;
    }

    if (d.apk_available && d.apk_url) {
      apkBtn.style.display = 'inline-flex';
      apkBtn.href = d.apk_url;
      apkBtn.style.background = state.accent || '#10b981';
      apkBtn.style.borderColor = 'transparent';
      apkBtn.style.color = '#fff';
      apkBtn.textContent = `⬇ APK (${d.apk_size_mb} MB)`;
    } else {
      apkBtn.style.display = 'none';
    }

    if (state.mode === 'apk') {
      kicker.textContent = 'LOCAL WI-FI OTA INSTALLER';
      frame.innerHTML = d.apk_qr_svg || '<span style="color:#64748b;font-size:0.78rem;padding:12px">Connect to Wi-Fi to generate APK QR</span>';
      desc.innerHTML = `Point your phone camera at this QR to download &amp; install <strong>${esc(state.title)} APK</strong> over Wi-Fi (keeps all existing data &amp; cache).`;
      meta.textContent = d.apk_url || 'APK unavailable';
    } else {
      kicker.textContent = '1-SCAN SIGNED LAN PAIR TICKET';
      frame.innerHTML = d.pair_qr_svg || '<span style="color:#64748b;font-size:0.78rem;padding:12px">Join Wi-Fi to generate Pair QR</span>';
      desc.innerHTML = state.desc || `Open <strong>${esc(state.title)}</strong> on your phone and tap <strong>Scan PC QR</strong> — connects &amp; authenticates over local Wi-Fi with zero typing.`;
      meta.textContent = d.lan_ip ? `http://${d.lan_ip}` : 'Offline';
    }

    const wifiText = d.wifi_ssid ? `Wi-Fi: ${d.wifi_ssid}` : 'Local LAN';
    const udpText = d.udp_port ? ` • UDP Radar :${d.udp_port}` : '';
    ssid.textContent = `${wifiText}${udpText} • Strictly Local Wi-Fi`;
  }

  async function fetchQr(forceArp = false) {
    try {
      const url = `/gateway_qr_api.php?app=${encodeURIComponent(state.app)}${forceArp ? '&force_arp=1' : ''}`;
      const r = await fetch(url, { cache: 'no-store' });
      const d = await r.json();
      if (d && d.ok) {
        state.data = d;
        render();
        if (forceArp) setToast(`✓ Ready on ${d.lan_ip}`);
      }
    } catch {
      setToast('Could not refresh QR info');
    }
  }

  function open(opts = {}) {
    ensureModal();
    state.app = opts.app || 'gateway';
    state.title = opts.title || 'Gateway App';
    state.accent = opts.accent || '#10b981';
    state.desc = opts.desc || '';
    state.mode = opts.mode || 'pair';
    state.data = null;
    backdrop.querySelectorAll('.gwqr-tab').forEach((b) => b.classList.toggle('active', b.dataset.mode === state.mode));
    backdrop.classList.add('open');
    render();
    fetchQr(false);
  }

  function close() {
    if (backdrop) backdrop.classList.remove('open');
  }

  window.GatewayQrModal = { open, close };
})();

