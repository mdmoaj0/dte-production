import re
import ssl
import urllib.request

CTX = ssl.create_default_context()
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36"

# Roster: should have chat vs should not
should = ["annapolis", "huntsville", "phoenix", "murfreesboro", "atlanta", "montgomery-county"]
should_not = ["albuquerque", "denver", "tampa", "suncoast", "st-petersburg", "dallas", "nashville", "little-rock"]


def has_chat(html):
    return bool(
        re.search(r"webchat-client|data-widget-id", html, re.I)
    )


def fetch(url):
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    with urllib.request.urlopen(req, context=CTX, timeout=40) as r:
        return r.read().decode("utf-8", "replace")


print("SHOULD HAVE CHAT (roster Code received)")
for s in should:
    html = fetch(f"https://www.dogtrainingelite.com/{s}")
    print(" ", s, "CHAT" if has_chat(html) else "NO_CHAT")

print("SHOULD NOT (roster Do not embed)")
for s in should_not:
    html = fetch(f"https://www.dogtrainingelite.com/{s}")
    print(" ", s, "CHAT" if has_chat(html) else "NO_CHAT")
