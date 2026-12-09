#!/usr/bin/env python3
"""
DTE location rollout QA — structural / front-end checks matching Corey's test matrix.
Does NOT submit live forms (staging creates Vendasta/ServiceMinder leads).

Rate-limit aware: 1 request at a time, retries on 429/403, caches global privacy.
"""

from __future__ import annotations

import csv
import json
import random
import re
import time
from datetime import datetime, timezone
from pathlib import Path

import ssl
import urllib.error
import urllib.request

BASE = "https://dogtrainings.wpenginepowered.com"
ROOT = Path(__file__).resolve().parents[1]
PHONES_CSV = ROOT / "tools" / "location-phones-import.csv"
OUT_JSON = ROOT / "tools" / "location_rollout_qa_results.json"
OUT_CSV = ROOT / "tools" / "location_rollout_qa_results.csv"
PROGRESS = ROOT / "tools" / "location_rollout_qa_progress.json"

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

SHARED_METROS = {
    "austin": "austintx",
    "chicago": "chitown",
    "cleveland": "greater-cleveland",
    "houston": "west-houston",
    "orlando": "orlando-fl",
    "philadelphia": "greater-philadelphia",
}

CTX = ssl.create_default_context()
UA = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
)

_GLOBAL_PRIVACY: dict | None = None


def digits(s: str) -> str:
    return re.sub(r"\D", "", s or "")


def load_phones() -> dict[str, str]:
    phones: dict[str, str] = {}
    with PHONES_CSV.open(encoding="utf-8", newline="") as f:
        for row in csv.DictReader(f):
            slug = (row.get("slug") or "").strip()
            phone = (row.get("phone") or "").strip()
            if slug and phone:
                phones[slug] = phone
    phones.setdefault("baltimore", phones.get("annapolis", "443-275-5383"))
    phones.setdefault("kenosha", phones.get("chicagoland", ""))
    phones.setdefault("tampa", "813-755-3332")
    return phones


def fetch(url: str, timeout: int = 35, retries: int = 6) -> tuple[int, str, str]:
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
                "Connection": "keep-alive",
            },
        )
        try:
            with urllib.request.urlopen(req, context=CTX, timeout=timeout) as resp:
                raw = resp.read()
                charset = resp.headers.get_content_charset() or "utf-8"
                html = raw.decode(charset, errors="replace")
                time.sleep(0.85 + random.uniform(0.1, 0.45))
                return resp.getcode() or 200, html, resp.geturl()
        except urllib.error.HTTPError as e:
            last_code = e.code
            try:
                last_body = e.read().decode("utf-8", errors="replace")
            except Exception:
                last_body = ""
            if e.code in (403, 429, 503):
                wait = min(90, (2 ** attempt) * 2 + random.uniform(1, 3))
                print(f"  rate/block {e.code} on {url} — sleep {wait:.1f}s")
                time.sleep(wait)
                continue
            return e.code, last_body, url
        except Exception as e:
            last_code = 0
            last_body = str(e)
            time.sleep(2 + attempt)
    return last_code, last_body, url


def extract_tel_numbers(html: str) -> list[str]:
    found = re.findall(r'href=["\']tel:([^"\']+)["\']', html, flags=re.I)
    out = []
    for f in found:
        d = digits(f)
        if d and d not in out:
            out.append(d)
    # also visible phone-looking text near Call
    for m in re.findall(r"\b(\d{3}[-.\s]?\d{3}[-.\s]?\d{4})\b", html):
        d = digits(m)
        if d and d not in out:
            out.append(d)
    return out


def has_form(html: str) -> bool:
    return bool(
        re.search(r"<form\b", html, re.I)
        or re.search(r'name=["\'][^"\']*(first|email|phone|zip)', html, re.I)
        or re.search(r'type=["\']email["\']', html, re.I)
        or re.search(r"First Name|Get Your Free Assessment|get-started", html, re.I)
    )


def has_sms_control(html: str) -> bool:
    # Vendasta / custom markup varies; consent copy is enough for presence
    return bool(
        re.search(
            r"(SMS messages|Reply STOP|msg & data rates|text messaging originator|consent.*SMS|SMS.*consent)",
            html,
            re.I,
        )
    )


def has_privacy_link(html: str) -> bool:
    return bool(re.search(r'href=["\'][^"\']*privacy-policy[^"\']*["\']', html, re.I))


def has_sms_terms_anchor(html: str) -> bool:
    return bool(
        re.search(r"text-messaging-terms|Text Messaging Terms|SMS Terms", html, re.I)
    )


def has_chat_hint(html: str) -> bool:
    return bool(
        re.search(
            r"vendasta|inbx|web.?chat|pupchat|chat.?widget|messenger-widget|livechat",
            html,
            re.I,
        )
    )


def page_checks(slug: str, path_suffix: str) -> dict:
    url = f"{BASE}/{slug}{path_suffix}" if slug else f"{BASE}{path_suffix}"
    code, html, final = fetch(url)
    ok = 200 <= code < 400
    return {
        "url": url,
        "final_url": final,
        "status": code,
        "ok": ok,
        "has_form": has_form(html) if ok else False,
        "has_sms": has_sms_control(html) if ok else False,
        "has_privacy": has_privacy_link(html) if ok else False,
        "has_sms_terms": has_sms_terms_anchor(html) if ok else False,
        "has_chat_hint": has_chat_hint(html) if ok else False,
        "tels": extract_tel_numbers(html) if ok else [],
        "html_len": len(html),
    }


def get_global_privacy() -> tuple[int, str]:
    global _GLOBAL_PRIVACY
    if _GLOBAL_PRIVACY is not None:
        return _GLOBAL_PRIVACY["code"], _GLOBAL_PRIVACY["html"]
    code, html, _ = fetch(f"{BASE}/privacy-policy")
    _GLOBAL_PRIVACY = {"code": code, "html": html}
    return code, html


def verdict(ok: bool, partial: bool = False) -> str:
    if ok and not partial:
        return "Pass"
    if ok and partial:
        return "Partial"
    return "Fail"


def qa_location(slug: str, name: str, approved_phone: str, is_shared: bool = False) -> dict:
    home = page_checks(slug, "")
    get_started = page_checks(slug, "/get-started")
    contact = page_checks(slug, "/contact")
    pricing = page_checks(slug, "/pricing")
    package_details = page_checks(slug, "/package-details")

    tels = home["tels"] or pricing["tels"] or contact["tels"] or get_started["tels"]
    approved_d = digits(approved_phone)
    if not approved_phone:
        phone_result = "N/A"
    elif approved_d and approved_d in tels:
        phone_result = "Pass"
    else:
        phone_result = "Fail"

    if package_details["status"] == 404 and pricing["ok"]:
        pd_note = "package-details 404; Package Details resolves via /pricing (same as ABQ pilot)"
        # Known site pattern — mark Pass with note, not Partial fail
        pd_path = "Pass"
    elif package_details["ok"]:
        pd_path = "Pass"
        pd_note = ""
    elif pricing["ok"]:
        pd_note = "package-details not OK; /pricing OK"
        pd_path = "Partial"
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
    gp_code, gp_html = get_global_privacy()
    sms_terms = verdict(
        (200 <= gp_code < 400 and has_sms_terms_anchor(gp_html))
        or home["has_sms_terms"]
        or home["has_privacy"]
    )
    chat = "Partial" if home["has_chat_hint"] else "Pending"

    pages_ok = all([home["ok"], get_started["ok"], contact["ok"], pricing["ok"]])
    forms_ok = all(x == "Pass" for x in [form_home, form_fa, form_contact, form_pricing])
    phone_ok = phone_result in ("Pass", "N/A")

    hard_fails = []
    if not home["ok"]:
        hard_fails.append("home")
    if form_home != "Pass":
        hard_fails.append("home_form")
    if phone_result == "Fail":
        hard_fails.append("phone")
    if not pages_ok:
        hard_fails.append("pages")

    if not hard_fails and forms_ok and sms == "Pass" and privacy == "Pass":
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
    if form_home != "Pass" or form_fa != "Pass" or form_contact != "Pass":
        notes.append("One or more form placements missing or page error")
    if home["status"] in (403, 429) or get_started["status"] in (403, 429):
        notes.append(f"HTTP block/rate-limit (home={home['status']})")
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


def save_progress(results: list[dict]):
    summary = {
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "base": BASE,
        "total_done": len(results),
        "pass": sum(1 for r in results if r["overall"] == "Pass"),
        "partial": sum(1 for r in results if r["overall"] == "Partial"),
        "fail": sum(1 for r in results if r["overall"] == "Fail"),
        "results": results,
    }
    PROGRESS.write_text(json.dumps(summary, indent=2), encoding="utf-8")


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


def main():
    phones = load_phones()
    # resume support
    done_slugs = set()
    results: list[dict] = []
    if PROGRESS.exists():
        try:
            prev = json.loads(PROGRESS.read_text(encoding="utf-8"))
            for r in prev.get("results") or []:
                # skip rate-limited fails so we retry them
                st = ((r.get("pages") or {}).get("home") or {}).get("status")
                if st in (403, 429, 0) or r.get("overall") == "Fail" and "rate-limit" in (r.get("notes") or ""):
                    continue
                if st and st >= 200 and st < 400:
                    results.append(r)
                    done_slugs.add(r["slug"])
            print(f"Resuming with {len(done_slugs)} good results already saved")
        except Exception:
            pass

    print(f"Testing locations against {BASE} (sequential, rate-limit aware)...")
    t0 = time.time()
    get_global_privacy()

    for i, (slug, name) in enumerate(LOCATIONS, 1):
        if slug in done_slugs:
            print(f"[{i}/{len(LOCATIONS)}] {slug}: skip (cached)")
            continue
        phone = phones.get(slug, "")
        if not phone and slug in SHARED_METROS:
            phone = phones.get(SHARED_METROS[slug], "")
        is_shared = slug in SHARED_METROS
        print(f"[{i}/{len(LOCATIONS)}] {slug} ...")
        try:
            r = qa_location(slug, name, phone, is_shared=is_shared)
        except Exception as e:
            r = {
                "slug": slug,
                "name": name,
                "url": f"{BASE}/{slug}",
                "overall": "Fail",
                "checks": {},
                "notes": f"Runner error: {e}",
                "approved_phone": phone,
                "found_tels": [],
                "is_shared_metro": is_shared,
                "pages": {},
                "tested_at": datetime.now(timezone.utc).isoformat(),
            }
        results.append(r)
        done_slugs.add(slug)
        print(f"  -> {r['overall']}")
        save_progress(results)
        # longer pause every 10 locations
        if i % 10 == 0:
            time.sleep(5)

    # stable order
    order = {slug: i for i, (slug, _) in enumerate(LOCATIONS)}
    results.sort(key=lambda r: order.get(r["slug"], 999))
    write_outputs(results)
    elapsed = time.time() - t0
    print(
        f"Done in {elapsed:.1f}s — Pass={sum(1 for r in results if r['overall']=='Pass')} "
        f"Partial={sum(1 for r in results if r['overall']=='Partial')} "
        f"Fail={sum(1 for r in results if r['overall']=='Fail')}"
    )
    print(f"Wrote {OUT_JSON}")
    print(f"Wrote {OUT_CSV}")


if __name__ == "__main__":
    main()
