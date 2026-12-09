#!/usr/bin/env python3
import re
import ssl
import urllib.request

UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
CTX = ssl.create_default_context()
BASE = "https://dtelite.wpenginepowered.com"


def fetch(path):
    url = path if path.startswith("http") else BASE + path
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    try:
        with urllib.request.urlopen(req, timeout=40, context=CTX) as r:
            return r.status, r.geturl(), r.read().decode("utf-8", "replace")
    except Exception as e:  # noqa: BLE001
        code = getattr(e, "code", 0)
        body = ""
        if hasattr(e, "read"):
            try:
                body = e.read().decode("utf-8", "replace")
            except Exception:
                body = ""
        return code, str(e), body


st, url, t = fetch("/")
links = sorted(set(re.findall(r'href="([^"]*facilit[^"]*)"', t, re.I)))
print("facility links", links[:20])
for p in ["/facilitytraining", "/facility-training", "/training/facility"]:
    s, u, _ = fetch(p)
    print(p, s, u)

for p in ["/northeast-ohio/", "/northeast-ohio/pricing", "/northeast-ohio/get-started"]:
    s, u, body = fetch(p)
    print(p, s, u[:90], "tel=", bool(re.search(r"tel:", body, re.I)), "len", len(body))

for slug in ["houston", "tampa", "boston", "chicago", "albuquerque", "phoenix", "las-vegas"]:
    s, u, body = fetch(f"/{slug}/")
    tels = re.findall(r'href=["\'](tel:[^"\']+)', body, re.I)
    call = "Call" in body and re.search(r"\d{3}[-.\s]?\d{3}[-.\s]?\d{4}", body)
    print(slug, "status", s, "tels", tels[:3], "has_call_digits", bool(call))
