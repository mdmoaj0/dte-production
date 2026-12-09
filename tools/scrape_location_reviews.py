"""Pull Oak location /about/reviews HTML from Supabase into review/*.csv."""

from __future__ import annotations

import csv
import html as html_lib
import re
import ssl
import time
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from datetime import datetime
from pathlib import Path

ROOT = Path(r"d:\Klizos\laragon\www\wp-content\themes\dogtrainingelite")
LOC_CSV = ROOT / "clean_theme" / "extracted_locations.csv"
OUT_DIR = ROOT / "clean_theme" / "review"
ALL_DIR = OUT_DIR / "all data"
BASE = "https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/pages/{slug}/about/reviews/index.html"

PUBLIC_SLUG = {
    "austintx": "austin",
    "chicagoland": "chicago",
    "chitown": "chicago",
    "greater-philadelphia": "philadelphia",
    "greater-tampa-south-hillsborough": "tampa",
    "hillcountry": "hillcountry",
    "nm": "albuquerque",
    "north-east-houston": "houston",
    "north-orlando": "orlando",
    "northeast-ohio": "cleveland",
    "orlando-fl": "orlando",
    "south-houston": "houston",
    "southie": "boston",
    "west-houston": "houston",
    "west-philadelphia": "philadelphia",
}

HUB_FETCH = {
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
}

REVIEW_RE = re.compile(
    r'<div class="review">\s*'
    r'<div class="source-info">.*?'
    r'<div class="name">\s*(.*?)\s*</div>\s*'
    r'<div class="date-source">\s*([A-Za-z]{3})\.\s*(\d{1,2}),\s*(\d{4}).*?</div>.*?'
    r'<div class="stars">(.*?)</div>.*?'
    r'<div class="review-content">\s*(.*?)\s*</div>',
    re.S,
)

CTX = ssl.create_default_context()


def slug_from_path(path: str) -> str:
    return path.strip().strip("/").lower()


def public_seen(slug: str) -> str:
    return "/" + PUBLIC_SLUG.get(slug, slug)


def fetch_slug(slug: str) -> tuple[str | None, str]:
    url = BASE.format(slug=slug)
    req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0 DTE-review-export"})
    try:
        with urllib.request.urlopen(req, context=CTX, timeout=45) as resp:
            return resp.read().decode("utf-8", "replace"), url
    except urllib.error.HTTPError as err:
        return None, f"HTTP {err.code} {url}"
    except Exception as err:  # noqa: BLE001
        return None, f"{err} {url}"


def is_dump(text: str) -> bool:
    return "Jason Goodson" in text and "Lydia Edwards" in text


def clean_text(raw: str) -> str:
    text = re.sub(r"<br\s*/?>", " ", raw, flags=re.I)
    text = re.sub(r"<[^>]+>", " ", text)
    text = html_lib.unescape(text)
    return re.sub(r"\s+", " ", text).strip()


def parse_reviews(page: str, seen_on_page: str) -> list[dict[str, str]]:
    rows: list[dict[str, str]] = []
    seen: set[tuple[str, str, str]] = set()
    for m in REVIEW_RE.finditer(page):
        author = clean_text(m.group(1))
        mon, day, year = m.group(2), m.group(3), m.group(4)
        stars_html = m.group(5)
        body = clean_text(m.group(6))
        if not author or not body:
            continue
        rating = str(min(5, stars_html.count("review-star") or stars_html.count("fa-star") or 5))
        try:
            dt = datetime.strptime(f"{mon} {day} {year}", "%b %d %Y")
        except ValueError:
            continue
        key = (author.lower(), dt.strftime("%Y-%m-%d"), body[:80].lower())
        if key in seen:
            continue
        seen.add(key)
        rows.append(
            {
                "author": author,
                "rating": rating,
                "date": dt.strftime("%Y-%m-%d 12:00:00"),
                "body": body,
                "seen_on_page": seen_on_page,
            }
        )
    return rows


def write_csv(path: Path, rows: list[dict[str, str]]) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    with path.open("w", encoding="utf-8", newline="") as handle:
        writer = csv.DictWriter(
            handle,
            fieldnames=["author", "rating", "date", "body", "seen_on_page"],
        )
        writer.writeheader()
        writer.writerows(rows)


def location_rows() -> list[dict[str, str]]:
    with LOC_CSV.open(encoding="utf-8", newline="") as handle:
        return list(csv.DictReader(handle))


def scrape_one(stored: str) -> dict:
    fetch_slug_name = HUB_FETCH.get(stored, stored)
    page, info = fetch_slug(fetch_slug_name)
    used = fetch_slug_name
    if page is None and fetch_slug_name != stored:
        page, info = fetch_slug(stored)
        used = stored
    seen = public_seen(stored)
    if stored == "hillcountry":
        seen = "/hillcountry"
        page_hc, info_hc = fetch_slug("hillcountry")
        if page_hc:
            page, info, used = page_hc, info_hc, "hillcountry"
    status = "ok"
    rows: list[dict[str, str]] = []
    if page is None:
        status = "missing"
    elif is_dump(page) and parse_reviews(page, seen) and "Maria" not in page:
        # dump-only pages
        parsed = parse_reviews(page, seen)
        authors = {r["author"] for r in parsed}
        if "Jason Goodson" in authors and "Lydia Edwards" in authors and len(authors) <= 25:
            status = "national_dump"
        else:
            rows = [r for r in parsed if r["author"] not in {"Jason Goodson", "Lydia Edwards"}]
            if not rows:
                status = "national_dump"
            else:
                status = "ok_stripped_dump"
    else:
        rows = parse_reviews(page, seen)
        if not rows:
            status = "empty"
    return {
        "stored": stored,
        "fetched": used,
        "seen_on_page": seen,
        "status": status,
        "count": len(rows),
        "first": rows[0]["author"] if rows else "",
        "last": rows[-1]["author"] if rows else "",
        "info": info if page is None else "",
        "rows": rows,
    }


def main() -> None:
    OUT_DIR.mkdir(parents=True, exist_ok=True)
    ALL_DIR.mkdir(parents=True, exist_ok=True)
    locs = location_rows()
    slugs = []
    for row in locs:
        slug = slug_from_path(row.get("path") or "")
        if slug and slug not in slugs:
            slugs.append(slug)
    results = []
    with ThreadPoolExecutor(max_workers=8) as pool:
        futs = {pool.submit(scrape_one, slug): slug for slug in slugs}
        for fut in as_completed(futs):
            results.append(fut.result())
            print(f"{results[-1]['stored']}: {results[-1]['status']} {results[-1]['count']}", flush=True)

    results.sort(key=lambda r: r["stored"])
    all_rows: list[dict[str, str]] = []
    public_copies = {
        "austintx": "austin",
        "chitown": "chicago",
        "orlando-fl": "orlando",
        "west-houston": "houston",
        "greater-philadelphia": "philadelphia",
        "greater-tampa-south-hillsborough": "tampa",
        "northeast-ohio": "cleveland",
        "southie": "boston",
    }
    seen_keys: set[tuple[str, str, str, str]] = set()
    for item in results:
        write_csv(OUT_DIR / f"{item['stored']}.csv", item["rows"])
        copy_as = public_copies.get(item["stored"])
        if copy_as:
            write_csv(OUT_DIR / f"{copy_as}.csv", item["rows"])
        for row in item["rows"]:
            key = (row["author"], row["date"], row["body"], row["seen_on_page"])
            if key in seen_keys:
                continue
            seen_keys.add(key)
            all_rows.append(row)

    write_csv(ALL_DIR / "all_locations_reviews.csv", all_rows)

    man = ALL_DIR / "manifest.csv"
    with man.open("w", encoding="utf-8", newline="") as handle:
        writer = csv.DictWriter(
            handle,
            fieldnames=["stored", "fetched", "seen_on_page", "status", "count", "first", "last", "info"],
        )
        writer.writeheader()
        for item in results:
            writer.writerow({k: item[k] for k in writer.fieldnames})

    ok = sum(1 for r in results if r["status"].startswith("ok"))
    print(
        f"DONE locations={len(results)} ok={ok} reviews={len(all_rows)} "
        f"-> {OUT_DIR} + {ALL_DIR / 'all_locations_reviews.csv'}"
    )


if __name__ == "__main__":
    t0 = time.time()
    main()
    print(f"elapsed {time.time() - t0:.1f}s")
