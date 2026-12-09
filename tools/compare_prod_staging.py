#!/usr/bin/env python3
"""Compare production https://dogtrainingelite.com with WP Engine staging.

Read-only. Writes:
  tools/prod-staging-report.json
  tools/prod-staging-missing-urls.txt
"""

from __future__ import annotations

import json
import re
import time
import urllib.error
import urllib.request
from collections import defaultdict
from concurrent.futures import ThreadPoolExecutor, as_completed
from html import unescape
from pathlib import Path
from urllib.parse import urlparse

ROOT = Path(__file__).resolve().parents[1]
PROD = "https://dogtrainingelite.com"
STAGE = "https://dogtrainings.wpenginepowered.com"
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36"
WORKERS = 8
TIMEOUT = 35


class StopRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):  # noqa: ANN001
        return None


OPENER = urllib.request.build_opener(StopRedirect)


def get(url: str, limit: int = 4_000_000, method: str = "GET") -> tuple[int, str, dict[str, str]]:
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


def get_retry(url: str, limit: int = 4_000_000, method: str = "GET", attempts: int = 4) -> tuple[int, str, dict[str, str]]:
    status, body, headers = 0, "", {}
    for attempt in range(attempts):
        status, body, headers = get(url, limit=limit, method=method)
        if status not in (0, 429, 500, 502, 503, 504):
            return status, body, headers
        time.sleep(1.5 * (attempt + 1))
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
        if "<sitemapindex" in body[:1200].lower():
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


def attr(tag: str, name: str) -> str:
    match = re.search(rf"\b{name}\s*=\s*['\"](.*?)['\"]", tag, re.I | re.S)
    return unescape(match.group(1)).strip() if match else ""


def meta_content(html: str, key: str, attr_name: str = "name") -> str:
    for tag in re.findall(r"<meta\b[^>]*>", html, re.I):
        if attr(tag, attr_name).lower() == key.lower():
            return clean(attr(tag, "content"))
    return ""


def link_href(html: str, rel: str) -> str:
    for tag in re.findall(r"<link\b[^>]*>", html, re.I):
        rels = attr(tag, "rel").lower().split()
        if rel.lower() in rels:
            return unescape(attr(tag, "href")).strip()
    return ""


def clean(value: str) -> str:
    text = unescape(value or "")
    text = text.replace("\ufeff", "").replace("\u00a0", " ")
    text = text.replace("–", "-").replace("—", "-")
    text = re.sub(r"<[^>]+>", " ", text)
    return re.sub(r"\s+", " ", text).strip()


def title_of(html: str) -> str:
    match = re.search(r"<title[^>]*>(.*?)</title>", html, re.I | re.S)
    return clean(match.group(1)) if match else ""


def h1_of(html: str) -> str:
    match = re.search(r"<h1\b[^>]*>(.*?)</h1>", html, re.I | re.S)
    return clean(match.group(1)) if match else ""


def looks_missing(status: int, html: str, title: str) -> bool:
    if status in (404, 410, 0):
        return True
    if status != 200:
        return False
    blob = (title + " " + html[:4000]).lower()
    return "page not found" in blob or "404" in title.lower() or "nothing found" in blob


def probe(path: str) -> dict[str, object]:
    status, _body, headers = get_retry(STAGE + path, limit=2000, method="HEAD")
    return {
        "path": path,
        "status": status,
        "title": "",
        "location": headers.get("location", ""),
        "robots": headers.get("x-robots-tag", ""),
        "missing": status not in (200, 301, 302, 303, 307, 308),
    }


def section_of(path: str) -> str:
    base, _, query = path.partition("?")
    if "post=" in query:
        return "blog-post"
    parts = [part for part in base.split("/") if part]
    if not parts:
        return "home"
    if "blog" in parts:
        return "blog"
    if "cities-we-serve" in parts:
        return "cities-we-serve"
    if "es" in parts:
        return "spanish"
    if len(parts) == 1:
        return "top-level"
    return parts[1] if len(parts) > 1 else parts[0]


def blog_slug(path: str) -> str:
    if "post=" not in path:
        return ""
    query = path.split("?", 1)[1]
    for part in query.split("&"):
        if part.startswith("post="):
            return part.split("=", 1)[1]
    return ""


def seo_snapshot(origin: str, path: str) -> dict[str, object]:
    status, html, headers = get(origin + path, limit=700_000)
    canonical = link_href(html, "canonical")
    return {
        "status": status,
        "title": title_of(html),
        "description": meta_content(html, "description"),
        "robots": meta_content(html, "robots"),
        "canonical": canonical,
        "canonical_path": norm_path(canonical) if canonical else "",
        "canonical_host": urlparse(canonical).netloc if canonical else "",
        "og_title": meta_content(html, "og:title", "property"),
        "og_description": meta_content(html, "og:description", "property"),
        "og_url": meta_content(html, "og:url", "property"),
        "h1": h1_of(html),
        "x_robots": headers.get("x-robots-tag", ""),
    }


def host_of(url: str) -> str:
    return urlparse(url).netloc.lower()


def compare_blog_pair(prod_path: str, stage_path: str) -> dict[str, object]:
    prod = seo_snapshot(PROD, prod_path)
    stage = seo_snapshot(STAGE, stage_path)
    row = compare_fields(prod_path, prod, stage)
    row["stage_path"] = stage_path
    row["issues"].append("blog_url_shape")
    return row


def compare_seo(path: str) -> dict[str, object]:
    return compare_fields(path, seo_snapshot(PROD, path), seo_snapshot(STAGE, path))


def compare_fields(path: str, prod: dict[str, object], stage: dict[str, object]) -> dict[str, object]:
    issues: list[str] = []
    if prod["status"] == 0 or stage["status"] == 0:
        issues.append("fetch_failed")
    elif prod["status"] != stage["status"]:
        issues.append("status")
    if prod["status"] == 200 and stage["status"] == 200:
        if prod["title"] != stage["title"]:
            issues.append("title")
        if prod["description"] != stage["description"]:
            issues.append("description")
        if not stage["description"]:
            issues.append("staging_description_empty")
        if not prod["description"]:
            issues.append("prod_description_empty")
        if prod["canonical_path"] != stage["canonical_path"]:
            issues.append("canonical_path")
        stage_host = str(stage["canonical_host"])
        if stage_host and "dogtrainingelite.com" not in stage_host:
            issues.append("canonical_not_production_host")
        prod_robots = str(prod["robots"]).lower()
        stage_robots = str(stage["robots"]).lower()
        stage_x = str(stage["x_robots"]).lower()
        if ("noindex" in stage_robots or "noindex" in stage_x) and "noindex" not in prod_robots:
            issues.append("staging_noindex")
        elif prod_robots != stage_robots and (prod_robots or stage_robots):
            issues.append("robots_meta")
        if prod["h1"] and stage["h1"] and prod["h1"] != stage["h1"]:
            issues.append("h1")
        if prod["og_title"] and stage["og_title"] and prod["og_title"] != stage["og_title"]:
            issues.append("og_title")
        elif prod["og_title"] and not stage["og_title"]:
            issues.append("og_title_missing")
        if prod["og_description"] and not stage["og_description"]:
            issues.append("og_description_missing")
        elif prod["og_description"] and stage["og_description"] and prod["og_description"] != stage["og_description"]:
            issues.append("og_description")
        stage_og = str(stage["og_url"])
        if stage_og and "dogtrainingelite.com" not in stage_og:
            issues.append("og_url_not_production_host")
    return {"path": path, "prod": prod, "stage": stage, "issues": issues}


def pick_samples(paths: list[str], limit: int = 4) -> list[str]:
    ranked = sorted(paths, key=lambda path: (path.count("/"), len(path), path))
    chosen: list[str] = []
    seen_sections: set[str] = set()
    for path in ranked:
        section = section_of(path)
        if section not in seen_sections:
            chosen.append(path)
            seen_sections.add(section)
        if len(chosen) >= limit:
            return chosen
    for path in ranked:
        if path not in chosen:
            chosen.append(path)
        if len(chosen) >= limit:
            break
    return chosen


def main() -> int:
    print("collecting production sitemaps", flush=True)
    prod_paths, prod_errors = collect_sitemap_locs([PROD + "/sitemap-index.xml"])
    print("collecting staging sitemaps", flush=True)
    stage_paths, stage_errors = collect_sitemap_locs([STAGE + "/sitemap_index.xml"])
    missing = sorted(set(prod_paths) - set(stage_paths))
    extra = sorted(set(stage_paths) - set(prod_paths))
    shared = sorted(set(prod_paths) & set(stage_paths))

    prod_posts: dict[str, list[str]] = defaultdict(list)
    for path in prod_paths:
        slug = blog_slug(path)
        if slug:
            prod_posts[slug].append(path)
    stage_posts = {}
    for path in stage_paths:
        parts = [part for part in path.split("/") if part]
        if len(parts) == 2 and parts[0] == "blog":
            stage_posts[parts[1]] = path
    posts_exact = sorted(set(prod_posts) & set(stage_posts))
    posts_only_prod = sorted(set(prod_posts) - set(stage_posts))
    posts_only_stage = sorted(set(stage_posts) - set(prod_posts))
    print(
        f"prod={len(prod_paths)} stage={len(stage_paths)} shared={len(shared)} missing={len(missing)} extra={len(extra)}",
        flush=True,
    )

    by_prefix: dict[str, list[str]] = defaultdict(list)
    for path in missing:
        parts = [part for part in path.split("/") if part]
        prefix = parts[0] if parts else "/"
        by_prefix[prefix].append(path)

    print(f"HEAD probing {len(missing)} production URLs that are absent from the staging sitemap", flush=True)
    probed: dict[str, dict[str, object]] = {}
    with ThreadPoolExecutor(max_workers=WORKERS) as pool:
        futures = [pool.submit(probe, path) for path in missing]
        for done, future in enumerate(as_completed(futures), 1):
            row = future.result()
            probed[str(row["path"])] = row
            if done % 500 == 0 or done == len(missing):
                absent_so_far = sum(1 for item in probed.values() if item["missing"])
                print(f"probed={done} absent={absent_so_far}", flush=True)

    prefix_report = []
    absent_rows = []
    redirect_rows = []
    status_hist: dict[str, int] = defaultdict(int)
    robots_hist: dict[str, int] = defaultdict(int)
    for row in probed.values():
        status_hist[str(row["status"])] += 1
        robots_hist[str(row["robots"]) or "(none)"] += 1
        if row["status"] in (301, 302, 303, 307, 308):
            redirect_rows.append(row)
        elif row["missing"]:
            absent_rows.append(row)
    absent_rows.sort(key=lambda row: str(row["path"]))
    redirect_rows.sort(key=lambda row: str(row["path"]))

    for prefix, paths in sorted(by_prefix.items(), key=lambda item: (-len(item[1]), item[0])):
        rows = [probed[path] for path in paths if path in probed]
        sections: dict[str, int] = defaultdict(int)
        prefix_status: dict[str, int] = defaultdict(int)
        for path in paths:
            sections[section_of(path)] += 1
        for row in rows:
            prefix_status[str(row["status"])] += 1
        prefix_report.append(
            {
                "prefix": prefix,
                "urls_not_in_staging_sitemap": len(paths),
                "http_absent": sum(1 for row in rows if row["missing"]),
                "sections": dict(sections),
                "statuses": dict(prefix_status),
            }
        )

    seo_paths = set(shared)
    for prefix, paths in by_prefix.items():
        page_paths = [path for path in paths if "?" not in path]
        seo_paths.update(path for path in page_paths if path.count("/") == 1)
        seo_paths.update(pick_samples(page_paths, 3))
        posts = [path for path in paths if "post=" in path]
        if posts:
            seo_paths.add(sorted(posts)[0])
    seo_paths = sorted(seo_paths)
    blog_pairs = []
    for slug in posts_exact[:8]:
        prod_path = sorted(prod_posts[slug], key=len)[0]
        blog_pairs.append((prod_path, stage_posts[slug]))
    print(f"seo compare pages={len(seo_paths)} blog_pairs={len(blog_pairs)}", flush=True)
    seo_rows = []
    with ThreadPoolExecutor(max_workers=WORKERS) as pool:
        futures = [pool.submit(compare_seo, path) for path in seo_paths]
        pair_futures = [pool.submit(compare_blog_pair, prod_path, stage_path) for prod_path, stage_path in blog_pairs]
        total_seo = len(futures) + len(pair_futures)
        for done, future in enumerate(as_completed(list(futures) + list(pair_futures)), 1):
            seo_rows.append(future.result())
            if done % 25 == 0 or done == total_seo:
                bad = sum(1 for row in seo_rows if row["issues"])
                print(f"seo={done} with_issues={bad}", flush=True)
    seo_rows.sort(key=lambda row: row["path"])
    findings = [row for row in seo_rows if row["issues"]]
    by_issue: dict[str, int] = {}
    for row in findings:
        for issue in row["issues"]:
            by_issue[issue] = by_issue.get(issue, 0) + 1

    stage_robots_status, stage_robots, _ = get(STAGE + "/robots.txt", limit=20_000)
    prod_robots_status, prod_robots, _ = get(PROD + "/robots.txt", limit=20_000)

    # Compact SEO examples: first 8 of each issue type.
    examples: dict[str, list[dict[str, str]]] = defaultdict(list)
    for row in findings:
        for issue in row["issues"]:
            if len(examples[issue]) >= 8:
                continue
            prod = row["prod"]
            stage = row["stage"]
            examples[issue].append(
                {
                    "path": row["path"],
                    "prod_status": str(prod["status"]),
                    "stage_status": str(stage["status"]),
                    "prod_title": str(prod["title"])[:160],
                    "stage_title": str(stage["title"])[:160],
                    "prod_description": str(prod["description"])[:220],
                    "stage_description": str(stage["description"])[:220],
                    "prod_canonical": str(prod["canonical"])[:180],
                    "stage_canonical": str(stage["canonical"])[:180],
                    "prod_robots": str(prod["robots"])[:80],
                    "stage_robots": str(stage["robots"])[:80],
                    "stage_x_robots": str(stage["x_robots"])[:80],
                    "prod_h1": str(prod["h1"])[:140],
                    "stage_h1": str(stage["h1"])[:140],
                }
            )

    matched = len(seo_rows) - len(findings)
    report = {
        "prod_urls": len(prod_paths),
        "stage_urls": len(stage_paths),
        "shared_sitemap_urls": len(shared),
        "missing_from_stage_sitemap": len(missing),
        "http_absent_on_stage": len(absent_rows),
        "http_redirect_on_stage": len(redirect_rows),
        "status_histogram": dict(status_hist),
        "x_robots_histogram": dict(robots_hist),
        "extra_on_stage": extra,
        "prefixes_missing_from_sitemap": len(by_prefix),
        "prefixes_with_any_http_miss": sum(1 for row in prefix_report if row["http_absent"]),
        "absent": absent_rows,
        "redirected": redirect_rows,
        "prod_sitemap_errors": prod_errors,
        "stage_sitemap_errors": stage_errors,
        "prod_robots": {"status": prod_robots_status, "body": prod_robots[:1500]},
        "stage_robots": {"status": stage_robots_status, "body": stage_robots[:1500]},
        "prefix_report": prefix_report,
        "seo_checked": len(seo_rows),
        "seo_exact_match": matched,
        "seo_with_issues": len(findings),
        "seo_by_issue": by_issue,
        "seo_examples": examples,
        "shared_paths": shared,
        "blog_posts": {
            "production_location_urls": sum(len(paths) for paths in prod_posts.values()),
            "production_unique_slugs": len(prod_posts),
            "staging_posts": len(stage_posts),
            "exact_slug_matches": posts_exact,
            "slugs_only_on_production": posts_only_prod,
            "slugs_only_on_staging": posts_only_stage,
        },
    }
    out = ROOT / "tools" / "prod-staging-report.json"
    out.write_text(json.dumps(report, indent=2), encoding="utf-8")
    absent_file = ROOT / "tools" / "prod-staging-absent-urls.txt"
    absent_file.write_text("\n".join(PROD + str(row["path"]) for row in absent_rows) + ("\n" if absent_rows else ""), encoding="utf-8")
    print(
        f"sitemap_gap={len(missing)} http_absent={len(absent_rows)} redirects={len(redirect_rows)} statuses={dict(status_hist)} seo_issues={len(findings)} {by_issue}",
        flush=True,
    )
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
