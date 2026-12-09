#!/usr/bin/env python3
"""Recover all empty_listing slugs via Maps/Text Search, merge into fresh CSV."""
from __future__ import annotations

import csv
import json
import time
from collections import defaultdict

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

# Primary query per market group (shared empty listing = same market).
MARKET_QUERIES: dict[str, list[str]] = {
    "bridgewater": ["Dog Training Elite Bridgewater", "Dog Training Elite Bridgewater NJ"],
    "carmel": ["Dog Training Elite Carmel Fishers"],  # already done, skip if ok
    "cincinnati": ["Dog Training Elite Cincinnati", "Dog Training Elite Greater Cincinnati"],
    "des-moines": ["Dog Training Elite Des Moines"],
    "greater-pittsburgh": ["Dog Training Elite Pittsburgh", "Dog Training Elite Greater Pittsburgh"],
    "greater-tampa": ["Dog Training Elite Greater Tampa", "Dog Training Elite Tampa"],
    "kansas-city": ["Dog Training Elite Kansas City", "Dog Training Elite Kansas City South"],
    "katy": ["Dog Training Elite Katy", "Dog Training Elite Katy TX"],
    "knoxville": ["Dog Training Elite Knoxville", "Dog Training Elite Knoxville TN"],
    "los-angeles": ["Dog Training Elite Los Angeles", "Dog Training Elite West LA"],
    "montgomery": ["Dog Training Elite Montgomery", "Dog Training Elite Montgomery County"],
    "murfreesboro": ["Dog Training Elite Murfreesboro", "Dog Training Elite Murfreesboro TN"],
    "northern-central-new-jersey": [
        "Dog Training Elite Northern Central New Jersey",
        "Dog Training Elite Bridgewater NJ",
    ],
    "oklahoma": ["Dog Training Elite Oklahoma", "Dog Training Elite Tulsa", "Dog Training Elite OKC"],
    "salt-lake-city": ["Dog Training Elite Salt Lake City", "Dog Training Elite SLC"],
    "scottsdale": ["Dog Training Elite Scottsdale", "Dog Training Elite Scottsdale AZ"],
    "south-houston": ["Dog Training Elite South Houston", "Dog Training Elite Houston South"],
    "tooele-valley": ["Dog Training Elite Tooele Valley", "Dog Training Elite Tooele"],
    "tulsa": ["Dog Training Elite Tulsa", "Dog Training Elite Tulsa OK"],
}

# Map empty slug -> market key
SLUG_MARKET = {
    "bridgewater": "bridgewater",
    "carmel": "carmel",
    "carmel-fishers": "carmel",
    "carmel-fishers-in": "carmel",
    "fishers": "carmel",
    "cincinnati": "cincinnati",
    "greater-cincinnati": "cincinnati",
    "des-moines": "des-moines",
    "des-moines-ia": "des-moines",
    "greater-pittsburgh": "greater-pittsburgh",
    "pittsburgh": "greater-pittsburgh",
    "pittsburgh-pa": "greater-pittsburgh",
    "greater-tampa": "greater-tampa",
    "greater-tampa-south-hillsborough": "greater-tampa",
    "south-hillsborough": "greater-tampa",
    "tampa": "greater-tampa",
    "west-tampa": "greater-tampa",
    "kansas-city": "kansas-city",
    "kansas-city-south": "kansas-city",
    "katy": "katy",
    "katy-tx": "katy",
    "knoxville": "knoxville",
    "knoxville-tn": "knoxville",
    "los-angeles": "los-angeles",
    "west-la": "los-angeles",
    "montgomery": "montgomery",
    "montgomery-county": "montgomery",
    "murfreesboro": "murfreesboro",
    "murfreesboro-tn": "murfreesboro",
    "northern-central-new-jersey": "northern-central-new-jersey",
    "northern-central-nj": "northern-central-new-jersey",
    "oklahoma": "oklahoma",
    "salt-lake-city": "salt-lake-city",
    "slc": "salt-lake-city",
    "scottsdale": "scottsdale",
    "scottsdale-az": "scottsdale",
    "south-houston": "south-houston",
    "tooele-valley": "tooele-valley",
    "tooelevalley": "tooele-valley",
    "tulsa": "tulsa",
}


def resolve(key: str, queries: list[str], slug_hint: str) -> tuple[str, str, str]:
    for q in queries:
        places = text_search(key, q, None)
        time.sleep(0.1)
        pid, name = pick_dte_place(places, q, slug_hint)
        if pid:
            return pid, name, f"text:{q}"
        print(f"  no text for '{q}' ({len(places)})")
    q = queries[0]
    maps = f"https://www.google.com/maps/search/{q.replace(' ', '+')}"
    print(f"  playwright → {maps}")
    pid, name = place_id_from_maps_page(maps, q)
    if pid:
        return pid, name, "playwright_maps_search"
    return "", "", "miss"


def main() -> None:
    key = load_env()
    report = json.loads(OUT_REPORT.read_text(encoding="utf-8"))
    cache = json.loads(CACHE.read_text(encoding="utf-8")) if CACHE.exists() else {}
    rows = list(csv.DictReader(OUT_CSV.open(encoding="utf-8")))

    # Collect still-empty slugs
    empty_slugs = [
        slug
        for slug, loc in sorted(report["locations"].items())
        if (loc.get("status") or "") == "empty_listing"
    ]
    by_market: dict[str, list[str]] = defaultdict(list)
    for slug in empty_slugs:
        market = SLUG_MARKET.get(slug, slug)
        by_market[market].append(slug)

    still_miss: list[str] = []
    recovered: list[tuple[str, str, int | None, int]] = []

    try:
        for market, slugs in sorted(by_market.items()):
            # Skip if already ok in cache/report (e.g. carmel)
            if all(
                (report["locations"].get(s, {}).get("status") or "").startswith("ok")
                for s in slugs
            ):
                print(f"\n== {market} already ok, skip ==")
                continue

            queries = MARKET_QUERIES.get(market) or [
                f"Dog Training Elite {market.replace('-', ' ')}"
            ]
            print(f"\n== {market} ({', '.join(slugs)}) ==")
            pid, title_hint, method = resolve(key, queries, slugs[0])
            if not pid:
                print("  MISS")
                still_miss.extend(slugs)
                continue

            reviews, title, rating, count = fetch_five_star(key, pid)
            time.sleep(0.1)
            if title and not is_dte_name(title):
                print(f"  REJECT not DTE: {title}")
                still_miss.extend(slugs)
                continue

            print(
                f"  OK {title} [{pid}] rating={rating} count={count} "
                f"five-star={len(reviews)} via {method}"
            )
            recovered.append((market, title or title_hint, count, len(reviews)))

            rows = [r for r in rows if r.get("seen_on_page", "").strip("/") not in slugs]
            for slug in slugs:
                cache[slug] = pid
                cache[f"{slug}__title"] = title or title_hint
                prev = report["locations"].get(slug, {})
                report["locations"][slug] = {
                    "slugs": [slug],
                    "listing_url": prev.get("listing_url") or "",
                    "place_id": pid,
                    "place_title": title or title_hint,
                    "five_star_count": len(reviews),
                    "status": "ok" if reviews else "ok_no_five_star_in_api_sample",
                    "method": method,
                    "note": "recovered empty_listing via name search",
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
                            "place_title": title or title_hint,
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

    # location_map
    mapping_path = CACHE.parent / "location_map.json"
    mapping = json.loads(mapping_path.read_text(encoding="utf-8")) if mapping_path.exists() else {}
    for slug, loc in report["locations"].items():
        pid = loc.get("place_id") or ""
        if pid.startswith("ChIJ"):
            mapping[slug] = pid
    mapping_path.write_text(json.dumps(mapping, indent=2), encoding="utf-8")

    from collections import Counter

    st = Counter(v.get("status") for v in report["locations"].values())
    report["summary"].update(
        {
            "review_rows": len(rows),
            "unique_dte_place_ids": len({r["place_id"] for r in rows}),
            "status_counts": dict(st),
            "still_miss_slugs": still_miss,
            "recovered_markets": [
                {"market": m, "title": t, "review_count": c, "five_star_sample": n}
                for m, t, c, n in recovered
            ],
        }
    )
    OUT_REPORT.write_text(json.dumps(report, indent=2), encoding="utf-8")

    print("\n=== RECOVERED ===")
    for m, t, c, n in recovered:
        print(f"  {m}: {t} | Google reviews={c} | 5★ sample={n}")
    print("\n=== STILL MISS ===")
    for s in still_miss:
        print(f"  {s}")
    left = [
        s
        for s, loc in sorted(report["locations"].items())
        if not (loc.get("status") or "").startswith("ok")
    ]
    print(f"\nLEFT (not ok): {len(left)}")
    for s in left:
        print(f"  {s} | {report['locations'][s].get('status')}")
    print("rows", len(rows), "status", dict(st))


if __name__ == "__main__":
    main()
