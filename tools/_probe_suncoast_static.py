import re, ssl, urllib.request

CTX = ssl.create_default_context()
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36"
URLS = [
    "https://www.dogtrainingelite.com/suncoast?v=pkg",
    "https://www.dogtrainingelite.com/suncoast/get-started?v=pkg",
    "https://www.dogtrainingelite.com/tampa?v=pkg",
    "https://www.dogtrainingelite.com/tampa/get-started?v=pkg",
    "https://www.dogtrainingelite.com/st-petersburg?v=pkg",
]


def fetch(url):
    req = urllib.request.Request(url, headers={"User-Agent": UA, "Cache-Control": "no-cache"})
    with urllib.request.urlopen(req, context=CTX, timeout=45) as r:
        return r.geturl(), r.read().decode("utf-8", "replace")


def grab(html, pat, flags=re.I):
    m = re.search(pat, html, flags)
    return m.group(1).strip() if m else "-"


for url in URLS:
    final, html = fetch(url)
    title = grab(html, r"<title>(.*?)</title>", re.I | re.S)
    title = re.sub(r"\s+", " ", title)[:80]
    fr = grab(html, r"franchise_slug['\"]?\s*[:=]\s*['\"]([^'\"]+)")
    phones = []
    for p in re.findall(r"tel:([+\d().\-\s]+)", html, re.I):
        n = re.sub(r"\D", "", p)
        if len(n) >= 10 and n not in phones:
            phones.append(n)
    forms = re.findall(r'data-crm-form-widget[^>]{0,400}', html, re.I)
    data_attr = re.findall(r'\bdata=["\']([^"\']{10,120})', html)
    gids = sorted(set(re.findall(r"G-[A-Z0-9]+", html)))
    print("URL", url)
    print("  final", final)
    print("  title", title)
    print("  franchise", fr, "phones", phones[:8])
    print("  ga", gids[:8])
    print("  crm_widgets", len(forms), "data_snips", data_attr[:3])
    if "8137553332" in html.replace("-", "") or "813-755-3332" in html:
        print("  HAS_TAMPA_813")
    if "6562170818" in html.replace("-", "") or "656-217-0818" in html:
        print("  HAS_SUNCOAST_656")
    if "7272713733" in html.replace("-", "") or "727-271-3733" in html:
        print("  HAS_727")
    print()
