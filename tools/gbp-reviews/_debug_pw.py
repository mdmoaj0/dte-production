#!/usr/bin/env python3
from sync_all_fresh import place_id_from_maps_page, close_browser, fetch_five_star, load_env

url = (
    "https://www.google.com/maps/place/Dog+Training+Elite+Lexington/"
    "@38.0506535,-84.6657525,10z/data=!3m1!4b1!4m6!3m5!1s0x88424334dd4a2add:0xa5ab9c4d453fb567"
    "!8m2!3d38.0506535!4d-84.6657525!16s%2Fg%2F11pd11_235"
)
try:
    pid, title = place_id_from_maps_page(url, "Dog Training Elite Lexington")
    print("pid", pid, "title", title)
    if pid:
        key = load_env()
        reviews, t, rating, count = fetch_five_star(key, pid)
        print("details", t, rating, count, "five", len(reviews))
        for r in reviews:
            print("-", r["author"], r["body"][:80])
finally:
    close_browser()
