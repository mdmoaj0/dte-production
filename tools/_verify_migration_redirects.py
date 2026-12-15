#!/usr/bin/env python3
import re
from pathlib import Path

t = Path("clean_theme/inc/mirror.php").read_text(encoding="utf-8")
assert "dte_old_site_sheet_redirects" not in t
assert "function dte_migration_sheet_redirects()" in t
assert "$sheet = dte_migration_sheet_redirects();" in t
assert "dte_migration_sheet_query_redirects()" in t

# Extract exact map via regex count
m = re.search(
    r"function dte_migration_sheet_redirects\(\) \{\s*return array\((.*?)\n    \);\n\}",
    t,
    re.S,
)
m2 = re.search(
    r"function dte_migration_sheet_query_redirects\(\) \{\s*return array\((.*?)\n    \);\n\}",
    t,
    re.S,
)
exact_n = m.group(1).count("=>") if m else 0
query_n = m2.group(1).count("=>") if m2 else 0
print("exact", exact_n, "query", query_n)

# Keep must not be in exact map body
body = m.group(1) if m else ""
for p in [
    "/denver'",
    "/suncoast'",
    "/atlanta/cities-we-serve/dog-training-marietta'",
    "/atlanta/training/service-dog/mobility-support'",
    "/atlanta/training/service-dog/medical-response-dog-training'",
    "/cincinnati/training/service-dog/medical-response-dog-training'",
]:
    present = f"'{p}" in body or f"'{p[1:]}" in body
    # check key form '/denver' =>
    key = p.rstrip("'")
    hit = f"'{key}' =>" in body
    print("keep_excluded", key, not hit)

for p in ["/franchise", "/myrtle-beach", "/montgomery-county"]:
    print("has", p, f"'{p}' =>" in body)
