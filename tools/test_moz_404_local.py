#!/usr/bin/env python3
"""Classify Moz 4xx URLs against http://localhost (pages only)."""

from __future__ import annotations

import csv
import subprocess
import urllib.parse
from collections import Counter

CSV_PATH = (
    r"c:\Users\mdmoa\.cursor\projects\d-Klizos-laragon-www-wp-content-themes-dogtrainingelite"
    r"\attachments\e6a3bed2-b62d-4e80-97d7-8d6681509102\404_Report_12.3.2026_1.csv"
)
EXTS = {
    ".jpg", ".jpeg", ".png", ".gif", ".webp", ".svg", ".ico", ".bmp",
    ".tif", ".tiff", ".mp4", ".pdf", ".css", ".js", ".woff", ".woff2",
    ".ttf", ".eot",
}


def curl_head(url: str) -> tuple[str, str]:
    out = subprocess.run(
        [
            "curl.exe", "-sI", "--max-time", "8", "-o", "NUL",
            "-w", "%{http_code}|%{redirect_url}",
            url,
        ],
        capture_output=True,
        text=True,
        timeout=12,
    )
    text = (out.stdout or "").strip()
    if "|" not in text:
        return text or "000", ""
    code, loc = text.split("|", 1)
    return code, loc


def classify_row(raw: str) -> dict:
    other_host = (
        "preview.dogtrainingelite.com" in raw
        or raw.startswith("preview.")
        or "free-assessment.dogtrainingelite.com" in raw
    )
    pathpart = raw
    for pfx in ("https://", "http://"):
        if pathpart.lower().startswith(pfx):
            pathpart = pathpart[len(pfx) :]
    pathpart = (
        pathpart.replace("www.dogtrainingelite.com", "")
        .replace("preview.dogtrainingelite.com", "")
        .replace("free-assessment.dogtrainingelite.com", "")
        .replace("dogtrainingelite.com", "")
    )
    if not pathpart.startswith("/"):
        pathpart = "/" + pathpart
    parsed = urllib.parse.urlsplit("http://x" + pathpart)
    path = urllib.parse.unquote(parsed.path or "/")
    low = path.lower()
    if "/oak/" in low or "/files/" in low or any(low.endswith(e) for e in EXTS):
        cat = "skip_asset"
    elif other_host:
        cat = "skip_other_host"
    elif path.rstrip("/") in ("", ",") or path.strip() in ("/", "/,"):
        cat = "skip_junk"
    else:
        cat = "page"
    local = path + (("?" + parsed.query) if parsed.query else "")
    return {"raw": raw, "path": path, "query": parsed.query, "cat": cat, "local": local}


def bucket_for(code: str, loc: str, local: str) -> str:
    if code in ("301", "302"):
        return "fixed_redirect"
    if code == "200":
        return "already_ok"
    if code == "404":
        return "still_404"
    if code == "403":
        return "skip_403"
    if code in ("000", ""):
        return "timeout"
    return "other_" + code


def main() -> None:
    rows = []
    with open(CSV_PATH, newline="", encoding="utf-8-sig") as handle:
        for i, row in enumerate(csv.reader(handle)):
            if i < 7 or not row or not row[0].strip():
                continue
            item = classify_row(row[0].strip())
            item["moz"] = row[5].strip() if len(row) > 5 else ""
            rows.append(item)

    pages = [r for r in rows if r["cat"] == "page"]
    print("csv_rows", len(rows))
    print("pages", len(pages))
    print("skip_asset", sum(1 for r in rows if r["cat"] == "skip_asset"))
    print("skip_other_host", sum(1 for r in rows if r["cat"] == "skip_other_host"))
    print("skip_junk", sum(1 for r in rows if r["cat"] == "skip_junk"))

    counts: Counter[str] = Counter()
    samples: dict[str, list[str]] = {}
    for r in pages:
        url = "http://localhost" + r["local"]
        try:
            code, loc = curl_head(url)
        except subprocess.TimeoutExpired:
            code, loc = "000", ""
        bucket = bucket_for(code, loc, r["local"])
        counts[bucket] += 1
        samples.setdefault(bucket, [])
        dest = loc.replace("http://localhost", "") if loc else ""
        line = f"{code} {r['local'][:110]}"
        if dest:
            line += f" -> {dest[:90]}"
        samples[bucket].append(line)

    print("RESULTS", dict(counts))
    for name in ("already_ok", "fixed_redirect", "still_404", "skip_403", "timeout", "other_500"):
        print(f"\n==== {name} ({counts.get(name, 0)}) ====")
        for line in samples.get(name, [])[:60]:
            print(line)
        extra = counts.get(name, 0) - min(60, counts.get(name, 0))
        if extra > 0:
            print(f"... +{extra} more")


if __name__ == "__main__":
    main()
