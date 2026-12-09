#!/usr/bin/env python3
import os
import requests
from dotenv import load_dotenv

load_dotenv(".env", override=True)
key = os.getenv("GOOGLE_PLACES_API_KEY")
pid = "ChIJ3SpK3TRDQogRZ7U_RU2cq6U"
s = requests.Session()

r = s.get(
    f"https://places.googleapis.com/v1/places/{pid}",
    headers={
        "X-Goog-Api-Key": key,
        "X-Goog-FieldMask": "id,displayName,formattedAddress,rating,userRatingCount,reviews",
    },
    timeout=60,
)
print("new", r.status_code, r.text[:1200])

r2 = s.get(
    "https://maps.googleapis.com/maps/api/place/details/json",
    params={
        "place_id": pid,
        "fields": "place_id,name,formatted_address,rating,user_ratings_total,review",
        "key": key,
    },
    timeout=60,
)
print("legacy", r2.status_code, r2.text[:1200])
