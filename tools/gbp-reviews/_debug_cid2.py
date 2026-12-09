#!/usr/bin/env python3
import os
import requests
from dotenv import load_dotenv

load_dotenv(".env", override=True)
key = os.getenv("GOOGLE_PLACES_API_KEY")
s = requests.Session()

samples = {
    "lexington": "0xa5ab9c4d453fb567",
    "raleigh": "0x2acd0c1e2b336b69",
    "charleston": "0x157e3c9b71b0fe36",
    "providence": "0xb6172ffb4732bd21",
    "eiffel_control": "0x8ddca9ee380ef7e0",
}

for name, cid in samples.items():
    print(f"\n## {name} cid={cid}")
    for val in [cid, str(int(cid, 16)), cid[2:]]:
        r = s.get(
            "https://maps.googleapis.com/maps/api/place/details/json",
            params={"cid": val, "fields": "place_id,name,rating,user_ratings_total,url", "key": key},
            timeout=60,
        )
        print("  cid param", val[:24], "->", r.text[:280].replace("\n", " "))
