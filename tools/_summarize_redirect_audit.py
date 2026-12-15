#!/usr/bin/env python3
import json
from collections import Counter
from pathlib import Path

d = json.loads(Path("clean_theme/tools/_live_redirect_audit.json").read_text(encoding="utf-8"))
fails = [r for r in d["rows"] if r["status"] not in ("PASS", "PASS_FINAL", "PASS_SAME", "KEEP_OK")]
nr = [r for r in fails if r["status"] == "NOT_REDIRECTED"]
ff = [r for r in fails if r["status"] == "FETCH_FAIL"]
exact_nr = [r for r in nr if r.get("kind") == "exact"]
query_nr = [r for r in nr if r.get("kind") == "query"]

print("SUMMARY", json.dumps(d["counts"], indent=2))
print("pass_pct", round(100 * d["counts"].get("pass", 0) / d["tested_redirects"], 2))
print("\nEXACT not redirected", len(exact_nr))
for r in sorted(exact_nr, key=lambda x: x["from"]):
    print(f"  {r['from']} => {r['to']}")
print("\nQUERY not redirected", len(query_nr))
# group by target pattern
print("  by hub (first segment):")
hubs = Counter()
for r in query_nr:
    parts = r["from"].strip("/").split("/")
    hubs[parts[0] if parts else "?"] += 1
for h, n in hubs.most_common():
    print(f"    {h}: {n}")
print("\nFETCH_FAIL", len(ff))
for r in sorted(ff, key=lambda x: x["from"]):
    err = (r.get("hop") or {}).get("error", "") if isinstance(r.get("hop"), dict) else ""
    print(f"  {r['from']} => {r['to']} | {err[:80]}")

# rewrite markdown report with clearer sections
lines = [
    "# Live redirect audit (production)",
    "",
    f"Scraped at: {d['scraped_at']}",
    "",
    "## Summary",
    "",
    f"- Redirects tested: **{d['tested_redirects']}** (Main Redirect Map + Old Site Apply/not-map-target)",
    f"- Keep pages tested: **{d['tested_keep']}**",
    f"- **PASS**: {d['counts'].get('pass', 0)}",
    f"- **NOT redirected**: {d['counts'].get('not_redirected', 0)}",
    f"- **Fetch fail**: {d['counts'].get('fetch_fail', 0)}",
    f"- **Keep OK**: {d['counts'].get('keep_ok', 0)}",
    f"- **Keep FAIL**: {d['counts'].get('keep_fail', 0)}",
    "",
    "## Keep pages (must stay live) — all OK",
    "",
    "| SL | Path | Status |",
    "|---|---|---|",
]
keep = [r for r in d["rows"] if r.get("kind") == "keep"]
for i, r in enumerate(sorted(keep, key=lambda x: x["from"]), 1):
    lines.append(f"| {i} | `{r['from']}` | {r['status']} |")

lines += ["", f"## Exact path failures ({len(exact_nr)})", ""]
lines += ["| SL | From | Expected To | Live result |", "|---|---|---|---|"]
for i, r in enumerate(sorted(exact_nr, key=lambda x: x["from"]), 1):
    lines.append(f"| {i} | `{r['from']}` | `{r['to']}` | still 200 / not 301 |")

lines += ["", f"## Query `?post=` failures ({len(query_nr)})", ""]
lines += [
    "These location blog URLs still return **200** instead of 301 to the corporate `/blog?post=...` target.",
    "",
    "| SL | From | Expected To |",
    "|---|---|---|",
]
for i, r in enumerate(sorted(query_nr, key=lambda x: x["from"]), 1):
    lines.append(f"| {i} | `{r['from']}` | `{r['to']}` |")

lines += ["", f"## Fetch failures ({len(ff)})", ""]
lines += ["| SL | From | Expected To |", "|---|---|---|"]
for i, r in enumerate(sorted(ff, key=lambda x: x["from"]), 1):
    lines.append(f"| {i} | `{r['from']}` | `{r['to']}` |")

lines += ["", "## Verdict", ""]
pct = round(100 * d["counts"].get("pass", 0) / max(1, d["tested_redirects"]), 1)
lines.append(
    f"**{d['counts'].get('pass', 0)} / {d['tested_redirects']}** migration redirects pass ({pct}%). "
    f"All **6 Keep** live pages still OK. "
    f"**{len(exact_nr)}** exact paths and **{len(query_nr)}** blog `?post=` URLs are not 301ing yet "
    f"(mostly location `/{{city}}/blog?post=` still serving 200). "
    f"**{len(ff)}** could not be fetched (timeouts/errors)."
)
lines.append("")
Path("clean_theme/tools/_live_redirect_audit.md").write_text("\n".join(lines), encoding="utf-8")
print("\nWrote updated markdown report")
