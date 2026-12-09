#!/usr/bin/env python3
"""Crawl every DTE location homepage + get-started on dtelite staging.

Does not submit live Vendasta/ServiceMinder leads.
"""
from __future__ import annotations

import csv
import json
import random
import re
import ssl
import time
import urllib.error
import urllib.request
from datetime import datetime, timezone
from pathlib import Path

BASE = "https://dtelite.wpenginepowered.com"
ROOT = Path(__file__).resolve().parents[1]
OUT_JSON = ROOT / "tools" / "dtelite_109_qa_results.json"
OUT_CSV = ROOT / "tools" / "dtelite_109_qa_results.csv"

# Same 109-location inventory as location_rollout_qa.py
LOCATIONS = [
    ("albuquerque", "Albuquerque / Santa Fe"),
    ("annapolis", "Annapolis"),
    ("asheville", "Asheville"),
    ("atlanta", "Northeast Atlanta"),
    ("augusta", "Augusta"),
    ("austintx", "Austin"),
    ("baltimore", "Baltimore"),
    ("bridgewater", "Northern Central New Jersey"),
    ("carmel-fishers", "Carmel / Fishers"),
    ("charleston", "Lowcountry"),
    ("charlotte", "Charlotte"),
    ("chattanooga", "Chattanooga"),
    ("chicagoland", "Chicagoland North"),
    ("chitown", "Chicago"),
    ("cincinnati", "Greater Cincinnati"),
    ("clarksville", "Clarksville"),
    ("columbia-sc", "Midlands SC"),
    ("columbus", "Columbus"),
    ("connecticut", "Southern CT"),
    ("corpus-christi", "Coastal Bend"),
    ("dallas", "Dallas"),
    ("davis-weber-county", "Northern Utah"),
    ("denver", "Denver"),
    ("des-moines", "Des Moines"),
    ("durham", "Durham"),
    ("fort-lauderdale", "Broward"),
    ("fort-wayne", "Northeast Indiana"),
    ("fort-worth", "Fort Worth"),
    ("frisco", "Frisco"),
    ("gilbert", "Gilbert"),
    ("grand-rapids", "West Michigan"),
    ("greater-cleveland", "Greater Cleveland"),
    ("greater-philadelphia", "Greater Philadelphia"),
    ("green-bay", "Northeast Wisconsin"),
    ("greenville", "Upstate SC"),
    ("henderson", "Henderson"),
    ("hendersonville", "Hendersonville"),
    ("hillcountry", "Hill Country"),
    ("howard-county", "Howard & Anne Arundel County"),
    ("huntsville", "Huntsville"),
    ("indianapolis", "Indianapolis"),
    ("jacksonville", "First Coast"),
    ("kansas-city", "Kansas City"),
    ("katy", "Katy"),
    ("kenosha", "Kenosha & Racine"),
    ("kentuckiana", "Kentuckiana"),
    ("knoxville", "Knoxville"),
    ("lancaster", "Lancaster"),
    ("las-vegas", "Southwest Las Vegas"),
    ("lexington", "Lexington"),
    ("little-rock", "Little Rock"),
    ("los-angeles", "Los Angeles"),
    ("louisville", "Louisville"),
    ("madison", "Madison"),
    ("manchester", "Greater New Hampshire"),
    ("mesa", "Mesa"),
    ("metro-detroit", "Southeast Michigan"),
    ("mid-oregon", "Mid Oregon"),
    ("milwaukee", "Milwaukee"),
    ("minneapolis", "Twin Cities"),
    ("montgomery-county", "Montgomery County"),
    ("murfreesboro", "Murfreesboro"),
    ("naperville", "Naperville"),
    ("nashville", "Central Nashville"),
    ("north-east-houston", "North East Houston"),
    ("north-orlando", "North Orlando"),
    ("northeast-ohio", "Northeast Ohio"),
    ("oklahoma-city", "OKC"),
    ("omaha", "Omaha"),
    ("orlando-fl", "Orlando"),
    ("palm-beach-county", "Palm Beach County"),
    ("panama-city", "Panama City"),
    ("park-city", "Park City"),
    ("phoenix", "Phoenix"),
    ("pittsburgh", "Greater Pittsburgh"),
    ("port-st-lucie", "Treasure Coast"),
    ("providence", "Providence"),
    ("raleigh", "Raleigh"),
    ("reno", "Reno"),
    ("richmond", "Richmond"),
    ("salt-lake-city", "Salt Lake City"),
    ("san-antonio", "San Antonio"),
    ("san-francisco", "San Francisco"),
    ("sarasota", "Sarasota / Venice"),
    ("savannah", "Savannah"),
    ("scottsdale", "Scottsdale"),
    ("south-bend", "Michiana"),
    ("south-houston", "South Houston"),
    ("southie", "South Boston"),
    ("springfield", "Springfield"),
    ("st-george", "St. George"),
    ("st-louis", "St. Louis"),
    ("st-petersburg", "St. Petersburg"),
    ("suncoast", "Suncoast"),
    ("tampa", "Greater Tampa"),
    ("the-woodlands", "The Woodlands"),
    ("traverse-city", "Northern Michigan"),
    ("tulsa", "Tulsa"),
    ("utah-county", "Utah County"),
    ("west-houston", "West Houston"),
    ("west-philadelphia", "Main Line"),
    ("westchester-county", "Westchester"),
    ("wilmington", "Wilmington"),
    ("austin", "Austin (shared metro)"),
    ("chicago", "Chicago (shared metro)"),
    ("cleveland", "Cleveland (shared metro)"),
    ("houston", "Houston (shared metro)"),
    ("orlando", "Orlando (shared metro)"),
    ("philadelphia", "Philadelphia (shared metro)"),
]

SHARED = {
    "austin",
    "chicago",
    "cleveland",
    "houston",
    "orlando",
    "philadelphia",
}

CTX = ssl.create_default_context()
UA = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
)


def digits(s: str) -> str:
    return re.sub(r"\D", "", s or "")


def fetch(url: str, timeout: int = 40, retries: int = 5) -> tuple[int, str, str]:
    last_code = 0
    last_body = ""
    for attempt in range(retries):
        req = urllib.request.Request(
            url,
            headers={
                "User-Agent": UA,
                "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
                "Accept-Language": "en-US,en;q=0.9",
                "Cache-Control": "no-cache",
            },
        )
        try:
            with urllib.request.urlopen(req, context=CTX, timeout=timeout) as resp:
                raw = resp.read()
                charset = resp.headers.get_content_charset() or "utf-8"
                html = raw.decode(charset, errors="replace")
                time.sleep(0.35 + random.uniform(0.05, 0.2))
                return resp.getcode() or 200, html, resp.geturl()
        except urllib.error.HTTPError as e:
            last_code = e.code
            try:
                last_body = e.read().decode("utf-8", errors="replace")
            except Exception:
                last_body = ""
            if e.code in (403, 429, 503):
                wait = min(60, (2**attempt) + random.uniform(1, 2))
                print(f"  {e.code} {url} sleep {wait:.1f}s")
                time.sleep(wait)
                continue
            return e.code, last_body, url
        except Exception as e:
            last_code = 0
            last_body = str(e)
            time.sleep(1.5 + attempt)
    return last_code, last_body, url


def title_of(html: str) -> str:
    m = re.search(r"<title>(.*?)</title>", html, re.I | re.S)
    if not m:
        return ""
    return re.sub(r"\s+", " ", m.group(1)).strip()


def is_404_page(html: str, code: int) -> bool:
    if code == 404:
        return True
    t = title_of(html).lower()
    return "page not found" in t or "404" in t[:40]


def has_form(html: str) -> bool:
    return bool(
        re.search(r"<form\b", html, re.I)
        or re.search(r"dte-vendasta-form|crm-form-host|Get Your Free Assessment", html, re.I)
        or re.search(r'type=["\']email["\']', html, re.I)
    )


def has_vendasta_form(html: str) -> bool:
    return bool(re.search(r"dte-vendasta-form|vendasta|crm-form-host|platform\.vendasta", html, re.I))


def has_chat(html: str) -> bool:
    return bool(
        re.search(
            r"webchat_snippet|inbx|pupchat|web.?chat|messenger-widget|livechat|chat.?widget",
            html,
            re.I,
        )
    )


def extract_tels(html: str) -> list[str]:
    found = re.findall(r'href=["\']tel:([^"\']+)["\']', html, flags=re.I)
    out = []
    for f in found:
        d = digits(f)
        if d and d not in out:
            out.append(d)
    return out


def inspect(slug: str, suffix: str) -> dict:
    url = f"{BASE}/{slug}{suffix}"
    code, html, final = fetch(url)
    ok = 200 <= code < 400 and not is_404_page(html, code)
    return {
        "url": url,
        "final_url": final,
        "status": code,
        "ok": ok,
        "title": title_of(html) if html else "",
        "html_len": len(html),
        "has_form": has_form(html) if ok else False,
        "has_vendasta": has_vendasta_form(html) if ok else False,
        "has_chat": has_chat(html) if ok else False,
        "tels": extract_tels(html) if ok else [],
        "is_404": is_404_page(html, code),
    }


def main() -> None:
    rows = []
    print(f"Crawling {len(LOCATIONS)} locations on {BASE}")
    for i, (slug, name) in enumerate(LOCATIONS, 1):
        print(f"[{i}/{len(LOCATIONS)}] {slug}")
        home = inspect(slug, "")
        started = inspect(slug, "/get-started")
        issues = []
        if not home["ok"]:
            issues.append(f"home HTTP {home['status']} 404={home['is_404']}")
        if home["ok"] and not home["has_form"]:
            issues.append("home missing form")
        if home["ok"] and not home["has_vendasta"]:
            issues.append("home no Vendasta widget string")
        if home["ok"] and not home["has_chat"]:
            issues.append("home no chat hint")
        if home["ok"] and not home["tels"] and slug not in SHARED:
            issues.append("no tel: on home")
        if not started["ok"]:
            issues.append(f"get-started HTTP {started['status']}")
        if started["ok"] and not started["has_form"]:
            issues.append("get-started missing form")

        if not issues:
            verdict = "Pass"
        elif home["ok"]:
            verdict = "Watch"
        else:
            verdict = "Fail"

        row = {
            "slug": slug,
            "name": name,
            "shared": slug in SHARED,
            "verdict": verdict,
            "home_status": home["status"],
            "home_ok": home["ok"],
            "home_title": home["title"],
            "home_form": home["has_form"],
            "home_vendasta": home["has_vendasta"],
            "home_chat": home["has_chat"],
            "home_tels": ",".join(home["tels"]),
            "get_started_status": started["status"],
            "get_started_ok": started["ok"],
            "get_started_form": started["has_form"],
            "issues": "; ".join(issues),
        }
        rows.append(row)
        print(f"  {verdict} {home['status']} form={home['has_form']} chat={home['has_chat']} tel={home['tels']}")

    summary = {
        "base": BASE,
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "count": len(rows),
        "pass": sum(1 for r in rows if r["verdict"] == "Pass"),
        "watch": sum(1 for r in rows if r["verdict"] == "Watch"),
        "fail": sum(1 for r in rows if r["verdict"] == "Fail"),
        "home_ok": sum(1 for r in rows if r["home_ok"]),
        "home_form": sum(1 for r in rows if r["home_form"]),
        "home_vendasta": sum(1 for r in rows if r["home_vendasta"]),
        "home_chat": sum(1 for r in rows if r["home_chat"]),
        "rows": rows,
    }
    OUT_JSON.write_text(json.dumps(summary, indent=2), encoding="utf-8")
    with OUT_CSV.open("w", encoding="utf-8", newline="") as f:
        w = csv.DictWriter(f, fieldnames=list(rows[0].keys()))
        w.writeheader()
        w.writerows(rows)
    print(
        f"Done {summary['count']}: pass={summary['pass']} watch={summary['watch']} fail={summary['fail']} "
        f"home_ok={summary['home_ok']}"
    )
    print(f"Wrote {OUT_CSV}")


if __name__ == "__main__":
    main()
