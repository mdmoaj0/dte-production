#!/usr/bin/env python3
import re
import urllib.request

UA = {"User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"}

SLUGS = [
    "fort-lauderdale",
    "tampa",
    "orlando",
    "dallas",
    "phoenix",
    "scottsdale",
    "los-angeles",
    "suncoast",
    "north-boston",
    "denver",
    "chicago",
    "atlanta",
    "nashville",
    "austin",
    "san-antonio",
    "jacksonville",
    "charlotte",
    "raleigh",
    "miami",
    "west-palm-beach",
]


def fetch(url: str) -> tuple[int, str]:
    req = urllib.request.Request(url, headers=UA)
    try:
        with urllib.request.urlopen(req, timeout=40) as r:
            return r.status, r.read().decode("utf-8", "ignore")
    except Exception as e:
        code = getattr(getattr(e, "code", None), "__int__", lambda: None)()
        if hasattr(e, "code"):
            return int(e.code), ""
        return 0, str(e)


def main() -> None:
    for slug in SLUGS:
        leave = f"https://www.dogtrainingelite.com/{slug}/about/reviews/leave-a-review"
        index = f"https://www.dogtrainingelite.com/{slug}/about/reviews"
        sc, html = fetch(leave)
        thumbs = "wi-leave-a-review-thumbs" in html
        google = "dte-leave-review-google" in html
        fb = "dte-leave-review-facebook" in html
        fallback = "A team member can help you leave a review" in html
        chat = "webchat-client" in html or "webchat-floating" in html
        g_href = ""
        m = re.search(r'class="[^"]*dte-leave-review-google[^"]*"[^>]*href="([^"]+)"', html)
        if not m:
            m = re.search(r'href="([^"]+)"[^>]*class="[^"]*dte-leave-review-google', html)
        if m:
            g_href = m.group(1)[:80]
        isc, ihtml = fetch(index)
        cta = "leave-a-review" in ihtml
        print(
            f"{slug:22} leave={sc} thumbs={int(thumbs)} g={int(google)} fb={int(fb)} "
            f"fallback={int(fallback)} chat={int(chat)} cta={isc}:{int(cta)} gurl={g_href or '-'}"
        )


if __name__ == "__main__":
    main()
