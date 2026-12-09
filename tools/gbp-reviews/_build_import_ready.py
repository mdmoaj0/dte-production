#!/usr/bin/env python3
"""Build import-ready CSV: 5★ only, skip known wrong Place mappings."""
from __future__ import annotations

import csv
import json
from collections import Counter, defaultdict
from pathlib import Path

THEME = Path(__file__).resolve().parents[2]
SRC = THEME / "review" / "google_reviews_fresh_all.csv"
OUT = THEME / "review" / "google_reviews_import_ready.csv"
SKIP_REPORT = THEME / "review" / "google_reviews_import_skip_report.json"

# Wrong Place mappings — do not attach (keep old data until correct Place ID).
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


def norm_page(raw: str) -> str:
    p = (raw or "").strip()
    if not p:
        return ""
    if not p.startswith("/"):
        p = "/" + p
    return p.rstrip("/") or "/"


def main() -> None:
    rows_in = list(csv.DictReader(SRC.open(encoding="utf-8")))
    kept: list[dict] = []
    skipped_rows = 0
    skip_by_slug: dict[str, int] = Counter()
    meta_by_page: dict[str, dict] = {}

    for r in rows_in:
        page = norm_page(r.get("seen_on_page") or "")
        slug = page.lstrip("/")
        if slug in SKIP_SLUGS:
            skipped_rows += 1
            skip_by_slug[slug] += 1
            continue
        try:
            rating = int(float(r.get("rating") or 0))
        except ValueError:
            rating = 0
        if rating != 5:
            continue
        body = (r.get("body") or "").strip()
        author = (r.get("author") or "").strip()
        if not body or not author:
            continue

        place_id = (r.get("place_id") or "").strip()
        place_title = (r.get("place_title") or "").strip()
        place_rating = (r.get("place_rating") or "").strip()
        place_rating_count = (r.get("place_rating_count") or "").strip()

        kept.append(
            {
                "author": author,
                "rating": "5",
                "date": (r.get("date") or "").strip(),
                "body": body,
                "seen_on_page": page,
                "place_id": place_id,
                "place_title": place_title,
                "place_rating": place_rating,
                "place_rating_count": place_rating_count,
            }
        )
        if page and place_id:
            meta_by_page[page] = {
                "place_id": place_id,
                "place_title": place_title,
                "place_rating": place_rating,
                "place_rating_count": place_rating_count,
            }

    with OUT.open("w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(
            f,
            fieldnames=[
                "author",
                "rating",
                "date",
                "body",
                "seen_on_page",
                "place_id",
                "place_title",
                "place_rating",
                "place_rating_count",
            ],
        )
        w.writeheader()
        w.writerows(kept)

    pages = sorted({r["seen_on_page"] for r in kept})
    report = {
        "source": str(SRC),
        "output": str(OUT),
        "input_rows": len(rows_in),
        "output_rows": len(kept),
        "skipped_wrong_mapping_rows": skipped_rows,
        "skipped_slugs": dict(skip_by_slug),
        "pages_count": len(pages),
        "pages": pages,
        "place_meta_pages": len(meta_by_page),
        "skip_reason": (
            "Wrong Place ID mappings excluded so review counts stay accurate: "
            "scottsdale→Phoenix, tulsa→Oklahoma, katy/south-houston→West Houston, "
            "murfreesboro→Greater Nashville."
        ),
    }
    SKIP_REPORT.write_text(json.dumps(report, indent=2), encoding="utf-8")
    print(json.dumps({k: report[k] for k in report if k != "pages"}, indent=2))
    print("wrote", OUT)
    print("skip report", SKIP_REPORT)


if __name__ == "__main__":
    main()
