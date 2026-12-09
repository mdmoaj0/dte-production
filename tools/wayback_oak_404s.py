"""Download Moz 404 /oak/files assets from Wayback into site/media."""
from __future__ import annotations

import json
import ssl
import time
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
CSV = Path(
    r"c:\Users\mdmoa\.cursor\projects\d-Klizos-laragon-www-wp-content-themes-dogtrainingelite"
    r"\attachments\e6a3bed2-b62d-4e80-97d7-8d6681509102\404_Report_12.3.2026.csv"
)
DEST = ROOT / "site" / "media"
CLEAN = ROOT / "clean_theme" / "site" / "media"
CTX = ssl.create_default_context()
UA = "DTE-media-recovery/1.0 (franchise asset restore)"


def oak_paths() -> list[str]:
    seen = []
    with CSV.open(encoding="utf-8", errors="replace") as handle:
        for i, line in enumerate(handle):
            if i < 6 or line.startswith("URL,"):
                continue
            url = line.split(",")[0].strip().strip('"')
            if "/oak/" not in url:
                continue
            path = url.split("dogtrainingelite.com", 1)[-1]
            path = path.split("?", 1)[0]
            path = urllib.parse.unquote(path)
            if not path.startswith("/"):
                path = "/" + path
            path = path.replace("//", "/")
            if path not in seen:
                seen.append(path)
    return seen


def get_json(url: str) -> dict:
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    with urllib.request.urlopen(req, context=CTX, timeout=40) as resp:
        return json.loads(resp.read().decode("utf-8", "replace"))


def wayback_snapshot(original: str) -> str | None:
    api = "https://archive.org/wayback/available?url=" + urllib.parse.quote(original, safe="")
    try:
        data = get_json(api)
    except Exception:
        return None
    snap = (data.get("archived_snapshots") or {}).get("closest") or {}
    if snap.get("available") and snap.get("url"):
        # id_ gets the original bytes without Wayback chrome
        url = str(snap["url"])
        return url.replace("/http", "id_/http", 1) if "id_/" not in url else url
    return None


def download(url: str, dest: Path) -> bool:
    dest.parent.mkdir(parents=True, exist_ok=True)
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    try:
        with urllib.request.urlopen(req, context=CTX, timeout=60) as resp:
            body = resp.read()
            ctype = (resp.headers.get("Content-Type") or "").lower()
    except Exception:
        return False
    if len(body) < 80:
        return False
    if "text/html" in ctype:
        return False
    dest.write_bytes(body)
    return True


def main() -> None:
    paths = oak_paths()
    ok = skip = miss = 0
    log = []
    for path in paths:
        rel = path.lstrip("/").replace("\\", "/")
        dest = DEST / rel
        if dest.is_file() and dest.stat().st_size > 80:
            skip += 1
            continue
        originals = [
            "https://www.dogtrainingelite.com" + path,
            "https://dogtrainingelite.com" + path,
        ]
        saved = False
        for original in originals:
            snap = wayback_snapshot(original)
            time.sleep(0.35)
            if not snap:
                continue
            if download(snap, dest):
                saved = True
                break
            time.sleep(0.25)
        if saved:
            ok += 1
            log.append("OK " + path)
            other = CLEAN / rel
            if CLEAN.parent.is_dir():
                other.parent.mkdir(parents=True, exist_ok=True)
                other.write_bytes(dest.read_bytes())
        else:
            miss += 1
            log.append("MISS " + path)
        print(log[-1], flush=True)
    summary = f"done={ok} skip_existing={skip} miss={miss} total={len(paths)}"
    print(summary, flush=True)
    (ROOT / "tools" / "wayback_oak_404s.log").write_text("\n".join(log + [summary]), encoding="utf-8")


if __name__ == "__main__":
    main()
