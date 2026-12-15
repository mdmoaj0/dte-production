#!/usr/bin/env python3
"""Emit PHP function body for full Old Site Redirect Map."""
from __future__ import annotations

import json
from pathlib import Path

data = json.loads(Path("clean_theme/tools/_old_site_redirects_all.json").read_text(encoding="utf-8"))
exact = data["exact"]
query = data["query"]

lines = [
    "/**",
    " * Old Site Redirect Map (sheet): Redirect From → Redirect To. 301 only.",
    " *",
    " * @return array<string, string>",
    " */",
    "function dte_old_site_sheet_redirects() {",
    "    return array(",
]
for k in sorted(exact.keys()):
    lines.append(f"        '{k}' => '{exact[k]}',")
lines += [
    "    );",
    "}",
    "",
    "/**",
    " * Old Site Redirect Map query-string rows (?post=).",
    " *",
    " * @return array<string, string>",
    " */",
    "function dte_old_site_sheet_query_redirects() {",
    "    return array(",
]
for k in sorted(query.keys()):
    lines.append(f"        '{k}' => '{query[k]}',")
lines += [
    "    );",
    "}",
    "",
]

Path("clean_theme/tools/_old_site_sheet_redirects.php").write_text("\n".join(lines), encoding="utf-8")
print(f"exact={len(exact)} query={len(query)}")
print("Wrote clean_theme/tools/_old_site_sheet_redirects.php")
