#!/usr/bin/env python3
import os
import re
import requests
from dotenv import load_dotenv
from pathlib import Path

load_dotenv(".env", override=True)
key = os.getenv("GOOGLE_PLACES_API_KEY")
s = requests.Session()
s.headers["User-Agent"] = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
)

# Show non-DTE hits for central kentucky style query
for q in [
    "Dog Training Elite central kentucky",
    "Dog Training Elite Lexington",
    "Dog Training Elite Lowcountry",
    "Dog Training Elite Charleston SC",
    "Dog Training Elite Austin",
    "Dog Training Elite Dallas TX",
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
            "maxResultCount": 8,
            "languageCode": "en",
            "regionCode": "US",
        },
        timeout=60,
    )
    places = r.json().get("places") or []
    print("====", q, "hits", len(places))
    for p in places:
        name = (p.get("displayName") or {}).get("text")
        print(" ", name, "|", p.get("id"), "|", (p.get("formattedAddress") or "")[:70])

# Resolve a few share.google / goo.gl listing URLs from google-listings
text = Path("../../clean_theme/inc/google-listings.php").read_text(encoding="utf-8")
pairs = re.findall(r"'([a-z0-9-]+)'\s*=>\s*'([^']*)'", text)
want = {"central-kentucky", "charleston", "austin", "dallas", "raleigh", "providence"}
for slug, url in pairs:
    if slug not in want:
        continue
    print("\n##", slug, url)
    try:
        r = s.get(url, allow_redirects=True, timeout=30)
        final = r.url
        print(" final:", final[:220])
        # tokens
        for pat, label in [
            (r"ChIJ[A-Za-z0-9_-]{20,}", "ChIJ"),
            (r"place_id[=:]([A-Za-z0-9_-]+)", "place_id"),
            (r"kgmid[=/](/g/1[a-zA-Z0-9_]+)", "kgmid"),
            (r"1s(0x[0-9a-fA-F]+:0x[0-9a-fA-F]+)", "fid"),
            (r"/maps/place/([^/@]+)", "title"),
        ]:
            hits = re.findall(pat, final)
            if hits:
                print(" ", label, hits[:3])
        # also scan response HTML lightly
        html = r.text[:80000]
        chij = set(re.findall(r"ChIJ[A-Za-z0-9_-]{20,}", html))
        kg = set(re.findall(r"/g/1[a-zA-Z0-9_]{5,}", html))
        fids = set(re.findall(r"0x[0-9a-fA-F]+:0x[0-9a-fA-F]+", html + final))
        print(" html ChIJ", len(chij), list(chij)[:3])
        print(" html kg", list(kg)[:5])
        print(" html/url fids", list(fids)[:5])
    except Exception as e:
        print(" ERR", e)
