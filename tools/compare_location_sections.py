#!/usr/bin/env python3
"""Compare location-hub section structure: production vs staging."""

from __future__ import annotations

import concurrent.futures
import csv
import json
import re
import ssl
import time
import urllib.error
import urllib.request
from collections import Counter
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
OUT_DIR = ROOT / "tools"
OUT_JSON = OUT_DIR / "location_section_compare.json"
OUT_CSV = OUT_DIR / "location_section_compare.csv"

PROD = "https://dogtrainingelite.com"
STAGING = "https://dtelite.wpenginepowered.com"

# Prefer live roots; merge staging-only slugs so we cover both.
LIVE = ROOT / "_url-audit" / "live-location-roots.txt"
STG = ROOT / "_url-audit" / "staging-location-roots.txt"
PHONES = ROOT / "tools" / "location-phones-import.csv"

CTX = ssl.create_default_context()
UA = {
    "User-Agent": "DTE-SectionCompare/1.0 (+local audit)",
    "Accept": "text/html,application/xhtml+xml",
}


def load_slugs() -> list[str]:
    slugs: set[str] = set()
    for path in (LIVE, STG):
        if path.exists():
            for line in path.read_text(encoding="utf-8").splitlines():
                line = line.strip()
                if line.startswith("/"):
                    slugs.add(line.strip("/"))
    if PHONES.exists():
        with PHONES.open(encoding="utf-8-sig", newline="") as fh:
            for row in csv.DictReader(fh):
                for key in ("slug", "path", "url"):
                    val = (row.get(key) or "").strip()
                    if not val:
                        continue
                    if "://" in val:
                        m = re.search(r"https?://[^/]+/([^/?#]+)", val)
                        if m:
                            slugs.add(m.group(1).strip("/"))
                    else:
                        slugs.add(val.strip("/"))
    qa = ROOT / "tools" / "location_rollout_qa.py"
    if qa.exists():
        text = qa.read_text(encoding="utf-8", errors="replace")
        for m in re.finditer(r'\(\s*"([a-z0-9-]+)"\s*,', text):
            slugs.add(m.group(1))
    return sorted(s for s in slugs if s and "/" not in s)


def fetch(url: str, retries: int = 3) -> tuple[int, str]:
    last_err = ""
    for i in range(retries):
        try:
            req = urllib.request.Request(url, headers=UA)
            with urllib.request.urlopen(req, context=CTX, timeout=35) as resp:
                raw = resp.read()
                status = getattr(resp, "status", 200) or 200
                charset = resp.headers.get_content_charset() or "utf-8"
                return status, raw.decode(charset, errors="replace")
        except urllib.error.HTTPError as e:
            body = e.read().decode("utf-8", errors="replace") if e.fp else ""
            if e.code in (429, 503) and i < retries - 1:
                time.sleep(1.5 * (i + 1))
                continue
            return e.code, body
        except Exception as e:  # noqa: BLE001
            last_err = str(e)
            if i < retries - 1:
                time.sleep(1.2 * (i + 1))
                continue
            return 0, last_err
    return 0, last_err


SECTION_RE = re.compile(
    r"<section\b([^>]*)>(.*?)</section>",
    re.I | re.S,
)
CLASS_RE = re.compile(r'class=["\']([^"\']+)["\']', re.I)


def section_signature(html: str) -> list[dict]:
    """Extract ordered section fingerprints from main content."""
    # Prefer body/main to skip chrome noise.
    body = html
    m = re.search(r"<body\b[^>]*>(.*)</body>", html, re.I | re.S)
    if m:
        body = m.group(1)

    out: list[dict] = []
    for attrs, inner in SECTION_RE.findall(body):
        classes = []
        cm = CLASS_RE.search(attrs)
        if cm:
            classes = cm.group(1).split()
        # Important inner markers
        markers = []
        for needle, label in (
            ("wi-location-landing", "location-landing"),
            ("wi-slicktrack-slider", "slick-slider"),
            ("wi-promotions-events-slider", "promotions"),
            ('class="image"', "image-col"),
            ("<picture", "picture"),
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
            ("section-hide-empty-slick", "hide-empty-slick"),
            ("lead-form", "lead-form"),
            ("vendasta", "vendasta"),
            ("gform_", "gravity"),
            ("iframe", "iframe"),
        ):
            if needle.lower() in inner.lower() or needle.lower() in attrs.lower():
                markers.append(label)

        # Empty middle image detection
        empty_image = False
        if re.search(r'<div class="image">\s*</div>', inner, re.I | re.S):
            empty_image = True
        elif re.search(r'<div class="image">(?!\s*(?:<picture|<img))', inner, re.I | re.S):
            # image div without picture/img near start
            im = re.search(r'<div class="image">(.*?)</div>', inner, re.I | re.S)
            if im and not re.search(r"<(?:picture|img)\b", im.group(1), re.I):
                empty_image = True

        key = "|".join(classes) if classes else "section"
        if markers:
            key = key + "::" + "+".join(sorted(set(markers)))
        out.append(
            {
                "key": key,
                "classes": classes,
                "markers": sorted(set(markers)),
                "empty_image": empty_image,
                "len": len(inner),
            }
        )
    return out


def summarize(html: str, status: int) -> dict:
    if status != 200 or not html or html.startswith("http") and len(html) < 200:
        return {
            "status": status,
            "ok": False,
            "section_count": 0,
            "keys": [],
            "empty_image": False,
            "has_location_landing": False,
            "has_picture": False,
            "has_slick": False,
            "title": "",
        }
    title = ""
    tm = re.search(r"<title[^>]*>(.*?)</title>", html, re.I | re.S)
    if tm:
        title = re.sub(r"\s+", " ", tm.group(1)).strip()
    secs = section_signature(html)
    keys = [s["key"] for s in secs]
    return {
        "status": status,
        "ok": True,
        "section_count": len(secs),
        "keys": keys,
        "empty_image": any(s["empty_image"] for s in secs),
        "has_location_landing": any("location-landing" in s["markers"] for s in secs),
        "has_picture": any("picture" in s["markers"] for s in secs)
        or bool(re.search(r'<div class="image">\s*<img\b', html, re.I)),
        "has_slick": any("slick-slider" in s["markers"] for s in secs),
        "title": title,
        "sections": secs,
    }


def compare_pair(slug: str) -> dict:
    prod_url = f"{PROD}/{slug}"
    stg_url = f"{STAGING}/{slug}"
    p_status, p_html = fetch(prod_url)
    time.sleep(0.15)
    s_status, s_html = fetch(stg_url)
    prod = summarize(p_html, p_status)
    stg = summarize(s_html, s_status)

    issues: list[str] = []
    if prod["status"] != stg["status"]:
        issues.append(f"status:{prod['status']}!={stg['status']}")
    if not prod["ok"] or not stg["ok"]:
        issues.append("fetch_failed")
    else:
        if prod["has_location_landing"] != stg["has_location_landing"]:
            issues.append("location_landing_mismatch")
        if prod["has_picture"] and not stg["has_picture"]:
            issues.append("missing_middle_image_on_staging")
        if stg["empty_image"]:
            issues.append("staging_empty_image_column")
        if prod["has_slick"] != stg["has_slick"]:
            issues.append("slick_mismatch")
        # Section key diff (order-sensitive for first N content sections)
        pk = prod["keys"]
        sk = stg["keys"]
        if pk != sk:
            # Soft: ignore pure length differences by comparing marker sets
            pset = set(pk)
            sset = set(sk)
            missing = sorted(pset - sset)
            extra = sorted(sset - pset)
            if missing:
                issues.append("staging_missing_sections:" + ";".join(missing[:8]))
            if extra:
                issues.append("staging_extra_sections:" + ";".join(extra[:8]))
            if abs(len(pk) - len(sk)) >= 2:
                issues.append(f"section_count:{len(pk)}!={len(sk)}")

    severity = "ok"
    if any(
        x.startswith("missing_middle")
        or x.startswith("staging_empty")
        or x.startswith("staging_missing")
        or x == "location_landing_mismatch"
        or x == "slick_mismatch"
        for x in issues
    ):
        severity = "mismatch"
    elif issues:
        severity = "warn"

    return {
        "slug": slug,
        "prod_url": prod_url,
        "staging_url": stg_url,
        "severity": severity,
        "issues": issues,
        "prod": {k: v for k, v in prod.items() if k != "sections"},
        "staging": {k: v for k, v in stg.items() if k != "sections"},
        "prod_keys": prod.get("keys", []),
        "staging_keys": stg.get("keys", []),
    }


def main() -> None:
    slugs = load_slugs()
    print(f"Comparing {len(slugs)} location hubs…", flush=True)
    results: list[dict] = []

    # Serial is safer vs WPE rate limits; small pool if needed.
    for i, slug in enumerate(slugs, 1):
        row = compare_pair(slug)
        results.append(row)
        mark = row["severity"].upper()
        extra = ", ".join(row["issues"][:3]) if row["issues"] else ""
        print(f"[{i}/{len(slugs)}] {slug}: {mark} {extra}", flush=True)
        time.sleep(0.2)

    counts = Counter(r["severity"] for r in results)
    mismatch = [r for r in results if r["severity"] == "mismatch"]
    warn = [r for r in results if r["severity"] == "warn"]

    issue_counts: Counter[str] = Counter()
    for r in results:
        for iss in r["issues"]:
            key = iss.split(":")[0]
            issue_counts[key] += 1

    payload = {
        "generated_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
        "prod": PROD,
        "staging": STAGING,
        "total": len(results),
        "counts": dict(counts),
        "issue_counts": dict(issue_counts),
        "mismatch_slugs": [r["slug"] for r in mismatch],
        "warn_slugs": [r["slug"] for r in warn],
        "results": results,
    }
    OUT_JSON.write_text(json.dumps(payload, indent=2), encoding="utf-8")

    with OUT_CSV.open("w", encoding="utf-8", newline="") as fh:
        w = csv.writer(fh)
        w.writerow(
            [
                "slug",
                "severity",
                "issues",
                "prod_status",
                "stg_status",
                "prod_sections",
                "stg_sections",
                "prod_picture",
                "stg_picture",
                "stg_empty_image",
                "prod_slick",
                "stg_slick",
            ]
        )
        for r in results:
            w.writerow(
                [
                    r["slug"],
                    r["severity"],
                    "|".join(r["issues"]),
                    r["prod"].get("status"),
                    r["staging"].get("status"),
                    r["prod"].get("section_count"),
                    r["staging"].get("section_count"),
                    r["prod"].get("has_picture"),
                    r["staging"].get("has_picture"),
                    r["staging"].get("empty_image"),
                    r["prod"].get("has_slick"),
                    r["staging"].get("has_slick"),
                ]
            )

    print("\n=== SUMMARY ===", flush=True)
    print(dict(counts), flush=True)
    print("Top issues:", issue_counts.most_common(15), flush=True)
    print(f"Wrote {OUT_JSON}", flush=True)
    print(f"Wrote {OUT_CSV}", flush=True)


if __name__ == "__main__":
    main()
