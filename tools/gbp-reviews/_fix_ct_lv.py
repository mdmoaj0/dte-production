#!/usr/bin/env python3
"""Split shared CT/Las-Vegas listing URL into correct Places per market."""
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
    resolve_short_url,
)

CT_SLUGS = {
    "connecticut",
    "new-haven",
    "southern-connecticut",
    "southern-ct",
}
LV_SLUGS = {
    "las-vegas",
    "southwest-las-vegas",
    "sw-las-vegas",
}


def apply(rows, report, cache, slugs, pid, title, rating, count, reviews, method):
    rows[:] = [r for r in rows if r["seen_on_page"].strip("/") not in slugs]
    for slug in sorted(slugs):
        if slug not in report["locations"]:
            continue
        cache[slug] = pid
        cache[f"{slug}__title"] = title
        report["locations"][slug].update(
            {
                "place_id": pid,
                "place_title": title,
                "five_star_count": len(reviews),
                "status": "ok" if reviews else "ok_no_five_star_in_api_sample",
                "method": method,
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


def pull(key, query):
    maps = f"https://www.google.com/maps/search/{query.replace(' ', '+')}"
    print("playwright", maps)
    pid, name = place_id_from_maps_page(maps, query)
    if not pid:
        return None
    reviews, title, rating, count = fetch_five_star(key, pid)
    time.sleep(0.1)
    print(" ", title, pid, "five", len(reviews), "rating", rating, count)
    if title and not is_dte_name(title):
        print("  reject", title)
        return None
    return pid, title, rating, count, reviews


def main():
    key = load_env()
    report = json.loads(OUT_REPORT.read_text(encoding="utf-8"))
    cache = json.loads(CACHE.read_text(encoding="utf-8"))
    rows = list(csv.DictReader(OUT_CSV.open(encoding="utf-8")))

    shared = report["locations"].get("connecticut", {}).get("listing_url") or ""
    print("shared listing", shared)
    print("resolves", resolve_short_url(shared)[:180] if shared else "")

    try:
        ct = pull(key, "Dog Training Elite of Southern CT")
        lv = pull(key, "Dog Training Elite Southwest Las Vegas")
        if ct:
            apply(rows, report, cache, CT_SLUGS, *ct, "playwright_maps_search_ct")
        if lv:
            apply(rows, report, cache, LV_SLUGS, *lv, "playwright_maps_search_lv")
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

    for slug in sorted(CT_SLUGS | LV_SLUGS):
        loc = report["locations"].get(slug, {})
        print("FINAL", slug, "=>", loc.get("place_title"), loc.get("place_id"))
    print("rows", len(rows), "places", report["summary"]["unique_dte_place_ids"])


if __name__ == "__main__":
    main()
