#!/usr/bin/env python3
import time
from sync_all_fresh import (
    close_browser,
    fetch_five_star,
    is_dte_name,
    load_env,
    place_id_from_maps_page,
    text_search,
    pick_dte_place,
)

key = load_env()
queries = [
    "Dog Training Elite Des Moines",
    "Dog Training Elite Des Moines IA",
]
bias = (41.5868, -93.6250)
pid = title = ""
try:
    for q in queries:
        places = text_search(key, q, bias)
        time.sleep(0.1)
        print(f"text '{q}' hits={len(places)}")
        for p in places:
            print(" ", (p.get("displayName") or {}).get("text"), "|", p.get("id"), "|", (p.get("formattedAddress") or "")[:70])
        pid, title = pick_dte_place(places, q, "des-moines")
        if pid:
            break
    if not pid:
        maps = "https://www.google.com/maps/search/Dog+Training+Elite+Des+Moines"
        print("playwright", maps)
        pid, title = place_id_from_maps_page(maps, "Dog Training Elite Des Moines")
    print("resolved", pid, title)
    if not pid:
        raise SystemExit("MISS")
    reviews, place_title, rating, count = fetch_five_star(key, pid)
    print("PLACE", place_title)
    print("RATING", rating)
    print("REVIEW_COUNT", count)
    print("FIVE_STAR_SAMPLE", len(reviews))
    if place_title and not is_dte_name(place_title):
        print("WARNING: not DTE name")
    for r in reviews:
        print("-", r["author"], r["body"][:80].replace("\n", " "))
finally:
    close_browser()
