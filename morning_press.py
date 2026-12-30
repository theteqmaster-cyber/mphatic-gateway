#!/usr/bin/env python3
"""The Morning Press — 24-Hour Locked 4-Card Daily RSS + Groq Summary + Backdrop Image Cache."""

import argparse
import datetime as dt
import fcntl
import html
import json
import os
import re
import subprocess
import urllib.parse
import xml.etree.ElementTree as ET
from pathlib import Path
from typing import Dict, List, Optional, Tuple

STATE_DIR = Path("/var/www/html/state")
PRESS_MEDIA_DIR = STATE_DIR / "press_media"
CACHE_FILE = STATE_DIR / "morning_press.json"
LOCK_FILE = STATE_DIR / "morning_press.lock"
FALLBACK_LOCK_FILE = Path("/tmp/morning_press.lock")
ENV_CANDIDATES = [
    Path("/var/www/html/okum/.env"),
    Path("/home/mphatic/.env"),
]

CURATION_SLOTS = [
    {
        "slot": 1,
        "id": "systems",
        "column": "Systems & Dev",
        "accent": "#38bdf8",
        "accent2": "#1d4ed8",
        "source_name": "Hacker News",
        "feed_url": "https://hnrss.org/frontpage",
    },
    {
        "slot": 2,
        "id": "ai",
        "column": "AI & Frontier Tech",
        "accent": "#a855f7",
        "accent2": "#6d28d9",
        "source_name": "arXiv cs.AI",
        "feed_url": "https://export.arxiv.org/api/query?search_query=cat:cs.AI&sortBy=submittedDate&sortOrder=descending&max_results=3",
    },
    {
        "slot": 3,
        "id": "regional",
        "column": "Regional Pulse",
        "accent": "#10b981",
        "accent2": "#047857",
        "source_name": "Techzim",
        "feed_url": "https://www.techzim.co.zw/feed/",
    },
    {
        "slot": 4,
        "id": "curiosity",
        "column": "Wildcard & Curiosity",
        "accent": "#f59e0b",
        "accent2": "#b45309",
        "source_name": "Quanta Magazine",
        "feed_url": "https://www.quantamagazine.org/feed/",
    },
]

CLOSING_BROADSHEET = {
    "slot": 5,
    "id": "study_bridge",
    "column": "The Closing Broadsheet",
    "accent": "#10b981",
    "title": "The Study Bridge",
    "quote": "Four stories from the wider world, and now the morning paper is folded. Your own pages are ready whenever you are.",
    "primary_label": "Open iLearn Bridge",
    "primary_href": "/reader/",
    "secondary_label": "Open NoTak StudyVault",
    "secondary_href": "/nserver/",
    "image_url": "/state/press_media/card_5_bridge.svg",
}


def load_groq_config() -> Tuple[str, str]:
    api_key = os.environ.get("GROQ_API_KEY", "").strip()
    model = os.environ.get("GROQ_MODEL", "").strip()
    for env_path in ENV_CANDIDATES:
        if (api_key and model) or not env_path.is_file():
            continue
        try:
            for line in env_path.read_text("utf-8", errors="ignore").splitlines():
                line = line.strip()
                if not line or line.startswith("#") or "=" not in line:
                    continue
                k, v = line.split("=", 1)
                k = k.strip()
                v = v.strip().strip('"').strip("'")
                if k == "GROQ_API_KEY" and not api_key:
                    api_key = v
                elif k == "GROQ_MODEL" and not model:
                    model = v
        except OSError:
            pass
    if not model:
        model = "qwen/qwen3.8-27b"
    return api_key, model


def _http_ipv4(
    url: str,
    method: str = "GET",
    headers: Optional[Dict[str, str]] = None,
    body_bytes: Optional[bytes] = None,
    timeout: int = 10,
    max_bytes: Optional[int] = None,
) -> bytes:
    """Fetch URL over IPv4 curl to avoid slow broken IPv6 DNS/TLS handshakes."""
    cmd = [
        "curl",
        "-4",
        "-fsSL",
        "--max-time",
        str(timeout),
        "-A",
        "Mozilla/5.0 MorningPress/1.0",
    ]
    if max_bytes is not None:
        cmd.extend(["--max-filesize", str(max_bytes)])
    if method != "GET":
        cmd.extend(["-X", method])
    for hk, hv in (headers or {}).items():
        cmd.extend(["-H", f"{hk}: {hv}"])
    if body_bytes is not None:
        cmd.extend(["--data-binary", "@-"])
    cmd.append(url)
    proc = subprocess.run(
        cmd,
        input=body_bytes,
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
        check=True,
    )
    return proc.stdout


def clean_html_text(raw: str, max_len: int = 900) -> str:
    if not raw:
        return ""
    txt = html.unescape(raw)
    txt = re.sub(r"<[^>]+>", " ", txt)
    txt = re.sub(r"\s+", " ", txt).strip()
    if len(txt) > max_len:
        txt = txt[: max_len - 1].rsplit(" ", 1)[0] + "…"
    return txt


def _first_child(parent: ET.Element, tag_names: Tuple[str, ...]) -> Optional[ET.Element]:
    for tag in tag_names:
        el = parent.find(tag)
        if el is not None:
            return el
    return None


def _is_generic_logo_url(url: str) -> bool:
    low = url.lower()
    if not (low.startswith("http://") or low.startswith("https://")):
        return True
    bad_markers = (
        "arxiv-logo",
        "favicon",
        "apple-touch-icon",
        "sprite",
        "1x1",
        "pixel",
        "badge",
        "avatar",
        ".svg",
        ".ico",
    )
    return any(b in low for b in bad_markers)


def _extract_image_from_rss_element(item: ET.Element, page_url: str) -> str:
    for el in item.iter():
        tag = el.tag.lower()
        if tag.endswith("content") or tag.endswith("thumbnail") or tag.endswith("enclosure"):
            u = el.attrib.get("url", "").strip()
            tp = el.attrib.get("type", "").lower()
            if u and ("image" in tp or any(ext in u.lower() for ext in (".jpg", ".jpeg", ".png", ".webp")) or "thumbnail" in tag):
                full = urllib.parse.urljoin(page_url, u)
                if not _is_generic_logo_url(full):
                    return full
    for el in item.iter():
        if el.text and "<img" in el.text.lower():
            m = re.search(r'<img[^>]+src=["\']([^"\']+)["\']', html.unescape(el.text), re.I)
            if m:
                full = urllib.parse.urljoin(page_url, m.group(1).strip())
                if not _is_generic_logo_url(full):
                    return full
    return ""


def _extract_og_image_from_page(page_url: str) -> str:
    if not page_url or not page_url.startswith(("http://", "https://")):
        return ""
    # Skip direct PDF or arxiv abstract splash logo pages
    low = page_url.lower()
    if "arxiv.org/abs/" in low or low.endswith(".pdf"):
        return ""
    try:
        raw = _http_ipv4(page_url, timeout=6)[:140000].decode("utf-8", "ignore")
        patterns = (
            r'<meta[^>]+(?:property|name)=["\']og:image(?::secure_url)?["\'][^>]+content=["\']([^"\']+)["\']',
            r'<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property|name)=["\']og:image(?::secure_url)?["\']',
            r'<meta[^>]+(?:property|name)=["\']twitter:image(?::src)?["\'][^>]+content=["\']([^"\']+)["\']',
            r'<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property|name)=["\']twitter:image(?::src)?["\']',
            r'<link[^>]+rel=["\']image_src["\'][^>]+href=["\']([^"\']+)["\']',
        )
        for pat in patterns:
            m = re.search(pat, raw, re.I)
            if m:
                cand = urllib.parse.urljoin(page_url, html.unescape(m.group(1).strip()))
                if not _is_generic_logo_url(cand):
                    return cand
    except Exception:
        pass
    return ""


def _detect_image_ext(data: bytes) -> Optional[str]:
    if len(data) < 2048:
        return None
    if data[:3] == b"\xff\xd8\xff":
        return "jpg"
    if data[:8] == b"\x89PNG\r\n\x1a\n":
        return "png"
    if data[:4] == b"RIFF" and data[8:12] == b"WEBP":
        return "webp"
    if data[:6] in (b"GIF87a", b"GIF89a"):
        return "gif"
    return None


def _write_editorial_backdrop_svg(dest_path: Path, slot_id: str, accent: str, accent2: str, label: str) -> None:
    """Create a rich, moody layered editorial SVG backdrop matching MFlix card aesthetics."""
    svg = f"""<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 520" width="1200" height="520">
  <defs>
    <linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#070b14"/>
      <stop offset="55%" stop-color="#0f172a"/>
      <stop offset="100%" stop-color="{accent2}" stop-opacity="0.45"/>
    </linearGradient>
    <radialGradient id="glow1" cx="76%" cy="34%" r="48%">
      <stop offset="0%" stop-color="{accent}" stop-opacity="0.52"/>
      <stop offset="55%" stop-color="{accent2}" stop-opacity="0.22"/>
      <stop offset="100%" stop-color="{accent2}" stop-opacity="0"/>
    </radialGradient>
    <radialGradient id="glow2" cx="28%" cy="85%" r="40%">
      <stop offset="0%" stop-color="{accent}" stop-opacity="0.24"/>
      <stop offset="100%" stop-color="#070b14" stop-opacity="0"/>
    </radialGradient>
    <pattern id="grid" width="44" height="44" patternUnits="userSpaceOnUse">
      <path d="M 44 0 L 0 0 0 44" fill="none" stroke="#ffffff" stroke-opacity="0.045" stroke-width="1"/>
    </pattern>
  </defs>
  <rect width="1200" height="520" fill="url(#bg)"/>
  <rect width="1200" height="520" fill="url(#grid)"/>
  <rect width="1200" height="520" fill="url(#glow1)"/>
  <rect width="1200" height="520" fill="url(#glow2)"/>
  <g transform="translate(880, 220)" opacity="0.34">
    <circle cx="0" cy="0" r="175" fill="none" stroke="{accent}" stroke-width="1.5" stroke-dasharray="6 8"/>
    <circle cx="0" cy="0" r="122" fill="none" stroke="#ffffff" stroke-width="1" stroke-opacity="0.35"/>
    <circle cx="0" cy="0" r="68" fill="{accent}" fill-opacity="0.14" stroke="{accent}" stroke-width="2"/>
    <path d="M -210 0 L 210 0 M 0 -210 L 0 210" stroke="{accent}" stroke-width="1" stroke-opacity="0.35"/>
  </g>
  <text x="1140" y="480" text-anchor="end" font-family="monospace" font-size="14" letter-spacing="4" fill="#ffffff" fill-opacity="0.18">{html.escape(label.upper())}</text>
</svg>"""
    dest_path.write_text(svg, "utf-8")
    try:
        os.chmod(dest_path, 0o666)
    except OSError:
        pass


def ensure_card_backdrop(slot_cfg: dict, item: dict, today: str) -> Tuple[str, str]:
    """Download and cache article photo cleanly (or build editorial artwork fallback). Returns (web_url, source_kind)."""
    PRESS_MEDIA_DIR.mkdir(parents=True, exist_ok=True)
    try:
        os.chmod(PRESS_MEDIA_DIR, 0o777)
    except OSError:
        pass

    slot = slot_cfg["slot"]
    candidate_urls: List[str] = []
    if item.get("rss_img"):
        candidate_urls.append(item["rss_img"])
    og = _extract_og_image_from_page(item.get("link", ""))
    if og and og not in candidate_urls:
        candidate_urls.append(og)

    # Clear previous day files for this slot
    prefix = f"card_{slot}_"
    for old_f in PRESS_MEDIA_DIR.glob(f"{prefix}*"):
        if today not in old_f.name:
            try:
                old_f.unlink()
            except OSError:
                pass

    for img_url in candidate_urls:
        try:
            raw = _http_ipv4(img_url, timeout=8, max_bytes=4 * 1024 * 1024)
            ext = _detect_image_ext(raw)
            if not ext:
                continue
            fname = f"card_{slot}_{today}.{ext}"
            dest = PRESS_MEDIA_DIR / fname
            dest.write_bytes(raw)
            try:
                os.chmod(dest, 0o666)
            except OSError:
                pass
            return f"/state/press_media/{fname}", "article_photo"
        except Exception:
            continue

    svg_name = f"card_{slot}_{today}.svg"
    svg_dest = PRESS_MEDIA_DIR / svg_name
    _write_editorial_backdrop_svg(
        svg_dest,
        slot_cfg["id"],
        slot_cfg["accent"],
        slot_cfg["accent2"],
        slot_cfg["column"],
    )
    return f"/state/press_media/{svg_name}", "editorial_art"


def ensure_closing_backdrop() -> str:
    PRESS_MEDIA_DIR.mkdir(parents=True, exist_ok=True)
    bridge_svg = PRESS_MEDIA_DIR / "card_5_bridge.svg"
    _write_editorial_backdrop_svg(
        bridge_svg,
        "study_bridge",
        "#10b981",
        "#064e3b",
        "THE STUDY BRIDGE",
    )
    return "/state/press_media/card_5_bridge.svg"


def fetch_top_rss_item(slot_cfg: dict) -> Optional[dict]:
    raw = _http_ipv4(slot_cfg["feed_url"], timeout=12)
    root = ET.fromstring(raw)

    atom_ns = "{http://www.w3.org/2005/Atom}"
    items = root.findall(".//item")
    is_atom = False
    if not items:
        items = root.findall(f".//{atom_ns}entry")
        is_atom = True
    if not items:
        return None

    for item in items[:5]:
        if is_atom:
            t_el = _first_child(item, (f"{atom_ns}title",))
            d_el = _first_child(item, (f"{atom_ns}summary", f"{atom_ns}content"))
            link = ""
            for cand_l in item.findall(f"{atom_ns}link"):
                href = cand_l.attrib.get("href", "")
                if cand_l.attrib.get("rel", "alternate") == "alternate" and href:
                    link = href
                    break
                if not link and href:
                    link = href
            pub_el = _first_child(item, (f"{atom_ns}updated", f"{atom_ns}published"))
        else:
            t_el = _first_child(item, ("title",))
            d_el = _first_child(
                item,
                ("description", "{http://purl.org/rss/1.0/modules/content/}encoded"),
            )
            l_el = _first_child(item, ("link",))
            link = (l_el.text or "").strip() if l_el is not None else ""
            pub_el = _first_child(item, ("pubDate", "{http://purl.org/dc/elements/1.1/}date"))

        title = clean_html_text((t_el.text or "") if t_el is not None else "", max_len=220)
        desc = clean_html_text((d_el.text or "") if d_el is not None else "", max_len=1100)
        pub = clean_html_text((pub_el.text or "") if pub_el is not None else "", max_len=64)
        rss_img = _extract_image_from_rss_element(item, link)
        if title:
            return {
                "raw_title": title,
                "raw_excerpt": desc,
                "link": link,
                "published": pub,
                "rss_img": rss_img,
            }
    return None


def pick_groq_model(api_key: str, preferred_model: str) -> str:
    """Validate preferred model against /v1/models and fall back to a fast non-reasoning chat model."""
    if not api_key:
        return preferred_model
    try:
        raw = _http_ipv4(
            "https://api.groq.com/openai/v1/models",
            headers={"Authorization": f"Bearer {api_key}"},
            timeout=6,
        )
        ids = [m["id"] for m in json.loads(raw.decode("utf-8")).get("data", []) if isinstance(m, dict) and m.get("id")]
        if preferred_model in ids:
            return preferred_model
        for candidate in (
            "qwen/qwen3.8-27b",
            "llama-3.1-8b-instant",
            "llama-3.3-70b-versatile",
            "qwen/qwen3-32b",
            "openai/gpt-oss-20b",
        ):
            if candidate in ids:
                return candidate
        for mid in ids:
            low = mid.lower()
            if not any(bad in low for bad in ("guard", "whisper", "tts", "playai", "safeguard", "orpheus")):
                return mid
    except Exception:
        pass
    return "qwen/qwen3.8-27b"


def summarize_with_groq(api_key: str, model: str, column: str, raw_title: str, raw_excerpt: str) -> Optional[Dict[str, str]]:
    if not api_key:
        return None
    prompt = (
        f"You are preparing a calm, concise 1-card 'Morning Press' daily brief for a university engineering/CS student.\n"
        f"Column: {column}\n"
        f"Article Title: {raw_title}\n"
        f"Excerpt: {raw_excerpt or 'No excerpt provided.'}\n\n"
        f"Return STRICT JSON ONLY (no markdown, no explanation) with keys:\n"
        f'- "headline": crisp punchy English headline under 95 chars\n'
        f'- "brief": 2 concise, readable English sentences summarizing what happened (max 55 words total)\n'
        f'- "takeaway": 1 short English sentence why it matters or what to notice (max 18 words)\n'
    )
    payload = json.dumps({
        "model": model,
        "messages": [
            {"role": "system", "content": "Output valid JSON object only. Never use markdown code fences."},
            {"role": "user", "content": prompt},
        ],
        "temperature": 0.25,
        "max_tokens": 450,
    }).encode("utf-8")

    raw = _http_ipv4(
        "https://api.groq.com/openai/v1/chat/completions",
        method="POST",
        headers={
            "Authorization": f"Bearer {api_key}",
            "Content-Type": "application/json",
        },
        body_bytes=payload,
        timeout=10,
    )
    data = json.loads(raw.decode("utf-8"))
    msg = data["choices"][0]["message"]
    content = (msg.get("content") or "").strip()
    if not content and msg.get("reasoning"):
        content = str(msg["reasoning"]).strip()
    content = re.sub(r"<think>[\s\S]*?</think>", "", content).strip()
    m_json = re.search(r"\{[\s\S]*\}", content)
    if not m_json:
        return None
    parsed = json.loads(m_json.group(0))
    headline = str(parsed.get("headline") or raw_title).strip()
    brief = str(parsed.get("brief") or "").strip()
    takeaway = str(parsed.get("takeaway") or "").strip()
    if not brief:
        return None
    return {"headline": headline, "brief": brief, "takeaway": takeaway}


def fallback_brief(raw_excerpt: str, raw_title: str) -> Dict[str, str]:
    txt = raw_excerpt or raw_title
    if len(txt) > 260:
        txt = txt[:257].rsplit(" ", 1)[0] + "…"
    return {
        "headline": raw_title,
        "brief": txt,
        "takeaway": "Open the full dispatch if you want to explore deeper after studying.",
    }


def load_cached_edition() -> Optional[dict]:
    if not CACHE_FILE.is_file():
        return None
    try:
        data = json.loads(CACHE_FILE.read_text("utf-8"))
        if isinstance(data, dict) and isinstance(data.get("cards"), list):
            return data
    except Exception:
        pass
    return None


def _open_lock():
    for path in (LOCK_FILE, FALLBACK_LOCK_FILE):
        try:
            fp = open(path, "a+")
            try:
                os.chmod(path, 0o666)
            except OSError:
                pass
            return fp
        except OSError:
            continue
    return None


def get_morning_press_edition(force: bool = False) -> dict:
    STATE_DIR.mkdir(parents=True, exist_ok=True)
    try:
        os.chmod(STATE_DIR, 0o777)
    except OSError:
        pass
    today = dt.date.today().isoformat()

    lock_fp = _open_lock()
    try:
        if lock_fp is not None:
            fcntl.flock(lock_fp.fileno(), fcntl.LOCK_EX)
        cached = load_cached_edition()
        if (
            not force
            and cached is not None
            and cached.get("last_edition_date") == today
            and not cached.get("is_archive")
            and len(cached.get("cards", [])) >= 3
        ):
            return cached

        api_key, preferred_model = load_groq_config()
        active_model = pick_groq_model(api_key, preferred_model) if api_key else ""
        cards: List[dict] = []
        groq_calls = 0
        fetched_count = 0

        for slot_cfg in CURATION_SLOTS:
            item = None
            try:
                item = fetch_top_rss_item(slot_cfg)
            except Exception:
                item = None

            if item is None:
                continue

            fetched_count += 1
            summary = None
            card_ai = False
            try:
                summary = summarize_with_groq(
                    api_key, active_model, slot_cfg["column"], item["raw_title"], item["raw_excerpt"]
                )
                if summary is not None:
                    groq_calls += 1
                    card_ai = True
            except Exception:
                summary = None

            if summary is None:
                summary = fallback_brief(item["raw_excerpt"], item["raw_title"])

            image_url, image_kind = ensure_card_backdrop(slot_cfg, item, today)

            cards.append({
                "slot": slot_cfg["slot"],
                "id": slot_cfg["id"],
                "column": slot_cfg["column"],
                "accent": slot_cfg["accent"],
                "source_name": slot_cfg["source_name"],
                "headline": summary["headline"],
                "brief": summary["brief"],
                "takeaway": summary["takeaway"],
                "link": item["link"],
                "published": item["published"],
                "image_url": image_url,
                "image_kind": image_kind,
                "ai_summarized": card_ai,
            })

        closing_img = ensure_closing_backdrop()
        closing = dict(CLOSING_BROADSHEET)
        closing["image_url"] = closing_img

        if fetched_count >= 1:
            edition = {
                "ok": True,
                "last_edition_date": today,
                "edition_label": dt.date.today().strftime("%A, %b %d, %Y"),
                "generated_at": dt.datetime.now().isoformat(timespec="seconds"),
                "locked_24h": True,
                "is_archive": False,
                "archive_date": None,
                "groq_used": groq_calls > 0,
                "groq_calls": groq_calls,
                "groq_model": active_model if groq_calls > 0 else None,
                "cards": cards,
                "closing_broadsheet": closing,
            }
            tmp_path = STATE_DIR / f"morning_press.json.tmp.{os.getpid()}"
            tmp_path.write_text(json.dumps(edition, indent=2, ensure_ascii=False), "utf-8")
            try:
                os.chmod(tmp_path, 0o666)
            except OSError:
                pass
            os.replace(tmp_path, CACHE_FILE)
            return edition

        if cached is not None:
            out = dict(cached)
            out["is_archive"] = True
            out["archive_date"] = cached.get("last_edition_date")
            out["closing_broadsheet"] = closing
            return out

        return {
            "ok": True,
            "last_edition_date": today,
            "edition_label": dt.date.today().strftime("%A, %b %d, %Y"),
            "generated_at": dt.datetime.now().isoformat(timespec="seconds"),
            "locked_24h": False,
            "is_archive": True,
            "archive_date": today,
            "groq_used": False,
            "groq_calls": 0,
            "groq_model": None,
            "cards": [],
            "closing_broadsheet": closing,
        }
    finally:
        if lock_fp is not None:
            try:
                fcntl.flock(lock_fp.fileno(), fcntl.LOCK_UN)
            except OSError:
                pass
            lock_fp.close()


def main() -> None:
    parser = argparse.ArgumentParser(description="Generate or read The Morning Press 24h edition")
    parser.add_argument("--force", action="store_true", help="Re-brew today's edition")
    args = parser.parse_args()
    print(json.dumps(get_morning_press_edition(force=args.force), ensure_ascii=False))


if __name__ == "__main__":
    main()
