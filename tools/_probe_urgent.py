from __future__ import annotations

import re
import ssl
import urllib.request

CTX = ssl.create_default_context()
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) DTE-qa"
URLS = [
    "https://www.dogtrainingelite.com/suncoast",
    "https://www.dogtrainingelite.com/tampa?location=suncoast",
    "https://www.dogtrainingelite.com/tampa",
    "https://www.dogtrainingelite.com/boston?location=north-boston",
    "https://www.dogtrainingelite.com/north-boston",
    "https://www.dogtrainingelite.com/chicago?location=western-chicago",
    "https://www.dogtrainingelite.com/naperville",
    "https://www.dogtrainingelite.com/las-vegas?location=henderson",
    "https://www.dogtrainingelite.com/henderson",
    "https://www.dogtrainingelite.com/west-atlanta",
    "https://www.dogtrainingelite.com/greater-nashville",
    "https://www.dogtrainingelite.com/new-haven",
    "https://www.dogtrainingelite.com/new-haven/",
    "https://www.dogtrainingelite.com/treasurecoast",
    "https://www.dogtrainingelite.com/arizona/",
    "https://www.dogtrainingelite.com/texas/",
    "https://www.dogtrainingelite.com/utah/",
    "https://www.dogtrainingelite.com/murfreesboro",
    "https://www.dogtrainingelite.com/nashville",
    "https://www.dogtrainingelite.com/montgomery-county",
    "https://www.dogtrainingelite.com/howard-county",
]


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def fetch(url: str, follow: bool = True) -> tuple[int, str, str, str]:
    req = urllib.request.Request(url, headers={"User-Agent": UA, "Cache-Control": "no-cache"})
    opener = urllib.request.build_opener(urllib.request.HTTPSHandler(context=CTX))
    if not follow:
        opener = urllib.request.build_opener(NoRedirect(), urllib.request.HTTPSHandler(context=CTX))
    try:
        with opener.open(req, timeout=40) as resp:
            body = resp.read().decode("utf-8", "replace")
            return resp.status, resp.geturl(), body, ""
    except urllib.error.HTTPError as e:
        loc = e.headers.get("Location") or ""
        body = ""
        try:
            body = e.read().decode("utf-8", "replace")
        except Exception:
            pass
        return e.code, loc or url, body, loc
    except Exception as e:
        return 0, url, "", str(e)


def phones(html: str) -> list[str]:
    found = re.findall(r"tel:([+\d().\-\s]+)", html, re.I)
    out = []
    for p in found:
        n = re.sub(r"\D", "", p)
        if len(n) >= 10 and n not in out:
            out.append(n)
    return out[:6]


def title(html: str) -> str:
    m = re.search(r"<title>(.*?)</title>", html, re.I | re.S)
    return re.sub(r"\s+", " ", m.group(1)).strip()[:90] if m else ""


def franchise(html: str) -> str:
    m = re.search(r"franchise_slug['\"]?\s*[:=]\s*['\"]([^'\"]+)", html)
    return m.group(1) if m else "-"


print("--- first hop (no follow) ---")
for url in URLS:
    code, loc, _html, _err = fetch(url, follow=False)
    extra = f" Location:{loc}" if loc and loc != url else ""
    print(f"{code} {url}{extra}")

print("\n--- final ---")
for url in URLS:
    code, final, html, err = fetch(url, follow=True)
    if err and code == 0:
        print(f"ERR {url} {err}")
        continue
    print(f"{code} {url}")
    print(f"  final={final}")
    print(f"  title={title(html)} phones={','.join(phones(html)) or '-'} franchise={franchise(html)}")
