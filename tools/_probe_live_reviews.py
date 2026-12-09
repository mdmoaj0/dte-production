#!/usr/bin/env python3
import re
import ssl
import urllib.request

CTX = ssl.create_default_context()
UA = {"User-Agent": "Mozilla/5.0 DTE-review-check"}
DUMP = ("Jason Goodson", "Lydia Edwards")

URLS = [
    "https://www.dogtrainingelite.com/austin/about/reviews",
    "https://www.dogtrainingelite.com/houston/about/reviews",
    "https://www.dogtrainingelite.com/fort-lauderdale/about/reviews",
    "https://www.dogtrainingelite.com/phoenix/about/reviews",
    "https://www.dogtrainingelite.com/albuquerque/about/reviews",
    "https://www.dogtrainingelite.com/orlando/about/reviews",
    "https://www.dogtrainingelite.com/chicago/about/reviews",
    "https://www.dogtrainingelite.com/gilbert/about/reviews",
]


def fetch(url: str) -> str:
    req = urllib.request.Request(url, headers=UA)
    with urllib.request.urlopen(req, context=CTX, timeout=40) as resp:
        return resp.read().decode("utf-8", "replace")


def names_from(html: str):
    block = ""
    m = re.search(r'<div class="reviews-list">(.*?)</div>\s*</div>\s*</div>\s*</div>\s*</div>', html, re.S)
    if m:
        block = m.group(1)
    else:
        start = html.find('<div class="reviews-list">')
        block = html[start : start + 25000] if start != -1 else html
    names = re.findall(r'<div class="name">\s*(.*?)\s*</div>', block)
    dates = re.findall(r'<div class="date-source">\s*(.*?)\s*-', block)
    stars = [len(re.findall(r"fa-star", card)) for card in re.findall(r'<div class="stars">(.*?)</div>', block, re.S)]
    return names, dates, stars, "Jason Goodson" in html and "Lydia Edwards" in html


for url in URLS:
    try:
        html = fetch(url)
    except Exception as e:
        print(f"FAIL {url} {e}")
        continue
    names, dates, stars, dump = names_from(html)
    print("=" * 72)
    print(url)
    print(f"count={len(names)} dump={dump} stars={stars[:8]}")
    for i, name in enumerate(names[:8]):
        date = dates[i] if i < len(dates) else ""
        print(f"  - {name} | {re.sub('<[^>]+>', '', date)[:40]}")
