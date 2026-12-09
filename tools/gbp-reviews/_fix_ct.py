#!/usr/bin/env python3
import csv
import json
import re
import time
from pathlib import Path

from sync_all_fresh import (
    OUT_CSV,
    OUT_REPORT,
    CACHE,
    close_browser,
    fetch_five_star,
    is_dte_name,
    load_env,
    place_id_from_maps_page,
)

text = Path("../../clean_theme/inc/google-listings.php").read_text(encoding="utf-8")
pairs = dict(re.findall(r"'([a-z0-9-]+)'\s*=>\s*'([^']*)'", text))
for s in ["connecticut", "ct", "coastal-bend", "corpus-christi"]:
    print(s, "=>", pairs.get(s))

key = load_env()
report = json.loads(OUT_REPORT.read_text(encoding="utf-8"))
cache = json.loads(CACHE.read_text(encoding="utf-8"))
rows = list(csv.DictReader(OUT_CSV.open(encoding="utf-8")))

# Show current CT / coastal assignments
for slug in sorted(report["locations"]):
    if slug.startswith(("connecticut", "ct", "coastal", "corpus")):
        loc = report["locations"][slug]
        print("LOC", slug, loc.get("place_title"), loc.get("place_id"), loc.get("status"), loc.get("method"))

try:
    # Fix Connecticut
    q = "Dog Training Elite Connecticut"
    maps = f"https://www.google.com/maps/search/{q.replace(' ', '+')}"
    print("playwright", maps)
    pid, name = place_id_from_maps_page(maps, q)
    print("got", pid, name)
    reviews, title, rating, count = fetch_five_star(key, pid) if pid else ([], "", None, None)
    print("details", title, rating, count, len(reviews))
    if pid and title and is_dte_name(title) and "vegas" not in title.lower() and "las vegas" not in title.lower():
        ct_slugs = [s for s, loc in report["locations"].items() if (loc.get("listing_url") or "") == pairs.get("connecticut", "")]
        if not ct_slugs:
            ct_slugs = [s for s in report["locations"] if s.startswith("connecticut") or s == "ct"]
        print("updating slugs", ct_slugs)
        rows = [r for r in rows if r["seen_on_page"].strip("/") not in ct_slugs]
        for slug in ct_slugs:
            cache[slug] = pid
            cache[f"{slug}__title"] = title
            report["locations"][slug].update(
                {
                    "place_id": pid,
                    "place_title": title,
                    "five_star_count": len(reviews),
                    "status": "ok" if reviews else "ok_no_five_star_in_api_sample",
                    "method": "playwright_maps_search_fix",
                }
            )
            for rev in reviews:
                rows.append(
                    {
                        "author": rev["author"],
                        "rating": "5",
                        "date": rev["date"],
                        "body": rev["body"],
                        "seen_on_page": f"/{slug}",
                        "place_id": pid,
                        "place_title": title,
                        "place_rating": rating if rating is not None else "",
                        "place_rating_count": count if count is not None else "",
                    }
                )
    else:
        print("CT fix rejected or failed")
finally:
    close_browser()

with OUT_CSV.open("w", newline="", encoding="utf-8") as f:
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
    w.writerows(rows)

CACHE.write_text(json.dumps(cache, indent=2, sort_keys=True), encoding="utf-8")
report["summary"]["review_rows"] = len(rows)
report["summary"]["unique_dte_place_ids"] = len({r["place_id"] for r in rows})
OUT_REPORT.write_text(json.dumps(report, indent=2), encoding="utf-8")
print("saved rows", len(rows))
