#!/usr/bin/env python3
"""
Build redirects from the SEO migration workbook per Alex/Jay:

1) Main Redirect Map (priority) — every Redirect From → Redirect To
2) Old Site Redirect Map — only:
   - "not map target" → sheet Redirect To
   - "Apply map" → sheet Redirect To
   - "Keep, drop old redirect" → DO NOT redirect (live pages)
   - already OK / no action → skip
"""
from __future__ import annotations

import json
import re
from pathlib import Path
from urllib.parse import urlparse

import openpyxl

XLSX = Path(r"c:\Users\mdmoa\Downloads\dogtrainingelite.com _ SEO Migration report - template.xlsx")
OUT = Path("clean_theme/tools/_migration_redirects_generated.json")
OUT_PHP = Path("clean_theme/tools/_migration_redirects_generated.php")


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


def norm_key(path: str) -> tuple[str, str]:
    """Return ('exact'|'query', key). Lowercase path; keep post slug."""
    path = path_of(path)
    if not path:
        return ("skip", "")
    if re.search(r"[?&]post=", path):
        m = re.search(r"^(.*?)\?post=([^&]+)", path)
        if not m:
            return ("skip", "")
        base = (m.group(1).rstrip("/") or "/").lower()
        return ("query", f"{base}?post={m.group(2)}")
    if "?" in path:
        # path?other — match on path only; keep full destination later
        base = (path.split("?", 1)[0].rstrip("/") or "/").lower()
        return ("exact", base)
    return ("exact", path.lower() if path != "/" else "/")


def add_row(exact: dict, query: dict, frm: str, to: str, source: str, rows_meta: list) -> None:
    src = path_of(frm)
    dst = path_of(to)
    if not src or not dst:
        rows_meta.append({"from": src, "to": dst, "source": source, "status": "skip_empty"})
        return
    kind, key = norm_key(src)
    if kind == "skip" or not key:
        rows_meta.append({"from": src, "to": dst, "source": source, "status": "skip_bad"})
        return
    if key == dst or (kind == "exact" and key == (dst.split("?", 1)[0].rstrip("/") or "/")):
        # same path noop (allow dest with different query)
        if "?" not in dst and key == dst:
            rows_meta.append({"from": src, "to": dst, "source": source, "status": "skip_same"})
            return
    if kind == "query":
        query[key] = dst
    else:
        exact[key] = dst
    rows_meta.append({"from": key, "to": dst, "source": source, "status": "ok"})


def load_main(wb) -> tuple[dict, dict, list]:
    ws = wb["Redirect Map"]
    rows = list(ws.iter_rows(values_only=True))
    exact: dict[str, str] = {}
    query: dict[str, str] = {}
    meta: list = []
    hdr = False
    for r in rows:
        if not r or r[0] is None:
            continue
        cell0 = str(r[0]).strip()
        if cell0.lower() == "redirect from":
            hdr = True
            continue
        if not hdr:
            continue
        if not cell0.startswith("http") and not cell0.startswith("/"):
            continue
        to = str(r[1]).strip() if len(r) > 1 and r[1] is not None else ""
        add_row(exact, query, cell0, to, "main", meta)
    return exact, query, meta


def load_old_site(wb) -> tuple[dict, dict, list, list]:
    ws = wb["Old Site Redirect Map"]
    rows = list(ws.iter_rows(values_only=True))[1:]
    exact: dict[str, str] = {}
    query: dict[str, str] = {}
    meta: list = []
    keep: list = []
    for r in rows:
        if not r or not r[0]:
            continue
        frm = str(r[0]).strip()
        to = str(r[1]).strip() if len(r) > 1 and r[1] else ""
        note = str(r[3]).strip() if len(r) > 3 and r[3] else ""
        nl = note.lower()
        if "keep, drop" in nl:
            keep.append({"from": path_of(frm), "to": path_of(to), "note": note})
            meta.append({"from": path_of(frm), "to": path_of(to), "source": "old", "status": "keep"})
            continue
        if "apply map" in nl or "not map target" in nl:
            add_row(exact, query, frm, to, "old", meta)
            continue
        meta.append({"from": path_of(frm), "to": path_of(to), "source": "old", "status": "skip_ok_or_other", "note": note})
    return exact, query, meta, keep


def main() -> None:
    wb = openpyxl.load_workbook(XLSX, read_only=True, data_only=True)
    main_e, main_q, main_meta = load_main(wb)
    old_e, old_q, old_meta, keep = load_old_site(wb)
    wb.close()

    # Merge: main first, then old overlays (old fixes wrong targets)
    exact = dict(main_e)
    query = dict(main_q)
    # Never let old/main redirect Keep live pages
    keep_paths = {k["from"].lower() for k in keep if k["from"]}
    for k in list(exact.keys()):
        if k.lower() in keep_paths:
            del exact[k]
    for k, v in old_e.items():
        if k.lower() in keep_paths:
            continue
        exact[k] = v
    for k, v in old_q.items():
        query[k] = v

    # Strip any keep paths again after merge
    for k in list(exact.keys()):
        if k.lower() in keep_paths:
            del exact[k]

    payload = {
        "counts": {
            "main_exact": len(main_e),
            "main_query": len(main_q),
            "old_exact": len(old_e),
            "old_query": len(old_q),
            "merged_exact": len(exact),
            "merged_query": len(query),
            "keep": len(keep),
            "main_rows_ok": sum(1 for m in main_meta if m["status"] == "ok"),
            "old_action_ok": sum(1 for m in old_meta if m["status"] == "ok"),
        },
        "keep": keep,
        "exact": exact,
        "query": query,
    }
    OUT.write_text(json.dumps(payload, indent=2), encoding="utf-8")

    lines = [
        "<?php",
        "/**",
        " * Generated from SEO migration workbook (Alex/Jay).",
        " * Main Redirect Map fully included; Old Site only Apply map + not map target.",
        " * Keep live pages excluded: Denver, Suncoast, Atlanta Marietta/mobility/medical, Cincinnati medical.",
        " * Re-run: python clean_theme/tools/_gen_migration_redirects.py",
        " */",
        "function dte_migration_sheet_redirects() {",
        "    return array(",
    ]
    for k in sorted(exact.keys()):
        lines.append(f"        '{k}' => '{exact[k]}',")
    lines += [
        "    );",
        "}",
        "",
        "function dte_migration_sheet_query_redirects() {",
        "    return array(",
    ]
    for k in sorted(query.keys()):
        lines.append(f"        '{k}' => '{query[k]}',")
    lines += ["    );", "}", ""]
    OUT_PHP.write_text("\n".join(lines), encoding="utf-8")
    print(json.dumps(payload["counts"], indent=2))
    print("KEEP:")
    for k in keep:
        print(" ", k["from"], "map would be", k["to"])
    print(f"Wrote {OUT}")
    print(f"Wrote {OUT_PHP}")


if __name__ == "__main__":
    main()
