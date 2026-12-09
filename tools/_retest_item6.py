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
        return r.status, r.geturl()


cases = [
    ("https://www.dogtrainingelite.com/greater-nashville", "/murfreesboro"),
    ("https://www.dogtrainingelite.com/new-haven", "/connecticut"),
    ("https://www.dogtrainingelite.com/new-haven/", "/connecticut"),
    ("https://www.dogtrainingelite.com/treasurecoast", "/port-st-lucie"),
    ("https://www.dogtrainingelite.com/arizona/", "/phoenix"),
    ("https://www.dogtrainingelite.com/texas/", "/san-antonio"),
    ("https://www.dogtrainingelite.com/utah/", "/utah-county"),
]

for url, want in cases:
    code, loc = hop(url)
    try:
        st, final = fetch(url)
    except urllib.error.HTTPError as e:
        st, final = e.code, url
    ok = code in (301, 302) and want in (loc or "") and st == 200
    print(("PASS" if ok else "FAIL"), code, url, "->", loc, "| final", st, final)
