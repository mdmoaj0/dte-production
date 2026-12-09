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
    return re.sub(r"\s+", " ", m.group(1)).strip()[:80] if m else ""


cases = [
    (
        "https://www.dogtrainingelite.com/boston?location=north-boston",
        "/north-boston",
        "6173718861",
        "north-boston",
        "southie",
        "7745163649",
    ),
    (
        "https://www.dogtrainingelite.com/chicago?location=western-chicago",
        "/naperville",
        "6304454084",
        "naperville",
        "chicagoland",
        "2622446302",
    ),
    (
        "https://www.dogtrainingelite.com/las-vegas?location=henderson",
        "/henderson",
        "7025513647",
        "henderson",
        "las-vegas",
        "7028794211",
    ),
]

for url, want_path, want_phone, want_fr, bad_fr, bad_phone in cases:
    code, loc = hop(url)
    print(f"HOP {code} {url}")
    print(f"  Location: {loc}")
    ok_301 = code == 301 and want_path in (loc or "")
    status, final, html = fetch(url)
    ph = phones(html)
    fr = franchise(html)
    print(f"  FINAL {status} {final}")
    print(f"  title={title(html)} franchise={fr} phones={ph}")
    good = (
        ok_301
        and want_path in final
        and want_fr == fr
        and want_phone in ph
        and bad_fr != fr
        and bad_phone not in ph
    )
    print(f"  RESULT={'PASS' if good else 'FAIL'}")
    print()
