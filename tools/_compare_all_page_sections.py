#!/usr/bin/env python3
"""Side-by-side production vs staging section compare for every location page.

Flags production content that is missing on staging. Ignores expected extras
(Vendasta widget, nitro-lazy class).
"""
from __future__ import annotations

import csv
import json
import random
import re
import ssl
import time
import urllib.error
import urllib.request
from collections import Counter
from concurrent.futures import ThreadPoolExecutor, as_completed
from datetime import datetime, timezone
from html import unescape
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
PROD = "https://dogtrainingelite.com"
STAGE = "https://dtelite.wpenginepowered.com"
IN_CSV = ROOT / "tools" / "location_pages_compare.csv"
OUT_JSON = ROOT / "tools" / "all_pages_section_compare.json"
OUT_CSV = ROOT / "tools" / "all_pages_section_compare.csv"
OUT_FAIL = ROOT / "tools" / "all_pages_section_missing.csv"
OUT_HTML = ROOT / "tools" / "all_pages_section_compare.html"
PROGRESS = ROOT / "tools" / "all_pages_section_compare_progress.json"

CTX = ssl.create_default_context()
UA = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
)
WORKERS = 8
SECTION_RE = re.compile(r"<section\b([^>]*)>(.*?)</section>", re.I | re.S)
CLASS_RE = re.compile(r'class=["\']([^"\']+)["\']', re.I)
HEADING_RE = re.compile(r"<h([1-3])\b[^>]*>(.*?)</h\1>", re.I | re.S)
TITLE_RE = re.compile(r"<title[^>]*>(.*?)</title>", re.I | re.S)

MARKERS = (
    ("wi-location-landing", "location-landing"),
    ("wi-slicktrack-slider", "slick-slider"),
    ("wi-promotions-events-slider", "promotions"),
    ("directions-btn", "directions"),
    ("phone-btn", "phone"),
    ("REQUEST FREE ASSESSMENT", "assessment-form"),
    ("request free assessment", "assessment-form"),
    ("wi-testimonials", "testimonials"),
    ("wi-faq", "faq"),
    ("wi-blog", "blog"),
    ("wi-areas", "areas"),
    ("And Surrounding Areas", "areas-heading"),
    ("Package Details", "package-details"),
    ("FREE ASSESSMENT", "free-assessment-cta"),
    ("lead-form", "lead-form"),
    ("<picture", "picture"),
    ('<div class="image"', "image-col"),
    ("iframe", "iframe"),
)

BLOCKS = (
    ("free-assessment", r"get your free assessment|request free assessment|free assessment"),
    ("testimonials", r"hear from our customers|testimonials|what our clients"),
    ("areas", r"and surrounding areas|cities we serve|areas we serve"),
    ("faq", r"frequently asked|faq"),
    ("pricing", r"package details|pricing"),
    ("blog", r"from the blog|latest from"),
    ("instagram", r"find us on instagram"),
    ("story", r"our story"),
    ("trainers", r"meet the team|meet our trainers|professional dog trainers"),
    ("form", r"<form\b|dte-vendasta-form|crm-form-host|gform_"),
    ("chat", r"webchat|pupchat|inbx"),
    ("map", r"leaflet|google.com/maps|wi-map"),
)


def fetch(url: str, retries: int = 3) -> tuple[int, str]:
    last = 0
    body = ""
    for i in range(retries):
        req = urllib.request.Request(
            url,
            headers={"User-Agent": UA, "Accept": "text/html", "Cache-Control": "no-cache"},
        )
        try:
            with urllib.request.urlopen(req, context=CTX, timeout=30) as resp:
                raw = resp.read()
                charset = resp.headers.get_content_charset() or "utf-8"
                return resp.getcode() or 200, raw.decode(charset, errors="replace")
        except urllib.error.HTTPError as e:
            last = e.code
            try:
                body = e.read().decode("utf-8", "replace")
            except Exception:
                body = ""
            if e.code in (403, 429, 502, 503) and i < retries - 1:
                time.sleep(1.4 * (i + 1) + random.uniform(0, 0.4))
                continue
            return e.code, body
        except Exception as e:
            last = 0
            body = str(e)
            time.sleep(0.8 * (i + 1))
    return last, body


def clean(text: str) -> str:
    text = unescape(re.sub(r"<[^>]+>", " ", text or ""))
    return re.sub(r"\s+", " ", text).strip()


def is_404(status: int, html: str) -> bool:
    if status in (0, 404, 410):
        return True
    title = ""
    m = TITLE_RE.search(html or "")
    if m:
        title = clean(m.group(1)).lower()
    return "page not found" in title or title.startswith("404")


def normalize_key(key: str) -> str:
    key = key.replace("nitro-lazy", "")
    if "::" in key:
        cls, marks = key.split("::", 1)
        cls_parts = [c for c in cls.split("|") if c and c != "nitro-lazy"]
        mark_parts = [m for m in marks.split("+") if m and m != "vendasta"]
        cls = "|".join(cls_parts) or "section"
        return cls + ("::" + "+".join(mark_parts) if mark_parts else "")
    cls_parts = [c for c in key.split("|") if c and c != "nitro-lazy"]
    return "|".join(cls_parts) or "section"


def section_keys(html: str) -> list[str]:
    keys = []
    for attrs, inner in SECTION_RE.findall(html or ""):
        classes = []
        cm = CLASS_RE.search(attrs)
        if cm:
            classes = [c for c in cm.group(1).split() if c != "nitro-lazy"]
        markers = []
        blob = (attrs + " " + inner).lower()
        for needle, label in MARKERS:
            if needle.lower() in blob:
                markers.append(label)
        key = "|".join(classes) if classes else "section"
        if markers:
            key += "::" + "+".join(sorted(set(markers)))
        keys.append(normalize_key(key))
    return keys


def headings(html: str) -> list[str]:
    out = []
    for _lvl, inner in HEADING_RE.findall(html or ""):
        t = clean(inner).lower()
        if t and t not in out and len(t) < 120:
            out.append(t)
    return out


def blocks(html: str) -> set[str]:
    blob = html.lower() if html else ""
    found = set()
    for name, pat in BLOCKS:
        if re.search(pat, blob, re.I):
            found.add(name)
    return found


def empty_image(html: str) -> bool:
    if re.search(r'<div class="image">\s*</div>', html or "", re.I | re.S):
        return True
    for m in re.finditer(r'<div class="image">(.*?)</div>', html or "", re.I | re.S):
        inner = m.group(1)
        if not re.search(r"<(?:picture|img)\b", inner, re.I):
            return True
    return False


def compare_path(row: dict) -> dict:
    path = row["path"]
    p_status, p_html = fetch(PROD + path)
    s_status, s_html = fetch(STAGE + path)
    p_miss = is_404(p_status, p_html)
    s_miss = is_404(s_status, s_html)
    issues: list[str] = []
    missing_sections: list[str] = []
    missing_headings: list[str] = []
    missing_blocks: list[str] = []

    if p_miss and s_miss:
        return {
            "path": path,
            "location": row["location"],
            "page_name": row["page_name"],
            "severity": "skip",
            "issues": ["both_missing"],
            "prod_status": p_status,
            "stg_status": s_status,
            "missing_sections": "",
            "missing_headings": "",
            "missing_blocks": "",
        }
    if p_miss and not s_miss:
        issues.append("prod_missing_page")
    if s_miss and not p_miss:
        issues.append("staging_missing_page")

    if not p_miss and not s_miss:
        pk = section_keys(p_html)
        sk = section_keys(s_html)
        missing_sections = sorted(set(pk) - set(sk))
        extra = sorted(set(sk) - set(pk))
        if missing_sections:
            issues.append("staging_missing_sections")
        # extras are OK (vendasta already stripped); only note large count gaps
        if extra and abs(len(pk) - len(sk)) >= 3:
            issues.append("section_count_gap")
        ph = headings(p_html)
        sh = set(headings(s_html))
        missing_headings = [h for h in ph if h not in sh][:12]
        if missing_headings:
            issues.append("staging_missing_headings")
        pb = blocks(p_html)
        sb = blocks(s_html)
        missing_blocks = sorted(pb - sb)
        if missing_blocks:
            issues.append("staging_missing_blocks")
        if empty_image(s_html) and not empty_image(p_html):
            issues.append("staging_empty_image")
        if len(pk) - len(sk) >= 3:
            issues.append(f"section_count:{len(pk)}!={len(sk)}")

    severity = "ok"
    hard = {
        "staging_missing_page",
        "staging_missing_sections",
        "staging_missing_headings",
        "staging_missing_blocks",
        "staging_empty_image",
    }
    if any(i.split(":")[0] in hard or i in hard for i in issues):
        severity = "mismatch"
    elif issues:
        severity = "warn"

    return {
        "path": path,
        "location": row["location"],
        "page_name": row["page_name"],
        "staging_url": STAGE + path,
        "production_url": PROD + path,
        "severity": severity,
        "issues": issues,
        "prod_status": p_status,
        "stg_status": s_status,
        "missing_sections": "; ".join(missing_sections[:10]),
        "missing_headings": "; ".join(missing_headings[:8]),
        "missing_blocks": "; ".join(missing_blocks),
    }


def load_rows() -> list[dict]:
    rows = []
    with IN_CSV.open(encoding="utf-8", newline="") as f:
        for r in csv.DictReader(f):
            if r.get("path"):
                rows.append(r)
    return rows


def main() -> None:
    rows = load_rows()
    done: dict[str, dict] = {}
    if PROGRESS.exists():
        try:
            prev = json.loads(PROGRESS.read_text(encoding="utf-8"))
            for item in prev.get("results", []):
                if item.get("path"):
                    done[item["path"]] = item
        except Exception:
            done = {}
    todo = [r for r in rows if r["path"] not in done]
    print(f"Pages {len(rows)}; already {len(done)}; todo {len(todo)}", flush=True)

    results = list(done.values())
    finished = 0
    with ThreadPoolExecutor(max_workers=WORKERS) as pool:
        futs = {pool.submit(compare_path, r): r["path"] for r in todo}
        for fut in as_completed(futs):
            row = fut.result()
            results.append(row)
            finished += 1
            if finished % 25 == 0 or row["severity"] == "mismatch":
                print(
                    f"[{finished}/{len(todo)}] {row['path']} {row['severity']} "
                    f"{','.join(row['issues'][:3])}",
                    flush=True,
                )
            if finished % 100 == 0:
                PROGRESS.write_text(
                    json.dumps({"results": results}, ensure_ascii=False),
                    encoding="utf-8",
                )

    # stable order
    order = {r["path"]: i for i, r in enumerate(rows)}
    results.sort(key=lambda x: order.get(x["path"], 10_000_000))

    counts = Counter(r["severity"] for r in results)
    issue_counts = Counter()
    for r in results:
        for iss in r["issues"]:
            issue_counts[iss.split(":")[0]] += 1
    mismatches = [r for r in results if r["severity"] == "mismatch"]

    payload = {
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "prod": PROD,
        "stage": STAGE,
        "total": len(results),
        "counts": dict(counts),
        "issue_counts": dict(issue_counts),
        "mismatch_count": len(mismatches),
        "results": results,
    }
    OUT_JSON.write_text(json.dumps(payload), encoding="utf-8")
    fields = [
        "location",
        "page_name",
        "path",
        "severity",
        "prod_status",
        "stg_status",
        "issues",
        "missing_sections",
        "missing_headings",
        "missing_blocks",
        "staging_url",
        "production_url",
    ]
    with OUT_CSV.open("w", encoding="utf-8", newline="") as f:
        w = csv.DictWriter(f, fieldnames=fields, extrasaction="ignore")
        w.writeheader()
        for r in results:
            w.writerow({**r, "issues": "|".join(r["issues"])})
    with OUT_FAIL.open("w", encoding="utf-8", newline="") as f:
        w = csv.DictWriter(f, fieldnames=fields, extrasaction="ignore")
        w.writeheader()
        for r in mismatches:
            w.writerow({**r, "issues": "|".join(r["issues"])})

    html = [
        "<!doctype html><html><head><meta charset='utf-8'><title>Section compare</title>",
        "<style>body{font:14px/1.4 system-ui;margin:24px} table{border-collapse:collapse;width:100%}",
        "th,td{border:1px solid #ddd;padding:6px 8px;text-align:left;vertical-align:top}",
        "th{background:#f4f4f4;position:sticky;top:0} .mismatch{color:#b42318;font-weight:600}",
        "a{color:#155eef}</style></head><body>",
        "<h1>Production sections missing on staging</h1>",
        f"<p>Compared {len(results)} pages. Mismatch {len(mismatches)}. OK {counts.get('ok',0)}. Warn {counts.get('warn',0)}.</p>",
        "<table><thead><tr><th>Location</th><th>Page</th><th>Issues</th>",
        "<th>Missing sections</th><th>Missing headings</th><th>Missing blocks</th>",
        "<th>Staging</th><th>Production</th></tr></thead><tbody>",
    ]
    for r in mismatches:
        html.append(
            "<tr><td>%s</td><td>%s</td><td class='mismatch'>%s</td><td>%s</td><td>%s</td><td>%s</td>"
            "<td><a href='%s'>staging</a></td><td><a href='%s'>prod</a></td></tr>"
            % (
                r["location"],
                r["page_name"],
                "|".join(r["issues"]),
                r["missing_sections"],
                r["missing_headings"],
                r["missing_blocks"],
                r["staging_url"],
                r["production_url"],
            )
        )
    html.append("</tbody></table></body></html>")
    OUT_HTML.write_text("".join(html), encoding="utf-8")
    PROGRESS.write_text(json.dumps({"results": results}, ensure_ascii=False), encoding="utf-8")
    print("=== SUMMARY ===", flush=True)
    print(dict(counts), flush=True)
    print(dict(issue_counts), flush=True)
    print(f"Wrote {OUT_FAIL}", flush=True)
    print(f"Wrote {OUT_HTML}", flush=True)


if __name__ == "__main__":
    main()
