#!/usr/bin/env python3
import re
import urllib.error
import urllib.request
from html import unescape

STAGE = "https://dogtrainings.wpenginepowered.com"
UA = "Mozilla/5.0"


class StopRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):  # noqa: ANN001
        return None


OPENER = urllib.request.build_opener(StopRedirect)


def get(url: str):
    req = urllib.request.Request(url, headers={"User-Agent": UA}, method="GET")
    try:
        with OPENER.open(req, timeout=25) as r:
            body = r.read(5000).decode("utf-8", "replace")
            return r.status, body, {k.lower(): v for k, v in r.headers.items()}
    except urllib.error.HTTPError as e:
        body = e.read(5000).decode("utf-8", "replace") if e.fp else ""
        return e.code, body, {k.lower(): v for k, v in (e.headers.items() if e.headers else [])}
    except Exception as e:  # noqa: BLE001
        return 0, str(e), {}


candidates = [
    "/package-details",
    "/careers",
    "/es",
    "/chicago",
    "/chicagoland",
    "/austintx",
    "/austin",
    "/northeast-ohio",
    "/cleveland",
    "/west-houston",
    "/south-houston",
    "/north-orlando",
    "/orlando-fl",
    "/albuquerque/package-details",
    "/phoenix/package-details",
    "/las-vegas/package-details",
    "/albuquerque/cities-we-serve",
    "/austin/cities-we-serve/del-valle",
    "/albuquerque/blog?post=service-dogs",
    "/blog/service-dogs",
    "/atlanta/es",
    "/tampa/es",
    "/dallas/es",
    "/kentuckiana",
    "/bridgewater",
    "/carmel-fishers",
    "/columbia-sc",
    "/davis-weber-county",
]

print("status path | redirect | title")
for path in candidates:
    st, body, hdr = get(STAGE + path)
    title = ""
    m = re.search(r"<title[^>]*>(.*?)</title>", body, re.I | re.S)
    if m:
        title = re.sub(r"\s+", " ", unescape(m.group(1))).strip()[:80]
    loc = hdr.get("location", "")
    print(f"{st:3} {path} | {loc[:70]} | {title}")
