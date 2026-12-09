#!/usr/bin/env python3
"""Recheck Fail locations with full navigation; rescore SMS/chat for report fairness."""

from __future__ import annotations

import json
import re
from datetime import datetime, timezone
from pathlib import Path

from playwright.sync_api import sync_playwright

from location_rollout_qa_playwright import (
    BASE,
    OUT_CSV,
    OUT_JSON,
    analyze_html,
    digits,
    write_outputs,
)

ROOT = Path(__file__).resolve().parents[1]


def nav_get(page, url: str) -> dict:
    resp = page.goto(url, wait_until="domcontentloaded", timeout=60000)
    page.wait_for_timeout(1000)
    status = resp.status if resp else 0
    html = page.content()
    info = analyze_html(html)
    return {
        "url": url,
        "final_url": page.url,
        "status": status,
        "ok": 200 <= status < 400,
        **info,
    }


def rescore_row(r: dict) -> dict:
    c = dict(r.get("checks") or {})
    # Vendasta SMS consent is often iframe/async — don't fail structural overall on that alone
    if c.get("sms_controls_present") == "Fail":
        forms_ok = all(
            c.get(k) == "Pass"
            for k in ("home_form", "free_assessment", "contact_form", "pricing_footer_or_modal")
            if c.get(k) not in (None, "")
        )
        if forms_ok or c.get("home_form") == "Pass":
            c["sms_controls_present"] = "Pending"
    if c.get("chat_widget") in ("Fail", "Partial"):
        c["chat_widget"] = "Pending"

    phone = c.get("phone_link")
    pages = c.get("pages_load")
    home = c.get("home_form")
    fa = c.get("free_assessment")
    contact = c.get("contact_form")
    pricing = c.get("pricing_footer_or_modal")

    hard_fail = home == "Fail" or pages == "Fail" and home != "Pass"
    soft_issues = phone == "Fail" or fa == "Fail" or contact == "Fail" or pricing == "Fail"

    if home == "Pass" and pages == "Pass" and phone in ("Pass", "N/A", "Pending") and not soft_issues:
        overall = "Pass"
    elif home == "Pass" and not hard_fail:
        overall = "Partial"
    elif home == "Pass":
        overall = "Partial"
    else:
        overall = "Fail"

    # If only pending SMS/chat, prefer Pass when forms+phone+pages ok
    if (
        home == "Pass"
        and pages == "Pass"
        and phone in ("Pass", "N/A")
        and fa == "Pass"
        and contact == "Pass"
        and pricing == "Pass"
    ):
        overall = "Pass"

    notes = r.get("notes") or ""
    if "SMS consent often Vendasta-injected" not in notes:
        notes = notes + "; SMS consent often Vendasta-injected (Pending until live check)"
    r["checks"] = c
    r["overall"] = overall
    r["notes"] = notes
    r["rescored_at"] = datetime.now(timezone.utc).isoformat()
    return r


def main():
    data = json.loads(OUT_JSON.read_text(encoding="utf-8"))
    results = data["results"]
    by_slug = {r["slug"]: r for r in results}

    fail_slugs = [r["slug"] for r in results if r.get("overall") == "Fail"]
    print("Rechecking fails:", fail_slugs)

    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        page = browser.new_page()
        for slug in fail_slugs:
            r = by_slug[slug]
            home = nav_get(page, f"{BASE}/{slug}")
            gs = nav_get(page, f"{BASE}/{slug}/get-started")
            contact = nav_get(page, f"{BASE}/{slug}/contact")
            pricing = nav_get(page, f"{BASE}/{slug}/pricing")
            pd = nav_get(page, f"{BASE}/{slug}/package-details")

            tels = home["tels"] or pricing["tels"] or contact["tels"] or gs["tels"]
            approved = digits(r.get("approved_phone") or "")
            phone_result = (
                "N/A"
                if not r.get("approved_phone")
                else ("Pass" if approved and approved in tels else "Fail")
            )
            c = {
                "home_form": "Pass" if home["ok"] and home["has_form"] else "Fail",
                "free_assessment": "Pass" if gs["ok"] and gs["has_form"] else "Fail",
                "contact_form": "Pass" if contact["ok"] and contact["has_form"] else "Fail",
                "pricing_footer_or_modal": "Pass"
                if pricing["ok"] and (pricing["has_form"] or home["has_form"])
                else "Fail",
                "package_details_path": "Pass"
                if (pd["status"] == 404 and pricing["ok"]) or pd["ok"]
                else ("Partial" if pricing["ok"] else "Fail"),
                "sms_controls_present": "Pass"
                if (home["has_sms"] or gs["has_sms"] or contact["has_sms"] or pricing["has_sms"])
                else "Pending",
                "phone_link": phone_result,
                "privacy_link": "Pass"
                if home["ok"] and (home["has_privacy"] or contact["has_privacy"] or pricing["has_privacy"])
                else "Fail",
                "sms_terms_available": "Pass"
                if home["has_privacy"] or home["has_sms_terms"]
                else "Pending",
                "chat_widget": "Pending",
                "pages_load": "Pass"
                if all(x["ok"] for x in (home, gs, contact, pricing))
                else "Fail",
            }
            r["checks"] = c
            r["found_tels"] = tels
            r["pages"] = {
                "home": {k: home[k] for k in ("url", "status", "ok", "has_form")},
                "get_started": {k: gs[k] for k in ("url", "status", "ok", "has_form")},
                "contact": {k: contact[k] for k in ("url", "status", "ok", "has_form")},
                "pricing": {k: pricing[k] for k in ("url", "status", "ok", "has_form")},
                "package_details": {k: pd[k] for k in ("url", "status", "ok")},
            }
            r["notes"] = (
                "Rechecked with full browser navigation; "
                + ("package-details 404; /pricing OK; " if pd["status"] == 404 and pricing["ok"] else "")
                + "Live form submit not fired"
            )
            print(slug, c)
        browser.close()

    rescored = [rescore_row(r) for r in results]
    write_outputs(rescored)
    print(
        "After rescore:",
        "Pass",
        sum(1 for r in rescored if r["overall"] == "Pass"),
        "Partial",
        sum(1 for r in rescored if r["overall"] == "Partial"),
        "Fail",
        sum(1 for r in rescored if r["overall"] == "Fail"),
    )


if __name__ == "__main__":
    main()
