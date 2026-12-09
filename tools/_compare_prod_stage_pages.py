#!/usr/bin/env python3
"""Per-location page-set compare: production vs dtelite staging.

Uses production location sitemaps vs theme location-pages.json, then HTTP-probes
mismatches so sitemap gaps are not reported as missing pages.
"""
from __future__ import annotations

import csv
import json
import re
import ssl
import time
import urllib.error
import urllib.request
from collections import defaultdict
from concurrent.futures import ThreadPoolExecutor, as_completed
from datetime import datetime, timezone
from html import unescape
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
OUT_JSON = ROOT / "tools" / "prod_vs_stage_pages.json"
OUT_CSV = ROOT / "tools" / "prod_vs_stage_pages.csv"

ALIASES = {
    "austintx": "austin",
    "chicagoland": "chicago",
    "chitown": "chicago",
    "greater-cleveland": "cleveland",
    "greater-philadelphia": "philadelphia",
    "greater-tampa-south-hillsborough": "tampa",
    "hillcountry": "austin",
    "north-boston": "boston",
    "north-east-houston": "houston",
    "north-orlando": "orlando",
    "northeast-ohio": "cleveland",
    "orlando-fl": "orlando",
    "south-houston": "houston",
    "southie": "boston",
    "suncoast": "tampa",
    "west-houston": "houston",
    "west-philadelphia": "philadelphia",
    "nm": "albuquerque",
}


def fetch(url: str, timeout: int = 40, retries: int = 4, method: str = "GET") -> tuple[int, str]:
    last = 0
    body = ""
    for attempt in range(retries):
        req = urllib.request.Request(url, headers={"User-Agent": UA, "Accept": "*/*"}, method=method)
        try:
            with urllib.request.urlopen(req, context=CTX, timeout=timeout) as resp:
                raw = resp.read()
                return resp.getcode() or 200, raw.decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            last = e.code
            try:
                body = e.read().decode("utf-8", "replace")
            except Exception:
                body = ""
            if e.code in (403, 429, 503, 502):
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


def json_paths(slug: str, rests: list[str]) -> set[str]:
    out = set()
    for rest in rests:
        rest = (rest or "").strip().strip("/")
        out.add(f"/{slug}" if rest == "" else f"/{slug}/{rest}")
    return out


def section(path: str, slug: str) -> str:
    rest = path[len(slug) + 2 :] if path.startswith(f"/{slug}/") else ""
    if rest == "":
        return "home"
    top = rest.split("/")[0]
    if rest.startswith("cities-we-serve"):
        return "cities-we-serve"
    if rest.startswith("es"):
        return "spanish"
    if "post=" in path:
        return "blog-post"
    return top


def looks_404(status: int, html: str) -> bool:
    if status in (404, 410, 0):
        return True
    if status != 200:
        return False
    head = html[:5000].lower()
    title = ""
    m = re.search(r"<title>(.*?)</title>", html, re.I | re.S)
    if m:
        title = re.sub(r"\s+", " ", m.group(1)).strip().lower()
    return "page not found" in title or "page not found" in head or title.startswith("404")


def alive(origin: str, path: str) -> bool:
    status, html = fetch(origin + path, method="GET")
    return not looks_404(status, html) and 200 <= status < 400


def main() -> None:
    print("Fetching production sitemap index…")
    code, index_xml = fetch(f"{PROD}/sitemap-index.xml")
    if code != 200:
        raise SystemExit(f"prod sitemap-index failed {code}")
    index_locs = parse_locs(index_xml)
    loc_sitemaps: dict[str, str] = {}
    es_sitemaps: dict[str, str] = {}
    blog_sitemaps: dict[str, str] = {}
    for loc in index_locs:
        path = norm_path(loc)
        parts = [p for p in path.split("/") if p]
        if len(parts) >= 2 and parts[1] == "sitemap.xml":
            loc_sitemaps[parts[0]] = loc
        elif len(parts) >= 3 and parts[1] == "es" and parts[2] == "sitemap.xml":
            es_sitemaps[parts[0]] = loc
        elif len(parts) >= 2 and parts[1] == "blog.xml":
            blog_sitemaps[parts[0]] = loc

    stage_map = json.loads(JSON_PATH.read_text(encoding="utf-8"))
    print(f"prod location sitemaps={len(loc_sitemaps)} staging json locations={len(stage_map)}")

    prod_pages: dict[str, set[str]] = {}

    def load_sitemap(item: tuple[str, str]) -> tuple[str, set[str], int]:
        slug, url = item
        status, xml = fetch(url)
        if status != 200:
            return slug, set(), status
        paths = set()
        for loc in parse_locs(xml):
            p = norm_path(loc)
            if p.startswith(f"/{slug}"):
                paths.add(p)
        return slug, paths, status

    print("Downloading production location sitemaps…")
    with ThreadPoolExecutor(max_workers=8) as pool:
        futs = [pool.submit(load_sitemap, item) for item in loc_sitemaps.items()]
        for fut in as_completed(futs):
            slug, paths, status = fut.result()
            prod_pages[slug] = paths
            print(f"  prod {slug}: {len(paths)} pages (http {status})")
            time.sleep(0.05)

    all_slugs = sorted(set(stage_map) | set(prod_pages) | set(ALIASES))
    rows = []
    probe_queue: list[tuple[str, str]] = []  # (origin_key, path) later grouped

    for slug in sorted(set(stage_map) | set(prod_pages)):
        stage_paths = json_paths(slug, stage_map.get(slug, [])) if slug in stage_map else set()
        live_paths = prod_pages.get(slug, set())
        only_prod = sorted(live_paths - stage_paths)
        only_stage = sorted(stage_paths - live_paths)
        both = sorted(live_paths & stage_paths)
        rows.append(
            {
                "slug": slug,
                "in_prod_sitemap": slug in prod_pages,
                "in_stage_json": slug in stage_map,
                "prod_pages": len(live_paths),
                "stage_pages": len(stage_paths),
                "shared": len(both),
                "only_prod": only_prod,
                "only_stage": only_stage,
                "has_es_sitemap": slug in es_sitemaps,
                "has_blog_sitemap": slug in blog_sitemaps,
            }
        )

    # Probe mismatches: confirm HTTP presence on the other host
    print("HTTP-probing mismatched paths…")
    probes: dict[str, dict[str, bool]] = defaultdict(dict)

    def probe_one(origin: str, path: str) -> tuple[str, str, bool]:
        return origin, path, alive(origin, path)

    jobs = []
    for row in rows:
        slug = row["slug"]
        for path in row["only_prod"]:
            jobs.append((STAGE, path))
        for path in row["only_stage"]:
            jobs.append((PROD, path))

    print(f"  {len(jobs)} probes")
    with ThreadPoolExecutor(max_workers=6) as pool:
        futs = [pool.submit(probe_one, o, p) for o, p in jobs]
        done = 0
        for fut in as_completed(futs):
            origin, path, ok = fut.result()
            probes[origin][path] = ok
            done += 1
            if done % 50 == 0:
                print(f"  probed {done}/{len(jobs)}")

    summaries = []
    for row in rows:
        slug = row["slug"]
        only_prod_missing_on_stage = []
        only_prod_present_on_stage = []
        for path in row["only_prod"]:
            if probes[STAGE].get(path, False):
                only_prod_present_on_stage.append(path)
            else:
                only_prod_missing_on_stage.append(path)
        only_stage_missing_on_prod = []
        only_stage_present_on_prod = []
        for path in row["only_stage"]:
            if probes[PROD].get(path, False):
                only_stage_present_on_prod.append(path)
            else:
                only_stage_missing_on_prod.append(path)

        # Effective page parity: sitemap/json diffs that actually 404 on the other host
        real_missing_stage = only_prod_missing_on_stage
        real_missing_prod = only_stage_missing_on_prod
        if not row["in_prod_sitemap"] or not row["in_stage_json"]:
            match = "no"
            reason = "location missing on one side"
        elif not real_missing_stage and not real_missing_prod:
            match = "yes"
            reason = "same page set (HTTP)"
        else:
            match = "no"
            reason = "page gaps"

        prod_count_effective = row["prod_pages"] + len(only_stage_present_on_prod)
        stage_count_effective = row["stage_pages"] + len(only_prod_present_on_stage)

        summaries.append(
            {
                "slug": slug,
                "same": match,
                "reason": reason,
                "prod_sitemap_pages": row["prod_pages"],
                "stage_json_pages": row["stage_pages"],
                "shared_listed": row["shared"],
                "prod_only_listed": len(row["only_prod"]),
                "stage_only_listed": len(row["only_stage"]),
                "prod_pages_missing_on_stage": len(real_missing_stage),
                "stage_pages_missing_on_prod": len(real_missing_prod),
                "listed_prod_but_live_on_stage": len(only_prod_present_on_stage),
                "listed_stage_but_live_on_prod": len(only_stage_present_on_prod),
                "has_spanish_sitemap": row["has_es_sitemap"],
                "sample_missing_on_stage": real_missing_stage[:8],
                "sample_missing_on_prod": real_missing_prod[:8],
                "sample_prod_only_listed": row["only_prod"][:8],
                "sample_stage_only_listed": row["only_stage"][:8],
            }
        )
        print(
            f"{slug}: same={match} prod={row['prod_pages']} stage={row['stage_pages']} "
            f"missing_stage={len(real_missing_stage)} missing_prod={len(real_missing_prod)}"
        )

    alias_rows = []
    for alias, hub in sorted(ALIASES.items()):
        alias_rows.append(
            {
                "alias": alias,
                "hub": hub,
                "hub_in_prod": hub in prod_pages,
                "hub_in_stage": hub in stage_map,
                "alias_in_stage_json": alias in stage_map,
            }
        )

    out = {
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "prod": PROD,
        "stage": STAGE,
        "prod_location_sitemaps": len(loc_sitemaps),
        "stage_json_locations": len(stage_map),
        "same_count": sum(1 for r in summaries if r["same"] == "yes"),
        "not_same_count": sum(1 for r in summaries if r["same"] == "no"),
        "locations": summaries,
        "aliases": alias_rows,
        "prod_only_locations": sorted(set(prod_pages) - set(stage_map)),
        "stage_only_locations": sorted(set(stage_map) - set(prod_pages)),
    }
    OUT_JSON.write_text(json.dumps(out, indent=2), encoding="utf-8")
    with OUT_CSV.open("w", encoding="utf-8", newline="") as f:
        fields = [
            "slug",
            "same",
            "reason",
            "prod_sitemap_pages",
            "stage_json_pages",
            "shared_listed",
            "prod_only_listed",
            "stage_only_listed",
            "prod_pages_missing_on_stage",
            "stage_pages_missing_on_prod",
            "listed_prod_but_live_on_stage",
            "listed_stage_but_live_on_prod",
            "has_spanish_sitemap",
            "sample_missing_on_stage",
            "sample_missing_on_prod",
        ]
        w = csv.DictWriter(f, fieldnames=fields, extrasaction="ignore")
        w.writeheader()
        for r in summaries:
            w.writerow(
                {
                    **r,
                    "sample_missing_on_stage": " | ".join(r["sample_missing_on_stage"]),
                    "sample_missing_on_prod": " | ".join(r["sample_missing_on_prod"]),
                }
            )
    print(
        f"Done same={out['same_count']} not_same={out['not_same_count']} "
        f"wrote {OUT_CSV}"
    )


if __name__ == "__main__":
    main()
