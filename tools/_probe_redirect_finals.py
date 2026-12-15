#!/usr/bin/env python3
"""Follow redirects; report final path vs map target for Old Site action rows."""
from __future__ import annotations

import json
from concurrent.futures import ThreadPoolExecutor, as_completed
from pathlib import Path
from urllib.parse import urlparse
from urllib.request import Request, urlopen

DATA = json.loads(Path("clean_theme/tools/_old_redirect_action_probe.json").read_text(encoding="utf-8"))


def follow(url: str) -> dict:
    req = Request(url, headers={"User-Agent": "Mozilla/5.0 DTE-Redirect-Audit", "Cache-Control": "no-cache"})
    try:
        with urlopen(req, timeout=30) as resp:
            final = resp.geturl()
            code = int(resp.status)
            body = resp.read(12000).decode("utf-8", "replace")
    except Exception as e:
        return {"url": url, "code": 0, "final": "", "error": str(e), "title": ""}
    import re

    m = re.search(r"<title>([^<]+)</title>", body, re.I)
    title = m.group(1).strip()[:100] if m else ""
    # thin/empty heuristic
    textish = re.sub(r"<[^>]+>", " ", body)
    textish = re.sub(r"\s+", " ", textish).strip()
    return {
        "url": url,
        "code": code,
        "final": final,
        "final_path": urlparse(final).path.rstrip("/") or "/",
        "title": title,
        "body_len": len(body),
        "text_len": len(textish),
        "error": "",
    }


def path_of(u: str) -> str:
    p = urlparse(u)
    path = p.path or "/"
    if p.query:
        path += "?" + p.query
    return path.rstrip("/") or "/"


def main() -> None:
    rows = DATA["action"] + DATA["keep"]
    out = {}
    with ThreadPoolExecutor(max_workers=12) as pool:
        futs = {pool.submit(follow, r["from"]): r for r in rows}
        for fut in as_completed(futs):
            r = futs[fut]
            out[r["from"]] = {**r, "live": fut.result()}

    print("FROM | map TO | FINAL | match_map? | title")
    mismatches = []
    for r in DATA["action"]:
        L = out[r["from"]]["live"]
        fp = L.get("final_path", "")
        mp = path_of(r["to"]) if "://" in r["to"] or r["to"].startswith("/") else r["to"]
        # normalize map to path
        if mp.startswith("http"):
            mp = path_of(mp)
        same = fp.split("?")[0] == mp.split("?")[0]
        flag = "OK" if same else "DIFF"
        if not same:
            mismatches.append((r, L, mp))
        print(f"{flag} {r['from_path']} => map {mp} | final {fp} | {L.get('title','')[:50]}")

    print(f"\nAction rows not already at map target: {len(mismatches)}")
    for r, L, mp in mismatches:
        print(f"  NEED {r['from_path']} -> {mp} (now {L.get('final_path')}) note={r['note'][:50]}")

    print("\nKEEP finals:")
    for r in DATA["keep"]:
        L = out[r["from"]]["live"]
        print(f"  KEEP {r['from_path']} final={L.get('final_path')} {L.get('title','')[:50]}")


if __name__ == "__main__":
    main()
