# Mphatic Gateway Core (`mphatic.local`)

The central local-first Apache/PHP/Python Gateway portal powering the **Mphatic Local Ecosystem** — uniting authentication, LAN/mDNS/QR device pairing, live system telemetry, Morning Press AI briefing, Timio focus mirroring, and the MCR Core bridge.

## Architecture

- **Perimeter Security & Zero-JS Decoy (`ci_guard.php`, `mobile_cloud_guard.php`, `trap.php`, `.htaccess`)**
  - Server-side session gate with decoy landing page, honeypot route trapping, LAN-only pairing guard (`enforcePairingLocalOnly`), and `.env`-backed master password authentication.
- **Central Intelligence Telemetry (`ci.php`, `ci_network_monitor.py`, `ci-network-monitor.service`)**
  - Real-time CPU, RAM, disk, network interface, and local LAN node telemetry backed by SQLite (`ci.sqlite`, gitignored) and a systemd monitor daemon.
- **Instant LAN & QR Connection Hub (`connect.php`, `connect_api.php`, `gateway_qr_lib.php`, `gateway_qr_api.php`, `gateway_qr_modal.js`, `mdns_unicast_helper.py`)**
  - Physical LAN IP auto-detection, ARP warmup, Android mDNS unicast discovery helper, and offline HMAC-signed SVG QR pairing tickets for Gateway companion APKs (`mSpot`, `mFlix`, `mShare`, `mBoard`, `iLearn`, `mRead`, `Zwanane`).
- **The Morning Press (`morning_press.py`, `morning_press.php`)**
  - 24-hour locked daily intelligence & tech/study brief powered by Groq with local caching.
- **Timio Mirror Strip (`timio_api.php`, `timio_strip.js`)**
  - Live 48-hour study & focus timeline mirror synced from Zwanane.
- **Gateway Dashboard & MCR Core Bridge (`index.php`, `offline_decoy.html`, `mcrcore/`)**
  - Unified dark command deck linking every web and mobile service plus an authenticated reverse proxy (`mcrcore/api.php`) to the local MCR Core daemon.

## Configuration

1. Store your local master password **outside** the Apache document root so it can never be served over HTTP:
   ```bash
   mkdir -p ~/.config/mphatic-gateway
   cp .env.example ~/.config/mphatic-gateway/gateway.env
   ```
   (Alternatively place it at `/etc/mphatic-gateway.env` or pass `GATEWAY_MASTER_PASSWORD` via Apache `SetEnv`.)
2. Set `GATEWAY_MASTER_PASSWORD` and ensure `www-data` can read the file (`chmod 640` with `www-data` group, or `chmod 644` on a single-user host).
3. Ensure `AllowOverride All` (or an Apache `<Directory>` block) protects `/.git` and `*.sqlite` if exposing the gateway beyond localhost.

---

*Built by **Mphathisi Ndlovu** (`Teqmaster` / `Mphatic`) under **M.P.A.S** · [mphathisi.com](https://mphathisi.com) · [iDevMight29K](https://idevmight29k.vercel.app) · [@theteqmaster-cyber](https://github.com/theteqmaster-cyber)*
