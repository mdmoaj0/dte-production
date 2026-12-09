"""Retry Moz oak misses via Wayback CDX (more complete than /available)."""
from __future__ import annotations

import json
import ssl
import time
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
LOG = ROOT / "tools" / "wayback_oak_404s.log"
DEST = ROOT / "site" / "media"
CLEAN = ROOT / "clean_theme" / "site" / "media"
CTX = ssl.create_default_context()
UA = "DTE-media-recovery/1.0 (franchise asset restore)"


def misses() -> list[str]:
    out = []
    for line in LOG.read_text(encoding="utf-8").splitlines():
        if line.startswith("MISS "):
            out.append(line[5:].strip())
    return out


def fetch(url: str, timeout: int = 45) -> bytes | None:
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    try:
        with urllib.request.urlopen(req, context=CTX, timeout=timeout) as resp:
            return resp.read()
    except Exception:
        return None


def cdx_best(original: str) -> str | None:
    q = urllib.parse.urlencode(
        {
            "url": original,
            "output": "json",
            "fl": "timestamp,original,statuscode,mimetype",
            "filter": "statuscode:200",
            "collapse": "digest",
            "limit": "8",
        }
    )
    raw = fetch("https://web.archive.org/cdx/search/cdx?" + q)
    time.sleep(0.4)
    if not raw:
        return None
    try:
        rows = json.loads(raw.decode("utf-8", "replace"))
    except Exception:
        return None
    if not isinstance(rows, list) or len(rows) < 2:
        return None
    # Prefer image mime
    body = rows[1:]
    prefer = [r for r in body if len(r) > 3 and "image" in str(r[3]).lower()]
    pick = (prefer or body)[0]
    ts, orig = pick[0], pick[1]
    return f"https://web.archive.org/web/{ts}id_/{orig}"


def save(path: str, body: bytes) -> None:
    rel = path.lstrip("/").replace("\\", "/")
    dest = DEST / rel
    dest.parent.mkdir(parents=True, exist_ok=True)
    dest.write_bytes(body)
    other = CLEAN / rel
    other.parent.mkdir(parents=True, exist_ok=True)
    other.write_bytes(body)


def main() -> None:
    ok = miss = 0
    log = []
    for path in misses():
        dest = DEST / path.lstrip("/").replace("\\", "/")
        if dest.is_file() and dest.stat().st_size > 80:
            log.append("SKIP " + path)
            print(log[-1], flush=True)
            continue
        originals = [
            "https://www.dogtrainingelite.com" + path,
            "https://dogtrainingelite.com" + path,
        ]
        saved = False
        for original in originals:
            snap = cdx_best(original)
            if not snap:
                continue
            body = fetch(snap, timeout=60)
            time.sleep(0.25)
            if not body or len(body) < 80 or body[:15].lstrip().lower().startswith(b"<!doctype") or body[:6].lower().startswith(b"<html"):
                continue
            save(path, body)
            saved = True
            break
        if saved:
            ok += 1
            log.append("OK " + path)
        else:
            miss += 1
            log.append("MISS " + path)
        print(log[-1], flush=True)
    summary = f"cdx_retry done={ok} still_miss={miss}"
    print(summary, flush=True)
    (ROOT / "tools" / "wayback_oak_cdx_retry.log").write_text("\n".join(log + [summary]), encoding="utf-8")


if __name__ == "__main__":
    main()
