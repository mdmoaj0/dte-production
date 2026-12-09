#!/usr/bin/env python3
"""Retest the 13 Partial locations after phone CSV import."""

from __future__ import annotations

import csv
import json
from datetime import datetime, timezone
from pathlib import Path

from playwright.sync_api import sync_playwright

from location_rollout_qa import digits, load_phones
from location_rollout_qa_playwright import BASE, analyze_html

ROOT = Path(__file__).resolve().parents[1]
OUT_JSON = ROOT / "tools" / "location_rollout_partials_retest.json"
OUT_CSV = ROOT / "tools" / "location_rollout_partials_retest.csv"

PARTIALS = [
    ("austintx", "Austin"),
    ("chicagoland", "Chicagoland North"),
    ("las-vegas", "Southwest Las Vegas"),
    ("north-orlando", "North Orlando"),
    ("northeast-ohio", "Northeast Ohio"),
    ("south-bend", "Michiana"),
    ("south-houston", "South Houston"),
    ("suncoast", "Suncoast"),
    ("tampa", "Greater Tampa"),
    ("west-houston", "West Houston"),
    ("west-philadelphia", "Main Line"),
    ("austin", "Austin (shared metro)"),
    ("houston", "Houston (shared metro)"),
]

SHARED = {"austin": "austintx", "houston": "west-houston"}


def get_page(page, url: str, navigate: bool = False) -> dict:
    try:
        if navigate:
            resp = page.goto(url, wait_until="domcontentloaded", timeout=60000)
            page.wait_for_timeout(900)
            status = resp.status if resp else 0
            html = page.content()
        else:
            resp = page.context.request.get(url, timeout=60000)
            status = resp.status
            html = resp.text()
        info = analyze_html(html)
        return {
            "url": url,
            "status": status,
            "ok": 200 <= status < 400,
            **info,
        }
    except Exception as e:
        return {
            "url": url,
            "status": 0,
            "ok": False,
            "tels": [],
            "has_form": False,
            "has_sms": False,
            "has_privacy": False,
            "error": str(e),
        }


def qa_one(page, slug: str, name: str, approved: str) -> dict:
    # Full nav on home for accurate phone after CTM/swap scripts
    home = get_page(page, f"{BASE}/{slug}", navigate=True)
    gs = get_page(page, f"{BASE}/{slug}/get-started", navigate=True)
    contact = get_page(page, f"{BASE}/{slug}/contact", navigate=False)
    pricing = get_page(page, f"{BASE}/{slug}/pricing", navigate=True)
    pd = get_page(page, f"{BASE}/{slug}/package-details", navigate=False)

    tels = home["tels"] or pricing["tels"] or contact["tels"] or gs["tels"]
    ad = digits(approved)
    if not approved:
        phone = "N/A"
    elif ad and ad in tels:
        phone = "Pass"
    else:
        phone = "Fail"

    form_home = "Pass" if home["ok"] and home["has_form"] else "Fail"
    form_fa = "Pass" if gs["ok"] and gs["has_form"] else "Fail"
    form_contact = "Pass" if contact["ok"] and contact["has_form"] else "Fail"
    form_pricing = "Pass" if pricing["ok"] and (pricing["has_form"] or home["has_form"]) else "Fail"
    pages_ok = all(x["ok"] for x in (home, gs, contact, pricing))
    pd_ok = "Pass" if ((pd["status"] == 404 and pricing["ok"]) or pd["ok"]) else ("Partial" if pricing["ok"] else "Fail")

    checks = {
        "home_form": form_home,
        "free_assessment": form_fa,
        "contact_form": form_contact,
        "pricing_footer_or_modal": form_pricing,
        "package_details_path": pd_ok,
        "phone_link": phone,
        "pages_load": "Pass" if pages_ok else "Fail",
        "privacy_link": "Pass" if home["ok"] and home.get("has_privacy") else "Fail",
    }

    hard = form_home != "Pass" or not home["ok"]
    soft = phone == "Fail" or form_fa != "Pass" or form_contact != "Pass" or form_pricing != "Pass" or not pages_ok
    if not hard and not soft and phone in ("Pass", "N/A"):
        overall = "Pass"
    elif not hard:
        overall = "Partial"
    else:
        overall = "Fail"

    notes = []
    if phone == "Fail":
        notes.append(f"Phone mismatch: expected {approved}, found {', '.join(tels) or 'none'}")
    if form_fa != "Pass":
        notes.append(f"get-started status={gs['status']}")
    if form_pricing != "Pass":
        notes.append(f"pricing status={pricing['status']}")
    if pd["status"] == 404 and pricing["ok"]:
        notes.append("package-details 404; /pricing OK")

    return {
        "slug": slug,
        "name": name,
        "url": f"{BASE}/{slug}",
        "overall": overall,
        "approved_phone": approved,
        "found_tels": tels,
        "checks": checks,
        "pages": {
            "home": {"status": home["status"], "ok": home["ok"], "has_form": home["has_form"]},
            "get_started": {"status": gs["status"], "ok": gs["ok"], "has_form": gs["has_form"]},
            "contact": {"status": contact["status"], "ok": contact["ok"], "has_form": contact["has_form"]},
            "pricing": {"status": pricing["status"], "ok": pricing["ok"], "has_form": pricing["has_form"]},
            "package_details": {"status": pd["status"], "ok": pd["ok"]},
        },
        "notes": "; ".join(notes) if notes else "OK",
        "tested_at": datetime.now(timezone.utc).isoformat(),
    }


def main():
    phones = load_phones()
    results = []
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        page = browser.new_page(
            user_agent=(
                "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
                "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
            )
        )
        for i, (slug, name) in enumerate(PARTIALS, 1):
            approved = phones.get(slug, "")
            if not approved and slug in SHARED:
                approved = phones.get(SHARED[slug], "")
            # Tampa CSV slug differs
            if slug == "tampa" and not approved:
                approved = "813-755-3332"
            print(f"[{i}/13] {slug} ...", flush=True)
            r = qa_one(page, slug, name, approved)
            results.append(r)
            print(
                f"  -> {r['overall']} | phone={r['checks']['phone_link']} "
                f"expected={r['approved_phone']} found={r['found_tels']}",
                flush=True,
            )
        browser.close()

    summary = {
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "total": len(results),
        "pass": sum(1 for r in results if r["overall"] == "Pass"),
        "partial": sum(1 for r in results if r["overall"] == "Partial"),
        "fail": sum(1 for r in results if r["overall"] == "Fail"),
        "results": results,
    }
    OUT_JSON.write_text(json.dumps(summary, indent=2), encoding="utf-8")
    with OUT_CSV.open("w", encoding="utf-8", newline="") as f:
        w = csv.writer(f)
        w.writerow(
            [
                "slug",
                "name",
                "overall",
                "phone",
                "home",
                "fa",
                "contact",
                "pricing",
                "approved_phone",
                "found_tels",
                "notes",
            ]
        )
        for r in results:
            c = r["checks"]
            w.writerow(
                [
                    r["slug"],
                    r["name"],
                    r["overall"],
                    c["phone_link"],
                    c["home_form"],
                    c["free_assessment"],
                    c["contact_form"],
                    c["pricing_footer_or_modal"],
                    r["approved_phone"],
                    " ".join(r["found_tels"]),
                    r["notes"],
                ]
            )
    print(
        f"\nDone — Pass={summary['pass']} Partial={summary['partial']} Fail={summary['fail']}"
    )
    print(f"Wrote {OUT_JSON}")


if __name__ == "__main__":
    main()
