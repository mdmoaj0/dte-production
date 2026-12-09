#!/usr/bin/env python3
"""Fresh live vs staging URL gap report for launch.

1) Collect live + staging sitemaps
2) Diff paths
3) HTTP-probe: all corporate, all location homes, all location core pages,
   plus samples of cities-we-serve / blog / other
4) Write markdown + json + full missing-from-sitemap lists by bucket
"""

from __future__ import annotations

import json
import re
import time
import urllib.error
import urllib.request
from collections import Counter, defaultdict
from concurrent.futures import ThreadPoolExecutor, as_completed
from datetime import datetime, timezone
from html import unescape
from pathlib import Path
from urllib.parse import urlparse

ROOT = Path(__file__).resolve().parents[1]
PROD = "https://dogtrainingelite.com"
STAGE = "https://dogtrainings.wpenginepowered.com"
UA = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36"
)
WORKERS = 20
TIMEOUT = 25


class StopRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):  # noqa: ANN001
        return None


OPENER = urllib.request.build_opener(StopRedirect)


def get(url: str, limit: int = 2_000_000, method: str = "GET") -> tuple[int, str, dict[str, str]]:
    request = urllib.request.Request(url, headers={"User-Agent": UA, "Accept": "*/*"}, method=method)
    try:
        with OPENER.open(request, timeout=TIMEOUT) as response:
            body = response.read(limit).decode("utf-8", "replace")
            headers = {k.lower(): v for k, v in response.headers.items()}
            return response.status, body, headers
    except urllib.error.HTTPError as error:
        body = error.read(limit).decode("utf-8", "replace") if error.fp else ""
        headers = {k.lower(): v for k, v in (error.headers.items() if error.headers else [])}
        return error.code, body, headers
    except Exception as error:  # noqa: BLE001
        return 0, str(error), {}


def get_retry(url: str, limit: int = 2_000_000, method: str = "GET", attempts: int = 3) -> tuple[int, str, dict[str, str]]:
    status, body, headers = 0, "", {}
    for attempt in range(attempts):
        status, body, headers = get(url, limit=limit, method=method)
        if status not in (0, 429, 500, 502, 503, 504):
            return status, body, headers
        time.sleep(0.8 * (attempt + 1))
    return status, body, headers


def norm_path(loc: str) -> str:
    parsed = urlparse(unescape(loc.strip()))
    path = parsed.path or "/"
    if path != "/" and path.endswith("/"):
        path = path.rstrip("/")
    kept = [part for part in parsed.query.split("&") if part.startswith(("post=", "p="))]
    if kept:
        path += "?" + "&".join(kept)
    return path


def collect_sitemap_locs(start_urls: list[str]) -> tuple[dict[str, str], list[str]]:
    pending = list(start_urls)
    seen_maps: set[str] = set()
    paths: dict[str, str] = {}
    errors: list[str] = []
    while pending:
        url = pending.pop(0)
        if url in seen_maps:
            continue
        seen_maps.add(url)
        status, body, _headers = get_retry(url)
        if status != 200 or "<loc>" not in body:
            errors.append(f"{status} {url} {body[:180]}")
            print(f"sitemap fail {status} {url}", flush=True)
            continue
        locs = re.findall(r"<loc>\s*(.*?)\s*</loc>", body, re.I | re.S)
        if "<sitemapindex" in body[:1500].lower():
            for loc in locs:
                pending.append(unescape(loc).strip())
            print(f"index {url} children={len(locs)}", flush=True)
            continue
        added = 0
        for loc in locs:
            path = norm_path(loc)
            if path not in paths:
                paths[path] = url
                added += 1
        print(f"urlset {url} urls={len(locs)} new={added}", flush=True)
    return paths, errors


CORPORATE_PREFIXES = {
    "about",
    "training",
    "behavior-solutions",
    "classes",
    "pricing",
    "get-started",
    "contact",
    "locations",
    "facility-training",
    "privacy-policy",
    "accessibility",
    "sitemap",
    "careers",
    "blog",
}

LOCATION_CORE = {
    "get-started",
    "contact",
    "pricing",
    "package-details",
    "reviews",
    "faqs",
    "gallery",
    "meet-trainers",
    "careers",
    "in-the-community",
    "training",
    "behavior-solutions",
    "about",
    "classes",
    "blog",
}


def classify(path: str) -> str:
    parts = [p for p in path.split("/") if p and not p.startswith("?")]
    if not parts:
        return "corporate-home"
    if "post=" in path:
        return "blog-query"
    if parts[0] == "es" or (len(parts) > 1 and parts[1] == "es"):
        return "spanish"
    if "cities-we-serve" in parts:
        return "cities-we-serve"
    if parts[0] == "blog":
        return "blog-pretty"
    if parts[0] in CORPORATE_PREFIXES:
        return "corporate"
    if len(parts) == 1:
        return "location-home"
    if parts[1] in LOCATION_CORE:
        # deeper under training/behavior etc.
        if len(parts) == 2:
            return f"location-core/{parts[1]}"
        return f"location-nested/{parts[1]}"
    return "location-other"


def probe(path: str) -> dict[str, object]:
    status, body, headers = get_retry(STAGE + path, limit=6000, method="GET")
    title = ""
    m = re.search(r"<title[^>]*>(.*?)</title>", body, re.I | re.S)
    if m:
        title = re.sub(r"\s+", " ", unescape(m.group(1))).strip()
    blob = (title + " " + body[:2500]).lower()
    missing = status in (0, 404, 410) or (
        status == 200 and ("page not found" in blob or title.lower().startswith("page not found") or "404" == title.strip())
    )
    return {
        "path": path,
        "status": status,
        "title": title[:160],
        "location": headers.get("location", ""),
        "missing": missing,
        "redirect": status in (301, 302, 303, 307, 308),
        "ok": (not missing) and status in (200, 301, 302, 303, 307, 308),
    }


def pick_sample(paths: list[str], n: int) -> list[str]:
    if len(paths) <= n:
        return list(paths)
    step = max(1, len(paths) // n)
    out = paths[::step][:n]
    if paths[0] not in out:
        out[0] = paths[0]
    if paths[-1] not in out:
        out[-1] = paths[-1]
    return sorted(set(out))


def main() -> int:
    print("collecting production sitemaps", flush=True)
    prod_paths, prod_errors = collect_sitemap_locs(
        [PROD + "/sitemap-index.xml", PROD + "/sitemap_index.xml", PROD + "/sitemap.xml"]
    )
    print("collecting staging sitemaps", flush=True)
    stage_paths, stage_errors = collect_sitemap_locs(
        [STAGE + "/sitemap_index.xml", STAGE + "/sitemap-index.xml", STAGE + "/sitemap.xml"]
    )

    critical = [
        "/",
        "/about",
        "/about/reviews",
        "/about/faqs",
        "/about/meet-trainers",
        "/about/gallery",
        "/about/careers",
        "/about/in-the-community",
        "/blog",
        "/training",
        "/training/obedience",
        "/training/puppy",
        "/training/service-dog",
        "/training/anxiety-aggression",
        "/training/therapy-dog-training-program",
        "/training/personal-protection",
        "/training/group-classes",
        "/behavior-solutions",
        "/behavior-solutions/socialization",
        "/behavior-solutions/biting",
        "/behavior-solutions/fear-and-reactiveness",
        "/behavior-solutions/excessive-barking",
        "/behavior-solutions/staying-and-coming",
        "/behavior-solutions/destructive-chewing-and-digging",
        "/behavior-solutions/potty-training",
        "/behavior-solutions/separation-anxiety",
        "/classes",
        "/classes/puppy",
        "/classes/puppy/socialization",
        "/pricing",
        "/get-started",
        "/contact",
        "/locations",
        "/facility-training",
        "/privacy-policy",
        "/accessibility",
        "/sitemap",
    ]
    for path in critical:
        prod_paths.setdefault(path, "critical-list")

    missing_sm = sorted(set(prod_paths) - set(stage_paths))
    extra_sm = sorted(set(stage_paths) - set(prod_paths))
    shared = sorted(set(prod_paths) & set(stage_paths))

    by_class: dict[str, list[str]] = defaultdict(list)
    for path in missing_sm:
        by_class[classify(path)].append(path)

    print(
        f"prod={len(prod_paths)} stage={len(stage_paths)} shared={len(shared)} "
        f"missing_sitemap={len(missing_sm)} extra={len(extra_sm)}",
        flush=True,
    )
    for k, v in sorted(by_class.items(), key=lambda kv: -len(kv[1])):
        print(f"  class {k}: {len(v)}", flush=True)

    # Probe strategy
    must_probe: set[str] = set(critical)
    for cls, paths in by_class.items():
        if cls in {"corporate", "corporate-home", "location-home"} or cls.startswith("location-core/"):
            must_probe.update(paths)
        elif cls.startswith("location-nested/"):
            # probe all for nested program pages under locations — important parity
            must_probe.update(paths)
        elif cls == "location-other":
            must_probe.update(paths)
        elif cls == "cities-we-serve":
            must_probe.update(pick_sample(paths, 80))
        elif cls in {"blog-query", "blog-pretty"}:
            must_probe.update(pick_sample(paths, 60))
        elif cls == "spanish":
            must_probe.update(pick_sample(paths, 20))
        else:
            must_probe.update(pick_sample(paths, 30))

    # Also probe every location home even if somehow shared
    for path in prod_paths:
        if classify(path) == "location-home":
            must_probe.add(path)

    probe_list = sorted(must_probe)
    print(f"probing {len(probe_list)} paths on staging", flush=True)

    results: list[dict[str, object]] = []
    with ThreadPoolExecutor(max_workers=WORKERS) as pool:
        futures = {pool.submit(probe, path): path for path in probe_list}
        done = 0
        for fut in as_completed(futures):
            results.append(fut.result())
            done += 1
            if done % 150 == 0:
                print(f"probed {done}/{len(probe_list)}", flush=True)

    results.sort(key=lambda r: str(r["path"]))
    result_by_path = {str(r["path"]): r for r in results}

    # Infer full missing set:
    # - for fully probed classes: use HTTP results
    # - for sampled classes: if sample miss rate high, treat sitemap-missing as likely missing
    http_missing: list[dict[str, object]] = [r for r in results if r["missing"]]
    http_ok: list[dict[str, object]] = [r for r in results if r.get("ok")]
    http_redirect: list[dict[str, object]] = [r for r in results if r["redirect"]]

    inferred_missing: list[str] = []
    class_probe_stats: dict[str, dict[str, object]] = {}

    for cls, paths in sorted(by_class.items()):
        probed = [result_by_path[p] for p in paths if p in result_by_path]
        miss = [r for r in probed if r["missing"]]
        ok = [r for r in probed if r.get("ok")]
        fully = cls in {"corporate", "corporate-home", "location-home", "location-other"} or cls.startswith(
            "location-core/"
        ) or cls.startswith("location-nested/")
        miss_rate = (len(miss) / len(probed)) if probed else 1.0
        class_probe_stats[cls] = {
            "sitemap_missing_count": len(paths),
            "probed": len(probed),
            "http_missing": len(miss),
            "http_ok": len(ok),
            "miss_rate": round(miss_rate, 3),
            "fully_probed": fully,
        }
        if fully:
            inferred_missing.extend(str(r["path"]) for r in miss)
        else:
            # If nearly all samples missing, count all sitemap-missing in this class
            if miss_rate >= 0.85 or not probed:
                inferred_missing.extend(paths)
            else:
                # only confirmed sample misses + leave rest as uncertain
                inferred_missing.extend(str(r["path"]) for r in miss)

    inferred_missing = sorted(set(inferred_missing))
    inferred_by_class: dict[str, list[str]] = defaultdict(list)
    for path in inferred_missing:
        inferred_by_class[classify(path)].append(path)

    top_segment = Counter()
    for path in inferred_missing:
        parts = [p for p in path.split("/") if p]
        top_segment[parts[0] if parts else "(root)"] += 1

    # Critical table
    critical_rows = [result_by_path[p] for p in critical if p in result_by_path]

    # Location homes summary
    loc_homes = by_class.get("location-home", [])
    loc_home_results = [result_by_path[p] for p in loc_homes if p in result_by_path]
    loc_home_missing = [r for r in loc_home_results if r["missing"]]

    report = {
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "prod": PROD,
        "stage": STAGE,
        "prod_url_count": len(prod_paths),
        "stage_url_count": len(stage_paths),
        "shared_sitemap_count": len(shared),
        "missing_from_stage_sitemap_count": len(missing_sm),
        "extra_on_stage_count": len(extra_sm),
        "probed_count": len(results),
        "http_missing_confirmed_count": len(http_missing),
        "http_ok_count": len(http_ok),
        "http_redirect_count": len(http_redirect),
        "inferred_missing_count": len(inferred_missing),
        "class_probe_stats": class_probe_stats,
        "missing_by_class": {k: len(v) for k, v in sorted(inferred_by_class.items(), key=lambda kv: -len(kv[1]))},
        "missing_by_top_segment": dict(top_segment.most_common(50)),
        "location_homes_on_live": len(loc_homes),
        "location_homes_missing_on_stage": [str(r["path"]) for r in loc_home_missing],
        "critical_results": critical_rows,
        "prod_sitemap_errors": prod_errors,
        "stage_sitemap_errors": stage_errors,
        "extra_on_stage_sample": extra_sm[:150],
        "inferred_missing_sample": inferred_missing[:300],
        "http_missing_sample": [r for r in http_missing[:200]],
    }

    docs = ROOT / "docs"
    docs.mkdir(exist_ok=True)
    (docs / "live-vs-staging-missing-report.json").write_text(json.dumps(report, indent=2), encoding="utf-8")
    (docs / "live-vs-staging-missing-urls.txt").write_text(
        "\n".join(PROD + p for p in inferred_missing) + ("\n" if inferred_missing else ""),
        encoding="utf-8",
    )

    # Per-class files for the big buckets
    for cls, paths in inferred_by_class.items():
        safe = cls.replace("/", "-")
        (docs / f"live-vs-staging-missing-{safe}.txt").write_text(
            "\n".join(PROD + p for p in paths) + ("\n" if paths else ""),
            encoding="utf-8",
        )

    lines: list[str] = []
    lines += [
        "# Live vs Staging — Missing Pages Report",
        "",
        f"**Generated:** {report['generated_at']}",
        f"**Live:** {PROD}",
        f"**Staging (goes live):** {STAGE}",
        "",
        "## Executive summary",
        "",
        f"Live sitemap has **{len(prod_paths):,}** URLs. Staging Yoast sitemap has only **{len(stage_paths):,}**.",
        f"**{len(missing_sm):,}** live URLs are absent from the staging sitemap.",
        f"After HTTP probing corporate + location core pages (and sampling large long-tail buckets), "
        f"**{len(inferred_missing):,}** live URLs are missing or very likely missing on staging.",
        "",
        "| Metric | Count |",
        "| --- | ---: |",
        f"| Live sitemap URLs | {len(prod_paths):,} |",
        f"| Staging sitemap URLs | {len(stage_paths):,} |",
        f"| Shared in both sitemaps | {len(shared):,} |",
        f"| In live sitemap, not staging sitemap | {len(missing_sm):,} |",
        f"| Extra on staging only | {len(extra_sm):,} |",
        f"| Paths HTTP-probed on staging | {len(results):,} |",
        f"| Confirmed HTTP missing (among probed) | {len(http_missing):,} |",
        f"| **Inferred missing for launch parity** | **{len(inferred_missing):,}** |",
        "",
        "## Missing by page type",
        "",
        "| Type | Inferred missing | Sitemap gap | Probed | HTTP miss | HTTP OK | Miss rate | Fully probed? |",
        "| --- | ---: | ---: | ---: | ---: | ---: | ---: | --- |",
    ]
    for cls, stats in sorted(class_probe_stats.items(), key=lambda kv: -kv[1]["sitemap_missing_count"]):
        inferred_n = len(inferred_by_class.get(cls, []))
        lines.append(
            f"| `{cls}` | {inferred_n} | {stats['sitemap_missing_count']} | {stats['probed']} | "
            f"{stats['http_missing']} | {stats['http_ok']} | {stats['miss_rate']} | "
            f"{'yes' if stats['fully_probed'] else 'sample'} |"
        )

    lines += [
        "",
        "## Critical corporate pages (must exist)",
        "",
        "| Path | Staging HTTP | Missing? | Title |",
        "| --- | ---: | --- | --- |",
    ]
    for r in sorted(critical_rows, key=lambda x: str(x["path"])):
        lines.append(
            f"| `{r['path']}` | {r['status']} | {'YES' if r['missing'] else 'no'} | {str(r.get('title', ''))[:90]} |"
        )

    lines += [
        "",
        "## Location home pages",
        "",
        f"Live location homes in sitemap gap list: **{len(loc_homes)}**. "
        f"Missing on staging after probe: **{len(loc_home_missing)}**.",
        "",
    ]
    if loc_home_missing:
        lines.append("Missing location homes:")
        for r in loc_home_missing:
            lines.append(f"- `{r['path']}` (HTTP {r['status']})")
    else:
        lines.append("All probed location home URLs from the live sitemap respond on staging.")

    lines += [
        "",
        "## Top missing segments (first path part)",
        "",
        "| Segment | Missing count |",
        "| --- | ---: |",
    ]
    for seg, n in top_segment.most_common(40):
        lines.append(f"| `{seg}` | {n} |")

    lines += [
        "",
        "## What this means for launch",
        "",
        "1. **Corporate / program pages** — check the critical table above; any YES is a hard gap.",
        "2. **Location hubs** (`/albuquerque`, `/phoenix`, …) — should all be present; see location home section.",
        "3. **Location core pages** (`/get-started`, `/contact`, `/pricing`, nested `/training/...`) — "
        "fully probed when they appeared in the live sitemap gap.",
        "4. **`/cities-we-serve/...`** — usually the largest long-tail SEO set on live. "
        "If sample miss rate is high, assume almost all of that bucket is missing on staging.",
        "5. **Blog** — live often uses `?post=` location blog URLs; staging uses `/blog/{slug}` / location blog routes. "
        "Shape differences can look like gaps even when content exists under another URL.",
        "6. Staging Yoast sitemap is incomplete vs live Ninthroot sitemaps — rebuild/custom sitemap before cutover.",
        "",
        "## Files",
        "",
        "| File | Contents |",
        "| --- | --- |",
        "| `docs/live-vs-staging-missing-report.md` | This report |",
        "| `docs/live-vs-staging-missing-report.json` | Machine-readable stats + samples |",
        "| `docs/live-vs-staging-missing-urls.txt` | Full inferred missing URL list |",
        "| `docs/live-vs-staging-missing-*.txt` | Per-type missing lists |",
        "",
        "## Sample missing URLs (first 120)",
        "",
    ]
    for path in inferred_missing[:120]:
        lines.append(f"- `{path}`")
    if len(inferred_missing) > 120:
        lines.append(f"- …and {len(inferred_missing) - 120:,} more in `live-vs-staging-missing-urls.txt`")
    lines.append("")

    (docs / "live-vs-staging-missing-report.md").write_text("\n".join(lines) + "\n", encoding="utf-8")
    print(
        f"DONE inferred_missing={len(inferred_missing)} http_missing={len(http_missing)} "
        f"wrote docs/live-vs-staging-missing-report.md",
        flush=True,
    )
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
