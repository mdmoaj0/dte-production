#!/usr/bin/env python3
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
        "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
    }
)

urls = [
    "https://www.google.com/maps/place/Dog+Training+Elite+Lexington/@38.0506535,-84.6657525,10z/data=!3m1!4b1!4m6!3m5!1s0x88424334dd4a2add:0xa5ab9c4d453fb567!8m2!3d38.0506535!4d-84.6657525!16s%2Fg%2F11pd11_235",
    "https://www.google.com/maps/place/?q=Dog+Training+Elite+Lexington&ftid=0x88424334dd4a2add:0xa5ab9c4d453fb567",
    "https://www.google.com/search?kgmid=/g/11pd11_235&q=Dog+Training+Elite+Lexington&hl=en&gl=us",
    "https://www.google.com/search?kgmid=/g/11rhzy5jwj&q=Dog+Training+Elite+Dallas&hl=en&gl=us",
]

for url in urls:
    print("\n====", url[:120])
    r = s.get(url, allow_redirects=True, timeout=45)
    html = r.text
    print("status", r.status_code, "final", r.url[:160], "len", len(html))
    patterns = {
        "ChIJ": r"ChIJ[A-Za-z0-9_-]{20,}",
        "placeid": r"place(?:_|id|Id)[\"':=\s\\]+([A-Za-z0-9_-]{20,})",
        "ludocid": r"ludocid\\\\u003d(\d+)|ludocid[=:](\d+)",
        "data_cid": r"data-cid=\"(\d+)\"",
        "ftid": r"ftid(=|\\\\u003d)(0x[0-9a-fA-F]+:0x[0-9a-fA-F]+)",
        "kgmid": r"/g/1[a-zA-Z0-9_]{6,}",
        "review_count": r"(\d+)\s+Google reviews",
    }
    for label, pat in patterns.items():
        hits = re.findall(pat, html)
        flat = []
        for h in hits:
            if isinstance(h, tuple):
                flat.append("|".join(x for x in h if x))
            else:
                flat.append(h)
        uniq = list(dict.fromkeys(flat))
        print(label, len(uniq), uniq[:6])

    # Look near APP_INITIALIZATION or placeid strings
    for needle in ["place_id", "placeid", "ChIJ", "ludocid", "Dog Training Elite"]:
        i = html.find(needle)
        print(" needle", needle, i)
        if i >= 0:
            print("  ctx:", html[max(0, i - 40) : i + 80].replace("\n", " ")[:140])
