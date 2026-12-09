#!/usr/bin/env python3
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
)

ATTEMPTS = [
    (
        ["bridgewater"],
        [
            "Dog Training Elite Northern Central New Jersey",
            "Dog Training Elite Bridgewater New Jersey",
            '"Dog Training Elite" Bridgewater New Jersey',
        ],
    ),
    (
        ["scottsdale", "scottsdale-az"],
        [
            "Dog Training Elite Scottsdale Arizona",
            "Dog Training Elite Phoenix Scottsdale",
            '"Dog Training Elite" Scottsdale AZ',
            "Dog Training Elite of Scottsdale",
        ],
    ),
    (
        ["tooele-valley", "tooelevalley"],
        [
            "Dog Training Elite Tooele Valley Utah",
            "Dog Training Elite Tooele UT",
            '"Dog Training Elite" Tooele',
            "Dog Training Elite Salt Lake Tooele",
        ],
    ),
]


def main():
    key = load_env()
    report = json.loads(OUT_REPORT.read_text(encoding="utf-8"))
    cache = json.loads(CACHE.read_text(encoding="utf-8"))
    rows = list(csv.DictReader(OUT_CSV.open(encoding="utf-8")))
    left = []

    try:
        for slugs, queries in ATTEMPTS:
            print(f"\n== {slugs[0]} ==")
            pid = title = method = ""
            for q in queries:
                maps = f"https://www.google.com/maps/search/{q.replace(' ', '+')}"
                print("  try", maps[:110])
                pid, title = place_id_from_maps_page(maps, q)
                if pid and is_dte_name(title or ""):
                    method = f"playwright:{q}"
                    break
                if pid:
                    # verify via details
                    reviews, t, rating, count = fetch_five_star(key, pid)
                    if t and is_dte_name(t):
                        title = t
                        method = f"playwright:{q}"
                        break
                    print(f"  skip non-DTE page title={title!r} details={t!r}")
                    pid = ""
                else:
                    print(f"  no pid title={title!r}")
            if not pid:
                print("  STILL MISS")
                left.extend(slugs)
                continue
            reviews, place_title, rating, count = fetch_five_star(key, pid)
            time.sleep(0.1)
            print(
                f"  OK {place_title} [{pid}] count={count} five={len(reviews)} via {method}"
            )
            rows = [r for r in rows if r.get("seen_on_page", "").strip("/") not in slugs]
            for slug in slugs:
                cache[slug] = pid
                cache[f"{slug}__title"] = place_title
                prev = report["locations"].get(slug, {})
                report["locations"][slug] = {
                    "slugs": [slug],
                    "listing_url": prev.get("listing_url") or "",
                    "place_id": pid,
                    "place_title": place_title,
                    "five_star_count": len(reviews),
                    "status": "ok" if reviews else "ok_no_five_star_in_api_sample",
                    "method": method,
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

    mapping_path = CACHE.parent / "location_map.json"
    mapping = json.loads(mapping_path.read_text(encoding="utf-8"))
    for slug, loc in report["locations"].items():
        if (loc.get("place_id") or "").startswith("ChIJ"):
            mapping[slug] = loc["place_id"]
    mapping_path.write_text(json.dumps(mapping, indent=2), encoding="utf-8")
    CACHE.write_text(json.dumps(cache, indent=2, sort_keys=True), encoding="utf-8")

    from collections import Counter

    st = Counter(v.get("status") for v in report["locations"].values())
    not_ok = [
        (s, report["locations"][s].get("status"), report["locations"][s].get("place_title"))
        for s in sorted(report["locations"])
        if not (report["locations"][s].get("status") or "").startswith("ok")
    ]
    partial = [
        (s, report["locations"][s].get("place_title"))
        for s in sorted(report["locations"])
        if report["locations"][s].get("status") == "ok_no_five_star_in_api_sample"
    ]
    report["summary"].update(
        {
            "review_rows": len(rows),
            "unique_dte_place_ids": len({r["place_id"] for r in rows}),
            "status_counts": dict(st),
        }
    )
    OUT_REPORT.write_text(json.dumps(report, indent=2), encoding="utf-8")
    print("\nLEFT", len(not_ok))
    for row in not_ok:
        print(" ", row)
    print("PARTIAL", partial)
    print("status", dict(st), "rows", len(rows))


if __name__ == "__main__":
    main()
