import re
import ssl
import urllib.request

CTX = ssl.create_default_context()
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36"
URLS = [
    "https://www.dogtrainingelite.com/murfreesboro",
    "https://www.dogtrainingelite.com/nashville",
    "https://www.dogtrainingelite.com/montgomery-county",
    "https://www.dogtrainingelite.com/howard-county",
]


def fetch(url):
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    with urllib.request.urlopen(req, context=CTX, timeout=40) as r:
        return r.geturl(), r.read().decode("utf-8", "replace")


def phones(html):
    out = []
    for p in re.findall(r"tel:([+\d().\-\s]+)", html, re.I):
        n = re.sub(r"\D", "", p)
        if len(n) >= 10 and n not in out:
            out.append(n)
    return out


def franchise(html):
    m = re.search(r"franchise_slug['\"]?\s*[:=]\s*['\"]([^'\"]+)", html)
    return m.group(1) if m else "-"


def title(html):
    m = re.search(r"<title>(.*?)</title>", html, re.I | re.S)
    return re.sub(r"\s+", " ", m.group(1)).strip()[:80] if m else ""


for url in URLS:
    final, html = fetch(url)
    print(url)
    print("  final", final)
    print("  title", title(html))
    print("  franchise", franchise(html), "phones", phones(html)[:6])
    print()
