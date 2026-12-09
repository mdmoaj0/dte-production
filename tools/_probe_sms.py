import re
import ssl
import urllib.request

ctx = ssl.create_default_context()
req = urllib.request.Request(
    "https://dogtrainings.wpenginepowered.com/annapolis",
    headers={"User-Agent": "Mozilla/5.0"},
)
html = urllib.request.urlopen(req, context=ctx, timeout=30).read().decode("utf-8", "replace")
print("len", len(html))
print("checkbox", len(re.findall(r'type=["\']checkbox["\']', html, re.I)))
print("sms mentions", len(re.findall(r"SMS|STOP|opt-out|text messaging", html, re.I)))
i = html.lower().find("sms")
print(repr(html[max(0, i - 120) : i + 220]) if i >= 0 else "no sms")
i2 = html.lower().find("checkbox")
print("checkbox snippet", repr(html[max(0, i2 - 80) : i2 + 120]) if i2 >= 0 else "none")
