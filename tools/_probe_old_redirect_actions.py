#!/usr/bin/env python3
"""Classify Old Site Redirect Map rows that need action; probe live status."""
from __future__ import annotations

import json
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from pathlib import Path

import openpyxl

XLSX = Path(r"c:\Users\mdmoa\Downloads\dogtrainingelite.com _ SEO Migration report - template.xlsx")


def fetch(url: str, timeout: int = 25) -> dict:
    req = urllib.request.Request(
        url,
        method="GET",
        headers={
            "User-Agent": "Mozilla/5.0 DTE-Redirect-Audit",
            "Cache-Control": "no-cache",
            "Accept": "text/html",
        },
    )
    try:
        with urllib.request.urlopen(req, timeout=timeout) as resp:
            final = resp.geturl()
            code = int(resp.status)
            body = resp.read(8000).decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        final = e.geturl() if hasattr(e, "geturl") else url
        code = int(e.code)
        body = e.read(2000).decode("utf-8", "replace") if e.fp else ""
    except Exception as e:
        return {"url": url, "code": 0, "final": "", "error": str(e), "title": ""}
    title = ""
    import re

    m = re.search(r"<title>([^<]+)</title>", body, re.I)
    if m:
        title = m.group(1).strip()[:120]
    return {"url": url, "code": code, "final": final, "title": title, "error": ""}


def path_of(u: str) -> str:
    u = (u or "").strip()
    if u.startswith("http"):
        from urllib.parse import urlparse

        p = urlparse(u)
        path = p.path or "/"
        if p.query:
            path += "?" + p.query
        return path.rstrip("/") or "/"
    return u if u.startswith("/") else "/" + u


def main() -> None:
    wb = openpyxl.load_workbook(XLSX, read_only=True, data_only=True)
    ws = wb["Old Site Redirect Map"]
    rows = list(ws.iter_rows(values_only=True))[1:]
    wb.close()

    action_rows = []
    keep_rows = []
    ok_rows = []
    for r in rows:
        if not r or not r[0]:
            continue
        frm = str(r[0]).strip()
        to = str(r[1]).strip() if r[1] else ""
        st = str(r[2]).strip() if len(r) > 2 and r[2] else ""
        d = str(r[3]).strip() if len(r) > 3 and r[3] else ""
        dl = d.lower()
        item = {"from": frm, "to": to, "status": st, "note": d, "from_path": path_of(frm), "to_path": path_of(to)}
        if "keep, drop" in dl:
            keep_rows.append(item)
        elif "apply map" in dl or "not map target" in dl:
            action_rows.append(item)
        else:
            ok_rows.append(item)

    print(f"keep={len(keep_rows)} action={len(action_rows)} ok/other={len(ok_rows)}")

    # Probe action + keep from URLs (follow redirects = urllib default)
    urls = sorted({i["from"] for i in action_rows + keep_rows})
    live = {}
    with ThreadPoolExecutor(max_workers=10) as pool:
        futs = {pool.submit(fetch, u): u for u in urls}
        for fut in as_completed(futs):
            live[futs[fut]] = fut.result()

    # Also probe without following redirects for action froms
    def fetch_nofollow(url: str) -> dict:
        class NoRedirect(urllib.request.HTTPRedirectHandler):
            def redirect_request(self, req, fp, code, msg, headers, newurl):
                return None

        opener = urllib.request.build_opener(NoRedirect)
        req = urllib.request.Request(
            url,
            headers={"User-Agent": "Mozilla/5.0 DTE-Redirect-Audit", "Cache-Control": "no-cache"},
        )
        try:
            with opener.open(req, timeout=25) as resp:
                return {"code": int(resp.status), "location": ""}
        except urllib.error.HTTPError as e:
            loc = e.headers.get("Location", "") if e.headers else ""
            return {"code": int(e.code), "location": loc}
        except Exception as e:
            return {"code": 0, "location": "", "error": str(e)}

    nofollow = {}
    with ThreadPoolExecutor(max_workers=8) as pool:
        futs = {pool.submit(fetch_nofollow, u): u for u in urls}
        for fut in as_completed(futs):
            nofollow[futs[fut]] = fut.result()

    out = {
        "keep": keep_rows,
        "action": action_rows,
        "live": live,
        "nofollow": nofollow,
    }
    Path("clean_theme/tools/_old_redirect_action_probe.json").write_text(
        json.dumps(out, indent=2), encoding="utf-8"
    )

    print("\n=== KEEP (must NOT redirect) ===")
    for i in keep_rows:
        L = live.get(i["from"], {})
        N = nofollow.get(i["from"], {})
        print(
            f"{i['from_path']} map->{i['to_path']} | first={N.get('code')} loc={N.get('location','')[:80]} | final={L.get('code')} {L.get('final','')[:80]} | {L.get('title','')[:60]}"
        )

    print("\n=== ACTION (apply map / fix target) ===")
    risky = []
    for i in action_rows:
        L = live.get(i["from"], {})
        N = nofollow.get(i["from"], {})
        first = N.get("code")
        # Risky if first hop is 200 (real page) rather than already redirecting
        flag = ""
        if first == 200:
            flag = " !! LIVE_200"
            risky.append(i)
        print(
            f"{flag} {i['from_path']} map->{i['to_path']} | first={first} loc={str(N.get('location',''))[:70]} | note={i['note'][:60]}"
        )

    print(f"\nRisky LIVE_200 action rows: {len(risky)}")
    for i in risky:
        print(" ", i["from_path"], "->", i["to_path"], "|", i["note"])


if __name__ == "__main__":
    main()
