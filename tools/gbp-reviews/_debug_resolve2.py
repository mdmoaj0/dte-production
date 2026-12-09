#!/usr/bin/env python3
import json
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

# Full raw Text Search responses
for q in ["Dog Training Elite Orlando", "Dog Training Elite", "Starbucks Lexington KY"]:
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
        },
        timeout=60,
    )
    print("====", q, r.status_code)
    print(r.text[:500])
    print()

# Inspect Maps HTML for useful tokens
maps = "https://www.google.com/maps/place/Dog+Training+Elite+Lexington/@38.0506535,-84.6657525,10z"
r = s.get(maps, timeout=30, allow_redirects=True)
html = r.text
print("maps len", len(html))
for pat in [
    r"ChIJ[A-Za-z0-9_-]+",
    r"placeid[=:\\\"]+[A-Za-z0-9_-]+",
    r"/g/1[a-z0-9_]+",
    r"ludocid[^0-9]*([0-9]+)",
    r"0x[0-9a-fA-F]{4,}:0x[0-9a-fA-F]{4,}",
    r"maps/place/[^\"'\\s]+",
]:
    hits = re.findall(pat, html, flags=re.I)
    print(pat, "->", len(hits), "sample", hits[:5])

# Dump a slice around Dog Training
idx = html.lower().find("dog training")
print("idx", idx)
if idx >= 0:
    print(html[idx : idx + 400])

# Try Place Details on a known good ID from earlier run
pid = "ChIJB9DQtM5n3KURMxCQemQ2fLw"  # Orlando
r = s.get(
    f"https://places.googleapis.com/v1/places/{pid}",
    headers={
        "X-Goog-Api-Key": key,
        "X-Goog-FieldMask": "id,displayName,rating,userRatingCount,reviews",
    },
    timeout=60,
)
print("details orlando", r.status_code, r.text[:400])
