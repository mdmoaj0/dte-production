import re
import ssl
import urllib.request

CTX = ssl.create_default_context()
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36"

PATHS = [
    "west-houston", "augusta", "myrtle-beach", "richmond", "savannah", "annapolis",
    "cincinnati", "tampa", "durham", "atlanta", "pittsburgh", "grand-rapids",
    "baltimore", "southie", "carmel-fishers", "nashville", "chattanooga", "chitown",
    "chicagoland", "clarksville", "denver", "dallas", "des-moines", "panama-city",
    "jacksonville", "fort-worth", "frisco", "greater-cleveland", "cleveland",
    "murfreesboro", "hendersonville", "manchester", "greater-philadelphia", "philadelphia",
    "hillcountry", "kenosha", "kentuckiana", "knoxville", "lancaster", "lexington",
    "little-rock", "louisville", "south-bend", "mid-oregon", "columbia-sc",
    "north-east-houston", "north-orlando", "fort-wayne", "northeast-ohio", "green-bay",
    "bridgewater", "tulsa", "oklahoma-city", "omaha", "palm-beach-county", "park-city",
    "providence", "san-francisco", "sarasota", "springfield", "st-petersburg",
    "suncoast", "port-st-lucie", "wilmington", "indianapolis", "west-philadelphia",
    "traverse-city", "south-houston", "chicago",
]


def fetch(url):
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    try:
        with urllib.request.urlopen(req, context=CTX, timeout=35) as r:
            return r.status, r.geturl(), r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        return e.code, url, ""
    except Exception as e:
        return 0, url, str(e)


on = []
off = []
err = []
for slug in PATHS:
    st, final, html = fetch("https://www.dogtrainingelite.com/" + slug)
    if st == 0 or not html:
        err.append((slug, st, final))
        continue
    chat = bool(re.search(r"webchat-client|data-widget-id", html, re.I))
    (on if chat else off).append(slug)

print("LIVE CHAT ON (%d):" % len(on))
print(" ", ", ".join(on))
print("LIVE CHAT OFF (%d):" % len(off))
print(" ", ", ".join(off))
print("ERR", err)
