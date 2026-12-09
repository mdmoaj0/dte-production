#!/usr/bin/env python3
"""
QA only locations present in staging admin export.
Phone rule: shared-territory hubs = N/A (not Fail). Direct pages must match admin phone.
"""

from __future__ import annotations

import csv
import json
import re
import time
from datetime import datetime, timezone
from pathlib import Path

from playwright.sync_api import sync_playwright

BASE = "https://dogtrainings.wpenginepowered.com"
ROOT = Path(__file__).resolve().parents[1]
ADMIN_CSV = Path(
    r"c:\Users\mdmoa\.cursor\projects\d-Klizos-laragon-www-wp-content-themes-dogtrainingelite\attachments\c0363476-47c4-45c0-b40e-cb981d1875d4\locations__2_.csv"
)
OUT_JSON = ROOT / "tools" / "admin_locations_qa_results.json"
OUT_CSV = ROOT / "tools" / "admin_locations_qa_results.csv"
PROGRESS = ROOT / "tools" / "admin_locations_qa_progress.json"

# From inc/mirror.php dte_slug_aliases() — alias slug -> hub slug
ALIASES = {
    "austintx": "austin",
    "chicagoland": "chicago",
    "chitown": "chicago",
    "greater-cleveland": "cleveland",
    "greater-philadelphia": "philadelphia",
    "greater-tampa-south-hillsborough": "tampa",
    "hillcountry": "austin",
    "north-boston": "boston",
    "north-east-houston": "houston",
    "north-orlando": "orlando",
    "northeast-ohio": "cleveland",
    "orlando-fl": "orlando",
    "south-houston": "houston",
    "southie": "boston",
    "suncoast": "suncoast",
    "west-houston": "houston",
    "west-philadelphia": "philadelphia",
    "nm": "albuquerque",
}


def digits(s: str) -> str:
    return re.sub(r"\D", "", s or "")


def load_admin_locations() -> list[dict]:
    rows = []
    with ADMIN_CSV.open(encoding="utf-8-sig", newline="") as f:
        for r in csv.DictReader(f):
            path = (r.get("path") or "").strip()
            if not path or path == "/":
                continue
            slug = path.strip("/").split("/")[0]
            phone = (r.get("phone") or "").strip()
            name = (r.get("name") or "").strip() or slug
            city = (r.get("city") or "").strip()
            rows.append(
                {
                    "location_num": (r.get("location_num") or "").strip(),
                    "name": name,
                    "city": city,
                    "state": (r.get("state") or "").strip(),
                    "slug": slug,
                    "path": path if path.startswith("/") else "/" + path,
                    "phone": phone,
                    "is_alias": slug in ALIASES,
                    "hub_slug": ALIASES.get(slug, ""),
                }
            )
    # stable by name
    rows.sort(key=lambda x: (x["name"].lower(), x["slug"]))
    return rows


def analyze(html: str) -> dict:
    tels = []
    for f in re.findall(r'href=["\']tel:([^"\']+)["\']', html, flags=re.I):
        d = digits(f)
        if d and d not in tels and len(d) >= 10:
            tels.append(d)
    for m in re.findall(r"\b(\d{3}[-.\s]?\d{3}[-.\s]?\d{4})\b", html):
        d = digits(m)
        # ignore junk placeholders seen on shared pages
        if d in ("9999999999", "2147483639", "0000000000"):
            continue
        if d and d not in tels and len(d) >= 10:
            tels.append(d)

    shared = "shared_territory_modal" in html
    has_form = bool(
        re.search(r"<form\b", html, re.I)
        or re.search(r'type=["\']email["\']', html, re.I)
        or re.search(r"First Name|Get Your Free Assessment", html, re.I)
    )
    has_privacy = bool(re.search(r'href=["\'][^"\']*privacy-policy[^"\']*["\']', html, re.I))
    has_sms = bool(
        re.search(r"SMS messages|Reply STOP|text messages|msg & data rates", html, re.I)
    )
    has_chat = bool(
        re.search(r"webchat|vendasta|data-widget-id|pupchat|inbx", html, re.I)
    )
    return {
        "tels": tels,
        "shared_territory": shared,
        "has_form": has_form,
        "has_privacy": has_privacy,
        "has_sms": has_sms,
        "has_chat": has_chat,
    }


def fetch(page, url: str, navigate: bool = False) -> dict:
    try:
        if navigate:
            resp = page.goto(url, wait_until="domcontentloaded", timeout=60000)
            page.wait_for_timeout(700)
            status = resp.status if resp else 0
            final = page.url
            html = page.content()
        else:
            resp = page.context.request.get(url, timeout=45000)
            status = resp.status
            final = url
            html = resp.text()
        info = analyze(html)
        return {
            "url": url,
            "final_url": final,
            "status": status,
            "ok": 200 <= status < 400,
            **info,
        }
    except Exception as e:
        return {
            "url": url,
            "final_url": url,
            "status": 0,
            "ok": False,
            "tels": [],
            "shared_territory": False,
            "has_form": False,
            "has_privacy": False,
            "has_sms": False,
            "has_chat": False,
            "error": str(e),
        }


def phone_result(admin_phone: str, page_info: dict, is_alias: bool) -> tuple[str, str]:
    """Return (result, note)."""
    if not admin_phone:
        return "N/A", "No phone in admin export"
    if page_info.get("shared_territory") or is_alias:
        return "N/A", "Shared territory / alias hub — Call Us opens location picker (same as site design)"
    ad = digits(admin_phone)
    tels = page_info.get("tels") or []
    if ad and ad in tels:
        return "Pass", f"Matched admin phone {admin_phone}"
    if not tels:
        # Call Us buttons only, no tel — common on some pages
        return "Partial", "No tel: link found (Call Us may be modal/button only)"
    return "Fail", f"Expected {admin_phone}; found {', '.join(tels[:5])}"


def qa_one(page, loc: dict) -> dict:
    slug = loc["slug"]
    home = fetch(page, f"{BASE}/{slug}", navigate=True)
    gs = fetch(page, f"{BASE}/{slug}/get-started", navigate=False)
    contact = fetch(page, f"{BASE}/{slug}/contact", navigate=False)
    pricing = fetch(page, f"{BASE}/{slug}/pricing", navigate=False)
    pd = fetch(page, f"{BASE}/{slug}/package-details", navigate=False)

    # Prefer home page for phone (navigated / scripts settled)
    phone_check, phone_note = phone_result(
        loc["phone"], home, loc["is_alias"] or home.get("shared_territory", False)
    )

    form_home = "Pass" if home["ok"] and home["has_form"] else "Fail"
    form_fa = "Pass" if gs["ok"] and gs["has_form"] else "Fail"
    form_contact = "Pass" if contact["ok"] and contact["has_form"] else "Fail"
    form_pricing = "Pass" if pricing["ok"] and (pricing["has_form"] or home["has_form"]) else "Fail"
    pages_ok = all(x["ok"] for x in (home, gs, contact, pricing))
    if pd["status"] == 404 and pricing["ok"]:
        pd_path = "Pass"
        pd_note = "package-details 404; Package Details uses /pricing"
    elif pd["ok"]:
        pd_path = "Pass"
        pd_note = ""
    elif pricing["ok"]:
        pd_path = "Partial"
        pd_note = "package-details not OK; /pricing OK"
    else:
        pd_path = "Fail"
        pd_note = "pricing/package-details failed"

    privacy = "Pass" if home["ok"] and home["has_privacy"] else "Fail"
    sms = "Pass" if (home["has_sms"] or gs["has_sms"] or contact["has_sms"]) else "Pending"
    chat = "Pass" if home["has_chat"] else "Pending"

    # overall
    hard_fail = form_home == "Fail" or not home["ok"] or phone_check == "Fail"
    soft = form_fa == "Fail" or form_contact == "Fail" or form_pricing == "Fail" or not pages_ok
    if not hard_fail and not soft and phone_check in ("Pass", "N/A") and privacy == "Pass":
        overall = "Pass"
    elif not hard_fail:
        overall = "Partial"
    else:
        overall = "Fail"

    notes = []
    if loc["is_alias"]:
        notes.append(f"Alias → hub /{loc['hub_slug']}")
    if phone_note:
        notes.append(phone_note)
    if pd_note:
        notes.append(pd_note)
    if form_fa != "Pass":
        notes.append(f"get-started status={gs['status']}")
    if form_pricing != "Pass":
        notes.append(f"pricing status={pricing['status']}")
    notes.append("Live form/CRM submit not fired")

    return {
        "location_num": loc["location_num"],
        "name": loc["name"],
        "city": loc["city"],
        "state": loc["state"],
        "slug": slug,
        "path": loc["path"],
        "admin_phone": loc["phone"],
        "is_alias": loc["is_alias"],
        "hub_slug": loc["hub_slug"],
        "final_home_url": home.get("final_url", ""),
        "found_tels": home.get("tels") or [],
        "overall": overall,
        "checks": {
            "home_form": form_home,
            "free_assessment": form_fa,
            "contact_form": form_contact,
            "pricing": form_pricing,
            "package_details_path": pd_path,
            "phone_link": phone_check,
            "privacy_link": privacy,
            "sms_controls": sms,
            "chat": chat,
            "pages_load": "Pass" if pages_ok else "Fail",
        },
        "pages": {
            "home": {"status": home["status"], "ok": home["ok"], "has_form": home["has_form"]},
            "get_started": {"status": gs["status"], "ok": gs["ok"], "has_form": gs["has_form"]},
            "contact": {"status": contact["status"], "ok": contact["ok"], "has_form": contact["has_form"]},
            "pricing": {"status": pricing["status"], "ok": pricing["ok"], "has_form": pricing["has_form"]},
            "package_details": {"status": pd["status"], "ok": pd["ok"]},
        },
        "notes": "; ".join(notes),
        "tested_at": datetime.now(timezone.utc).isoformat(),
    }


def write_outputs(results: list[dict]):
    summary = {
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "base": BASE,
        "source": str(ADMIN_CSV),
        "total": len(results),
        "pass": sum(1 for r in results if r["overall"] == "Pass"),
        "partial": sum(1 for r in results if r["overall"] == "Partial"),
        "fail": sum(1 for r in results if r["overall"] == "Fail"),
        "scope": (
            "Admin staging locations only (export CSV). "
            "Shared-territory phone = N/A. Live CRM submits not fired."
        ),
        "method": "Playwright + admin CSV phones",
        "results": results,
    }
    OUT_JSON.write_text(json.dumps(summary, indent=2), encoding="utf-8")
    PROGRESS.write_text(json.dumps(summary, indent=2), encoding="utf-8")
    with OUT_CSV.open("w", encoding="utf-8", newline="") as f:
        w = csv.writer(f)
        w.writerow(
            [
                "location_num",
                "name",
                "slug",
                "overall",
                "home",
                "fa",
                "contact",
                "pricing",
                "phone",
                "privacy",
                "admin_phone",
                "is_alias",
                "notes",
            ]
        )
        for r in results:
            c = r["checks"]
            w.writerow(
                [
                    r["location_num"],
                    r["name"],
                    r["slug"],
                    r["overall"],
                    c["home_form"],
                    c["free_assessment"],
                    c["contact_form"],
                    c["pricing"],
                    c["phone_link"],
                    c["privacy_link"],
                    r["admin_phone"],
                    "yes" if r["is_alias"] else "no",
                    r["notes"],
                ]
            )


def main():
    locs = load_admin_locations()
    print(f"Admin locations: {len(locs)}")
    results = []
    t0 = time.time()
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        page = browser.new_page(
            user_agent=(
                "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
                "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
            )
        )
        for i, loc in enumerate(locs, 1):
            print(f"[{i}/{len(locs)}] {loc['slug']} ...", flush=True)
            r = qa_one(page, loc)
            results.append(r)
            print(f"  -> {r['overall']} phone={r['checks']['phone_link']}", flush=True)
            if i % 10 == 0:
                write_outputs(results)
            time.sleep(0.25)
        browser.close()
    write_outputs(results)
    print(
        f"Done in {time.time()-t0:.1f}s — Pass={sum(1 for r in results if r['overall']=='Pass')} "
        f"Partial={sum(1 for r in results if r['overall']=='Partial')} "
        f"Fail={sum(1 for r in results if r['overall']=='Fail')}"
    )


if __name__ == "__main__":
    main()
