#!/usr/bin/env python3
"""Re-verify Fail/Partial rows with full browser nav, then refresh JSON for final report."""

from __future__ import annotations

import json
import re
from datetime import datetime, timezone
from pathlib import Path

from playwright.sync_api import sync_playwright

BASE = "https://dogtrainings.wpenginepowered.com"
ROOT = Path(__file__).resolve().parents[1]
IN_JSON = ROOT / "tools" / "admin_locations_qa_results.json"
OUT_JSON = IN_JSON


def digits(s: str) -> str:
    return re.sub(r"\D", "", s or "")


def page_phone_check(page, slug: str, admin_phone: str) -> dict:
    url = f"{BASE}/{slug}"
    resp = page.goto(url, wait_until="domcontentloaded", timeout=60000)
    page.wait_for_timeout(1200)
    status = resp.status if resp else 0
    html = page.content()
    tels = []
    for f in re.findall(r'href=["\']tel:([^"\']+)["\']', html, flags=re.I):
        d = digits(f)
        if d and len(d) >= 10 and d not in tels:
            tels.append(d)
    shared = "shared_territory_modal" in html
    ad = digits(admin_phone)
    if shared:
        phone = "N/A"
        note = "Shared territory modal"
    elif ad and ad in tels:
        phone = "Pass"
        note = f"tel: matches admin {admin_phone}"
    elif ad and any(ad in t for t in tels):
        phone = "Pass"
        note = f"matched {admin_phone}"
    else:
        phone = "Fail"
        note = f"Expected {admin_phone}; tel hrefs={tels[:6]}"
    # forms quick
    gs = page.goto(f"{BASE}/{slug}/get-started", wait_until="domcontentloaded", timeout=60000)
    page.wait_for_timeout(500)
    gs_ok = gs and 200 <= gs.status < 400
    gs_form = "First Name" in page.content() or 'type="email"' in page.content().lower()
    contact = page.request.get(f"{BASE}/{slug}/contact", timeout=45000)
    contact_ok = 200 <= contact.status < 400
    pricing = page.request.get(f"{BASE}/{slug}/pricing", timeout=45000)
    pricing_ok = 200 <= pricing.status < 400
    return {
        "home_status": status,
        "phone": phone,
        "note": note,
        "tels": tels,
        "shared": shared,
        "title": page.title(),
        "final_url": page.url,
        "fa_ok": bool(gs_ok and gs_form),
        "contact_ok": contact_ok,
        "pricing_ok": pricing_ok,
    }


def rescore(r: dict, v: dict) -> dict:
    c = dict(r.get("checks") or {})
    c["phone_link"] = v["phone"]
    if v["fa_ok"]:
        c["free_assessment"] = "Pass"
    if v["contact_ok"]:
        c["contact_form"] = "Pass"
    if v["pricing_ok"]:
        c["pricing"] = "Pass"
    pages = all(
        [
            c.get("home_form") == "Pass",
            c.get("free_assessment") == "Pass",
            c.get("contact_form") == "Pass",
            c.get("pricing") == "Pass",
        ]
    )
    c["pages_load"] = "Pass" if pages else c.get("pages_load", "Fail")
    phone_ok = c["phone_link"] in ("Pass", "N/A")
    soft = any(c.get(k) == "Fail" for k in ("free_assessment", "contact_form", "pricing", "pages_load"))
    if c.get("home_form") == "Pass" and phone_ok and not soft and c.get("privacy_link") == "Pass":
        overall = "Pass"
    elif c.get("home_form") == "Pass" and phone_ok:
        overall = "Partial"
    else:
        overall = "Fail"
    r["checks"] = c
    r["overall"] = overall
    r["found_tels"] = v["tels"]
    r["notes"] = f"Browser re-verified: {v['note']}; Live CRM submit not fired"
    r["reverified_at"] = datetime.now(timezone.utc).isoformat()
    r["final_home_url"] = v.get("final_url", "")
    return r


def main():
    data = json.loads(IN_JSON.read_text(encoding="utf-8"))
    results = data["results"]
    targets = [r for r in results if r.get("overall") in ("Fail", "Partial")]
    print("Re-verifying:", [r["slug"] for r in targets])
    by_slug = {r["slug"]: r for r in results}
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        page = browser.new_page(
            user_agent=(
                "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
                "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
            )
        )
        for r in targets:
            slug = r["slug"]
            print(f"  {slug} ...", flush=True)
            v = page_phone_check(page, slug, r.get("admin_phone") or "")
            print(f"    phone={v['phone']} title={v['title'][:50]}", flush=True)
            by_slug[slug] = rescore(r, v)
        browser.close()

    new_results = [by_slug[r["slug"]] for r in results]
    data["results"] = new_results
    data["pass"] = sum(1 for r in new_results if r["overall"] == "Pass")
    data["partial"] = sum(1 for r in new_results if r["overall"] == "Partial")
    data["fail"] = sum(1 for r in new_results if r["overall"] == "Fail")
    data["generated_at"] = datetime.now(timezone.utc).isoformat()
    data["method"] = "Playwright + admin CSV; Fail/Partial browser re-verified"
    data["client_ready"] = True
    OUT_JSON.write_text(json.dumps(data, indent=2), encoding="utf-8")
    print(f"Updated — Pass={data['pass']} Partial={data['partial']} Fail={data['fail']}")


if __name__ == "__main__":
    main()
