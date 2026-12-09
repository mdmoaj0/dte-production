#!/usr/bin/env python3
import os
import requests
from dotenv import load_dotenv

load_dotenv(".env", override=True)
key = os.getenv("GOOGLE_PLACES_API_KEY")
s = requests.Session()

queries = [
    ("Dog Training Elite Lexington", 38.0506535, -84.6657525),
    ("Dog Training Elite Lowcountry", 32.9417755, -79.946407),
    ("Dog Training Elite Dallas", 32.7767, -96.7970),
    ("Dog Training Elite Austin", 30.2672, -97.7431),
    ("Dog Training Elite Rhode Island", 41.6604191, -71.3142484),
]

for q, lat, lng in queries:
    print(f"\n## {q}")
    # Legacy find place
    r = s.get(
        "https://maps.googleapis.com/maps/api/place/findplacefromtext/json",
        params={
            "input": q,
            "inputtype": "textquery",
            "fields": "place_id,name,formatted_address,rating,user_ratings_total",
            "locationbias": f"point:{lat},{lng}",
            "key": key,
        },
        timeout=60,
    )
    print(" findplace", r.status_code, r.text[:400])

    # Legacy text search
    r = s.get(
        "https://maps.googleapis.com/maps/api/place/textsearch/json",
        params={"query": q, "location": f"{lat},{lng}", "radius": 50000, "key": key},
        timeout=60,
    )
    print(" textsearch", r.status_code, r.text[:400])

    # New Autocomplete
    r = s.post(
        "https://places.googleapis.com/v1/places:autocomplete",
        headers={
            "X-Goog-Api-Key": key,
            "Content-Type": "application/json",
        },
        json={
            "input": q,
            "includedPrimaryTypes": ["establishment"],
            "locationBias": {
                "circle": {
                    "center": {"latitude": lat, "longitude": lng},
                    "radius": 50000.0,
                }
            },
            "regionCode": "US",
            "languageCode": "en",
        },
        timeout=60,
    )
    print(" autocomplete", r.status_code, r.text[:500])
