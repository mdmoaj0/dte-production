#!/usr/bin/env python3
"""Audit the local Dog Training Elite site for routes, blog pages, and assets.

Reads rendered localhost HTML. Exits 1 when a confirmed critical failure remains.
Third-party hosts are warnings. This does not change the live website.
"""

from __future__ import annotations

import json
import re
import subprocess
import sys
import threading
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urljoin, urlparse

ROOT = Path(__file__).resolve().parents[1]
ORIGIN = "http://127.0.0.1"
HOSTS = {"127.0.0.1", "localhost"}
WORKERS = 6
TIMEOUT = 90
ASSET_TYPES = {
    "css",
    "js",
    "font",
    "image",
    "icon",
    "video",
    "other",
}
THIRD_PARTY_HINTS = (
    "facebook.com",
    "facebook.net",
    "google.com",
    "googleapis.com",
    "gstatic.com",
    "googletagmanager.com",
    "google-analytics.com",
    "doubleclick.net",
    "linkedin.com",
    "fontawesome.com",
    "jsdelivr.net",
    "youtube.com",
    "ytimg.com",
    "apigateway.co",
    "cdnstyles.com",
    "tctm.co",
    "broadly.com",
    "brandcdn.com",
    "cookielaw.org",
    "onetrust.com",
)

ASSET_PAGES = [
    "/",
    "/contact",
    "/get-started",
    "/training",
    "/training/puppy",
    "/training/obedience",
    "/about",
    "/about/gallery",
    "/blog",
    "/blog?p=2",
    "/albuquerque",
    "/austin",
    "/chicago",
    "/fort-wayne",
    "/denver",
    "/denver/cities-we-serve",
    "/denver/cities-we-serve/boulder",
    "/fort-wayne/blog",
    "/fort-wayne/blog?post=how-service-dogs-improve-the-lives-of-children-with-autism",
    "/blog?post=how-service-dogs-help-children-with-autism",
]

REDIRECTS = {
    "/nm": "/albuquerque",
    "/new-mexico": "/albuquerque",
    "/austintx": "/austin",
    "/chicagoland": "/chicago",
}

CANONICAL_PAGES = [
    "/",
    "/albuquerque",
    "/denver/cities-we-serve/boulder",
    "/fort-wayne/blog",
    "/fort-wayne/blog?post=how-service-dogs-improve-the-lives-of-children-with-autism",
]


class Collector(HTMLParser):
    def __init__(self) -> None:
        super().__init__(convert_charrefs=True)
        self.imgs: list[dict[str, str]] = []
        self.sources: list[dict[str, str]] = []
        self.links: list[dict[str, str]] = []
        self.scripts: list[dict[str, str]] = []
        self.title = ""
        self._in_title = False
        self._title_parts: list[str] = []

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        data = {key: value or "" for key, value in attrs}
        if tag == "img":
            self.imgs.append(data)
        elif tag == "source":
            self.sources.append(data)
        elif tag == "link":
            self.links.append(data)
        elif tag == "script":
            self.scripts.append(data)
        elif tag == "title":
            self._in_title = True
            self._title_parts = []

    def handle_endtag(self, tag: str) -> None:
        if tag == "title" and self._in_title:
            self.title = re.sub(r"\s+", " ", "".join(self._title_parts)).strip()
            self._in_title = False

    def handle_data(self, data: str) -> None:
        if self._in_title:
            self._title_parts.append(data)


def fetch(url: str, method: str = "GET") -> tuple[int, str, dict[str, str], bytes]:
    status, final, headers, body = fetch_once(url, method)
    if status == 0:
        status, final, headers, body = fetch_once(url, method)
    return status, final, headers, body


def fetch_once(url: str, method: str = "GET") -> tuple[int, str, dict[str, str], bytes]:
    request = urllib.request.Request(url, method=method, headers={"User-Agent": "dte-local-audit"})
    try:
        with urllib.request.urlopen(request, timeout=TIMEOUT) as response:
            body = b"" if method == "HEAD" else response.read()
            headers = {key.lower(): value for key, value in response.headers.items()}
            return response.status, response.geturl(), headers, body
    except urllib.error.HTTPError as error:
        headers = {key.lower(): value for key, value in (error.headers.items() if error.headers else [])}
        body = error.read() if method != "HEAD" else b""
        return error.code, url, headers, body
    except Exception as error:  # noqa: BLE001 - audit should record the failure
        return 0, url, {}, str(error).encode("utf-8", "replace")


def fetch_nofollow(url: str) -> tuple[int, str, dict[str, str]]:
    class StopRedirect(urllib.request.HTTPErrorProcessor):
        def http_response(self, request, response):  # noqa: ANN001
            return response

        https_response = http_response

    opener = urllib.request.build_opener(StopRedirect)
    request = urllib.request.Request(url, method="GET", headers={"User-Agent": "dte-local-audit"})
    try:
        with opener.open(request, timeout=TIMEOUT) as response:
            headers = {key.lower(): value for key, value in response.headers.items()}
            return response.status, response.geturl(), headers
    except Exception as error:  # noqa: BLE001
        return 0, url, {"error": str(error)}


def abs_url(raw: str, page: str) -> str:
    raw = (raw or "").strip().replace("&amp;", "&")
    if not raw or raw.startswith(("data:", "javascript:", "mailto:", "tel:", "#")):
        return ""
    if raw.startswith("//"):
        raw = "http:" + raw
    return urljoin(page, raw)


def unique_keep(items: list[str]) -> list[str]:
    seen: set[str] = set()
    out: list[str] = []
    for item in items:
        if item and item not in seen:
            seen.add(item)
            out.append(item)
    return out


def post_slugs(html: str) -> list[str]:
    return unique_keep(re.findall(r"[?&]post=([a-z0-9-]{1,200})", html))


def meta_content(html: str, name: str) -> str:
    match = re.search(
        rf'<meta\b[^>]*(?:name|property)=["\']{re.escape(name)}["\'][^>]*>',
        html,
        re.I,
    )
    if not match:
        return ""
    content = re.search(r'\bcontent=["\'](.*?)["\']', match.group(0), re.I)
    return content.group(1) if content else ""


def canonical_href(html: str) -> str:
    match = re.search(r'<link\b[^>]*rel=["\']canonical["\'][^>]*>', html, re.I)
    if not match:
        return ""
    href = re.search(r'\bhref=["\'](.*?)["\']', match.group(0), re.I)
    return href.group(1) if href else ""


def parse_html(html: str) -> Collector:
    parser = Collector()
    parser.feed(html)
    parser.close()
    return parser


def empty_images(parser: Collector) -> list[str]:
    broken: list[str] = []
    for image in parser.imgs:
        src = (image.get("src") or "").strip()
        lazy = (image.get("nitro-lazy-src") or image.get("data-src") or "").strip()
        if src == "" and lazy == "":
            broken.append(image.get("alt", "")[:80] or "(no alt)")
        elif src.startswith("data:") and lazy == "":
            broken.append("data-without-lazy:" + (image.get("alt") or "")[:60])
    return broken


def image_urls(parser: Collector, page: str) -> list[str]:
    urls: list[str] = []
    for node in parser.imgs + parser.sources:
        for key in ("src", "nitro-lazy-src", "data-src"):
            urls.append(abs_url(node.get(key, ""), page))
        for key in ("srcset", "nitro-lazy-srcset", "data-srcset"):
            raw = node.get(key) or ""
            if raw.strip().startswith("data:"):
                continue
            for part in raw.split(","):
                bit = part.strip().split(" ")[0] if part.strip() else ""
                urls.append(abs_url(bit, page))
    return unique_keep(urls)


def asset_kind(url: str) -> str:
    path = urlparse(url).path.lower()
    if path.endswith(".css"):
        return "css"
    if path.endswith(".js"):
        return "js"
    if path.endswith((".woff2", ".woff", ".ttf", ".otf", ".eot")):
        return "font"
    if path.endswith((".png", ".jpg", ".jpeg", ".webp", ".gif", ".svg", ".ico", ".avif")):
        return "image"
    return "other"


def is_third_party(url: str) -> bool:
    host = urlparse(url).netloc.lower()
    if host in HOSTS or host.endswith(".localhost"):
        return False
    return any(hint in host for hint in THIRD_PARTY_HINTS) or "supabase.co" not in host and host not in HOSTS


def is_local(url: str) -> bool:
    return urlparse(url).netloc.lower() in HOSTS


def looks_like_html(body: bytes, content_type: str) -> bool:
    if "text/html" in content_type.lower():
        return True
    sample = body[:80].lstrip().lower()
    return sample.startswith(b"<!doctype") or sample.startswith(b"<html")


ASSET_CACHE: dict[str, dict[str, object]] = {}
ASSET_LOCK = threading.Lock()


def check_asset(url: str) -> dict[str, object]:
    with ASSET_LOCK:
        cached = ASSET_CACHE.get(url)
    if cached:
        return cached

    status, final, headers, body = fetch(url, "HEAD")
    content_type = headers.get("content-type", "")
    length = headers.get("content-length", "")
    if status in (0, 405, 501) or (status == 200 and not content_type):
        status, final, headers, body = fetch(url, "GET")
        content_type = headers.get("content-type", "")
        length = str(len(body))
    html_body = "text/html" in content_type.lower() or looks_like_html(body, content_type)
    size = int(length) if str(length).isdigit() else len(body)
    kind = asset_kind(url)
    useful = any(token in content_type.lower() for token in ("image/", "text/css", "javascript", "font/", "image/svg"))
    ok = status == 200 and not html_body and (useful or size > 0)
    result = {
        "url": url,
        "status": status,
        "type": content_type.split(";")[0],
        "bytes": size,
        "kind": kind,
        "ok": ok,
        "html": html_body,
        "final": final,
        "third_party": is_third_party(url),
        "local": is_local(url),
        "supabase": "supabase.co" in urlparse(url).netloc.lower(),
    }
    with ASSET_LOCK:
        ASSET_CACHE[url] = result
    return result


def css_urls(css: str, base: str) -> list[str]:
    found: list[str] = []
    for match in re.findall(r"url\(\s*([\"']?)(.*?)\1\s*\)", css, re.I):
        found.append(abs_url(match[1], base))
    return unique_keep(found)


def load_locations() -> list[dict[str, str]]:
    path = ROOT / "tools" / "routes.json"
    script = ROOT / "tools" / "dump_blog_routes.php"
    try:
        subprocess.check_call(["php", str(script)], cwd=ROOT)
    except (OSError, subprocess.CalledProcessError):
        if not path.is_file():
            raise
    data = json.loads(path.read_text(encoding="utf-8"))
    return data["locations"]


def audit_blogs(locations: list[dict[str, str]]) -> dict[str, object]:
    public = []
    seen: set[str] = set()
    for location in locations:
        slug = location["public"]
        if slug and slug not in seen:
            seen.add(slug)
            public.append(location)

    def archive_job(location: dict[str, str]) -> dict[str, object]:
        slug = location["public"]
        url = f"{ORIGIN}/{slug}/blog"
        status, final, headers, body = fetch(url)
        html = body.decode("utf-8", "replace")
        parser = parse_html(html)
        slugs = post_slugs(html)
        archive = 'id="blog-posts"' in html and "wi-blog-long-post" not in html
        return {
            "location": location["city"] or location["name"] or slug,
            "slug": slug,
            "stored": location["stored"],
            "url": f"/{slug}/blog",
            "status": status,
            "final": urlparse(final).path + (("?" + urlparse(final).query) if urlparse(final).query else ""),
            "title": parser.title,
            "archive": archive,
            "canonical": canonical_href(html),
            "robots": meta_content(html, "robots"),
            "x_robots": headers.get("x-robots-tag", ""),
            "posts": slugs,
            "empty_images": empty_images(parser),
            "pagination": len(re.findall(r"[?&]p=\d+", html)),
        }

    rows = []
    with ThreadPoolExecutor(max_workers=WORKERS) as pool:
        futures = [pool.submit(archive_job, location) for location in public]
        for future in as_completed(futures):
            rows.append(future.result())
    rows.sort(key=lambda row: row["slug"])

    national_status, _, national_headers, national_body = fetch(f"{ORIGIN}/blog")
    national_html = national_body.decode("utf-8", "replace")
    national_parser = parse_html(national_html)
    national_posts = post_slugs(national_html)
    rows.insert(
        0,
        {
            "location": "National",
            "slug": "",
            "stored": "",
            "url": "/blog",
            "status": national_status,
            "final": "/blog",
            "title": national_parser.title,
            "archive": 'id="blog-posts"' in national_html,
            "canonical": canonical_href(national_html),
            "robots": meta_content(national_html, "robots"),
            "x_robots": national_headers.get("x-robots-tag", ""),
            "posts": national_posts,
            "empty_images": empty_images(national_parser),
            "pagination": len(re.findall(r"[?&]p=\d+", national_html)),
        },
    )

    article_jobs: list[tuple[str, str, str]] = []
    for row in rows:
        posts = row["posts"]
        if not posts:
            continue
        preferred = next((slug for slug in posts if "service-dog" in slug and "autism" in slug), posts[0])
        base = "/blog" if row["slug"] == "" else f"/{row['slug']}/blog"
        article_jobs.append((row["location"], row["slug"], f"{base}?post={preferred}"))

    def article_job(item: tuple[str, str, str]) -> dict[str, object]:
        location, slug, path = item
        status, final, headers, body = fetch(ORIGIN + path)
        html = body.decode("utf-8", "replace")
        parser = parse_html(html)
        final_path = urlparse(final).path
        final_query = urlparse(final).query
        single = "wi-blog-long-post" in html
        h3 = re.search(r"<h3\b[^>]*>(.*?)</h3>", html, re.I | re.S)
        heading = re.sub(r"\s+", " ", re.sub(r"<[^>]+>", "", h3.group(1))).strip() if h3 else ""
        content_imgs = []
        if single:
            chunk = html.split("wi-blog-long-post", 1)[1][:80000]
            content_imgs = unique_keep(
                abs_url(src, ORIGIN + path)
                for src in re.findall(r'<img\b[^>]*\bsrc=["\']([^"\']+)["\']', chunk, re.I)
            )
            content_imgs = [url for url in content_imgs if url and not url.startswith("data:")]
        checked = []
        broken = []
        for url in content_imgs[:8]:
            if not (is_local(url) or "supabase.co" in url):
                continue
            result = check_asset(url)
            checked.append(result)
            if not result["ok"]:
                broken.append(result)
        return {
            "location": location,
            "slug": slug,
            "url": path,
            "status": status,
            "final": final_path + (("?" + final_query) if final_query else ""),
            "single": single,
            "title": parser.title,
            "heading": heading[:180],
            "canonical": canonical_href(html),
            "robots": meta_content(html, "robots"),
            "x_robots": headers.get("x-robots-tag", ""),
            "empty_images": empty_images(parser),
            "content_images": len(content_imgs),
            "broken_images": [{"status": item["status"], "url": item["url"]} for item in broken],
        }

    articles = []
    with ThreadPoolExecutor(max_workers=WORKERS) as pool:
        futures = [pool.submit(article_job, item) for item in article_jobs]
        for future in as_completed(futures):
            articles.append(future.result())
    articles.sort(key=lambda row: row["url"])

    discovered = 0
    for row in rows:
        discovered += len(row["posts"])

    page_two = {}
    for path in ("/blog?p=2", "/blog?p=11", "/fort-wayne/blog?p=2", "/austin/blog?p=2"):
        status, _, _, body = fetch(ORIGIN + path)
        html = body.decode("utf-8", "replace")
        parser = parse_html(html)
        page_two[path] = {
            "status": status,
            "title": parser.title,
            "posts": post_slugs(html)[:4],
            "canonical": canonical_href(html),
        }

    return {
        "location_records": len(locations),
        "unique_public_archives": len(public),
        "archives": rows,
        "articles": articles,
        "article_links_discovered": discovered,
        "articles_fetched": len(articles),
        "pagination": page_two,
    }


def audit_assets() -> dict[str, object]:
    page_assets: dict[str, list[str]] = {}
    homepage_empty: list[str] = []
    css_documents: list[tuple[str, str]] = []

    def page_job(path: str) -> tuple[str, list[str], list[str], list[tuple[str, str]]]:
        status, _, _, body = fetch(ORIGIN + path)
        html = body.decode("utf-8", "replace")
        parser = parse_html(html)
        urls: list[str] = []
        urls.extend(image_urls(parser, ORIGIN + path))
        for link in parser.links:
            rel = (link.get("rel") or "").lower()
            if "stylesheet" in rel or link.get("as") == "font":
                urls.append(abs_url(link.get("href", ""), ORIGIN + path))
        for script in parser.scripts:
            urls.append(abs_url(script.get("src", ""), ORIGIN + path))
        css_blobs: list[tuple[str, str]] = []
        for url in urls:
            if asset_kind(url) == "css" and is_local(url):
                css_status, _, _, css_body = fetch(url)
                if css_status == 200:
                    css_blobs.append((url, css_body.decode("utf-8", "replace")))
        empty = empty_images(parser) if path == "/" else []
        return path, unique_keep([url for url in urls if url]), empty, css_blobs if status else []

    with ThreadPoolExecutor(max_workers=WORKERS) as pool:
        futures = [pool.submit(page_job, path) for path in ASSET_PAGES]
        for future in as_completed(futures):
            path, urls, empty, css_blobs = future.result()
            page_assets[path] = urls
            if path == "/":
                homepage_empty = empty
            css_documents.extend(css_blobs)

    referenced = unique_keep([url for urls in page_assets.values() for url in urls])
    for css_url, css in css_documents:
        for nested in css_urls(css, css_url):
            if nested not in referenced:
                referenced.append(nested)

    results = []
    with ThreadPoolExecutor(max_workers=WORKERS) as pool:
        futures = {pool.submit(check_asset, url): url for url in referenced if is_local(url) or "supabase.co" in url}
        for future in as_completed(futures):
            results.append(future.result())

    local_results = [item for item in results if item["local"] or item["supabase"]]
    broken = [item for item in local_results if not item["ok"]]
    ok = [item for item in local_results if item["ok"]]
    return {
        "pages": ASSET_PAGES,
        "references": len(referenced),
        "checked": len(local_results),
        "ok": len(ok),
        "broken": broken,
        "homepage_empty_images": homepage_empty,
        "third_party_unchecked": sum(1 for url in referenced if is_third_party(url) and "supabase.co" not in url),
    }


def audit_redirects_and_seo() -> dict[str, object]:
    redirects = []
    for source, expected in REDIRECTS.items():
        status, _, headers = fetch_nofollow(ORIGIN + source)
        location = headers.get("location", "")
        parsed = urlparse(location)
        redirects.append(
            {
                "source": source,
                "status": status,
                "location": parsed.path or location,
                "expected": expected,
                "ok": status == 301 and (parsed.path or location).rstrip("/") == expected,
            }
        )
    destinations = []
    for path in ("/albuquerque", "/austin", "/chicago"):
        status, _, headers, body = fetch(ORIGIN + path)
        html = body.decode("utf-8", "replace")
        destinations.append(
            {
                "path": path,
                "status": status,
                "canonical": canonical_href(html),
                "robots": meta_content(html, "robots"),
                "x_robots": headers.get("x-robots-tag", ""),
            }
        )
    canonicals = []
    for path in CANONICAL_PAGES:
        status, _, headers, body = fetch(ORIGIN + path)
        html = body.decode("utf-8", "replace")
        href = canonical_href(html)
        host = urlparse(href).netloc.lower()
        path_part = urlparse(href).path or "/"
        query = urlparse(href).query
        expected_path = path.split("?", 1)[0]
        canonicals.append(
            {
                "page": path,
                "status": status,
                "canonical": href,
                "robots": meta_content(html, "robots"),
                "x_robots": headers.get("x-robots-tag", ""),
                "local_host": host in HOSTS,
                "path_ok": path_part.rstrip("/") == expected_path.rstrip("/") or (expected_path == "/" and path_part == "/"),
                "keeps_post": "post=" not in path or "post=" in query,
            }
        )
    robots_status, _, robots_headers, robots_body = fetch(f"{ORIGIN}/robots.txt")
    robots_text = robots_body.decode("utf-8", "replace")
    sitemap_status, _, _, sitemap_body = fetch(f"{ORIGIN}/sitemap.xml")
    sitemap_text = sitemap_body.decode("utf-8", "replace")
    locs = re.findall(r"<loc>(.*?)</loc>", sitemap_text)
    return {
        "redirects": redirects,
        "destinations": destinations,
        "canonicals": canonicals,
        "robots": {
            "status": robots_status,
            "body": robots_text.strip(),
            "x_robots": robots_headers.get("x-robots-tag", ""),
            "disallow": "Disallow: /" in robots_text,
        },
        "sitemap": {
            "status": sitemap_status,
            "count": len(locs),
            "xml": sitemap_text.lstrip().startswith("<?xml") or sitemap_text.lstrip().startswith("<urlset"),
            "localhost": [loc for loc in locs if "localhost" in loc or "127.0.0.1" in loc],
            "legacy": [loc for loc in locs if re.search(r"/(nm|new-mexico|austintx|chicagoland)(/|$)", loc)],
            "sample": locs[:5],
        },
    }


REFERENCE_ASSET_GAPS = (
    "leaflet/images/layers.png",
    "leaflet/images/layers-2x.png",
    "leaflet/images/marker-icon.png",
    "leaflet/images/marker-shadow.png",
)


def is_reference_gap(url: str) -> bool:
    lowered = url.lower()
    return any(gap in lowered for gap in REFERENCE_ASSET_GAPS)


def critical_failures(report: dict[str, object]) -> list[str]:
    failures: list[str] = []
    blogs = report["blogs"]
    for row in blogs["archives"]:
        if row["status"] != 200 or not row["archive"]:
            failures.append(f"archive {row['url']} status={row['status']} archive={row['archive']}")
        if row["empty_images"]:
            failures.append(f"archive {row['url']} empty images {row['empty_images'][:3]}")
        if row["canonical"] and urlparse(row["canonical"]).netloc.lower() not in HOSTS:
            failures.append(f"archive {row['url']} canonical {row['canonical']}")
    for row in blogs["articles"]:
        if not row["single"] or row["status"] != 200:
            failures.append(f"article {row['url']} status={row['status']} single={row['single']} final={row['final']}")
        if row["empty_images"]:
            failures.append(f"article {row['url']} empty images")
        if row["broken_images"]:
            failures.append(f"article {row['url']} broken {row['broken_images'][:2]}")
        if "post=" in row["url"] and not row["canonical"].endswith(row["url"].split("/")[-1]) and "post=" not in row["canonical"]:
            failures.append(f"article {row['url']} canonical {row['canonical']}")
    page_one = next(row for row in blogs["archives"] if row["url"] == "/blog")
    page_two = blogs["pagination"]["/blog?p=2"]
    if page_two["posts"][:4] == page_one["posts"][:4]:
        failures.append("national /blog?p=2 repeats page 1")
    if "Page 2" not in page_two["title"]:
        failures.append("national /blog?p=2 title missing Page 2")
    if blogs["pagination"]["/blog?p=11"]["posts"][:4] != page_one["posts"][:4]:
        failures.append("national /blog?p=11 did not fall back like the live site")
    fw = blogs["pagination"]["/fort-wayne/blog?p=2"]
    if "Page 2" not in fw["title"]:
        failures.append("fort wayne page 2 title missing Page 2")
    assets = report["assets"]
    if assets["homepage_empty_images"]:
        failures.append(f"homepage empty images {assets['homepage_empty_images']}")
    warnings = []
    for item in assets["broken"]:
        if is_reference_gap(str(item["url"])):
            warnings.append(f"reference-gap {item['status']} {item['url']}")
            continue
        failures.append(f"asset {item['status']} {item['url']}")
    report["asset_warnings"] = warnings
    seo = report["seo"]
    for row in seo["redirects"]:
        if not row["ok"]:
            failures.append(f"redirect {row['source']} -> {row['location']} status={row['status']}")
    for row in seo["destinations"]:
        if row["status"] != 200:
            failures.append(f"destination {row['path']} status={row['status']}")
    for row in seo["canonicals"]:
        if not row["local_host"] or not row["path_ok"] or not row["keeps_post"]:
            failures.append(f"canonical {row['page']} {row['canonical']}")
        if "noindex" not in row["robots"] or "noindex" not in row["x_robots"]:
            failures.append(f"staging robots missing on {row['page']}")
    if not seo["robots"]["disallow"] or "noindex" not in seo["robots"]["x_robots"]:
        failures.append("robots.txt staging protection changed")
    if seo["sitemap"]["status"] != 200 or not seo["sitemap"]["xml"] or seo["sitemap"]["localhost"] or seo["sitemap"]["legacy"]:
        failures.append("sitemap invalid, contains localhost, or lists a legacy redirect")
    return failures


def main() -> int:
    locations = load_locations()
    report = {
        "blogs": audit_blogs(locations),
        "assets": audit_assets(),
        "seo": audit_redirects_and_seo(),
    }
    report["failures"] = critical_failures(report)
    out = ROOT / "tools" / "audit-report.json"
    out.write_text(json.dumps(report, indent=2), encoding="utf-8")
    blogs = report["blogs"]
    assets = report["assets"]
    print(f"archives={len(blogs['archives'])} unique_public={blogs['unique_public_archives']} records={blogs['location_records']}")
    print(f"articles_fetched={blogs['articles_fetched']} links_discovered={blogs['article_links_discovered']}")
    print(f"assets pages={len(assets['pages'])} refs={assets['references']} checked={assets['checked']} ok={assets['ok']} broken={len(assets['broken'])}")
    print(f"homepage_empty={assets['homepage_empty_images']}")
    print(f"failures={len(report['failures'])} asset_warnings={len(report.get('asset_warnings', []))}")
    for failure in report["failures"][:40]:
        print("FAIL", failure)
    for warning in report.get("asset_warnings", [])[:20]:
        print("WARN", warning)
    archive_bad = [row["url"] for row in blogs["archives"] if row["status"] != 200 or not row["archive"]]
    article_bad = [row["url"] for row in blogs["articles"] if not row["single"]]
    print("bad_archives", len(archive_bad), archive_bad[:10])
    print("bad_articles", len(article_bad), article_bad[:10])
    return 1 if report["failures"] else 0


if __name__ == "__main__":
    sys.exit(main())
