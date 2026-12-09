from collections import defaultdict
from pathlib import Path

src = Path("tools/prod-staging-absent-urls.txt").read_text(encoding="utf-8").splitlines()
groups = defaultdict(list)
for line in src:
    line = line.strip()
    if not line:
        continue
    path = line.split("dogtrainingelite.com", 1)[-1]
    parts = [part for part in path.split("/") if part]
    if len(parts) < 3 or parts[1] != "cities-we-serve":
        print("SKIP", path)
        continue
    groups[parts[0]].append(parts[2])

lines = [
    "<?php",
    "/**",
    " * Production city URLs that were not already registered for a studio.",
    " * Keyed by the public location slug.",
    " *",
    " * @return array<string, string[]>",
    " */",
    "return array(",
]
for loc in sorted(groups):
    lines.append(f"\t'{loc}' => array(")
    for slug in sorted(set(groups[loc])):
        lines.append(f"\t\t'{slug}',")
    lines.append("\t),")
lines.append(");")
lines.append("")
Path("inc/published-city-slugs.php").write_text("\n".join(lines), encoding="utf-8")
print("locations", len(groups), "slugs", sum(len(set(v)) for v in groups.values()))
