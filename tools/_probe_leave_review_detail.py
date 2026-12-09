#!/usr/bin/env python3
import urllib.request

UA = {"User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36"}
SLUGS = ["miami", "north-boston", "tampa", "scottsdale", "los-angeles", "fort-lauderdale"]


def fetch(url: str) -> str:
    req = urllib.request.Request(url, headers=UA)
    with urllib.request.urlopen(req, timeout=40) as r:
        return r.read().decode("utf-8", "ignore")


for slug in SLUGS:
    url = f"https://www.dogtrainingelite.com/{slug}/about/reviews/leave-a-review"
    try:
        html = fetch(url)
    except Exception as e:
        print(slug, "ERR", e)
        continue
    print("====", slug, "len", len(html))
    for pat in [
        "wi-leave-a-review-thumbs",
        '<div class="reviews-list">',
        "Hear From Our Customers",
        "Would you recommend",
        "dte-leave-review",
        "A team member can help you leave a review",
        "webchat-client",
        "cdn.apigateway.co",
        "Page not found",
        "404",
        "</main>",
    ]:
        print(f"  {pat!r}: {pat in html}")
