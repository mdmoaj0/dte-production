#!/usr/bin/env python3
"""Offline verification: import CSV coverage + AggregateRating rewrite behavior."""
from __future__ import annotations

import csv
import json
import re
from pathlib import Path

THEME = Path(__file__).resolve().parents[2]
READY = THEME / "review" / "google_reviews_import_ready.csv"
SKIP = THEME / "review" / "google_reviews_import_skip_report.json"
SAMPLE = THEME / "_tmp_tampa.html"

SKIP_SLUGS = {
    "scottsdale",
    "scottsdale-az",
    "tulsa",
    "katy",
    "katy-tx",
    "south-houston",
    "murfreesboro",
    "murfreesboro-tn",
}


def rewrite_aggregate(html: str, rating: str, count: str) -> str:
    """Mirror of dte_reviews_apply_aggregate_rating bounded replace."""
    needle = '"@type": "AggregateRating"'
    at = html.find(needle)
    if at < 0:
        needle = '"@type":"AggregateRating"'
        at = html.find(needle)
    if at < 0:
        return html
    # Use a small window around the marker (same spirit as PHP bounded replace).
    start = html.rfind("{", 0, at)
    if start < 0:
        start = at
    end = min(len(html), at + 400)
    block = html[start:end]
    orig = block
    if rating:
        block, n = re.subn(
            r'"ratingValue"\s*:\s*"?[\d.]+"?',
            f'"ratingValue": {rating}',
            block,
            count=1,
        )
    if count:
        block, n = re.subn(
            r'"ratingCount"\s*:\s*"?\d+"?',
            f'"ratingCount": "{count}"',
            block,
            count=1,
        )
    if block == orig:
        return html
    return html[:start] + block + html[end:]


def main() -> None:
    rows = list(csv.DictReader(READY.open(encoding="utf-8")))
    by_page: dict[str, list[dict]] = {}
    for r in rows:
        page = r["seen_on_page"]
        by_page.setdefault(page, []).append(r)

    report = json.loads(SKIP.read_text(encoding="utf-8"))
    print("import_ready_rows", len(rows))
    print("pages", len(by_page))
    print("skip_report_pages", report.get("pages_count"))

    # Skipped slugs must not appear
    bad = []
    for slug in SKIP_SLUGS:
        if f"/{slug}" in by_page:
            bad.append(slug)
    print("skipped_slugs_absent", bad == [])
    if bad:
        print("ERROR still present", bad)

    for page in ("/carmel", "/des-moines", "/knoxville", "/west-houston"):
        items = by_page.get(page, [])
        if not items:
            print("MISSING", page)
            continue
        meta = items[0]
        authors = {i["author"] for i in items}
        print(
            f"{page}: rows={len(items)} distinct_authors={len(authors)} "
            f"rating={meta['place_rating']} count={meta['place_rating_count']} "
            f"place={meta['place_title']}"
        )
        assert all(i["rating"] == "5" for i in items)

    # AggregateRating rewrite on sample HTML
    if SAMPLE.exists():
        html = SAMPLE.read_text(encoding="utf-8", errors="ignore")
        assert '"ratingCount": "150"' in html or '"ratingCount":"150"' in html
        out = rewrite_aggregate(html, "5", "83")
        assert '"ratingCount": "83"' in out
        assert "ratingValue\": 5" in out or '"ratingValue": 5' in out
        # Ensure we did not invent a new AggregateRating block
        assert out.count("AggregateRating") == html.count("AggregateRating")
        print("aggregate_rewrite_ok tampa_sample -> count 83")
    else:
        print("no _tmp_tampa.html — skip HTML rewrite test")

    print("OFFLINE_VERIFY_OK")


if __name__ == "__main__":
    main()
