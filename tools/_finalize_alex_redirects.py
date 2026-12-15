#!/usr/bin/env python3
import json
from pathlib import Path

p = Path("clean_theme/tools/_alex_old_redirects.generated.json")
d = json.loads(p.read_text(encoding="utf-8"))
exact = d["exact"]
exact.pop("/chitown", None)
exact.pop(
    "/salt-lake-city/cities-we-serve/dog-training-west-valley?location=westsaltlake",
    None,
)
d["exact"] = exact
d["counts"]["exact"] = len(exact)
p.write_text(json.dumps(d, indent=2), encoding="utf-8")

lines = [
    "  // Alex Old Site Redirect Map (VW 09.12): not map target + Apply map only.",
    "  // Keep live pages excluded (Denver, Suncoast, Atlanta Marietta/mobility/medical, Cincinnati medical).",
]
for k in sorted(exact):
    v = exact[k]
    lines.append(f"    '{k}' => '{v}',")

Path("clean_theme/tools/_alex_old_redirects.fragment.php").write_text(
    "\n".join(lines) + "\n", encoding="utf-8"
)
print("exact", len(exact))
for k, v in sorted(exact.items()):
    print(f"{k} => {v}")
print("query", d["query"])
