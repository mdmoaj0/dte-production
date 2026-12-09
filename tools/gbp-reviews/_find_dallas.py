from pathlib import Path
from dotenv import load_dotenv
import os
import requests

load_dotenv(Path(__file__).with_name(".env"), override=True)
key = os.getenv("GOOGLE_PLACES_API_KEY", "").strip()
queries = [
    "Dog Training Elite Dallas Texas",
    "Dog Training Elite Dallas TX",
    "Dog Training Elite DFW",
    "Dog Training Elite Fort Worth",
]
for q in queries:
    r = requests.post(
        "https://places.googleapis.com/v1/places:searchText",
        headers={
            "X-Goog-Api-Key": key,
            "X-Goog-FieldMask": "places.id,places.displayName,places.formattedAddress",
            "Content-Type": "application/json",
        },
        json={"textQuery": q, "maxResultCount": 5},
        timeout=60,
    )
    print("====", q, r.status_code)
    for p in r.json().get("places") or []:
        print(
            p.get("id"),
            "|",
            (p.get("displayName") or {}).get("text"),
            "|",
            p.get("formattedAddress"),
        )
