import re, ssl, urllib.request

CTX = ssl.create_default_context()
UA = "Mozilla/5.0 DTE-qa"
URLS = [
    "https://www.dogtrainingelite.com/tampa/get-started?location=suncoast",
    "https://www.dogtrainingelite.com/tampa/get-started",
    "https://www.dogtrainingelite.com/suncoast/get-started",
    "https://www.dogtrainingelite.com/boston/get-started?location=north-boston",
    "https://www.dogtrainingelite.com/north-boston/get-started",
    "https://www.dogtrainingelite.com/chicago/get-started?location=western-chicago",
    "https://www.dogtrainingelite.com/naperville/get-started",
    "https://www.dogtrainingelite.com/las-vegas/get-started?location=henderson",
    "https://www.dogtrainingelite.com/henderson/get-started",
    "https://www.dogtrainingelite.com/murfreesboro/get-started",
    "https://www.dogtrainingelite.com/nashville/get-started",
    "https://www.dogtrainingelite.com/montgomery-county/get-started",
    "https://www.dogtrainingelite.com/howard-county/get-started",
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


for url in URLS:
    try:
        final, html = fetch(url)
    except Exception as e:
        print("ERR", url, e)
        continue
    fr = re.search(r"franchise_slug['\"]?\s*[:=]\s*['\"]([^'\"]+)", html)
    print(url)
    print("  final", final)
    print("  phones", phones(html)[:6], "franchise", fr.group(1) if fr else "-")
    if "gform" in html.lower() or "gravity" in html.lower():
        print("  has_gform", True)
    loc = re.findall(r"location[=:]['\"]?([a-z0-9\-]+)", html, re.I)
    uniq = []
    for x in loc:
        x = x.lower()
        if x not in uniq:
            uniq.append(x)
    print("  loc_tokens", uniq[:12])
