#!/usr/bin/env python3
"""Download every Supabase media object used by this theme and keep a status record."""

from __future__ import annotations

import csv
import json
import os
import re
import sys
import threading
import time
import urllib.error
import urllib.parse
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
DEST = ROOT / "site" / "media"
RECORD_CSV = DEST / "_download-record.csv"
SUMMARY_JSON = DEST / "_download-summary.json"
STATUS_MD = DEST / "DOWNLOAD-STATUS.md"

PROJECT = "qdftzheevrglffyvcmnz"
SUPABASE = f"https://{PROJECT}.supabase.co"
MEDIA_PREFIX = f"{SUPABASE}/storage/v1/object/public/media/"
PAGES_PREFIX = f"{SUPABASE}/storage/v1/object/public/pages/"
LIST_URL = f"{SUPABASE}/storage/v1/object/list/media"

URL_RE = re.compile(
    r"https://qdftzheevrglffyvcmnz\.supabase\.co/storage/v1/object/public/media/"
    r"[A-Za-z0-9_./%\-]+",
    re.I,
)
OAK_FILES_RE = re.compile(r"""(?:["'(]|=)(/oak/files/[A-Za-z0-9_./%\-]+)""", re.I)

SKIP_DIR_NAMES = {
    ".git",
    "node_modules",
    ".next",
    "__pycache__",
    "oak",
}
SKIP_FILE_SUFFIXES = {
    ".woff",
    ".woff2",
    ".ttf",
    ".png",
    ".jpg",
    ".jpeg",
    ".webp",
    ".gif",
    ".svg",
    ".mp4",
    ".pdf",
    ".zip",
}

UA = "DTE-supabase-media-backup/1.0"
LOCK = threading.Lock()
PRINT_LOCK = threading.Lock()

CSV_FIELDS = [
    "path",
    "source_url",
    "local_file",
    "status",
    "bytes",
    "http_code",
    "found_in",
    "error",
    "updated_at",
]


def utc_now() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def normalize_object_path(raw: str) -> str | None:
    text = urllib.parse.unquote(raw.strip().rstrip(".,);'\""))
    text = text.split("?", 1)[0].split("#", 1)[0].strip()
    text = re.sub(r"/+", "/", text)
    if "..." in text or text.endswith("/"):
        return None
    if text.startswith("http"):
        if "/object/public/media/" not in text:
            return None
        text = text.split("/object/public/media/", 1)[1]
    if text.startswith("/oak/files/"):
        text = text.lstrip("/")
    text = text.lstrip("/")
    if not text or ".." in text.split("/"):
        return None
    if not re.search(r"\.[A-Za-z0-9]{2,5}$", text):
        return None
    return text


def sibling_variants(path: str) -> list[str]:
    out = [path]
    parent, name = path.rsplit("/", 1) if "/" in path else ("", path)
    stem, _, ext = name.rpartition(".")
    if not stem:
        return out
    ext = ext.lower()
    if parent.endswith("/webp") and ext == "webp":
        out.append(f"{parent[: -len('/webp')]}/{stem}.jpg")
    elif ext in {"jpg", "jpeg", "png"}:
        out.append(f"{parent}/webp/{stem}.webp")
    return out


def extract_from_text(data: str, source: str, found: dict[str, set[str]]) -> None:
    for match in URL_RE.findall(data):
        path = normalize_object_path(match)
        if path:
            found.setdefault(path, set()).add(source)
    for match in OAK_FILES_RE.findall(data):
        path = normalize_object_path(match)
        if path:
            found.setdefault(path, set()).add(source)


def location_slugs() -> list[str]:
    csv_path = ROOT / "extracted_locations.csv"
    slugs: list[str] = []
    if not csv_path.exists():
        return slugs
    with csv_path.open("r", encoding="utf-8", newline="") as fh:
        for row in csv.DictReader(fh):
            path = (row.get("path") or "").strip().strip("/")
            if path:
                slugs.append(path)
    return slugs


def page_keys_to_harvest() -> list[str]:
    keys = ["index.html"]
    pages_csv = ROOT / "pages.csv"
    if pages_csv.exists():
        with pages_csv.open("r", encoding="utf-8", newline="") as fh:
            for row in csv.DictReader(fh):
                path = (row.get("path") or "").strip()
                if not path or path == "/":
                    continue
                keys.append(path.strip("/") + "/index.html")
    for slug in location_slugs():
        keys.append(slug + "/index.html")
        keys.append(slug + "/about/index.html")
        keys.append(slug + "/about/gallery/index.html")
        keys.append(slug + "/training/index.html")
        keys.append(slug + "/blog/index.html")
    # unique, keep order
    out: list[str] = []
    seen = set()
    for key in keys:
        if key not in seen:
            seen.add(key)
            out.append(key)
    return out


def harvest_remote_html(found: dict[str, set[str]]) -> int:
    keys = page_keys_to_harvest()
    print(f"Harvesting media URLs from {len(keys)} Supabase page HTML files...")
    added_before = {p for p in found}

    def one(key: str) -> tuple[str, str]:
        url = PAGES_PREFIX + "/".join(urllib.parse.quote(part, safe="") for part in key.split("/"))
        req = urllib.request.Request(url, headers={"User-Agent": UA})
        try:
            with urllib.request.urlopen(req, timeout=12) as resp:
                if getattr(resp, "status", 200) >= 400:
                    return key, ""
                return key, resp.read().decode("utf-8", "ignore")
        except Exception:
            return key, ""

    fetched = 0
    done = 0
    with ThreadPoolExecutor(max_workers=12) as pool:
        futures = [pool.submit(one, key) for key in keys]
        for fut in as_completed(futures):
            key, html = fut.result()
            done += 1
            if done % 50 == 0 or done == len(keys):
                print(f"  harvested {done}/{len(keys)} page HTML requests")
            if not html or "<" not in html:
                continue
            fetched += 1
            extract_from_text(html, "pages:" + key, found)
    print(f"Parsed {fetched} page HTML files; {len(found) - len(added_before)} new media paths")
    return fetched


def scan_theme() -> dict[str, set[str]]:
    found: dict[str, set[str]] = {}
    for dirpath, dirnames, filenames in os.walk(ROOT):
        dirnames[:] = [d for d in dirnames if d not in SKIP_DIR_NAMES]
        rel_dir = os.path.relpath(dirpath, ROOT).replace("\\", "/")
        if rel_dir.startswith("site/media"):
            continue
        for name in filenames:
            suffix = Path(name).suffix.lower()
            if suffix in SKIP_FILE_SUFFIXES:
                continue
            full = Path(dirpath) / name
            rel = str(full.relative_to(ROOT)).replace("\\", "/")
            try:
                data = full.read_text(encoding="utf-8", errors="ignore")
            except OSError:
                continue
            extract_from_text(data, rel, found)
    return found


def list_prefix(prefix: str, api_key: str = "") -> list[dict]:
    body = json.dumps(
        {"prefix": prefix, "limit": 1000, "offset": 0, "sortBy": {"column": "name", "order": "asc"}}
    ).encode()
    headers = {
        "Content-Type": "application/json",
        "User-Agent": UA,
        "apikey": api_key or "anon",
        "Authorization": f"Bearer {api_key}" if api_key else "Bearer anon",
    }
    items: list[dict] = []
    offset = 0
    while True:
        payload = json.dumps(
            {
                "prefix": prefix,
                "limit": 1000,
                "offset": offset,
                "sortBy": {"column": "name", "order": "asc"},
            }
        ).encode()
        req = urllib.request.Request(LIST_URL, data=payload, headers=headers, method="POST")
        try:
            with urllib.request.urlopen(req, timeout=45) as resp:
                chunk = json.loads(resp.read().decode("utf-8") or "[]")
        except urllib.error.HTTPError as exc:
            raise RuntimeError(f"list {prefix!r} HTTP {exc.code}: {exc.read()[:300]!r}") from exc
        if not isinstance(chunk, list) or not chunk:
            break
        items.extend(chunk)
        if len(chunk) < 1000:
            break
        offset += 1000
    return items


def walk_bucket(api_key: str = "") -> list[str]:
    files: list[str] = []
    prefixes = [""]
    seen_prefix = set()
    while prefixes:
        prefix = prefixes.pop()
        if prefix in seen_prefix:
            continue
        seen_prefix.add(prefix)
        try:
            items = list_prefix(prefix, api_key)
        except Exception as exc:
            print(f"bucket list failed at {prefix!r}: {exc}")
            return files
        if prefix == "" and not items:
            print("bucket list returned empty (likely needs a real API key)")
            return files
        for item in items:
            name = str(item.get("name") or "")
            if not name:
                continue
            full = f"{prefix}{name}" if prefix.endswith("/") or prefix == "" else f"{prefix}/{name}"
            is_folder = item.get("id") in (None, "") and not item.get("metadata")
            if is_folder:
                folder = full if full.endswith("/") else full + "/"
                prefixes.append(folder)
            else:
                files.append(full.lstrip("/"))
    return files


def source_url(path: str) -> str:
    return MEDIA_PREFIX + "/".join(urllib.parse.quote(part, safe="") for part in path.split("/"))


def local_path(path: str) -> Path:
    return DEST / path.replace("/", os.sep)


def load_record() -> dict[str, dict]:
    if not RECORD_CSV.exists():
        return {}
    out = {}
    with RECORD_CSV.open("r", encoding="utf-8", newline="") as fh:
        for row in csv.DictReader(fh):
            if row.get("path"):
                out[row["path"]] = row
    return out


def write_record(rows: dict[str, dict]) -> None:
    DEST.mkdir(parents=True, exist_ok=True)
    ordered = [rows[k] for k in sorted(rows)]
    with RECORD_CSV.open("w", encoding="utf-8", newline="") as fh:
        writer = csv.DictWriter(fh, fieldnames=CSV_FIELDS, extrasaction="ignore")
        writer.writeheader()
        for row in ordered:
            writer.writerow({k: row.get(k, "") for k in CSV_FIELDS})


def write_status(rows: dict[str, dict], extra: dict) -> None:
    counts = {"done": 0, "failed": 0, "pending": 0, "skipped": 0}
    for row in rows.values():
        status = row.get("status") or "pending"
        counts[status] = counts.get(status, 0) + 1
    summary = {
        "updated_at": utc_now(),
        "total": len(rows),
        "counts": counts,
        "dest": str(DEST),
        **extra,
    }
    SUMMARY_JSON.write_text(json.dumps(summary, indent=2), encoding="utf-8")
    lines = [
        "# Supabase media download status",
        "",
        f"Updated: {summary['updated_at']}",
        f"Destination: `site/media/`",
        "",
        "| Status | Count |",
        "|---|---|",
        f"| done | {counts.get('done', 0)} |",
        f"| pending | {counts.get('pending', 0)} |",
        f"| failed | {counts.get('failed', 0)} |",
        f"| skipped | {counts.get('skipped', 0)} |",
        f"| **total** | **{len(rows)}** |",
        "",
    ]
    failed = [r for r in rows.values() if r.get("status") == "failed"]
    pending = [r for r in rows.values() if r.get("status") == "pending"]
    if failed:
        lines += ["## Failed", ""]
        for row in failed[:200]:
            lines.append(f"- `{row['path']}` — {row.get('error') or row.get('http_code')}")
        if len(failed) > 200:
            lines.append(f"- … {len(failed) - 200} more in `_download-record.csv`")
        lines.append("")
    if pending:
        lines += ["## Pending", ""]
        for row in pending[:50]:
            lines.append(f"- `{row['path']}`")
        if len(pending) > 50:
            lines.append(f"- … {len(pending) - 50} more in `_download-record.csv`")
        lines.append("")
    lines += [
        "Full row-level record: `_download-record.csv`",
        "Machine summary: `_download-summary.json`",
        "",
    ]
    STATUS_MD.write_text("\n".join(lines), encoding="utf-8")


def file_ok(path: Path) -> bool:
    try:
        return path.is_file() and path.stat().st_size > 0
    except OSError:
        return False


def download_one(path: str) -> dict:
    dest = local_path(path)
    url = source_url(path)
    if file_ok(dest):
        return {
            "path": path,
            "source_url": url,
            "local_file": str(dest.relative_to(ROOT)).replace("\\", "/"),
            "status": "done",
            "bytes": str(dest.stat().st_size),
            "http_code": "cached",
            "error": "",
            "updated_at": utc_now(),
        }
    dest.parent.mkdir(parents=True, exist_ok=True)
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    try:
        with urllib.request.urlopen(req, timeout=60) as resp:
            data = resp.read()
            code = getattr(resp, "status", 200)
            ctype = resp.headers.get("Content-Type", "")
    except urllib.error.HTTPError as exc:
        return {
            "path": path,
            "source_url": url,
            "local_file": str(dest.relative_to(ROOT)).replace("\\", "/"),
            "status": "failed",
            "bytes": "0",
            "http_code": str(exc.code),
            "error": f"HTTP {exc.code}",
            "updated_at": utc_now(),
        }
    except Exception as exc:
        return {
            "path": path,
            "source_url": url,
            "local_file": str(dest.relative_to(ROOT)).replace("\\", "/"),
            "status": "failed",
            "bytes": "0",
            "http_code": "",
            "error": str(exc)[:300],
            "updated_at": utc_now(),
        }
    if code >= 400 or not data:
        return {
            "path": path,
            "source_url": url,
            "local_file": str(dest.relative_to(ROOT)).replace("\\", "/"),
            "status": "failed",
            "bytes": str(len(data) if data else 0),
            "http_code": str(code),
            "error": f"empty or HTTP {code} {ctype}",
            "updated_at": utc_now(),
        }
    if "text/html" in ctype.lower() and len(data) < 500:
        return {
            "path": path,
            "source_url": url,
            "local_file": str(dest.relative_to(ROOT)).replace("\\", "/"),
            "status": "failed",
            "bytes": str(len(data)),
            "http_code": str(code),
            "error": "HTML error body",
            "updated_at": utc_now(),
        }
    last_err = ""
    for attempt in range(4):
        try:
            dest.write_bytes(data)
            last_err = ""
            break
        except PermissionError as exc:
            last_err = str(exc)
            time.sleep(0.4 * (attempt + 1))
    if last_err:
        return {
            "path": path,
            "source_url": url,
            "local_file": str(dest.relative_to(ROOT)).replace("\\", "/"),
            "status": "failed",
            "bytes": str(len(data)),
            "http_code": str(code),
            "error": "permission: " + last_err[:200],
            "updated_at": utc_now(),
        }
    return {
        "path": path,
        "source_url": url,
        "local_file": str(dest.relative_to(ROOT)).replace("\\", "/"),
        "status": "done",
        "bytes": str(len(data)),
        "http_code": str(code),
        "error": "",
        "updated_at": utc_now(),
    }


def main() -> int:
    DEST.mkdir(parents=True, exist_ok=True)
    print("Scanning theme for Supabase media URLs...")
    scanned = scan_theme()
    print(f"Found {len(scanned)} unique media paths in files")
    pages_fetched = harvest_remote_html(scanned)

    env = {}
    env_local = ROOT / "site" / ".env.local"
    if env_local.exists():
        for line in env_local.read_text(encoding="utf-8", errors="ignore").splitlines():
            if not line.strip() or line.strip().startswith("#") or "=" not in line:
                continue
            key, val = line.split("=", 1)
            env[key.strip()] = val.strip().strip('"').strip("'")
    api_key = (
        os.environ.get("SUPABASE_SERVICE_ROLE_KEY")
        or env.get("SUPABASE_SERVICE_ROLE_KEY")
        or os.environ.get("SUPABASE_ANON_KEY")
        or os.environ.get("NEXT_PUBLIC_SUPABASE_ANON_KEY")
        or env.get("NEXT_PUBLIC_SUPABASE_ANON_KEY")
        or ""
    )

    print("Trying to list the public media bucket...")
    bucket_files = walk_bucket(api_key)
    print(f"Bucket listing returned {len(bucket_files)} files")

    paths: dict[str, set[str]] = {}
    for path, sources in scanned.items():
        for variant in sibling_variants(path):
            paths.setdefault(variant, set()).update(sources)
            if variant != path:
                paths[variant].add("sibling-variant")
    for path in bucket_files:
        norm = normalize_object_path(path) or path.lstrip("/")
        if norm:
            paths.setdefault(norm, set()).add("supabase-bucket-list")

    rows = load_record()
    for path, sources in paths.items():
        found_in = ";".join(sorted(sources)[:12])
        if path in rows:
            rows[path]["found_in"] = found_in
            if rows[path].get("status") == "done" and file_ok(local_path(path)):
                continue
            if rows[path].get("status") == "done" and not file_ok(local_path(path)):
                rows[path]["status"] = "pending"
        else:
            rows[path] = {
                "path": path,
                "source_url": source_url(path),
                "local_file": str(local_path(path).relative_to(ROOT)).replace("\\", "/"),
                "status": "pending",
                "bytes": "0",
                "http_code": "",
                "found_in": found_in,
                "error": "",
                "updated_at": utc_now(),
            }

    write_record(rows)
    write_status(
        rows,
        {
            "scanned_unique": len(scanned),
            "pages_html_fetched": pages_fetched,
            "bucket_listed": len(bucket_files),
            "with_siblings": len(paths),
        },
    )
    print(f"Inventory: {len(rows)} files. Starting download...")

    pending = []
    for path, row in rows.items():
        if path not in paths:
            if row.get("status") != "done" and row.get("http_code") in {"400", "404"}:
                row["status"] = "skipped"
                row["error"] = "optional sibling not on Supabase"
            continue
        if row.get("status") != "done" or not file_ok(local_path(path)):
            pending.append(path)
    workers = 8
    done_n = 0
    fail_n = 0
    with ThreadPoolExecutor(max_workers=workers) as pool:
        futures = {pool.submit(download_one, path): path for path in pending}
        for fut in as_completed(futures):
            result = fut.result()
            path = result["path"]
            sources = paths.get(path, set())
            if result.get("http_code") in {"400", "404"} and sources <= {"sibling-variant"}:
                result["status"] = "skipped"
                result["error"] = "optional sibling not on Supabase"
            with LOCK:
                rows[path].update(result)
                if not rows[path].get("found_in"):
                    rows[path]["found_in"] = ";".join(sorted(paths.get(path, []))[:12])
                done_n += 1 if result["status"] == "done" else 0
                fail_n += 1 if result["status"] == "failed" else 0
                if (done_n + fail_n) % 25 == 0:
                    write_record(rows)
                    write_status(
                        rows,
                        {
                            "scanned_unique": len(scanned),
                            "pages_html_fetched": pages_fetched,
                            "bucket_listed": len(bucket_files),
                            "with_siblings": len(paths),
                        },
                    )
            with PRINT_LOCK:
                print(f"{result['status']:7} {path} {result.get('bytes') or ''} {result.get('error') or ''}")

    write_record(rows)
    write_status(
        rows,
        {
            "scanned_unique": len(scanned),
            "pages_html_fetched": pages_fetched,
            "bucket_listed": len(bucket_files),
            "with_siblings": len(paths),
        },
    )
    counts = {}
    for row in rows.values():
        counts[row["status"]] = counts.get(row["status"], 0) + 1
    print("Finished:", counts)
    return 1 if counts.get("failed") or counts.get("pending") else 0


if __name__ == "__main__":
    sys.exit(main())
