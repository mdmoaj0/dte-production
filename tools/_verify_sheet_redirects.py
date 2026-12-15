#!/usr/bin/env python3
import re
from pathlib import Path

t = Path("clean_theme/inc/mirror.php").read_text(encoding="utf-8")
m = re.search(r"function dte_old_site_sheet_redirects\(\) \{(.*?)\n\}", t, re.S)
m2 = re.search(r"function dte_old_site_sheet_query_redirects\(\) \{(.*?)\n\}", t, re.S)
print("sheet fn", bool(m), "exact", m.group(1).count("=>") if m else 0)
print("query fn", bool(m2), "query", m2.group(1).count("=>") if m2 else 0)
print("wired path", t.count("dte_old_site_sheet_redirects()"))
print("wired query", t.count("dte_old_site_sheet_query_redirects()"))
print("KEEP live gone", "KEEP live" not in t)
for p in [
    "/denver",
    "/suncoast",
    "/franchise",
    "/myrtle-beach",
    "/atlanta/cities-we-serve/dog-training-marietta",
]:
    print(p, f"'{p}' =>" in t)
