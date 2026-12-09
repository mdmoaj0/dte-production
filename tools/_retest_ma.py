import base64
import json
import re
import ssl
import urllib.request

CTX = ssl.create_default_context()
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36"
SLUGS = ["fitchburg", "lowell", "north-boston", "north-shore", "worcester"]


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
    return re.sub(r"\s+", " ", m.group(1)).strip()[:80] if m else ""


for slug in SLUGS:
    for path in (f"https://www.dogtrainingelite.com/{slug}", f"https://www.dogtrainingelite.com/{slug}/get-started"):
        try:
            st, final, html = fetch(path)
        except Exception as e:
            print("ERR", path, e)
            continue
        gform = "gform" in html.lower() or "gravity" in html.lower()
        wp_form = "wpcf7" in html or "contact-form-7" in html
        oak = "oak_contact_form" in html
        chat = "data-widget-id" in html or "webchat-client" in html
        print(st, final)
        print(
            "  title",
            title(html),
            "fr",
            franchise(html),
            "phones",
            phones(html)[:4],
        )
        print(
            "  vendasta",
            form_ids(html)[:2] or "-",
            "gform",
            gform,
            "cf7",
            wp_form,
            "oak_form",
            oak,
            "chat",
            chat,
        )
        print()
