import re
import urllib.request

url = "https://dogtrainings.wpenginepowered.com/annapolis"
req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0 DTE-QA"})
html = urllib.request.urlopen(req, timeout=45).read().decode("utf-8", "replace")

# Find vendasta-related snippets
for pat in [
    r".{0,80}vendasta.{0,120}",
    r".{0,80}assessment.{0,120}",
    r"id=[\"'][^\"']*contact[^\"']*[\"']",
    r"popupContact",
    r"data-form[^=]*=[\"'][^\"']+",
    r"wi-form[^\"'\s>]*",
]:
    print("\nPAT", pat)
    hits = re.findall(pat, html, flags=re.I)
    for h in hits[:6]:
        print(" ", re.sub(r"\s+", " ", h)[:180])
