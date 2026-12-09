import re
import urllib.request
from bs4 import BeautifulSoup

url = "https://dogtrainings.wpenginepowered.com/annapolis"
req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0 DTE-QA"})
html = urllib.request.urlopen(req, timeout=45).read().decode("utf-8", "replace")
soup = BeautifulSoup(html, "lxml")
forms = soup.find_all("form")
print("forms", len(forms))
for i, f in enumerate(forms):
    print("\n=== FORM", i, "===")
    print("id", f.get("id"), "action", f.get("action"), "method", f.get("method"), "class", f.get("class"))
    for inp in f.find_all(["input", "textarea", "select"]):
        name = inp.get("name") or ""
        typ = inp.get("type") or inp.name
        if typ == "hidden":
            print("  hidden", name, "=", (inp.get("value") or "")[:80])
        else:
            print(" ", typ, name, "id=", inp.get("id"), "req=", inp.has_attr("required"))
