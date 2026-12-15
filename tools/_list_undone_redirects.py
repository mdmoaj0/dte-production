#!/usr/bin/env python3
import json
from pathlib import Path

d = json.loads(Path("clean_theme/tools/_live_redirect_audit.json").read_text(encoding="utf-8"))
fails = [
    r
    for r in d["rows"]
    if r["status"] in ("NOT_REDIRECTED", "FETCH_FAIL", "WRONG_TARGET")
]
fails = sorted(fails, key=lambda x: (x.get("kind", ""), x["from"]))

lines = [
    "# Redirects not done (live)",
    "",
    "| SL | Redirect From | Redirect To | Live status |",
    "|---|---|---|---|",
]
for i, r in enumerate(fails, 1):
    lines.append(f"| {i} | `{r['from']}` | `{r['to']}` | {r['status']} |")
lines.append("")
lines.append(f"Total: **{len(fails)}**")
out = Path("clean_theme/tools/_undone_redirects.md")
out.write_text("\n".join(lines) + "\n", encoding="utf-8")
print("\n".join(lines))
print(f"\nWrote {out}")
