import re
import urllib.request

url = "https://www.dogtrainingelite.com/fort-lauderdale/about/reviews"
req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0"})
html = urllib.request.urlopen(req, timeout=30).read().decode("utf-8", "replace")
print("len", len(html))
print("leave-a-review", html.lower().count("leave-a-review"))
print("thumbs widget", "wi-leave-a-review-thumbs" in html)
print("thumb-up", "thumb-up" in html)
hrefs = sorted(set(re.findall(r'href="([^"]*review[^"]*)"', html, re.I)))
print("review hrefs:")
for h in hrefs:
    print(" ", h)
for m in re.finditer(r"<a\b[^>]{0,400}>[^<]{0,80}</a>", html):
    s = m.group(0)
    if re.search(r"leave|review", s, re.I) and "facebook" not in s.lower():
        print("A:", s[:350])
