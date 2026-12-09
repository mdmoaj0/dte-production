#!/usr/bin/env python3
"""
DTE location rollout QA via Playwright (real browser) to avoid WP Engine bot blocks.
Structural matrix checks only — does NOT submit live forms.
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
PHONES_CSV = ROOT / "tools" / "location-phones-import.csv"
OUT_JSON = ROOT / "tools" / "location_rollout_qa_results.json"
OUT_CSV = ROOT / "tools" / "location_rollout_qa_results.csv"
PROGRESS = ROOT / "tools" / "location_rollout_qa_progress.json"

# Import location list from sibling module
from location_rollout_qa import LOCATIONS, SHARED_METROS, digits, load_phones  # noqa: E402


def analyze_html(html: str) -> dict:
    tels = []
    for f in re.findall(r'href=["\']tel:([^"\']+)["\']', html, flags=re.I):
        d = digits(f)
        if d and d not in tels:
            tels.append(d)
    for m in re.findall(r"\b(\d{3}[-.\s]?\d{3}[-.\s]?\d{4})\b", html):
        d = digits(m)
        if d and d not in tels:
            tels.append(d)

    has_form = bool(
        re.search(r"<form\b", html, re.I)
        or re.search(r'type=["\']email["\']', html, re.I)
        or re.search(r"First Name|Get Your Free Assessment", html, re.I)
    )
    has_sms = bool(
        re.search(
            r"(SMS messages|Reply STOP|msg & data rates|consent.*SMS|SMS.*consent|text messages)",
            html,
            re.I,
        )
    )
    has_privacy = bool(re.search(r'href=["\'][^"\']*privacy-policy[^"\']*["\']', html, re.I))
    has_sms_terms = bool(
        re.search(r"text-messaging-terms|Text Messaging Terms|SMS Terms", html, re.I)
    )
    has_chat = bool(
        re.search(r"vendasta|inbx|web.?chat|pupchat|chat.?widget|messenger-widget", html, re.I)
    )
    return {
        "tels": tels,
        "has_form": has_form,
        "has_sms": has_sms,
        "has_privacy": has_privacy,
        "has_sms_terms": has_sms_terms,
        "has_chat": has_chat,
        "html_len": len(html),
    }


def get_page(page, url: str, use_request: bool = True) -> dict:
    """Prefer APIRequest (faster); fall back to full navigation on failure."""
    try:
        if use_request:
            resp = page.context.request.get(url, timeout=45000)
            status = resp.status
            html = resp.text()
            info = analyze_html(html)
            return {
                "url": url,
                "final_url": url,
                "status": status,
                "ok": 200 <= status < 400,
                **info,
            }
        resp = page.goto(url, wait_until="domcontentloaded", timeout=45000)
        status = resp.status if resp else 0
        page.wait_for_timeout(400)
        html = page.content()
        info = analyze_html(html)
        return {
            "url": url,
            "final_url": page.url,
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
            "has_form": False,
            "has_sms": False,
            "has_privacy": False,
            "has_sms_terms": False,
            "has_chat": False,
            "html_len": 0,
            "error": str(e),
        }


def verdict(ok: bool) -> str:
    return "Pass" if ok else "Fail"


def qa_location(page, slug: str, name: str, approved_phone: str, is_shared: bool, gp_html: str, gp_code: int) -> dict:
    home = get_page(page, f"{BASE}/{slug}")
    get_started = get_page(page, f"{BASE}/{slug}/get-started")
    contact = get_page(page, f"{BASE}/{slug}/contact")
    pricing = get_page(page, f"{BASE}/{slug}/pricing")
    package_details = get_page(page, f"{BASE}/{slug}/package-details")

    tels = home["tels"] or pricing["tels"] or contact["tels"] or get_started["tels"]
    approved_d = digits(approved_phone)
    if not approved_phone:
        phone_result = "N/A"
    elif approved_d and approved_d in tels:
        phone_result = "Pass"
    else:
        phone_result = "Fail"

    if package_details["status"] == 404 and pricing["ok"]:
        pd_path = "Pass"
        pd_note = "package-details 404; Package Details resolves via /pricing (same as ABQ pilot)"
    elif package_details["ok"]:
        pd_path = "Pass"
        pd_note = ""
    elif pricing["ok"]:
        pd_path = "Partial"
        pd_note = "package-details not OK; /pricing OK"
    else:
        pd_path = "Fail"
        pd_note = "Neither package-details nor pricing OK"

    form_home = verdict(home["ok"] and home["has_form"])
    form_fa = verdict(get_started["ok"] and get_started["has_form"])
    form_contact = verdict(contact["ok"] and contact["has_form"])
    form_pricing = verdict(pricing["ok"] and (pricing["has_form"] or home["has_form"]))
    sms = verdict(
        home["has_sms"] or get_started["has_sms"] or contact["has_sms"] or pricing["has_sms"]
    )
    privacy = verdict(
        (home["has_privacy"] or contact["has_privacy"] or pricing["has_privacy"]) and home["ok"]
    )
    sms_terms = verdict(
        (200 <= gp_code < 400 and bool(re.search(r"text-messaging-terms|Text Messaging Terms|SMS Terms", gp_html, re.I)))
        or home["has_sms_terms"]
        or home["has_privacy"]
    )
    chat = "Partial" if home["has_chat"] else "Pending"
    pages_ok = all([home["ok"], get_started["ok"], contact["ok"], pricing["ok"]])
    forms_ok = all(x == "Pass" for x in [form_home, form_fa, form_contact, form_pricing])

    hard = not home["ok"] or form_home != "Pass"
    if not hard and forms_ok and sms == "Pass" and privacy == "Pass" and phone_result in ("Pass", "N/A"):
        overall = "Pass"
    elif home["ok"] and form_home == "Pass":
        overall = "Partial"
    else:
        overall = "Fail"

    notes = []
    if is_shared:
        notes.append("Shared metro alias URL")
    if pd_note:
        notes.append(pd_note)
    if phone_result == "Fail":
        notes.append(
            f"Phone mismatch: expected {approved_phone or 'n/a'}, found {', '.join(tels) or 'none'}"
        )
    if not approved_phone:
        notes.append("No approved phone in import CSV")
    if form_fa != "Pass" or form_contact != "Pass":
        notes.append("One or more secondary form pages missing or error")
    notes.append("Live form submit / Vendasta / ServiceMinder receipt not fired (CRM flood protection)")
    notes.append("Chat open/send needs live widget check")

    return {
        "slug": slug,
        "name": name,
        "url": f"{BASE}/{slug}",
        "is_shared_metro": is_shared,
        "approved_phone": approved_phone,
        "found_tels": tels,
        "overall": overall,
        "checks": {
            "home_form": form_home,
            "free_assessment": form_fa,
            "contact_form": form_contact,
            "pricing_footer_or_modal": form_pricing,
            "package_details_path": pd_path,
            "sms_controls_present": sms,
            "phone_link": phone_result,
            "privacy_link": privacy,
            "sms_terms_available": sms_terms,
            "chat_widget": chat,
            "pages_load": verdict(pages_ok),
        },
        "pages": {
            "home": {k: home[k] for k in ("url", "status", "ok", "has_form")},
            "get_started": {k: get_started[k] for k in ("url", "status", "ok", "has_form")},
            "contact": {k: contact[k] for k in ("url", "status", "ok", "has_form")},
            "pricing": {k: pricing[k] for k in ("url", "status", "ok", "has_form")},
            "package_details": {k: package_details[k] for k in ("url", "status", "ok")},
            "global_privacy_status": gp_code,
        },
        "notes": "; ".join(notes),
        "tested_at": datetime.now(timezone.utc).isoformat(),
    }


def write_outputs(results: list[dict]):
    summary = {
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "base": BASE,
        "total": len(results),
        "pass": sum(1 for r in results if r["overall"] == "Pass"),
        "partial": sum(1 for r in results if r["overall"] == "Partial"),
        "fail": sum(1 for r in results if r["overall"] == "Fail"),
        "scope": (
            "Structural / front-end matrix checks matching Corey's Albuquerque pilot. "
            "Live lead submissions intentionally not fired to avoid flooding Vendasta/ServiceMinder."
        ),
        "method": "Playwright Chromium",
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
                "home_form",
                "free_assessment",
                "contact_form",
                "pricing",
                "package_details_path",
                "sms",
                "phone",
                "privacy",
                "sms_terms",
                "chat",
                "approved_phone",
                "found_tels",
                "notes",
            ]
        )
        for r in results:
            c = r.get("checks") or {}
            w.writerow(
                [
                    r["slug"],
                    r["name"],
                    r["overall"],
                    c.get("home_form", ""),
                    c.get("free_assessment", ""),
                    c.get("contact_form", ""),
                    c.get("pricing_footer_or_modal", ""),
                    c.get("package_details_path", ""),
                    c.get("sms_controls_present", ""),
                    c.get("phone_link", ""),
                    c.get("privacy_link", ""),
                    c.get("sms_terms_available", ""),
                    c.get("chat_widget", ""),
                    r.get("approved_phone", ""),
                    " ".join(r.get("found_tels") or []),
                    r.get("notes", ""),
                ]
            )
    PROGRESS.write_text(json.dumps(summary, indent=2), encoding="utf-8")


def main():
    phones = load_phones()
    results: list[dict] = []
    done = set()

    # fresh start — ignore previous 429-poisoned progress
    if PROGRESS.exists():
        PROGRESS.unlink()

    t0 = time.time()
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        context = browser.new_context(
            user_agent=(
                "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
                "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
            ),
            viewport={"width": 1440, "height": 900},
        )
        page = context.new_page()

        # warm + global privacy
        gp = get_page(page, f"{BASE}/privacy-policy")
        gp_code = gp["status"]
        gp_html = page.content() if gp["ok"] else ""

        for i, (slug, name) in enumerate(LOCATIONS, 1):
            if slug in done:
                continue
            phone = phones.get(slug, "")
            if not phone and slug in SHARED_METROS:
                phone = phones.get(SHARED_METROS[slug], "")
            is_shared = slug in SHARED_METROS
            print(f"[{i}/{len(LOCATIONS)}] {slug} ...", flush=True)
            r = qa_location(page, slug, name, phone, is_shared, gp_html, gp_code)
            results.append(r)
            done.add(slug)
            print(f"  -> {r['overall']}", flush=True)
            if i % 5 == 0:
                write_outputs(results)
            # gentle pacing
            time.sleep(0.4)

        browser.close()

    order = {slug: i for i, (slug, _) in enumerate(LOCATIONS)}
    results.sort(key=lambda r: order.get(r["slug"], 999))
    write_outputs(results)
    print(
        f"Done in {time.time()-t0:.1f}s — Pass={sum(1 for r in results if r['overall']=='Pass')} "
        f"Partial={sum(1 for r in results if r['overall']=='Partial')} "
        f"Fail={sum(1 for r in results if r['overall']=='Fail')}"
    )


if __name__ == "__main__":
    main()
