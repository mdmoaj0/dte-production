"""Check every production-only city URL against localhost and classify the page."""

import json
import re
import time
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
SRC = ROOT / "tools" / "prod-staging-absent-urls.txt"
OUT = ROOT / "tools" / "local-absent-check.jsonl"
SUMMARY = ROOT / "tools" / "local-absent-summary.json"
HOST = "http://[::1]"
WORKERS = 4
TIMEOUT = 60


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


OPENER = urllib.request.build_opener(NoRedirect)

TITLE_RE = re.compile(r"<title>(.*?)</title>", re.I | re.S)
H1_RE = re.compile(r"<h1\b[^>]*>(.*?)</h1>", re.I | re.S)


def urls():
    rows = []
    for line in SRC.read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if not line or line.startswith("#"):
            continue
        path = urllib.request.urlparse(line).path
        if not path.startswith("/"):
            path = "/" + path
        rows.append(path.rstrip("/") or "/")
    return rows


def classify(status, html):
    title = ""
    h1 = ""
    if status in (301, 302, 303, 307, 308):
        return "redirect", title, h1
    if status != 200:
        return "http_error", title, h1
    title_m = TITLE_RE.search(html)
    h1_m = H1_RE.search(html)
    if title_m:
        title = re.sub(r"\s+", " ", title_m.group(1)).strip()
    if h1_m:
        h1 = re.sub(r"\s+", " ", re.sub(r"<[^>]+>", "", h1_m.group(1))).strip()
    low = html.lower()
    if "404. page not found" in low or re.search(r"<title>[^<]*\b404\b", html, re.I):
        kind = "not_found"
    elif "professional dog trainers near" in low or re.search(r"<h1\b[^>]*>\s*services in\b", html, re.I):
        kind = "city"
    elif "areas we service" in title.lower() or "make life with your dog" in low:
        kind = "areas_index"
    elif title.lower().startswith("dog training in "):
        kind = "studio_shell"
    else:
        kind = "other"
    return kind, title, h1


def fetch(path):
    url = HOST + path
    started = time.time()
    req = urllib.request.Request(url, headers={"User-Agent": "dte-local-check"})
    location = ""
    try:
        with OPENER.open(req, timeout=TIMEOUT) as response:
            body = response.read()
            status = response.status
            location = response.headers.get("Location", "")
    except urllib.error.HTTPError as error:
        body = error.read() if error.fp else b""
        status = error.code
        location = error.headers.get("Location", "") if error.headers else ""
    except Exception as error:
        return {
            "path": path,
            "status": 0,
            "kind": "request_error",
            "title": "",
            "h1": "",
            "bytes": 0,
            "seconds": round(time.time() - started, 2),
            "error": str(error),
        }
    html = body.decode("utf-8", "replace")
    kind, title, h1 = classify(status, html)
    return {
        "path": path,
        "status": status,
        "kind": kind,
        "title": title[:180],
        "h1": h1[:180],
        "bytes": len(body),
        "seconds": round(time.time() - started, 2),
        "nitro": "nitro-deferred-styles" in html,
        "location": location,
    }


def main():
    paths = urls()
    print(f"checking {len(paths)} urls", flush=True)
    done = 0
    counts = {}
    with OUT.open("w", encoding="utf-8") as handle:
        with ThreadPoolExecutor(max_workers=WORKERS) as pool:
            futures = [pool.submit(fetch, path) for path in paths]
            for future in as_completed(futures):
                row = future.result()
                handle.write(json.dumps(row, ensure_ascii=False) + "\n")
                handle.flush()
                counts[row["kind"]] = counts.get(row["kind"], 0) + 1
                done += 1
                if done % 25 == 0 or row["kind"] not in ("city",):
                    print(f"{done}/{len(paths)} {counts} last={row['kind']} {row['path']}", flush=True)
    summary = {"total": len(paths), "counts": counts}
    SUMMARY.write_text(json.dumps(summary, indent=2), encoding="utf-8")
    print(json.dumps(summary), flush=True)


if __name__ == "__main__":
    main()
