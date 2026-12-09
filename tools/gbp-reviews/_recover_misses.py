#!/usr/bin/env python3
"""Recover remaining miss listing groups via Maps search + Places Details."""
from __future__ import annotations

import csv
import json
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
    text_search,
    pick_dte_place,
)

# Explicit Maps queries for known-miss cities / corrected spellings.
MANUAL = {
    "https://www.google.com/search?q=dog+training+elite+annapolis": "Dog Training Elite Annapolis",
    "https://www.google.com/search?q=dog+training+elite+asheville": "Dog Training Elite Asheville",
    "https://www.google.com/search?q=dog+training+elite+augusta": "Dog Training Elite Augusta GA",
    "https://www.google.com/search?q=dog+training+elite+austin": "Dog Training Elite Austin TX",
    "https://www.google.com/search?q=dog+training+elite+baltimore": "Dog Training Elite Baltimore",
    "https://www.google.com/search?q=dog+training+elite+central+maryand": "Dog Training Elite Central Maryland",
    "https://www.google.com/search?q=dog+training+elite+central+nashville": "Dog Training Elite Nashville",
    "https://www.google.com/search?q=dog+training+elite+charlotte": "Dog Training Elite Charlotte",
    "https://www.google.com/search?q=dog+training+elite+arizona": "Dog Training Elite Phoenix",
    "https://share.google/1rZ7zcvG0e6MqJRVN": "Dog Training Elite Kenosha",
}


def main() -> None:
    key = load_env()
    report = json.loads(OUT_REPORT.read_text(encoding="utf-8"))
    cache = json.loads(CACHE.read_text(encoding="utf-8")) if CACHE.exists() else {}
    rows = list(csv.DictReader(OUT_CSV.open(encoding="utf-8")))

    # Group miss/reject by listing_url
    by_url: dict[str, list[str]] = {}
    for slug, loc in report["locations"].items():
        if loc["status"] in ("ok", "ok_no_five_star_in_api_sample", "empty_listing"):
            continue
        url = loc.get("listing_url") or ""
        if not url:
            continue
        by_url.setdefault(url, []).append(slug)

    try:
        for url, slugs in sorted(by_url.items()):
            query = MANUAL.get(url) or f"Dog Training Elite {slugs[0].replace('-', ' ')}"
            print(f"\n== recover {slugs[0]} (+{len(slugs)-1}) q={query} ==")
            pid = name = method = ""
            places = text_search(key, query, None)
            time.sleep(0.1)
            pid, name = pick_dte_place(places, query, slugs[0])
            if pid:
                method = f"text:{query}"
            else:
                maps = f"https://www.google.com/maps/search/{query.replace(' ', '+')}"
                print(f"  playwright → {maps}")
                pid, name = place_id_from_maps_page(maps, query)
                method = "playwright_maps_search"
            if not pid:
                print("  still MISS")
                continue
            reviews, title, rating, count = fetch_five_star(key, pid)
            time.sleep(0.1)
            if title and not is_dte_name(title):
                print(f"  REJECT not DTE: {title}")
                continue
            print(f"  OK {title} [{pid}] five-star={len(reviews)} via {method}")
            for slug in slugs:
                cache[slug] = pid
                cache[f"{slug}__title"] = title
                report["locations"][slug] = {
                    "slugs": [slug],
                    "listing_url": url,
                    "place_id": pid,
                    "place_title": title,
                    "five_star_count": len(reviews),
                    "status": "ok" if reviews else "ok_no_five_star_in_api_sample",
                    "method": method,
                }
                # Drop old rows for slug then append
                rows = [r for r in rows if r.get("seen_on_page") != f"/{slug}"]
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
            CACHE.write_text(json.dumps(cache, indent=2, sort_keys=True), encoding="utf-8")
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

    ok = sum(1 for v in report["locations"].values() if v["status"].startswith("ok"))
    studios = {r["place_id"] for r in rows}
    report["summary"].update(
        {
            "review_rows": len(rows),
            "unique_dte_place_ids": len(studios),
            "slugs_with_reviews_ok": ok,
            "recovered_pass": True,
        }
    )
    OUT_REPORT.write_text(json.dumps(report, indent=2), encoding="utf-8")
    print("\nDONE recover", json.dumps(report["summary"], indent=2))


if __name__ == "__main__":
    main()
