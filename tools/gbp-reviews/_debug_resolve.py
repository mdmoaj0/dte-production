#!/usr/bin/env python3
import os
import re
import requests
from dotenv import load_dotenv

load_dotenv(".env", override=True)
key = os.getenv("GOOGLE_PLACES_API_KEY")
s = requests.Session()
s.headers["User-Agent"] = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36"
)

for q in [
    "Dog Training Elite Lexington",
    "Dog Training Elite",
    '"Dog Training Elite" Lexington KY',
]:
    r = s.post(
        "https://places.googleapis.com/v1/places:searchText",
        headers={
            "X-Goog-Api-Key": key,
            "X-Goog-FieldMask": "places.id,places.displayName,places.formattedAddress",
            "Content-Type": "application/json",
        },
        json={
            "textQuery": q,
            "maxResultCount": 5,
            "languageCode": "en",
            "regionCode": "US",
            "locationBias": {
                "circle": {
                    "center": {"latitude": 38.0506535, "longitude": -84.6657525},
                    "radius": 50000.0,
                }
            },
        },
        timeout=60,
    )
    print("Q", q, "status", r.status_code)
    places = r.json().get("places") or []
    for p in places:
        print(
            " ",
            (p.get("displayName") or {}).get("text"),
            p.get("id"),
            (p.get("formattedAddress") or "")[:60],
        )
    if not places:
        print(" ", r.text[:300])

maps = "https://www.google.com/maps/place/Dog+Training+Elite+Lexington/@38.0506535,-84.6657525,10z"
r = s.get(maps, timeout=30, allow_redirects=True)
print("maps final", r.url[:180], "len", len(r.text))
ids = set(re.findall(r"ChIJ[A-Za-z0-9_-]{20,}", r.text))
print("ChIJ count", len(ids))
for i in list(ids)[:10]:
    print(" ", i)
m = re.findall(r'"place_id"\s*:\s*"(ChIJ[^"]+)"', r.text)
print("json place_ids", m[:8])
# hex feature ids in data param
fids = re.findall(r"1s(0x[0-9a-fA-F]+:0x[0-9a-fA-F]+)", r.url)
print("url fids", fids[:5])
fids2 = re.findall(r"0x[0-9a-fA-F]+:0x[0-9a-fA-F]+", r.text)
print("html fid sample", fids2[:5])
