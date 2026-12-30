/**
 * timio_strip.js — Standard Ecosystem-Wide Non-Intrusive Timio 48h Timeline Mirror.
 * Renders the signature Timio Hourglass HUD across Gateway, iLearn Web, Okum Web, and Master Pi Hub.
 * Strictly read-only mirror (edited in Zwanane); caches the 48h block list in localStorage so
 * the live countdown and draining hourglass keep ticking smoothly even if offline.
 */
(function () {
  if (window.__TIMIO_STRIP_LOADED__) return;
  window.__TIMIO_STRIP_LOADED__ = true;

  const STORAGE_KEY = 'zwanane_timio_mirror_cache_v1';
  const CAT_META = {
    study:  { label: 'Study',        color: '#8B5CF6' },
    coding: { label: 'Build / Code', color: '#0EA5E9' },
    class:  { label: 'Lecture',      color: '#818CF8' },
    focus:  { label: 'Deep Focus',   color: '#F59E0B' },
    errand: { label: 'Errand',       color: '#10B981' },
    rest:   { label: 'Rest / Reset', color: '#F472B6' },
  };

  function injectStyles() {
    if (document.getElementById('timio-mirror-styles')) return;
    const style = document.createElement('style');
    style.id = 'timio-mirror-styles';
    style.textContent = `
      .timio-hud {
        position: relative;
        width: 100%;
        border-radius: 16px;
        background: linear-gradient(135deg, rgba(15, 23, 38, 0.94), rgba(11, 16, 29, 0.96));
        border: 1px solid rgba(245, 158, 11, 0.34);
        box-shadow: 0 8px 28px rgba(0, 0, 0, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.05);
        color: #f8fafc;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
        overflow: hidden;
        transition: border-color 0.25s ease, box-shadow 0.25s ease;
        box-sizing: border-box;
      }
      .timio-hud.timio-compact {
        border-radius: 13px;
      }
      .timio-hud.is-empty {
        border-color: rgba(244, 63, 94, 0.42);
      }
      .timio-hud-main {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 13px 16px;
        cursor: pointer;
        user-select: none;
      }
      .timio-hud.timio-compact .timio-hud-main {
        padding: 9px 14px;
        gap: 11px;
      }
      .timio-hud-main:hover {
        background: rgba(255, 255, 255, 0.025);
      }
      .timio-hg-wrap {
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: rgba(245, 158, 11, 0.11);
        border: 1px solid rgba(245, 158, 11, 0.28);
      }
      .timio-hud.timio-compact .timio-hg-wrap {
        width: 34px;
        height: 34px;
        border-radius: 10px;
      }
      .timio-center {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 3px;
      }
      .timio-topline {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
      }
      .timio-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.75px;
        text-transform: uppercase;
        padding: 2px 7px;
        border-radius: 999px;
      }
      .timio-live-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
        box-shadow: 0 0 8px currentColor;
      }
      .timio-brand-tag {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.6px;
        color: #94a3b8;
        text-transform: uppercase;
      }
      .timio-time-pill {
        font-size: 11px;
        font-weight: 700;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        color: #cbd5e1;
      }
      .timio-title-row {
        display: flex;
        align-items: baseline;
        gap: 9px;
        min-width: 0;
      }
      .timio-title {
        font-size: 15px;
        font-weight: 800;
        color: #f8fafc;
        letter-spacing: -0.2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
      }
      .timio-hud.timio-compact .timio-title {
        font-size: 13.5px;
      }
      .timio-rem {
        flex-shrink: 0;
        font-size: 12px;
        font-weight: 800;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
      }
      .timio-right {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
      }
      .timio-next-chip {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        max-width: 240px;
        padding: 5px 10px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.08);
      }
      .timio-next-kicker {
        font-size: 9.5px;
        font-weight: 700;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        color: #94a3b8;
      }
      .timio-next-val {
        font-size: 11.5px;
        font-weight: 700;
        color: #e2e8f0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 220px;
      }
      .timio-expand-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 10px;
        border-radius: 10px;
        background: rgba(245, 158, 11, 0.14);
        border: 1px solid rgba(245, 158, 11, 0.32);
        color: #fbbf24;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
      }
      .timio-expand-btn:hover {
        background: rgba(245, 158, 11, 0.24);
      }
      .timio-progress-track {
        width: 100%;
        height: 3px;
        background: rgba(255, 255, 255, 0.06);
      }
      .timio-progress-fill {
        height: 100%;
        transition: width 0.4s ease;
      }
      .timio-drawer {
        display: none;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        padding: 12px 16px 14px;
        background: rgba(7, 11, 20, 0.6);
      }
      .timio-drawer.open {
        display: block;
      }
      .timio-drawer-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
        font-size: 11px;
        color: #94a3b8;
      }
      .timio-drawer-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 8px;
      }
      .timio-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 11px;
        border-radius: 11px;
        background: rgba(255, 255, 255, 0.035);
        border: 1px solid rgba(255, 255, 255, 0.07);
      }
      .timio-item.is-active {
        background: rgba(245, 158, 11, 0.11);
        border-color: rgba(245, 158, 11, 0.4);
      }
      .timio-item.is-done {
        opacity: 0.52;
      }
      .timio-item-bar {
        width: 3px;
        align-self: stretch;
        border-radius: 3px;
        flex-shrink: 0;
      }
      .timio-item-time {
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 10.5px;
        font-weight: 700;
        color: #cbd5e1;
        white-space: nowrap;
      }
      .timio-item-title {
        font-size: 12px;
        font-weight: 700;
        color: #f8fafc;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
      }
      .timio-item-sub {
        font-size: 10.5px;
        color: #94a3b8;
      }
      @media (max-width: 760px) {
        .timio-next-chip { display: none; }
        .timio-hud-main { padding: 11px 12px; gap: 10px; }
      }
    `;
    document.head.appendChild(style);
  }

  function esc(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function fmtHm(ms) {
    const d = new Date(ms);
    return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
  }

  function fmtDur(mins) {
    const m = Math.max(1, Math.round(mins));
    if (m < 60) return m + 'm';
    const h = Math.floor(m / 60);
    const r = m % 60;
    return r === 0 ? h + 'h' : h + 'h ' + r + 'm';
  }

  function dayTag(ms) {
    const now = new Date();
    const t0 = new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime();
    const d = new Date(ms);
    const d0 = new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
    const diff = Math.round((d0 - t0) / 86400000);
    if (diff === 0) return 'Today';
    if (diff === 1) return 'Tomorrow';
    return d.toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' });
  }

  function hourglassSvg(progress, color, active, size) {
    const p = Math.max(0, Math.min(1, progress));
    const rem = 1 - p;
    const topSandY = 12 - (rem * 7.5);
    const botSandY = 20 - (p * 7.5);
    const stream = active && rem > 0.04
      ? `<line x1="12" y1="12" x2="12" y2="${botSandY.toFixed(1)}" stroke="${color}" stroke-width="1.3" stroke-linecap="round"/>`
      : '';
    return `
      <svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <defs>
          <clipPath id="tg-top-${size}"><path d="M6.5 4.2 H17.5 C17.5 8.2 13.8 10.6 12.6 12 H11.4 C10.2 10.6 6.5 8.2 6.5 4.2 Z"/></clipPath>
          <clipPath id="tg-bot-${size}"><path d="M11.4 12 H12.6 C13.8 13.4 17.5 15.8 17.5 19.8 H6.5 C6.5 15.8 10.2 13.4 11.4 12 Z"/></clipPath>
        </defs>
        <rect x="6" y="${topSandY.toFixed(1)}" width="12" height="9" fill="${color}" fill-opacity="0.92" clip-path="url(#tg-top-${size})"/>
        <rect x="6" y="${botSandY.toFixed(1)}" width="12" height="9" fill="${color}" fill-opacity="0.92" clip-path="url(#tg-bot-${size})"/>
        ${stream}
        <path d="M6.5 4.2 H17.5 C17.5 8.2 13.8 10.6 12.6 12 C13.8 13.4 17.5 15.8 17.5 19.8 H6.5 C6.5 15.8 10.2 13.4 11.4 12 C10.2 10.6 6.5 8.2 6.5 4.2 Z" stroke="#e2e8f0" stroke-width="1.45" stroke-linejoin="round"/>
        <rect x="4.5" y="2.2" width="15" height="2.2" rx="1.1" fill="#e2e8f0"/>
        <rect x="4.5" y="19.6" width="15" height="2.2" rx="1.1" fill="#e2e8f0"/>
        <line x1="7.5" y1="3.3" x2="16.5" y2="3.3" stroke="${color}" stroke-width="1" stroke-linecap="round"/>
        <line x1="7.5" y1="20.7" x2="16.5" y2="20.7" stroke="${color}" stroke-width="1" stroke-linecap="round"/>
      </svg>`;
  }

  function evaluateLocally(payload) {
    const now = Date.now();
    const blocks = Array.isArray(payload && payload.blocks) ? payload.blocks : [];
    const cap = now + 48 * 3600 * 1000;
    let active = null;
    let next = null;
    let upcomingCount = 0;

    const evaluated = blocks.map(function (b) {
      const start = Number(b.start_time || 0);
      const end = Number(b.end_time || 0);
      const status = b.status || 'scheduled';
      const isSched = status === 'scheduled';
      const isActive = isSched && now >= start && now < end;
      const isUpcoming = isSched && start > now && start <= cap;
      if (isActive || isUpcoming) upcomingCount++;
      const total = Math.max(1, end - start);
      const progress = Math.max(0, Math.min(1, (now - start) / total));
      const remainingMin = Math.max(0, Math.ceil((end - now) / 60000));
      const meta = CAT_META[b.category] || CAT_META.study;
      const item = Object.assign({}, b, {
        color: b.color || meta.color,
        category_label: b.category_label || meta.label,
        is_active: isActive,
        is_upcoming: isUpcoming,
        progress: progress,
        remaining_min: remainingMin,
        duration_min: Math.max(1, Math.round(total / 60000)),
      });
      if (isActive && !active) active = item;
      else if (isUpcoming && !next) next = item;
      return item;
    });

    return {
      active: active,
      next: next,
      upcoming_count: upcomingCount,
      is_empty: upcomingCount === 0,
      is_running_low: upcomingCount > 0 && upcomingCount <= 1,
      blocks: evaluated,
      horizon_hours: (payload && payload.horizon_hours) || 48,
    };
  }

  function mountTimioStrip(el) {
    injectStyles();
    const endpoint = el.getAttribute('data-endpoint') || '/timio_api.php';
    const compact = el.getAttribute('data-compact') === 'true';
    const surfaceName = el.getAttribute('data-surface') || 'Ecosystem';
    let lastPayload = null;
    let drawerOpen = false;

    try {
      const initialRaw = el.getAttribute('data-initial');
      if (initialRaw) {
        lastPayload = JSON.parse(initialRaw);
      } else {
        const cached = localStorage.getItem(STORAGE_KEY);
        if (cached) lastPayload = JSON.parse(cached);
      }
    } catch (_) {}

    function render() {
      const state = evaluateLocally(lastPayload || { blocks: [] });
      const active = state.active;
      const next = state.next;
      const accent = active ? active.color : (next ? next.color : (state.is_empty ? '#F43F5E' : '#F59E0B'));
      const progress = active ? active.progress : (state.is_empty ? 0.94 : 0.12);
      const hgSize = compact ? 22 : 26;

      let badgeHtml = '';
      let timeHtml = '';
      let titleText = '';
      let remHtml = '';

      if (active) {
        badgeHtml = `<span class="timio-badge" style="color:${accent};background:${accent}24;border:1px solid ${accent}55;"><span class="timio-live-dot"></span>RIGHT NOW • ${esc(active.category_label)}</span>`;
        timeHtml = `<span class="timio-time-pill">${fmtHm(active.start_time)} – ${fmtHm(active.end_time)}</span>`;
        titleText = active.title;
        remHtml = `<span class="timio-rem" style="color:${accent};">${fmtDur(active.remaining_min)} left</span>`;
      } else if (next) {
        const untilMin = Math.max(1, Math.ceil((next.start_time - Date.now()) / 60000));
        badgeHtml = `<span class="timio-badge" style="color:#F59E0B;background:rgba(245,158,11,0.16);border:1px solid rgba(245,158,11,0.4);">UP NEXT IN ${fmtDur(untilMin)}</span>`;
        timeHtml = `<span class="timio-time-pill">${dayTag(next.start_time)} ${fmtHm(next.start_time)} – ${fmtHm(next.end_time)}</span>`;
        titleText = next.title;
        remHtml = `<span class="timio-rem" style="color:#94a3b8;">${esc(next.category_label)}</span>`;
      } else {
        badgeHtml = `<span class="timio-badge" style="color:#FB7185;background:rgba(244,63,94,0.16);border:1px solid rgba(244,63,94,0.4);">UNCLAIMED TIME</span>`;
        timeHtml = `<span class="timio-time-pill">0 blocks in 48h</span>`;
        titleText = 'Open Zwanane to lock in your 48h Timio timeline';
        remHtml = '';
      }

      const nextChipHtml = active
        ? (next
            ? `<div class="timio-next-chip"><span class="timio-next-kicker">Up Next • ${fmtHm(next.start_time)}</span><span class="timio-next-val">${esc(next.title)}</span></div>`
            : `<div class="timio-next-chip"><span class="timio-next-kicker">Timeline Running Low</span><span class="timio-next-val" style="color:#fbbf24;">Top up in Zwanane</span></div>`)
        : `<div class="timio-next-chip"><span class="timio-next-kicker">Timio Mirror</span><span class="timio-next-val">Edit in Zwanane</span></div>`;

      const upcomingItems = state.blocks.filter(function (b) {
        return b.is_active || b.is_upcoming || b.status === 'done';
      });

      const listHtml = upcomingItems.length
        ? upcomingItems.map(function (b) {
            const cls = b.is_active ? 'is-active' : (b.status === 'done' ? 'is-done' : '');
            const tag = b.is_active ? 'LIVE' : (b.status === 'done' ? 'DONE' : dayTag(b.start_time));
            return `
              <div class="timio-item ${cls}">
                <div class="timio-item-bar" style="background:${b.color};"></div>
                <div style="min-width:0;flex:1;">
                  <div class="timio-item-time">${fmtHm(b.start_time)}–${fmtHm(b.end_time)} • ${esc(tag)}</div>
                  <div class="timio-item-title">${esc(b.title)}</div>
                  <div class="timio-item-sub">${esc(b.category_label)} • ${fmtDur(b.duration_min)}${b.notes ? ' • ' + esc(b.notes) : ''}</div>
                </div>
              </div>`;
          }).join('')
        : `<div style="font-size:12px;color:#94a3b8;padding:4px 0;">No active or upcoming blocks in Zwanane's 48-hour Timio timeline. Open Zwanane to set what you must be doing next.</div>`;

      el.innerHTML = `
        <section class="timio-hud ${compact ? 'timio-compact' : ''} ${state.is_empty ? 'is-empty' : ''}" style="border-color:${accent}55;" aria-label="Timio 48-Hour Timeline Mirror">
          <div class="timio-hud-main" data-timio-toggle>
            <div class="timio-hg-wrap" style="background:${accent}1c;border-color:${accent}48;">
              ${hourglassSvg(progress, accent, Boolean(active), hgSize)}
            </div>
            <div class="timio-center">
              <div class="timio-topline">
                ${badgeHtml}
                ${timeHtml}
                <span class="timio-brand-tag">TIMIO • ${state.horizon_hours}H MIRROR</span>
              </div>
              <div class="timio-title-row">
                <span class="timio-title">${esc(titleText)}</span>
                ${remHtml}
              </div>
            </div>
            <div class="timio-right">
              ${nextChipHtml}
              <button type="button" class="timio-expand-btn" data-timio-toggle>
                <span>48h (${state.upcoming_count})</span>
                <span>${drawerOpen ? '▲' : '▼'}</span>
              </button>
            </div>
          </div>
          <div class="timio-progress-track">
            <div class="timio-progress-fill" style="width:${(active ? progress * 100 : (state.is_empty ? 0 : 8)).toFixed(1)}%;background:${accent};"></div>
          </div>
          <div class="timio-drawer ${drawerOpen ? 'open' : ''}">
            <div class="timio-drawer-head">
              <span>⏳ Timio 48h Schedule • Mirrored to ${esc(surfaceName)} (Read-Only)</span>
              <span>Edit &amp; manage blocks in Zwanane</span>
            </div>
            <div class="timio-drawer-list">${listHtml}</div>
          </div>
        </section>`;

      el.querySelectorAll('[data-timio-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function (ev) {
          ev.stopPropagation();
          drawerOpen = !drawerOpen;
          render();
        });
      });
    }

    async function refresh() {
      try {
        const res = await fetch(endpoint + (endpoint.indexOf('?') >= 0 ? '&' : '?') + '_t=' + Date.now(), {
          cache: 'no-store',
        });
        if (!res.ok) return;
        const data = await res.json();
        if (data && data.ok) {
          lastPayload = data;
          try { localStorage.setItem(STORAGE_KEY, JSON.stringify(data)); } catch (_) {}
          render();
        }
      } catch (_) {}
    }

    render();
    refresh();
    setInterval(render, 15000);
    setInterval(refresh, 45000);
  }

  function bootAll() {
    document.querySelectorAll('[data-timio-mirror]').forEach(mountTimioStrip);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootAll);
  } else {
    bootAll();
  }
})();

