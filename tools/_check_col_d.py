#!/usr/bin/env python3
"""Verify Old Site column D (VW live check) handling vs generated maps."""
from __future__ import annotations

import json
import re
from collections import Counter
from pathlib import Path
from urllib.parse import urlparse

import openpyxl

X = Path(r"c:\Users\mdmoa\Downloads\dogtrainingelite.com _ SEO Migration report - template.xlsx")
GEN = Path("clean_theme/tools/_migration_redirects_generated.json")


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
    wb = openpyxl.load_workbook(X, read_only=True, data_only=True)
    ws = wb["Old Site Redirect Map"]
    rows = list(ws.iter_rows(values_only=True))[1:]

    cats: Counter[str] = Counter()
    apply_or_not: list[tuple[str, str, str]] = []
    keep: list[tuple[str, str]] = []
    for r in rows:
        if not r or not r[0]:
            continue
        frm = str(r[0]).strip()
        to = str(r[1]).strip() if r[1] else ""
        note = str(r[3]).strip() if len(r) > 3 and r[3] else ""
        nl = note.lower()
        if "keep, drop" in nl:
            keep.append((path_of(frm), note))
            cats["KEEP"] += 1
        elif "apply map" in nl or "not map target" in nl:
            apply_or_not.append((path_of(frm), path_of(to), note))
            cats["APPLY_OR_NOT_MAP"] += 1
        elif "ok" in nl or "no action" in nl:
            cats["SKIP_OK_NOACTION"] += 1
        else:
            cats["SKIP_OTHER"] += 1
            print("UNEXPECTED col D:", note)

    print("Old Site column D handling:", dict(cats))
    print("Keep paths:")
    for p, n in keep:
        print(" ", p, "|", n)
    print("Apply/not-map count", len(apply_or_not))

    gen = json.loads(GEN.read_text(encoding="utf-8"))
    print("generated keep count", len(gen.get("keep") or []))
    print("counts", gen.get("counts"))
    keep_set = {p.lower() for p, _ in keep}
    exact = gen["exact"]
    query = gen["query"]

    missing = []
    present = 0
    for frm, to, note in apply_or_not:
        if re.search(r"[?&]post=", frm):
            m = re.search(r"^(.*?)\?post=([^&]+)", frm)
            key = f"{(m.group(1).rstrip('/') or '/').lower()}?post={m.group(2)}" if m else frm
            inmap = key in query
        else:
            key = (frm.split("?", 1)[0].rstrip("/") or "/").lower()
            inmap = key in exact
        if inmap:
            present += 1
        elif key.lower() in keep_set:
            missing.append((frm, "BLOCKED_BY_KEEP", note))
        else:
            missing.append((frm, "MISSING", note, to))

    print("apply/not-map present in maps", present, "missing/blocked", len(missing))
    for m in missing[:40]:
        print(" ", m)

    # Main Redirect Map comments (col C, not D)
    ws2 = wb["Redirect Map"]
    rall = list(ws2.iter_rows(values_only=True))
    hdr = False
    main_notes: Counter[str] = Counter()
    main_n = 0
    for r in rall:
        if not r or r[0] is None:
            continue
        c0 = str(r[0]).strip()
        if c0.lower() == "redirect from":
            hdr = True
            continue
        if not hdr:
            continue
        if not (c0.startswith("http") or c0.startswith("/")):
            continue
        main_n += 1
        note = str(r[2]).strip() if len(r) > 2 and r[2] else ""
        if note:
            main_notes[note] += 1
    print("Main Redirect Map rows", main_n, "with Comments", sum(main_notes.values()))
    for n, c in main_notes.most_common(15):
        print(f"  {c} | {n[:120]!r}")
    wb.close()


if __name__ == "__main__":
    main()
