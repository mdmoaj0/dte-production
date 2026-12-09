#!/usr/bin/env python3
import re
import ssl
import urllib.request

UA = "Mozilla/5.0"
CTX = ssl.create_default_context()
req = urllib.request.Request(
    "https://dtelite.wpenginepowered.com/houston/",
    headers={"User-Agent": UA},
)
with urllib.request.urlopen(req, timeout=40, context=CTX) as r:
    t = r.read().decode("utf-8", "replace")

# Call Us anchors
for m in re.finditer(r"<a[^>]{0,200}>[\s\S]{0,40}Call[\s\S]{0,40}</a>", t, re.I):
    print(re.sub(r"\s+", " ", m.group(0))[:220])
    print("---")

# phone from location config snippets
for pat in [
    r"phone[^<]{0,80}",
    r"tracking_phone[^,]{0,60}",
    r"primary_phone[^,]{0,60}",
    r"\"phone\"\s*:\s*\"[^\"]+\"",
]:
    hits = re.findall(pat, t, re.I)
    if hits:
        print("PAT", pat, "->", hits[:5])
