import base64
import json
import re
import ssl
import urllib.request

CTX = ssl.create_default_context()
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36"
URLS = [
    "https://www.dogtrainingelite.com/suncoast?v=pkg",
    "https://www.dogtrainingelite.com/tampa?v=pkg",
    "https://www.dogtrainingelite.com/st-petersburg?v=pkg",
]


def fetch(url):
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    with urllib.request.urlopen(req, context=CTX, timeout=40) as r:
        return r.read().decode("utf-8", "replace")


def form_ids(html):
    datas = re.findall(r'data-crm-form-widget[^>]*\bdata="([^"]+)"', html)
    if not datas:
        datas = re.findall(r"data-crm-form-widget[^>]*\bdata='([^']+)'", html)
    ids = []
    for d in datas:
        pad = d + "=" * ((4 - len(d) % 4) % 4)
        try:
            obj = json.loads(base64.b64decode(pad))
            ids.append(str(obj.get("formId", obj)))
        except Exception:
            ids.append("decode_err")
    return list(dict.fromkeys(ids))


for url in URLS:
    html = fetch(url)
    print(url)
    print(" ", form_ids(html))
