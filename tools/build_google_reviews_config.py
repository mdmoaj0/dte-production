"""Build google-reviews-scraper-pro config from Oak Google Icon links.

Ignores theme review CSVs. Source of GBP URLs is the Google footer icon on
cached location pages (g.page / maps.app.goo.gl / goo.gl/maps).
"""
from __future__ import annotations

import csv
import html
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
LOC_CSV = ROOT / "extracted_locations.csv"
BLOG_CACHE = ROOT / "site" / "cache" / "blog"
SCRAPER = Path(__file__).resolve().parent / "google-reviews-scraper-pro"
OUT_DIR = Path(__file__).resolve().parent / "google-reviews-fresh"
CONFIG = SCRAPER / "config.yaml"
MANIFEST = OUT_DIR / "locations_manifest.csv"

# CSV path slug -> Oak cache folder when they differ.
CACHE_SLUG = {
    "austintx": "austin",
    "chicagoland": "chicago",
    "chitown": "chicago",
    "greater-philadelphia": "philadelphia",
    "greater-tampa-south-hillsborough": "tampa",
    "north-east-houston": "houston",
    "north-orlando": "orlando",
    "northeast-ohio": "cleveland",
    "orlando-fl": "orlando",
    "south-houston": "houston",
    "southie": "boston",
    "west-houston": "houston",
    "west-philadelphia": "philadelphia",
    "north-boston": "boston",
    "greater-cleveland": "cleveland",
    "hillcountry": "austin",
    "suncoast": "tampa",
}

ZW = re.compile(r"[\u200b\u200c\u200d\ufeff]|&#65279;")
TAGS = re.compile(r"<[^>]+>")
ICON_HREF = re.compile(
    r'aria-label="Google Icon"[^>]*href="([^"]+)"|href="([^"]+)"[^>]*aria-label="Google Icon"',
    re.I,
)
FALLBACK_HREF = re.compile(
    r'href="(https://(?:g\.page/[^"]+|maps\.app\.goo\.gl/[^"]+|goo\.gl/maps/[^"]+|www\.google\.com/maps/[^"]+))"',
    re.I,
)


def clean(value: str) -> str:
    text = html.unescape(value or "")
    text = ZW.sub("", text)
    text = TAGS.sub(" ", text)
    return re.sub(r"\s+", " ", text).strip(" ,")


def yaml_escape(value: str) -> str:
    return value.replace("\\", "\\\\").replace('"', '\\"')


def maps_url_for_slug(slug: str) -> str:
    folder = BLOG_CACHE / slug
    if folder.is_dir():
        for html_file in folder.glob("*.html"):
            url = maps_url_from_html(html_file)
            if url:
                return url
    live = live_maps_url(slug)
    if live:
        return live
    alias = CACHE_SLUG.get(slug, "")
    if not alias:
        return ""
    folder = BLOG_CACHE / alias
    if not folder.is_dir():
        return ""
    for html_file in folder.glob("*.html"):
        url = maps_url_from_html(html_file)
        if url:
            return url
    return ""


def live_maps_url(slug: str) -> str:
    import ssl
    import urllib.request

    ctx = ssl.create_default_context()
    url = f"https://www.dogtrainingelite.com/{slug}"
    req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0 DTE-gbp-url"})
    try:
        with urllib.request.urlopen(req, context=ctx, timeout=25) as resp:
            data = resp.read(200000).decode("utf-8", "ignore")
    except Exception:
        return ""
    return maps_url_from_html_text(data)


def maps_url_from_html_text(data: str) -> str:
    match = ICON_HREF.search(data)
    if match:
        url = match.group(1) or match.group(2)
        if url:
            return html.unescape(url).strip()
    match = FALLBACK_HREF.search(data)
    return html.unescape(match.group(1)).strip() if match else ""


def maps_url_from_html(path: Path) -> str:
    data = path.read_bytes()[:200000].decode("utf-8", "ignore")
    return maps_url_from_html_text(data)


def load_locations() -> list[dict[str, str]]:
    rows: list[dict[str, str]] = []
    with LOC_CSV.open(encoding="utf-8-sig", newline="") as fh:
        for row in csv.DictReader(fh):
            name = clean(row.get("name", ""))
            address = clean(row.get("address", ""))
            path = (row.get("path") or "").strip().strip("/").lower()
            if not name or not path:
                continue
            rows.append(
                {
                    "location_num": (row.get("location_num") or "").strip(),
                    "name": name,
                    "address": address,
                    "slug": path,
                    "maps_url": maps_url_for_slug(path),
                }
            )
    return rows


def write_config(locations: list[dict[str, str]]) -> None:
    OUT_DIR.mkdir(parents=True, exist_ok=True)
    ready = [loc for loc in locations if loc["maps_url"]]
    lines = [
        "headless: true",
        'sort_by: "newest"',
        'browser_profile_dir: "' + (OUT_DIR / "chrome-profile").as_posix() + '"',
        'scrape_mode: "full"',
        "stop_threshold: 0",
        "max_reviews: 0",
        "max_scroll_attempts: 80",
        "scroll_idle_limit: 20",
        f'db_path: "{OUT_DIR.as_posix()}/reviews.db"',
        "convert_dates: true",
        "download_images: false",
        "use_mongodb: false",
        "use_s3: false",
        "backup_to_json: true",
        f'json_path: "{OUT_DIR.as_posix()}/google_reviews.json"',
        f'log_dir: "{(OUT_DIR / "logs").as_posix()}"',
        "businesses:",
    ]
    for loc in ready:
        lines.append(f'  - url: "{yaml_escape(loc["maps_url"])}"')
        lines.append("    custom_params:")
        lines.append(f'      company: "{yaml_escape(loc["name"])}"')
        lines.append(f'      location: "{yaml_escape(loc["slug"])}"')
        lines.append(f'      location_num: "{yaml_escape(loc["location_num"])}"')
        lines.append(f'      address: "{yaml_escape(loc["address"])}"')
        lines.append('      source: "Google Maps"')
    CONFIG.write_text("\n".join(lines) + "\n", encoding="utf-8")
    with MANIFEST.open("w", encoding="utf-8", newline="") as fh:
        writer = csv.DictWriter(
            fh, fieldnames=["location_num", "slug", "name", "address", "maps_url"]
        )
        writer.writeheader()
        writer.writerows(locations)


def main() -> None:
    locations = load_locations()
    write_config(locations)
    ready = sum(1 for loc in locations if loc["maps_url"])
    missing = [loc["slug"] for loc in locations if not loc["maps_url"]]
    print(f"Wrote {ready}/{len(locations)} businesses to {CONFIG}")
    if missing:
        print("Missing Google URL:", ", ".join(missing))


if __name__ == "__main__":
    main()
