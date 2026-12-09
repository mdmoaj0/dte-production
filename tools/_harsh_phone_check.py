#!/usr/bin/env python3
import re
import ssl
import urllib.request

UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
CTX = ssl.create_default_context()
BASE = "https://dtelite.wpenginepowered.com"
SLUGS = [
    "houston",
    "tampa",
    "boston",
    "chicago",
    "albuquerque",
    "phoenix",
    "las-vegas",
    "austin",
    "cleveland",
    "philadelphia",
    "orlando",
]


def fetch(path):
    req = urllib.request.Request(BASE + path, headers={"User-Agent": UA})
    with urllib.request.urlopen(req, timeout=40, context=CTX) as r:
        return r.geturl(), r.read().decode("utf-8", "replace")


for slug in SLUGS:
    url, t = fetch(f"/{slug}/")
    tels = re.findall(r'href=["\'](tel:[^"\']+)', t, re.I)
    # Call Us buttons without tel
    call_btns = len(re.findall(r">Call(?:\sUs)?<", t, re.I))
    digits = re.findall(r"(?:Call\s*)?(\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4})", t)
    # phone meta / data attrs
    data_phone = re.findall(r'data-(?:phone|tel)=["\']([^"\']+)', t, re.I)
    print(
        f"{slug:14} final={url.replace(BASE,'')[:28]:28} tels={tels[:2]} "
        f"call_btns={call_btns} sample_digits={digits[:2]} data_phone={data_phone[:2]}"
    )
