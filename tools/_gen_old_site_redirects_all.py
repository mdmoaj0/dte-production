#!/usr/bin/env python3
"""All Old Site Redirect Map rows: Redirect From → Redirect To (no filtering)."""
from __future__ import annotations

import json
import re
from pathlib import Path
from urllib.parse import urlparse

import openpyxl

XLSX = Path(r"c:\Users\mdmoa\Downloads\dogtrainingelite.com _ SEO Migration report - template.xlsx")
OUT_JSON = Path("clean_theme/tools/_old_site_redirects_all.json")
OUT_FRAG = Path("clean_theme/tools/_old_site_redirects_all.fragment.php")


def path_of(u: str) -> str:
    u = (u or "").strip()
    if not u:
        return ""
    if u.startswith("http"):
        p = urlparse(u)
        path = p.path or "/"
        if p.query:
            path += "?" + p.query
        return path.rstrip("/") or "/"
    if not u.startswith("/"):
        u = "/" + u
    return u.rstrip("/") or "/"


def main() -> None:
    wb = openpyxl.load_workbook(XLSX, read_only=True, data_only=True)
    ws = wb["Old Site Redirect Map"]
    rows = list(ws.iter_rows(values_only=True))[1:]
    wb.close()

    exact: dict[str, str] = {}
    query: dict[str, str] = {}
    skipped = []

    for r in rows:
        if not r or not r[0]:
            continue
        frm = path_of(str(r[0]).strip())
        to = path_of(str(r[1]).strip() if len(r) > 1 and r[1] else "")
        if not frm or not to:
            skipped.append({"from": frm, "to": to, "reason": "empty"})
            continue
        if frm == to:
            skipped.append({"from": frm, "to": to, "reason": "same"})
            continue

        # Case variants → lowercase path key (mirror tidies case)
        key = frm
        if key != "/" and not key.startswith("/?"):
            # Keep query case as-is for post slugs; lowercase path part only
            if "?" in key:
                base, q = key.split("?", 1)
                key = (base.rstrip("/") or "/").lower() + "?" + q
            else:
                key = key.lower()

        if re.search(r"[?&]post=", key):
            m = re.search(r"^(.*?)\?post=([^&]+)", key)
            if m:
                qkey = (m.group(1).rstrip("/") or "/") + "?post=" + m.group(2)
                query[qkey] = to
            else:
                exact[key.split("?", 1)[0] or "/"] = to.split("?", 1)[0] or "/"
        elif "?" in key:
            # Mirror resolve matches on path only — keep destination query if present.
            exact[key.split("?", 1)[0] or "/"] = to
        else:
            exact[key] = to

    OUT_JSON.write_text(
        json.dumps(
            {"exact": exact, "query": query, "skipped": skipped, "counts": {"exact": len(exact), "query": len(query), "skipped": len(skipped)}},
            indent=2,
        ),
        encoding="utf-8",
    )

    lines = [
        "        // Old Site Redirect Map — full Redirect From → Redirect To (sheet).",
    ]
    for k in sorted(exact.keys()):
        v = exact[k]
        lines.append(f"        '{k}' => '{v}',")

    qlines = []
    for k in sorted(query.keys()):
        v = query[k]
        qlines.append(f"        '{k}' => '{v}',")

    OUT_FRAG.write_text(
        "EXACT:\n" + "\n".join(lines) + "\n\nQUERY:\n" + "\n".join(qlines) + "\n",
        encoding="utf-8",
    )
    print(json.dumps({"exact": len(exact), "query": len(query), "skipped": len(skipped)}, indent=2))
    print(f"Wrote {OUT_JSON}")
    print(f"Wrote {OUT_FRAG}")


if __name__ == "__main__":
    main()
