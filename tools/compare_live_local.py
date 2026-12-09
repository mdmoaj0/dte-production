#!/usr/bin/env python3
"""Compare rendered localhost pages with https://dogtrainingelite.com.

Writes tools/live-parity-report.json. Does not change either site.
Staging noindex and localhost canonical hosts are expected and are not failures.
"""

from __future__ import annotations

import json
import re
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from html import unescape
from pathlib import Path
from urllib.parse import urlparse

ROOT = Path(__file__).resolve().parents[1]
LOCAL = "http://127.0.0.1"
LIVE = "https://dogtrainingelite.com"
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36"
WORKERS = 4
TIMEOUT = 35

REDIRECTS = [
    "/nm",
    "/new-mexico",
    "/new-mexico/blog",
    "/austintx",
    "/chicagoland",
    "/chitown",
    "/hillcountry",
    "/southie",
    "/north-boston",
    "/greater-cleveland",
    "/northeast-ohio",
    "/greater-philadelphia",
    "/west-philadelphia",
    "/orlando-fl",
    "/north-orlando",
    "/suncoast",
    "/greater-tampa-south-hillsborough",
    "/north-east-houston",
    "/south-houston",
    "/west-houston",
]

PROBES = [
    "/",
    "/samaspur",
    "/this-page-does-not-exist",
    "/404",
    "/phoenix/not-a-real-page",
    "/fort-wayne/not-a-real-page",
    "/blog",
    "/blog?p=2",
    "/blog?p=11",
    "/blog?post=how-service-dogs-help-children-with-autism",
    "/blog?post=this-article-does-not-exist",
    "/fort-wayne/blog",
    "/fort-wayne/blog?p=2",
    "/fort-wayne/blog?post=how-service-dogs-improve-the-lives-of-children-with-autism",
    "/contact",
    "/get-started",
    "/training",
    "/training/puppy",
    "/training/obedience",
    "/training/service-dog",
    "/about",
    "/about/gallery",
    "/about/reviews",
    "/locations",
    "/pricing",
    "/albuquerque",
    "/austin",
    "/chicago",
    "/denver",
    "/denver/cities-we-serve",
    "/denver/cities-we-serve/boulder",
    "/montgomery-county/cities-we-serve",
]

SAMPLE_SLUGS = [
    "phoenix",
    "denver",
    "austin",
    "chicago",
    "fort-wayne",
    "albuquerque",
    "montgomery-county",
    "annapolis",
    "boston",
    "houston",
    "orlando",
    "tampa",
    "minneapolis",
    "mesa",
    "madison",
]


class StopRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):  # noqa: ANN001
        return None


OPENER = urllib.request.build_opener(StopRedirect)


def clean(value: str) -> str:
    text = unescape(value or "")
    text = text.replace("\ufeff", "").replace("\u00a0", " ")
    text = text.replace("–", "-").replace("—", "-")
    text = re.sub(r"<[^>]+>", " ", text)
    return re.sub(r"\s+", " ", text).strip()


def tag_texts(html: str, tag: str, limit: int = 8) -> list[str]:
    found = []
    for raw in re.findall(rf"<{tag}\b[^>]*>(.*?)</{tag}>", html, re.I | re.S):
        text = clean(raw)
        if text and text not in found:
            found.append(text)
        if len(found) >= limit:
            break
    return found


def canonical_path(html: str) -> str:
    match = re.search(r"<link\b[^>]*rel=[\"']canonical[\"'][^>]*>", html, re.I)
    if not match:
        match = re.search(r"<link\b[^>]*href=[\"'][^\"']+[\"'][^>]*rel=[\"']canonical[\"'][^>]*>", html, re.I)
    if not match:
        return ""
    href = re.search(r"\bhref=[\"'](.*?)[\"']", match.group(0), re.I)
    if not href:
        return ""
    parsed = urlparse(unescape(href.group(1)))
    path = parsed.path or "/"
    if path != "/" and path.endswith("/"):
        path = path.rstrip("/")
    query = parsed.query
    if query:
        kept = [part for part in query.split("&") if part.startswith("post=")]
        if kept:
            path += "?" + "&".join(kept)
    return path


def fetch(origin: str, path: str) -> dict[str, object]:
    result = fetch_once(origin, path)
    if result["status"] == 0:
        result = fetch_once(origin, path)
    return result


def fetch_once(origin: str, path: str) -> dict[str, object]:
    url = origin + path
    request = urllib.request.Request(url, headers={"User-Agent": UA})
    try:
        with OPENER.open(request, timeout=TIMEOUT) as response:
            status = response.status
            headers = {key.lower(): value for key, value in response.headers.items()}
            body = response.read(1_500_000)
    except urllib.error.HTTPError as error:
        status = error.code
        headers = {key.lower(): value for key, value in (error.headers.items() if error.headers else [])}
        body = error.read(1_500_000) if error.fp else b""
    except Exception as error:  # noqa: BLE001
        return {"status": 0, "error": str(error), "title": "", "h1": "", "h2": [], "canonical": "", "location": "", "empty_src": 0, "robots": ""}

    html = body.decode("utf-8", "replace")
    titles = tag_texts(html, "title", 1)
    h1 = tag_texts(html, "h1", 1)
    location = headers.get("location", "")
    loc_path = ""
    if location:
        parsed = urlparse(location)
        loc_path = parsed.path or location
        if loc_path != "/" and str(loc_path).endswith("/"):
            loc_path = str(loc_path).rstrip("/")
        if parsed.query:
            kept = [part for part in parsed.query.split("&") if part.startswith("post=") or part.startswith("p=")]
            if kept:
                loc_path += "?" + "&".join(kept)
    robots = ""
    robot_tag = re.search(r"<meta\b[^>]*name=[\"']robots[\"'][^>]*>", html, re.I)
    if robot_tag:
        content = re.search(r"\bcontent=[\"'](.*?)[\"']", robot_tag.group(0), re.I)
        robots = content.group(1) if content else ""
    return {
        "status": status,
        "title": titles[0] if titles else "",
        "h1": h1[0] if h1 else "",
        "h2": tag_texts(html, "h2", 6),
        "canonical": canonical_path(html),
        "location": loc_path,
        "empty_src": len(re.findall(r"<img\b[^>]*\ssrc=\"\"", html, re.I)),
        "robots": robots,
        "x_robots": headers.get("x-robots-tag", ""),
        "is_404_copy": "404. Page Not Found" in html or "Page not found" in (titles[0] if titles else ""),
    }


def load_paths() -> list[str]:
    paths: list[str] = []
    seen: set[str] = set()

    def add(path: str) -> None:
        if not path:
            return
        if not path.startswith("/"):
            path = "/" + path
        if path != "/" and path.endswith("/") and "?" not in path:
            path = path.rstrip("/")
        if path not in seen:
            seen.add(path)
            paths.append(path)

    for path in PROBES + REDIRECTS:
        add(path)

    sitemap = ""
    sitemap_request = urllib.request.Request(LOCAL + "/sitemap.xml", headers={"User-Agent": UA})
    for _attempt in range(3):
        try:
            with urllib.request.urlopen(sitemap_request, timeout=90) as response:
                sitemap = response.read().decode("utf-8", "replace")
            break
        except Exception as error:  # noqa: BLE001
            print(f"sitemap attempt failed: {error}", flush=True)
            sitemap = ""
    for loc in re.findall(r"<loc>(.*?)</loc>", sitemap):
        parsed = urlparse(unescape(loc))
        add((parsed.path or "/") + (("?" + parsed.query) if parsed.query else ""))

    routes = json.loads((ROOT / "tools" / "routes.json").read_text(encoding="utf-8"))
    slugs = []
    for location in routes["locations"]:
        slug = location.get("public") or ""
        if slug and slug not in slugs:
            slugs.append(slug)
    for slug in slugs:
        add(f"/{slug}")
        add(f"/{slug}/blog")
    for slug in SAMPLE_SLUGS:
        for suffix in ("training", "about", "contact", "cities-we-serve"):
            add(f"/{slug}/{suffix}")
    return paths


def article_paths(archive_rows: list[dict[str, object]]) -> list[str]:
    extra = []
    for row in archive_rows:
        path = str(row["path"])
        if not path.endswith("/blog") and path != "/blog":
            continue
        live = row["live"]
        if not isinstance(live, dict) or live.get("status") not in (200, 404):
            continue
        # Article links are collected from the local body on a second pass below.
    return extra


def compare(path: str) -> dict[str, object]:
    local = fetch(LOCAL, path)
    live = fetch(LIVE, path)
    issues: list[str] = []
    if local["status"] == 0 or live["status"] == 0:
        issues.append("fetch_failed")
    elif local["status"] != live["status"]:
        issues.append("status")
    if local["status"] in (301, 302, 303, 307, 308) or live["status"] in (301, 302, 303, 307, 308):
        if local.get("location") != live.get("location"):
            issues.append("redirect")
    elif local["status"] == 200 and live["status"] == 200:
        if local["title"] and live["title"] and local["title"] != live["title"]:
            issues.append("title")
        if local["h1"] and live["h1"] and local["h1"] != live["h1"]:
            issues.append("heading")
        local_h2 = set(local["h2"])
        live_h2 = set(live["h2"])
        if len(local_h2) >= 2 and len(live_h2) >= 2:
            overlap = len(local_h2 & live_h2)
            total = max(len(local_h2), len(live_h2))
            if total and overlap / total < 0.5:
                issues.append("sections")
        if local["canonical"] and live["canonical"] and local["canonical"] != live["canonical"]:
            issues.append("canonical_path")
        if int(local["empty_src"]) > int(live["empty_src"]):
            issues.append("empty_image")
    elif local["status"] == 404 and live["status"] == 404:
        if bool(local["is_404_copy"]) != bool(live["is_404_copy"]):
            issues.append("404_template")
        elif local["title"] and live["title"] and local["title"] != live["title"]:
            issues.append("title")
        elif local["h1"] and live["h1"] and local["h1"] != live["h1"]:
            issues.append("heading")
    return {"path": path, "local": local, "live": live, "issues": issues}


def main() -> int:
    paths = load_paths()
    print(f"paths={len(paths)}", flush=True)
    rows = []
    with ThreadPoolExecutor(max_workers=WORKERS) as pool:
        futures = [pool.submit(compare, path) for path in paths]
        for done, future in enumerate(as_completed(futures), 1):
            rows.append(future.result())
            if done % 25 == 0 or done == len(paths):
                bad = sum(1 for row in rows if row["issues"])
                print(f"checked={done} mismatches={bad}", flush=True)
    rows.sort(key=lambda row: row["path"])
    findings = [row for row in rows if row["issues"]]
    by_issue: dict[str, int] = {}
    for row in findings:
        for issue in row["issues"]:
            by_issue[issue] = by_issue.get(issue, 0) + 1
    report = {
        "checked": len(rows),
        "mismatches": len(findings),
        "by_issue": by_issue,
        "findings": findings,
    }
    out = ROOT / "tools" / "live-parity-report.json"
    out.write_text(json.dumps(report, indent=2), encoding="utf-8")
    print(f"mismatches={len(findings)} issues={by_issue}", flush=True)
    for row in findings[:60]:
        local = row["local"]
        live = row["live"]
        print(
            f"{','.join(row['issues'])} {row['path']} local={local['status']} {local['title'][:70]} | live={live['status']} {live['title'][:70]}",
            flush=True,
        )
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
