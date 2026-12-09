#!/usr/bin/env python3
"""Try Google Maps review RPCs with a feature id (no Place ID)."""
import json
import re
import struct
import urllib.parse
import requests

FEATURE_ID = "0x88424334dd4a2add:0xa5ab9c4d453fb567"  # Lexington
s = requests.Session()
s.headers.update(
    {
        "User-Agent": (
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
            "(KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36"
        ),
        "Accept-Language": "en-US,en;q=0.9",
    }
)

# Mint cookies
s.get("https://www.google.com/maps?hl=en&gl=us", timeout=30)

left, right = FEATURE_ID.split(":")
fid1 = struct.unpack(">q", bytes.fromhex(left[2:].zfill(16)))[0]
fid2 = struct.unpack(">q", bytes.fromhex(right[2:].zfill(16)))[0]
print("fid ints", fid1, fid2)

# listentitiesreviews
pb = (
    f"!1m2!1y{fid1}!2y{fid2}"
    f"!2m1!2i0"
    f"!3e3"  # highest ranking
    f"!4m5!3b1!4b1!5b1!6b1!7b1"
    f"!5m2!1s{FEATURE_ID}!7e81"
)
url = (
    "https://www.google.com/maps/preview/review/listentitiesreviews"
    f"?authuser=0&hl=en&gl=us&pb={urllib.parse.quote(pb, safe='')}"
)
print("listentitiesreviews url len", len(url))
r = s.get(url, timeout=45)
print("status", r.status_code, "len", len(r.text), "head", r.text[:200])
txt = r.text
if txt.startswith(")]}'"):
    txt = txt.split("\n", 1)[-1]
# Look for star ratings / review-ish strings
print("5-star markers", len(re.findall(r"\b5\b", txt[:5000])))
print("sample", txt[:800])

# listugcposts style
pb2 = (
    f"!1m6!1s{urllib.parse.quote(FEATURE_ID)}"
    "!6m4!4m1!1e1!4m1!1e3"
    "!2m2!1i20!2s"
    f"!5m2!1sABCDEFG!7e81"
    "!8m9!2b1!3b1!5b1!7b1"
    "!12m4!1b1!2b1!4m1!1e1!11m0!13m1!1e1"
)
url2 = f"https://www.google.com/maps/rpc/listugcposts?authuser=0&hl=en&pb={pb2}"
r2 = s.get(url2, timeout=45)
print("\nlistugcposts", r2.status_code, len(r2.text), r2.text[:300])

# Control: Orlando known place via feature id from a successful OK place
# First get Orlando place details for comparison via Places API, then try finding its ftid via maps URL
orlando_maps = "https://www.google.com/maps/search/?api=1&query=Dog%20Training%20Elite%20Orlando&query_place_id=ChIJB9DQtM5n3KURMxCQemQ2fLw"
r3 = s.get(orlando_maps, allow_redirects=True, timeout=45)
print("\norlando final", r3.url[:250])
print("fid", re.findall(r"1s(0x[0-9a-fA-F]+:0x[0-9a-fA-F]+)", r3.url)[:2])
