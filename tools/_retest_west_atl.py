import re
import ssl
import urllib.request

CTX = ssl.create_default_context()
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36"


class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


def hop(url):
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    op = urllib.request.build_opener(NR(), urllib.request.HTTPSHandler(context=CTX))
    try:
        with op.open(req, timeout=40) as r:
            return r.status, r.geturl()
    except urllib.error.HTTPError as e:
        return e.code, e.headers.get("Location") or ""


def fetch(url):
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    with urllib.request.urlopen(req, context=CTX, timeout=40) as r:
        return r.status, r.geturl(), r.read().decode("utf-8", "replace")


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
    return re.sub(r"\s+", " ", m.group(1)).strip()[:90] if m else ""


for u in [
    "https://www.dogtrainingelite.com/west-atlanta",
    "https://www.dogtrainingelite.com/atlanta",
    "https://www.dogtrainingelite.com/atlanta/cities-we-serve/west-atlanta",
]:
    c, loc = hop(u)
    print("HOP", c, u, "->", loc)
    st, final, html = fetch(u)
    print(" FINAL", st, final)
    print(" title", title(html), "franchise", franchise(html), "phones", phones(html)[:4])
    print()
