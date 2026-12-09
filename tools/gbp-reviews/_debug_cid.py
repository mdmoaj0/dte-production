#!/usr/bin/env python3
import os
import re
import requests
from dotenv import load_dotenv

load_dotenv(".env", override=True)
key = os.getenv("GOOGLE_PLACES_API_KEY")
s = requests.Session()
s.headers["User-Agent"] = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
)

samples = {
    "lexington": "0x88424334dd4a2add:0xa5ab9c4d453fb567",
    "raleigh": "0x66fc87fdf2fe58cb:0x2acd0c1e2b336b69",
    "charleston": "0xa75d9c44ba2d2523:0x157e3c9b71b0fe36",
    "providence": "0xf3e0209f40f80cf:0xb6172ffb4732bd21",
}

for name, fid in samples.items():
    left, right = fid.split(":")
    cid = int(right, 16)
    print(f"\n## {name} fid={fid} cid={cid}")

    # Legacy Place Details by cid
    r = s.get(
        "https://maps.googleapis.com/maps/api/place/details/json",
        params={"cid": str(cid), "fields": "place_id,name,rating,user_ratings_total,url", "key": key},
        timeout=60,
    )
    print(" legacy details", r.status_code, r.text[:350])

    # maps?cid redirect
    r2 = s.get(f"https://www.google.com/maps?cid={cid}", allow_redirects=True, timeout=30)
    print(" maps cid final", r2.url[:220])
    chij = re.findall(r"ChIJ[A-Za-z0-9_-]{20,}", r2.url)
    print(" ChIJ in url", chij[:3])
    fids = re.findall(r"1s(0x[0-9a-fA-F]+:0x[0-9a-fA-F]+)", r2.url)
    print(" fid in url", fids[:2])
    title = re.findall(r"/maps/place/([^/@]+)", r2.url)
    print(" title", title[:1])

# Try kgmid path for Dallas
print("\n## dallas kgmid")
r = s.get(
    "https://www.google.com/maps/search/?api=1&query=Dog%20Training%20Elite%20Dallas&query_place_id=",
    timeout=30,
)
# Open knowledge panel via maps
r = s.get("https://www.google.com/maps?q=Dog+Training+Elite+Dallas&kgmid=/g/11rhzy5jwj", allow_redirects=True, timeout=30)
print(" final", r.url[:250])
print(" ChIJ", re.findall(r"ChIJ[A-Za-z0-9_-]{20,}", r.url)[:3])
print(" fid", re.findall(r"1s(0x[0-9a-fA-F]+:0x[0-9a-fA-F]+)", r.url)[:2])
