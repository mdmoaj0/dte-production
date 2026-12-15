#!/usr/bin/env python3
"""
Build exact/query redirect maps from Old Site Redirect Map using Alex's VW notes.

Rules:
- Keep, drop old redirect → NEVER add (live pages)
- not map target / Apply map → point FROM to sheet Redirect To
- Skip rows already landing on map target
- Collapse one-hop map targets that are themselves redirected to a final path
- Do not touch main Redirect Map denver/* here (conflicts with Keep /denver)
"""
from __future__ import annotations

import json
import re
from pathlib import Path
from urllib.parse import urlparse

import openpyxl

XLSX = Path(r"c:\Users\mdmoa\Downloads\dogtrainingelite.com _ SEO Migration report - template.xlsx")
PROBE = Path("clean_theme/tools/_old_redirect_action_probe.json")
OUT_PHP = Path("clean_theme/tools/_alex_old_redirects.generated.php")
OUT_JSON = Path("clean_theme/tools/_alex_old_redirects.generated.json")

KEEP_NOTES = "keep, drop"
ACTION_NOTES = ("not map target", "apply map")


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


def split_query(path: str) -> tuple[str, str]:
    if "?" in path:
        base, q = path.split("?", 1)
        return base.rstrip("/") or "/", q
    return path.rstrip("/") or "/", ""


def main() -> None:
    wb = openpyxl.load_workbook(XLSX, read_only=True, data_only=True)
    ws = wb["Old Site Redirect Map"]
    rows = list(ws.iter_rows(values_only=True))[1:]
    wb.close()

    probe = json.loads(PROBE.read_text(encoding="utf-8")) if PROBE.exists() else {}
    # final paths from prior probe script if present
    finals = {}
    try:
        # rebuild quick finals from action probe live follow not available; use note-driven only
        pass
    except Exception:
        pass

    keep: list[dict] = []
    candidates: list[dict] = []
    for r in rows:
        if not r or not r[0]:
            continue
        frm = str(r[0]).strip()
        to = str(r[1]).strip() if len(r) > 1 and r[1] else ""
        note = str(r[3]).strip() if len(r) > 3 and r[3] else ""
        nl = note.lower()
        item = {
            "from": path_of(frm),
            "to": path_of(to),
            "note": note,
            "raw_from": frm,
            "raw_to": to,
        }
        if KEEP_NOTES in nl:
            keep.append(item)
            continue
        if any(a in nl for a in ACTION_NOTES):
            candidates.append(item)

    keep_from = {k["from"].lower() for k in keep}

    # Known finals already matching map (from live probe) — skip
    already_ok = {
        "/fitchburg/blog?post=understanding-reactivity-vs-aggression",
        "/lowell/blog?post=understanding-reactivity-vs-aggression",
        "/worcester/blog?post=understanding-reactivity-vs-aggression",
        "/worcester/blog?post=toxic-plants-to-avoid",
        "/worcester/blog?post=can-dogs-have-pumpkin-pie-near-you",
        "/north-shore/blog?post=maynard-dog-training",
        "/port-charlotte/blog?post=navigating-best-service-dog-breeds",
        "/port-charlotte/blog?post=plants-toxic-to-dogs",
        "/port-charlotte/blog?post=addressing-destructive-dog-behavior",
        "/west-philadelphia",
        "/west-houston",
        "/north-east-houston",
        "/greater-philadelphia/contact",
        "/greater-tampa-south-hillsborough",
        "/northeast-ohio",
        "/franchise/blog?post=first-responders-in-the-dog-training-franchise",
        "/franchise/blog?post=2022-dog-training-industry",
    }

    # Collapse map targets that are intermediate aliases in this same batch
    collapse = {
        "/dallas/home": "/dallas",
        "/utah-county/home": "/utah-county",
        "/richmond/home": "/richmond",
        # greater-tampa-south-hillsborough already lands on tampa
        "/greater-tampa-south-hillsborough": "/tampa",
    }

    exact: dict[str, str] = {}
    query: dict[str, str] = {}
    skipped = []
    for item in candidates:
        src = item["from"]
        dst = item["to"]
        if src.lower() in keep_from or src in keep_from:
            skipped.append({**item, "reason": "keep"})
            continue
        if src in already_ok:
            skipped.append({**item, "reason": "already_at_map_target"})
            continue
        if not src or not dst:
            skipped.append({**item, "reason": "empty"})
            continue
        if src == dst:
            skipped.append({**item, "reason": "same"})
            continue

        # Resolve collapse on destination
        dst = collapse.get(dst, dst)
        # If destination is a keep live page that map wrongly pointed at something else — N/A

        base, q = split_query(src)
        if q.startswith("post=") or "post=" in q:
            # normalize key like existing helpers: path?post=slug
            m = re.search(r"(?:^|&)post=([^&]+)", q)
            if m:
                key = base + "?post=" + m.group(1)
                query[key] = dst
            else:
                exact[src] = dst
        else:
            # lowercase for case variants except preserve explicit ChiTown via tidy
            key = src if src != "/ChiTown" else "/chitown"
            # Also add ChiTown uppercase handled by tidy → chitown alias below
            if src == "/ChiTown":
                exact["/chitown"] = dst  # map says /chitown; currently goes chicago — force
                # Actually map TO is /chitown; FROM ChiTown. After tidy becomes /chitown which might 200.
                # We need ChiTown and maybe force redirect from wrong chicago alias.
                exact["/chitown"] = "/chitown"  # no-op bad
                # Wait: map is ChiTown -> /chitown. If chitown is live, ChiTown should 301 to chitown.
                # Current final is /chicago. So we need redirect /chitown? No - FROM is ChiTown.
                # After case tidy ChiTown → chitown path. If chitown is live page, tidy alone fixes case.
                # Problem is something redirects chitown to chicago. Check aliases.
                skipped.append({**item, "reason": "chitown_needs_alias_check"})
                continue
            exact[key] = dst

    # Explicit ChiTown: ensure request for /chitown stays on chitown (not chicago).
    # Map: ChiTown -> /chitown. Live final of ChiTown was /chicago. Fix via slug alias or exact.
    # If /chitown currently 200 as chicago content via alias, that's locations.php — out of scope.
    # Add exact only if we can catch pre-alias path. Skip generating noop.

    # Fix ChiTown properly: exact redirect from path before alias? resolve uses tidy first.
    # Add '/chitown' only if we want to prevent something. Map wants ChiTown→chitown.
    # Live ChiTown→chicago means alias chitown→chicago or hub. Don't add chitown→chitown.

    payload = {
        "exact": exact,
        "query": query,
        "keep": keep,
        "skipped": skipped,
        "counts": {
            "exact": len(exact),
            "query": len(query),
            "keep": len(keep),
            "skipped": len(skipped),
        },
    }
    OUT_JSON.write_text(json.dumps(payload, indent=2), encoding="utf-8")

    lines = [
        "<?php",
        "// Generated from Old Site Redirect Map + Alex VW notes. Do not hand-edit;",
        "// re-run clean_theme/tools/_gen_alex_old_redirects.py",
        "return array(",
        "  'exact' => array(",
    ]
    for k in sorted(exact.keys()):
        lines.append(f"    {php_str(k)} => {php_str(exact[k])},")
    lines += ["  ),", "  'query' => array("]
    for k in sorted(query.keys()):
        lines.append(f"    {php_str(k)} => {php_str(query[k])},")
    lines += ["  ),", ");", ""]
    OUT_PHP.write_text("\n".join(lines), encoding="utf-8")
    print(json.dumps(payload["counts"], indent=2))
    print(f"Wrote {OUT_JSON}")
    print(f"Wrote {OUT_PHP}")
    print("KEEP (must not redirect):")
    for k in keep:
        print(" ", k["from"])
    print("EXACT:")
    for k, v in sorted(exact.items()):
        print(f"  {k} => {v}")
    print("QUERY:")
    for k, v in sorted(query.items()):
        print(f"  {k} => {v}")
    print("SKIPPED:")
    for s in skipped:
        print(f"  {s['from']} ({s['reason']})")


def php_str(s: str) -> str:
    return "'" + s.replace("\\", "\\\\").replace("'", "\\'") + "'"


if __name__ == "__main__":
    main()
