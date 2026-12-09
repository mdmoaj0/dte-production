#!/usr/bin/env python3
"""Export per-location page inventory with staging vs production Yes/No."""
from __future__ import annotations

import csv
import json
import re
import ssl
import time
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from html import escape, unescape
from pathlib import Path
from urllib.parse import urlparse

ROOT = Path(__file__).resolve().parents[1]
PROD = "https://dogtrainingelite.com"
STAGE = "https://dtelite.wpenginepowered.com"
UA = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36"
)
CTX = ssl.create_default_context()
JSON_PATH = ROOT / "inc" / "data" / "location-pages.json"
OUT_PAGES = ROOT / "tools" / "location_pages_compare.csv"
OUT_SUMMARY = ROOT / "tools" / "location_pages_compare_summary.csv"
OUT_HTML = ROOT / "tools" / "location_pages_compare.html"

LABELS = {
    "": "Home",
    "get-started": "Get Started",
    "contact": "Contact",
    "pricing": "Pricing",
    "blog": "Blog",
    "reviews": "Reviews",
    "sitemap": "Sitemap",
    "accessibility": "Accessibility",
    "privacy-policy": "Privacy Policy",
    "facility-training": "Facility Training",
    "cities-we-serve": "Cities We Serve",
    "behavior-solutions": "Behavior Solutions",
    "professional-dog-trainers": "Professional Dog Trainers",
    "training": "Training",
    "classes": "Classes",
    "about": "About",
    "about/reviews": "About / Reviews",
    "about/faqs": "About / FAQs",
    "about/gallery": "About / Gallery",
    "about/careers": "About / Careers",
    "about/meet-trainers": "About / Meet Trainers",
    "about/in-the-community": "About / In the Community",
    "about/payment-options": "About / Payment Options",
    "es": "Spanish",
    "es/english": "Spanish / English",
    "es/consulta": "Spanish / Consulta",
}


def fetch(url: str, timeout: int = 40, retries: int = 4) -> tuple[int, str]:
    body = ""
    last = 0
    for attempt in range(retries):
        req = urllib.request.Request(url, headers={"User-Agent": UA, "Accept": "*/*"})
        try:
            with urllib.request.urlopen(req, context=CTX, timeout=timeout) as resp:
                return resp.getcode() or 200, resp.read().decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            last = e.code
            try:
                body = e.read().decode("utf-8", "replace")
            except Exception:
                body = ""
            if e.code in (403, 429, 502, 503):
                time.sleep(1.5 * (attempt + 1))
                continue
            return e.code, body
        except Exception:
            last = 0
            time.sleep(1.2 * (attempt + 1))
    return last, body


def norm_path(loc: str) -> str:
    parsed = urlparse(unescape(loc.strip()))
    path = parsed.path or "/"
    if path != "/" and path.endswith("/"):
        path = path.rstrip("/")
    return path


def parse_locs(xml: str) -> list[str]:
    return [unescape(x).strip() for x in re.findall(r"<loc>\s*(.*?)\s*</loc>", xml, re.I | re.S)]


def page_name(slug: str, path: str) -> str:
    prefix = f"/{slug}"
    rest = path[len(prefix) :] if path.startswith(prefix) else path
    rest = rest.strip("/")
    if rest in LABELS:
        return LABELS[rest]
    if rest.startswith("cities-we-serve/"):
        city = rest.split("/", 1)[1].replace("-", " ").replace("dog training", "").replace("dog trainer", "")
        city = re.sub(r"\s+", " ", city).strip().title()
        return f"Cities We Serve / {city}"
    pretty = rest.replace("/", " / ").replace("-", " ").title()
    pretty = pretty.replace("Faq", "FAQ").replace("Ptsd", "PTSD")
    return pretty


def yn(flag: bool) -> str:
    return "Yes" if flag else "No"


def main() -> None:
    stage_map = json.loads(JSON_PATH.read_text(encoding="utf-8"))
    print("Fetching production sitemap index…")
    code, index_xml = fetch(f"{PROD}/sitemap-index.xml")
    if code != 200:
        raise SystemExit(f"sitemap-index {code}")
    loc_sitemaps = {}
    for loc in parse_locs(index_xml):
        path = norm_path(loc)
        parts = [p for p in path.split("/") if p]
        if len(parts) >= 2 and parts[1] == "sitemap.xml":
            loc_sitemaps[parts[0]] = loc

    prod_pages: dict[str, set[str]] = {}

    def load_sitemap(item: tuple[str, str]) -> tuple[str, set[str]]:
        slug, url = item
        status, xml = fetch(url)
        paths = set()
        if status == 200:
            for loc in parse_locs(xml):
                p = norm_path(loc)
                if p.startswith(f"/{slug}"):
                    paths.add(p)
        return slug, paths

    print("Downloading production location sitemaps…")
    with ThreadPoolExecutor(max_workers=8) as pool:
        futs = [pool.submit(load_sitemap, item) for item in loc_sitemaps.items()]
        for fut in as_completed(futs):
            slug, paths = fut.result()
            prod_pages[slug] = paths
            print(f"  {slug}: {len(paths)}")

    rows = []
    summaries = []
    slugs = sorted(set(stage_map) | set(prod_pages))
    for slug in slugs:
        stage_paths = set()
        for rest in stage_map.get(slug, []):
            rest = (rest or "").strip().strip("/")
            stage_paths.add(f"/{slug}" if rest == "" else f"/{slug}/{rest}")
        live_paths = prod_pages.get(slug, set())
        union = sorted(stage_paths | live_paths, key=lambda p: (p.count("/"), p))
        both = stage_only = prod_only = 0
        for path in union:
            s_yes = path in stage_paths
            p_yes = path in live_paths
            if s_yes and p_yes:
                both += 1
            elif s_yes:
                stage_only += 1
            else:
                prod_only += 1
            rows.append(
                {
                    "location": slug,
                    "page_count_for_location": len(union),
                    "page_name": page_name(slug, path),
                    "path": path,
                    "staging_url": STAGE + path,
                    "production_url": PROD + path,
                    "staging_present": yn(s_yes),
                    "production_present": yn(p_yes),
                    "both_present": yn(s_yes and p_yes),
                }
            )
        summaries.append(
            {
                "location": slug,
                "total_unique_pages": len(union),
                "staging_listed": len(stage_paths),
                "production_listed": len(live_paths),
                "both_yes": both,
                "staging_yes_production_no": stage_only,
                "staging_no_production_yes": prod_only,
                "match": "Yes" if stage_only == 0 and prod_only == 0 else "No",
            }
        )

    with OUT_PAGES.open("w", encoding="utf-8", newline="") as f:
        w = csv.DictWriter(f, fieldnames=list(rows[0].keys()))
        w.writeheader()
        w.writerows(rows)
    with OUT_SUMMARY.open("w", encoding="utf-8", newline="") as f:
        w = csv.DictWriter(f, fieldnames=list(summaries[0].keys()))
        w.writeheader()
        w.writerows(summaries)

    # Compact HTML grouped by location
    parts = [
        "<!doctype html><html><head><meta charset='utf-8'>",
        "<title>DTE location pages: staging vs production</title>",
        "<style>",
        "body{font:14px/1.4 system-ui,Segoe UI,sans-serif;margin:24px;color:#111}",
        "h1{font-size:22px} h2{font-size:16px;margin:28px 0 8px}",
        "table{border-collapse:collapse;width:100%;margin:8px 0 16px}",
        "th,td{border:1px solid #ddd;padding:6px 8px;text-align:left;vertical-align:top}",
        "th{background:#f3f3f3;position:sticky;top:0}",
        ".yes{color:#0a7a32;font-weight:600} .no{color:#b42318;font-weight:600}",
        ".meta{color:#555;margin-bottom:18px}",
        "a{color:#155eef}",
        "</style></head><body>",
        "<h1>Location pages: staging vs production</h1>",
        "<p class='meta'>Staging: %s &nbsp;|&nbsp; Production: %s &nbsp;|&nbsp; "
        "Present = listed in staging page tree or production location sitemap.</p>"
        % (escape(STAGE), escape(PROD)),
        "<h2>Location totals</h2><table><thead><tr>",
        "<th>Location</th><th>Total unique pages</th><th>Staging listed</th>",
        "<th>Production listed</th><th>Both Yes</th>",
        "<th>Staging Yes / Production No</th><th>Staging No / Production Yes</th>",
        "<th>Exact list match</th></tr></thead><tbody>",
    ]
    for s in summaries:
        parts.append(
            "<tr><td><a href='#%s'>%s</a></td><td>%s</td><td>%s</td><td>%s</td>"
            "<td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>"
            % (
                escape(s["location"]),
                escape(s["location"]),
                s["total_unique_pages"],
                s["staging_listed"],
                s["production_listed"],
                s["both_yes"],
                s["staging_yes_production_no"],
                s["staging_no_production_yes"],
                s["match"],
            )
        )
    parts.append("</tbody></table>")

    by_loc: dict[str, list[dict]] = {}
    for row in rows:
        by_loc.setdefault(row["location"], []).append(row)
    for slug, loc_rows in by_loc.items():
        parts.append("<h2 id='%s'>%s — %s pages</h2>" % (escape(slug), escape(slug), len(loc_rows)))
        parts.append(
            "<table><thead><tr><th>Page name</th><th>Staging URL</th><th>Production URL</th>"
            "<th>Staging present</th><th>Production present</th></tr></thead><tbody>"
        )
        for row in loc_rows:
            sc = "yes" if row["staging_present"] == "Yes" else "no"
            pc = "yes" if row["production_present"] == "Yes" else "no"
            parts.append(
                "<tr><td>%s</td><td><a href='%s'>%s</a></td><td><a href='%s'>%s</a></td>"
                "<td class='%s'>%s</td><td class='%s'>%s</td></tr>"
                % (
                    escape(row["page_name"]),
                    escape(row["staging_url"]),
                    escape(row["staging_url"]),
                    escape(row["production_url"]),
                    escape(row["production_url"]),
                    sc,
                    row["staging_present"],
                    pc,
                    row["production_present"],
                )
            )
        parts.append("</tbody></table>")
    parts.append("</body></html>")
    OUT_HTML.write_text("".join(parts), encoding="utf-8")
    print(f"Wrote {len(rows)} page rows, {len(summaries)} locations")
    print(OUT_PAGES)
    print(OUT_SUMMARY)
    print(OUT_HTML)


if __name__ == "__main__":
    main()
