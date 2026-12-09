#!/usr/bin/env python3
"""Dump Maps HTML around the place feature id to find usable tokens."""
import re
import requests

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

url = (
    "https://www.google.com/maps/place/Dog+Training+Elite+Lexington/"
    "@38.0506535,-84.6657525,10z/data=!3m1!4b1!4m6!3m5!1s0x88424334dd4a2add:0xa5ab9c4d453fb567"
    "!8m2!3d38.0506535!4d-84.6657525!16s%2Fg%2F11pd11_235"
)
r = s.get(url, timeout=45)
html = r.text
needle = "0xa5ab9c4d453fb567"
i = html.find(needle)
print("idx", i, "len", len(html))
chunk = html[i : i + 2500]
print(chunk)
print("\n--- escaped unicode place-ish ---")
for m in re.finditer(r"\\u003d|place|review|rating|ChIJ|cid|0x", chunk, re.I):
    pass
# Write chunk for inspection
Path = __import__("pathlib").Path
Path("_lexington_chunk.txt").write_text(chunk, encoding="utf-8")
Path("_lexington_full.html").write_text(html, encoding="utf-8")
print("wrote files")

# Try maps preview endpoint
cid = int("a5ab9c4d453fb567", 16)
preview = f"https://www.google.com/maps/preview/place?authuser=0&hl=en&gl=us&q=Dog+Training+Elite+Lexington&pb=!1m14!1s0x88424334dd4a2add:0xa5ab9c4d453fb567!3m8!1m3!1d10000!2d-84.6657525!3d38.0506535!3m2!1i1024!2i768!4f13.1!4m2!3d38.0506535!4d-84.6657525"
r2 = s.get(preview, timeout=45)
print("preview", r2.status_code, len(r2.text), r2.text[:300])
Path("_lexington_preview.txt").write_text(r2.text[:20000], encoding="utf-8")
print("ChIJ in preview", re.findall(r"ChIJ[A-Za-z0-9_-]{15,}", r2.text)[:5])
print("placeid in preview", re.findall(r"place_id\\\\?\"?:?\\\\?\"?(ChIJ[^\\\"\s]+)", r2.text)[:5])
