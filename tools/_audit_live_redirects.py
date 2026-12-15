#!/usr/bin/env python3
"""Live audit: migration redirects (Main + Old Site Alex rules) on production."""
from __future__ import annotations

import json
import time
from concurrent.futures import ThreadPoolExecutor, as_completed
from datetime import datetime
from pathlib import Path
from urllib.error import HTTPError
from urllib.parse import urlparse, urljoin
from urllib.request import Request, build_opener, HTTPRedirectHandler

MAP = Path("clean_theme/tools/_migration_redirects_generated.json")
OUT_JSON = Path("clean_theme/tools/_live_redirect_audit.json")
OUT_MD = Path("clean_theme/tools/_live_redirect_audit.md")
BASE = "https://www.dogtrainingelite.com"


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):  # noqa: ANN001
        return None


OPENER = build_opener(NoRedirect)


def norm_path(u: str) -> str:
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


def first_hop(url: str, timeout: int = 25) -> dict:
    req = Request(
        url,
        headers={
            "User-Agent": "Mozilla/5.0 DTE-Redirect-Audit",
            "Cache-Control": "no-cache",
            "Accept": "text/html",
        },
    )
    try:
        with OPENER.open(req, timeout=timeout) as resp:
            return {
                "code": int(resp.status),
                "location": "",
                "error": "",
            }
    except HTTPError as e:
        loc = ""
        if e.headers:
            loc = e.headers.get("Location") or e.headers.get("location") or ""
        return {"code": int(e.code), "location": loc, "error": ""}
    except Exception as e:
        return {"code": 0, "location": "", "error": str(e)}


def follow_final(url: str, timeout: int = 30) -> dict:
    req = Request(
        url,
        headers={
            "User-Agent": "Mozilla/5.0 DTE-Redirect-Audit",
            "Cache-Control": "no-cache",
            "Accept": "text/html",
        },
    )
    try:
        from urllib.request import urlopen

        with urlopen(req, timeout=timeout) as resp:
            return {"code": int(resp.status), "final": resp.geturl(), "error": ""}
    except HTTPError as e:
        return {"code": int(e.code), "final": getattr(e, "geturl", lambda: url)(), "error": ""}
    except Exception as e:
        return {"code": 0, "final": "", "error": str(e)}


def loc_path(loc: str, base: str) -> str:
    if not loc:
        return ""
    if loc.startswith("/"):
        # relative
        return norm_path(loc)
    if loc.startswith("http"):
        return norm_path(loc)
    return norm_path(urljoin(base, loc))


def classify_redirect(frm: str, expected: str, hop: dict) -> str:
    code = hop.get("code") or 0
    got = loc_path(hop.get("location") or "", BASE + frm)
    exp = norm_path(expected)
    # www/apex 301 to same path first is not our migration redirect
    same_path = got.split("?")[0] == frm.split("?")[0] and got != exp
    if code in (301, 302, 307, 308):
        if got == exp or got.split("?")[0] == exp.split("?")[0]:
            # allow query-less match if expected has no meaningful extra
            if got == exp:
                return "PASS"
            # compare path and post= if present
            if "?" in exp and "?" in got:
                return "PASS" if got == exp else "WRONG_TARGET"
            if got.split("?")[0] == exp.split("?")[0]:
                return "PASS"
            return "WRONG_TARGET"
        if same_path:
            return "WWW_ONLY"  # likely needs another hop / not applied
        return "WRONG_TARGET"
    if code == 200:
        if frm.split("?")[0] == exp.split("?")[0]:
            return "PASS_SAME"  # expected dest is itself (shouldn't happen)
        return "NOT_REDIRECTED"
    if code == 404:
        return "SOURCE_404"
    if code == 0:
        return "FETCH_FAIL"
    return f"OTHER_{code}"


def main() -> None:
    data = json.loads(MAP.read_text(encoding="utf-8"))
    exact = data["exact"]
    query = data["query"]
    keep = data["keep"]

    jobs = []
    for frm, to in exact.items():
        jobs.append({"kind": "exact", "from": frm, "to": to})
    for frm, to in query.items():
        jobs.append({"kind": "query", "from": frm, "to": to})
    keep_jobs = [{"kind": "keep", "from": k["from"], "to": k.get("to") or ""} for k in keep]

    print(f"Testing {len(jobs)} redirects + {len(keep_jobs)} keep pages...")

    results = []
    keep_results = []

    def run_one(job: dict) -> dict:
        url = BASE + job["from"]
        hop = first_hop(url)
        if job["kind"] == "keep":
            # keep must end as live page on same path (after www)
            fin = follow_final(url)
            final_path = norm_path(fin.get("final") or "")
            same = final_path.split("?")[0] == job["from"].split("?")[0]
            status = "KEEP_OK" if fin.get("code") == 200 and same else "KEEP_FAIL"
            return {**job, "hop": hop, "final": fin, "status": status, "url": url}
        status = classify_redirect(job["from"], job["to"], hop)
        # If WWW_ONLY or NOT_REDIRECTED, check final after follow
        if status in ("WWW_ONLY", "NOT_REDIRECTED", "WRONG_TARGET"):
            fin = follow_final(url)
            final_path = norm_path(fin.get("final") or "")
            exp = norm_path(job["to"])
            if fin.get("code") == 200 and (
                final_path == exp or final_path.split("?")[0] == exp.split("?")[0]
            ):
                status = "PASS_FINAL"
            elif status == "WWW_ONLY" and final_path.split("?")[0] == job["from"].split("?")[0]:
                status = "NOT_REDIRECTED"
            else:
                job["final"] = fin
        return {**job, "hop": hop, "status": status, "url": url}

    # Phase 1: keep pages
    with ThreadPoolExecutor(max_workers=8) as pool:
        futs = [pool.submit(run_one, j) for j in keep_jobs]
        for fut in as_completed(futs):
            keep_results.append(fut.result())

    # Phase 2: redirects (batched; keep concurrency modest to avoid 429)
    done = 0
    with ThreadPoolExecutor(max_workers=8) as pool:
        futs = {pool.submit(run_one, j): j for j in jobs}
        for fut in as_completed(futs):
            results.append(fut.result())
            done += 1
            if done % 200 == 0:
                print(f"  {done}/{len(jobs)}")

    def bucket(status: str) -> str:
        if status in ("PASS", "PASS_FINAL", "PASS_SAME"):
            return "pass"
        if status == "KEEP_OK":
            return "keep_ok"
        if status == "KEEP_FAIL":
            return "keep_fail"
        if status == "NOT_REDIRECTED":
            return "not_redirected"
        if status == "WRONG_TARGET":
            return "wrong_target"
        if status == "SOURCE_404":
            return "source_404"
        if status == "FETCH_FAIL":
            return "fetch_fail"
        return "other"

    counts: dict[str, int] = {}
    for r in results:
        b = bucket(r["status"])
        counts[b] = counts.get(b, 0) + 1
    for r in keep_results:
        b = bucket(r["status"])
        counts[b] = counts.get(b, 0) + 1

    # Sort failures first for report
    fail_order = {
        "KEEP_FAIL": 0,
        "WRONG_TARGET": 1,
        "NOT_REDIRECTED": 2,
        "SOURCE_404": 3,
        "FETCH_FAIL": 4,
        "OTHER": 5,
    }

    def sort_key(r: dict):
        st = r["status"]
        pri = 0 if st.startswith("KEEP") or st in fail_order else 10
        if st in ("PASS", "PASS_FINAL", "PASS_SAME", "KEEP_OK"):
            pri = 20
        return (pri, st, r["from"])

    all_rows = sorted(keep_results + results, key=sort_key)

    payload = {
        "scraped_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        "base": BASE,
        "counts": counts,
        "tested_redirects": len(jobs),
        "tested_keep": len(keep_jobs),
        "rows": all_rows,
    }
    OUT_JSON.write_text(json.dumps(payload, indent=2), encoding="utf-8")

    lines = [
        "# Live redirect audit",
        "",
        f"Scraped at: {payload['scraped_at']}",
        f"Base: {BASE}",
        "",
        "## Summary",
        "",
        f"- **redirects tested**: {len(jobs)}",
        f"- **keep pages tested**: {len(keep_jobs)}",
    ]
    for k in sorted(counts.keys()):
        lines.append(f"- **{k}**: {counts[k]}")

    # Failures table
    fails = [r for r in all_rows if r["status"] not in ("PASS", "PASS_FINAL", "PASS_SAME", "KEEP_OK")]
    lines += ["", f"## Failures / needs attention ({len(fails)})", ""]
    lines += [
        "| SL | Status | From | Expected To | First hop | Location / Final |",
        "|---|---|---|---|---|---|",
    ]
    for i, r in enumerate(fails, 1):
        hop = r.get("hop") or {}
        loc = hop.get("location") or ""
        fin = (r.get("final") or {}).get("final") if isinstance(r.get("final"), dict) else ""
        seen = loc_path(loc, BASE) or norm_path(fin or "")
        lines.append(
            f"| {i} | {r['status']} | `{r['from']}` | `{r.get('to','')}` | {hop.get('code')} | `{seen}` |"
        )

    lines += ["", "## Keep pages (must stay live)", ""]
    lines += ["| SL | Status | Path | Final |", "|---|---|---|---|"]
    for i, r in enumerate(keep_results, 1):
        fin = (r.get("final") or {}).get("final") or ""
        lines.append(f"| {i} | {r['status']} | `{r['from']}` | `{norm_path(fin)}` |")

    # Pass sample not needed — counts enough; include compact pass note
    pass_n = counts.get("pass", 0)
    lines += [
        "",
        f"## Passes: {pass_n}",
        "",
        "All other Redirect From → Redirect To rows returned the expected destination (301 or final URL).",
        "",
        f"Full JSON: `{OUT_JSON}`",
        "",
    ]
    OUT_MD.write_text("\n".join(lines), encoding="utf-8")
    print(json.dumps(counts, indent=2))
    print(f"failures={len(fails)}")
    print(f"Wrote {OUT_MD}")
    print(f"Wrote {OUT_JSON}")


if __name__ == "__main__":
    main()
