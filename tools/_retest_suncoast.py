import base64
import json
import re
import ssl
import urllib.request

CTX = ssl.create_default_context()
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36"
TAMPA_PHONE = "8137553332"
TAMPA_FORM = "FormConfigID-cddff306-d9fb-48d8-9dc2-1dcb6a9f753b"
STPETE_FORM = "FormConfigID-de78d281-1950-4d31-93ff-cee50acefbc5"


class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


def fetch(url, follow=True):
    req = urllib.request.Request(url, headers={"User-Agent": UA, "Cache-Control": "no-cache"})
    if follow:
        opener = urllib.request.build_opener(urllib.request.HTTPSHandler(context=CTX))
    else:
        opener = urllib.request.build_opener(NR(), urllib.request.HTTPSHandler(context=CTX))
    try:
        with opener.open(req, timeout=40) as r:
            return r.status, r.geturl(), r.read().decode("utf-8", "replace"), ""
    except urllib.error.HTTPError as e:
        loc = e.headers.get("Location") or ""
        body = ""
        try:
            body = e.read().decode("utf-8", "replace")
        except Exception:
            pass
        return e.code, loc or url, body, loc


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


def form_ids(html):
    datas = re.findall(r'data-crm-form-widget[^>]*\bdata="([^"]+)"', html)
    ids = []
    for d in datas:
        pad = d + "=" * ((4 - len(d) % 4) % 4)
        try:
            obj = json.loads(base64.b64decode(pad))
            fid = str(obj.get("formId", ""))
            if fid and fid not in ids:
                ids.append(fid)
        except Exception:
            pass
    return ids


def title(html):
    m = re.search(r"<title>(.*?)</title>", html, re.I | re.S)
    return re.sub(r"\s+", " ", m.group(1)).strip()[:90] if m else ""


urls = [
    "https://www.dogtrainingelite.com/suncoast",
    "https://www.dogtrainingelite.com/suncoast?v=pkg",
    "https://www.dogtrainingelite.com/tampa?location=suncoast",
    "https://www.dogtrainingelite.com/tampa?location=suncoast&v=pkg",
    "https://www.dogtrainingelite.com/tampa",
    "https://www.dogtrainingelite.com/locations?v=pkg",
]

print("=== first hop ===")
for u in urls[:-1]:
    code, loc, _, _ = fetch(u, follow=False)
    print(f"{code} {u} -> {loc if loc != u else '(stay)'}")

print("\n=== final ===")
for u in urls:
    code, final, html, err = fetch(u, follow=True)
    ph = phones(html)
    fids = form_ids(html)
    fr = franchise(html)
    tampa_phone = TAMPA_PHONE in "".join(ph) or TAMPA_PHONE in re.sub(r"\D", "", html)
    tampa_form = TAMPA_FORM in fids
    print(f"{code} {u}")
    print(f"  final={final}")
    print(f"  title={title(html)}")
    print(f"  franchise={fr} phones={ph} forms={fids}")
    print(f"  shows_tampa_813={tampa_phone} shows_tampa_form={tampa_form}")
    if "locations" in u:
        # finder card for suncoast
        m = re.search(r"location-box[^>]{0,80}>.*?suncoast.*?</div>\s*</div>", html, re.I | re.S)
        if not m:
            # JSON zip dir
            zm = re.search(r'\{"alias":"suncoast".*?\}', html)
            print("  zip_row", zm.group(0) if zm else "NO suncoast zip row")
        # card by name
        for block in re.finditer(r'<h6 class="name">\s*([^<]+)', html):
            name = block.group(1).strip()
            if "suncoast" in name.lower() or "tampa" in name.lower():
                chunk = html[block.start() : block.start() + 800]
                href = re.search(r'href="([^"]+)"', chunk)
                addr = re.search(r'class="address">\s*([^<]+)', chunk)
                print(f"  CARD name={name} href={href.group(1) if href else '-'} addr={(addr.group(1).strip() if addr else '-')[:80]}")
