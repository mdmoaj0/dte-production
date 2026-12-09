#!/usr/bin/env python3
"""Pull Carmel/Fishers DTE reviews and merge into fresh CSV/report."""
from __future__ import annotations

import csv
import json
import time

from sync_all_fresh import (
    OUT_CSV,
    OUT_REPORT,
    CACHE,
    close_browser,
    fetch_five_star,
    is_dte_name,
    load_env,
    place_id_from_maps_page,
    text_search,
    pick_dte_place,
)

SLUGS = ["carmel", "carmel-fishers", "carmel-fishers-in", "fishers"]
QUERIES = [
    "Dog Training Elite Carmel Fishers",
    "Dog Training Elite Carmel",
    "Dog Training Elite Fishers IN",
]


def main() -> None:
    key = load_env()
    report = json.loads(OUT_REPORT.read_text(encoding="utf-8"))
    cache = json.loads(CACHE.read_text(encoding="utf-8")) if CACHE.exists() else {}
    rows = list(csv.DictReader(OUT_CSV.open(encoding="utf-8")))

    pid = title = method = ""
    try:
        for q in QUERIES:
            places = text_search(key, q, (39.9784, -86.1180))  # Carmel, IN
            time.sleep(0.1)
            pid, title = pick_dte_place(places, q, "carmel-fishers")
            if pid:
                method = f"text:{q}"
                break
            print(f"no text match for {q} ({len(places)} hits)")
            for p in places:
                print(" ", (p.get("displayName") or {}).get("text"), p.get("id"))

        if not pid:
            maps = "https://www.google.com/maps/search/Dog+Training+Elite+Carmel+Fishers"
            print("playwright", maps)
            pid, title = place_id_from_maps_page(maps, "Dog Training Elite Carmel Fishers")
            method = "playwright_maps_search"

        if not pid:
            raise SystemExit("MISS: could not resolve Carmel/Fishers Place ID")

        reviews, place_title, rating, count = fetch_five_star(key, pid)
        time.sleep(0.1)
        if place_title and not is_dte_name(place_title):
            raise SystemExit(f"REJECT not DTE: {place_title}")

        print(
            f"OK {place_title} [{pid}] rating={rating} count={count} "
            f"five-star-sample={len(reviews)} via {method}"
        )
        for r in reviews:
            print("-", r["author"], r["body"][:90].replace("\n", " "))

        rows = [r for r in rows if r.get("seen_on_page", "").strip("/") not in SLUGS]
        for slug in SLUGS:
            cache[slug] = pid
            cache[f"{slug}__title"] = place_title
            report["locations"][slug] = {
                "slugs": [slug],
                "listing_url": report["locations"].get(slug, {}).get("listing_url") or "",
                "place_id": pid,
                "place_title": place_title,
                "five_star_count": len(reviews),
                "status": "ok" if reviews else "ok_no_five_star_in_api_sample",
                "method": method,
                "note": "recovered empty_listing via Maps search (user confirmed 164 reviews)",
            }
            for rev in reviews:
                rows.append(
                    {
                        "author": rev["author"],
                        "rating": "5",
                        "date": rev["date"],
                        "body": rev["body"],
                        "seen_on_page": f"/{slug}",
                        "place_id": pid,
                        "place_title": place_title,
                        "place_rating": rating if rating is not None else "",
                        "place_rating_count": count if count is not None else "",
                    }
                )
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

    # Update location_map
    mapping_path = CACHE.parent / "location_map.json"
    mapping = json.loads(mapping_path.read_text(encoding="utf-8")) if mapping_path.exists() else {}
    for slug in SLUGS:
        mapping[slug] = pid
    mapping_path.write_text(json.dumps(mapping, indent=2), encoding="utf-8")
    print("saved rows", len(rows))


if __name__ == "__main__":
    main()
