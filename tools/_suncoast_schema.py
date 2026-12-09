import json
import re
import ssl
import urllib.request

CTX = ssl.create_default_context()
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36"
req = urllib.request.Request(
    "https://www.dogtrainingelite.com/suncoast?v=pkg",
    headers={"User-Agent": UA},
)
html = urllib.request.urlopen(req, context=CTX, timeout=40).read().decode("utf-8", "replace")
for m in re.finditer(r'<script type="application/ld\+json">(.*?)</script>', html, re.I | re.S):
    try:
        obj = json.loads(m.group(1))
    except Exception:
        continue
    print(json.dumps(obj, indent=2)[:2500])
    print("---")
