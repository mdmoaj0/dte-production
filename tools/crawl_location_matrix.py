#!/usr/bin/env python3
"""Structural crawl of DTE staging location pages for the form matrix rollout."""
from __future__ import annotations

import csv
import json
import re
import time
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from datetime import datetime
from pathlib import Path

BASE = "https://dogtrainings.wpenginepowered.com"
ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / "docs" / "location-matrix-rollout"
PHONES_CSV = ROOT / "tools" / "location-phones-import.csv"
UA = {"User-Agent": "Mozilla/5.0 (compatible; DTE-QA-Matrix/1.0; +5fourdigital.com)"}

LOCATIONS = [
    ("albuquerque", "Albuquerque / Santa Fe", "primary"),
    ("annapolis", "Annapolis", "primary"),
    ("asheville", "Asheville", "primary"),
    ("atlanta", "Northeast Atlanta", "primary"),
    ("augusta", "Augusta", "primary"),
    ("austintx", "Austin", "primary"),
    ("baltimore", "Baltimore", "primary"),
    ("bridgewater", "Northern Central New Jersey", "primary"),
    ("carmel-fishers", "Carmel / Fishers", "primary"),
    ("charleston", "Lowcountry", "primary"),
    ("charlotte", "Charlotte", "primary"),
    ("chattanooga", "Chattanooga", "primary"),
    ("chicagoland", "Chicagoland North", "primary"),
    ("chitown", "Chicago", "primary"),
    ("cincinnati", "Greater Cincinnati", "primary"),
    ("clarksville", "Clarksville", "primary"),
    ("columbia-sc", "Midlands SC", "primary"),
    ("columbus", "Columbus", "primary"),
    ("connecticut", "Southern CT", "primary"),
    ("corpus-christi", "Coastal Bend", "primary"),
    ("dallas", "Dallas", "primary"),
    ("davis-weber-county", "Northern Utah", "primary"),
    ("denver", "Denver", "primary"),
    ("des-moines", "Des Moines", "primary"),
    ("durham", "Durham", "primary"),
    ("fort-lauderdale", "Broward", "primary"),
    ("fort-wayne", "Northeast Indiana", "primary"),
    ("fort-worth", "Fort Worth", "primary"),
    ("frisco", "Frisco", "primary"),
    ("gilbert", "Gilbert", "primary"),
    ("grand-rapids", "West Michigan", "primary"),
    ("greater-cleveland", "Greater Cleveland", "primary"),
    ("greater-philadelphia", "Greater Philadelphia", "primary"),
    ("green-bay", "Northeast Wisconsin", "primary"),
    ("greenville", "Upstate SC", "primary"),
    ("henderson", "Henderson", "primary"),
    ("hendersonville", "Hendersonville", "primary"),
    ("hillcountry", "Hill Country", "primary"),
    ("howard-county", "Howard & Anne Arundel County", "primary"),
    ("huntsville", "Huntsville", "primary"),
    ("indianapolis", "Indianapolis", "primary"),
    ("jacksonville", "First Coast", "primary"),
    ("kansas-city", "Kansas City", "primary"),
    ("katy", "Katy", "primary"),
    ("kenosha", "Kenosha & Racine", "primary"),
    ("kentuckiana", "Kentuckiana", "primary"),
    ("knoxville", "Knoxville", "primary"),
    ("lancaster", "Lancaster", "primary"),
    ("las-vegas", "Southwest Las Vegas", "primary"),
    ("lexington", "Lexington", "primary"),
    ("little-rock", "Little Rock", "primary"),
    ("los-angeles", "Los Angeles", "primary"),
    ("louisville", "Louisville", "primary"),
    ("madison", "Madison", "primary"),
    ("manchester", "Greater New Hampshire", "primary"),
    ("mesa", "Mesa", "primary"),
    ("metro-detroit", "Southeast Michigan", "primary"),
    ("mid-oregon", "Mid Oregon", "primary"),
    ("milwaukee", "Milwaukee", "primary"),
    ("minneapolis", "Twin Cities", "primary"),
    ("montgomery-county", "Montgomery County", "primary"),
    ("murfreesboro", "Murfreesboro", "primary"),
    ("naperville", "Naperville", "primary"),
    ("nashville", "Central Nashville", "primary"),
    ("north-east-houston", "North East Houston", "primary"),
    ("north-orlando", "North Orlando", "primary"),
    ("northeast-ohio", "Northeast Ohio", "primary"),
    ("oklahoma-city", "OKC", "primary"),
    ("omaha", "Omaha", "primary"),
    ("orlando-fl", "Orlando", "primary"),
    ("palm-beach-county", "Palm Beach County", "primary"),
    ("panama-city", "Panama City", "primary"),
    ("park-city", "Park City", "primary"),
    ("phoenix", "Phoenix", "primary"),
    ("pittsburgh", "Greater Pittsburgh", "primary"),
    ("port-st-lucie", "Treasure Coast", "primary"),
    ("providence", "Providence", "primary"),
    ("raleigh", "Raleigh", "primary"),
    ("reno", "Reno", "primary"),
    ("richmond", "Richmond", "primary"),
    ("salt-lake-city", "Salt Lake City", "primary"),
    ("san-antonio", "San Antonio", "primary"),
    ("san-francisco", "San Francisco", "primary"),
    ("sarasota", "Sarasota / Venice", "primary"),
    ("savannah", "Savannah", "primary"),
    ("scottsdale", "Scottsdale", "primary"),
    ("south-bend", "Michiana", "primary"),
    ("south-houston", "South Houston", "primary"),
    ("southie", "South Boston", "primary"),
    ("springfield", "Springfield", "primary"),
    ("st-george", "St. George", "primary"),
    ("st-louis", "St. Louis", "primary"),
    ("st-petersburg", "St. Petersburg", "primary"),
    ("suncoast", "Suncoast", "primary"),
    ("tampa", "Greater Tampa", "primary"),
    ("the-woodlands", "The Woodlands", "primary"),
    ("traverse-city", "Northern Michigan", "primary"),
    ("tulsa", "Tulsa", "primary"),
    ("utah-county", "Utah County", "primary"),
    ("west-houston", "West Houston", "primary"),
    ("west-philadelphia", "Main Line", "primary"),
    ("westchester-county", "Westchester", "primary"),
    ("wilmington", "Wilmington", "primary"),
    ("austin", "Austin (shared metro)", "shared_metro"),
    ("chicago", "Chicago (shared metro)", "shared_metro"),
    ("cleveland", "Cleveland (shared metro)", "shared_metro"),
    ("houston", "Houston (shared metro)", "shared_metro"),
    ("orlando", "Orlando (shared metro)", "shared_metro"),
    ("philadelphia", "Philadelphia (shared metro)", "shared_metro"),
    # staging list had tampa twice; keep primary /tampa above
]

PATHS = [
    ("home", ""),
    ("get_started", "/get-started"),
    ("contact", "/contact"),
    ("pricing", "/pricing"),
    ("package_details", "/package-details"),
]


def norm_phone(p: str) -> str:
    digits = re.sub(r"\D", "", p or "")
    if digits.startswith("1") and len(digits) == 11:
        digits = digits[1:]
    return digits


def load_expected_phones() -> dict[str, str]:
    out: dict[str, str] = {}
    if not PHONES_CSV.exists():
        return out
    with PHONES_CSV.open(encoding="utf-8", newline="") as f:
        for row in csv.DictReader(f):
            slug = (row.get("slug") or "").strip()
            phone = (row.get("phone") or "").strip()
            if slug and phone:
                out[slug] = phone
    return out


def fetch(url: str, timeout: int = 35) -> tuple[int, str, str]:
    req = urllib.request.Request(url, headers=UA)
    try:
        with urllib.request.urlopen(req, timeout=timeout) as resp:
            raw = resp.read()
            # follow redirects already handled by urllib
            final = resp.geturl()
            code = resp.status
            html = raw.decode("utf-8", "replace")
            return code, html, final
    except urllib.error.HTTPError as e:
        body = e.read().decode("utf-8", "replace") if e.fp else ""
        return e.code, body, url
    except Exception as e:  # noqa: BLE001
        return 0, f"ERROR: {e}", url


def analyze_html(html: str, slug: str) -> dict:
    tels = sorted(set(re.findall(r"tel:([^\s\"'<>]+)", html, flags=re.I)))
    tels_norm = sorted({norm_phone(t) for t in tels if norm_phone(t)})
    vendasta = html.lower().count("dte-vendasta-form")
    popup = "id=\"popupContact\"" in html or "id='popupContact'" in html
    webchat = "webchat" in html.lower() or "pupchat" in html.lower()
    privacy = "/privacy-policy" in html
    sms_terms = "text-messaging" in html.lower() or "#text-messaging-terms" in html
    free_assessment = f"/{slug}/get-started" in html or "/get-started" in html
    pricing_nav = f"/{slug}/pricing" in html
    package_nav = "package-details" in html
    return {
        "tels_raw": tels,
        "tels_norm": tels_norm,
        "vendasta_widgets": vendasta,
        "popup_contact": popup,
        "webchat": webchat,
        "privacy_link": privacy,
        "sms_terms_link": sms_terms,
        "nav_get_started": free_assessment,
        "nav_pricing": pricing_nav,
        "nav_package_details_string": package_nav,
        "html_len": len(html),
    }


def crawl_location(slug: str, name: str, loc_type: str, expected_phone: str) -> dict:
    result = {
        "slug": slug,
        "location_name": name,
        "type": loc_type,
        "staging_url": f"{BASE}/{slug}",
        "expected_phone": expected_phone,
        "expected_phone_norm": norm_phone(expected_phone),
        "pages": {},
        "issues": [],
        "crawled_at": datetime.now().isoformat(timespec="seconds"),
    }
    home_html = ""
    for key, suffix in PATHS:
        url = f"{BASE}/{slug}{suffix}"
        code, html, final = fetch(url)
        page = {
            "url": url,
            "final_url": final,
            "status": code,
            "ok": 200 <= code < 400,
        }
        if key == "home" and page["ok"]:
            home_html = html
            page.update(analyze_html(html, slug))
        elif page["ok"] and key in ("get_started", "contact", "pricing"):
            page["vendasta_widgets"] = html.lower().count("dte-vendasta-form")
            page["popup_contact"] = "popupContact" in html
            page["tels_norm"] = sorted({norm_phone(t) for t in re.findall(r"tel:([^\s\"'<>]+)", html, flags=re.I)})
        result["pages"][key] = page
        time.sleep(0.15)

    home = result["pages"].get("home", {})
    if not home.get("ok"):
        result["issues"].append(
            {
                "severity": "Blocker",
                "category": "path",
                "detail": f"Home returned HTTP {home.get('status')}",
                "url": result["staging_url"],
            }
        )
        result["phone_result"] = "Fail"
        return result

    tels = home.get("tels_norm") or []
    exp = result["expected_phone_norm"]
    if exp and tels:
        if exp in tels:
            result["phone_result"] = "Link pass"
        else:
            result["phone_result"] = "Fail"
            result["issues"].append(
                {
                    "severity": "Blocker",
                    "category": "phone",
                    "detail": f"Expected {expected_phone} ({exp}); found {', '.join(tels)}",
                    "url": result["staging_url"],
                }
            )
    elif not tels:
        result["phone_result"] = "Fail"
        result["issues"].append(
            {
                "severity": "Blocker",
                "category": "phone",
                "detail": "No tel: links found on home",
                "url": result["staging_url"],
            }
        )
    else:
        result["phone_result"] = "Link pass" if tels else "Unverified"
        result["observed_phone"] = home.get("tels_raw")

    pd = result["pages"].get("package_details", {})
    pr = result["pages"].get("pricing", {})
    if pd.get("status") == 404 and pr.get("ok"):
        result["issues"].append(
            {
                "severity": "Path note",
                "category": "path",
                "detail": f"/{slug}/package-details 404; Package Details resolves via /{slug}/pricing",
                "url": pd.get("url"),
                "workaround": f"Use /{slug}/pricing",
            }
        )
    elif not pr.get("ok"):
        result["issues"].append(
            {
                "severity": "Blocker",
                "category": "path",
                "detail": f"Pricing page HTTP {pr.get('status')}",
                "url": pr.get("url"),
            }
        )

    for key in ("get_started", "contact"):
        p = result["pages"].get(key, {})
        if not p.get("ok"):
            result["issues"].append(
                {
                    "severity": "Blocker",
                    "category": "path",
                    "detail": f"{key} HTTP {p.get('status')}",
                    "url": p.get("url"),
                }
            )

    if home.get("vendasta_widgets", 0) < 1:
        result["issues"].append(
            {
                "severity": "Blocker",
                "category": "form",
                "detail": "No dte-vendasta-form widgets detected on home HTML",
                "url": result["staging_url"],
            }
        )

    if not home.get("privacy_link"):
        result["issues"].append(
            {
                "severity": "Path note",
                "category": "policy",
                "detail": "privacy-policy link not detected in home HTML",
                "url": result["staging_url"],
            }
        )

    if not home.get("webchat"):
        result["issues"].append(
            {
                "severity": "Pending",
                "category": "chat",
                "detail": "webchat/pupchat string not detected in home HTML (may load via JS)",
                "url": result["staging_url"],
            }
        )

    result["observed_phone"] = ", ".join(home.get("tels_raw") or [])
    result["home_vendasta"] = home.get("vendasta_widgets", 0)
    result["popup_contact"] = bool(home.get("popup_contact") or (pr.get("popup_contact") if pr else False))
    result["privacy_link"] = bool(home.get("privacy_link"))
    result["webchat_signal"] = bool(home.get("webchat"))
    return result


def write_location_md(data: dict, dest: Path) -> None:
    slug = data["slug"]
    home = data["pages"].get("home", {})
    lines = [
        f"# DTE Website Test Matrix — {data['location_name']}",
        "",
        f"**Slug:** `{slug}`  ",
        f"**Type:** {data['type']}  ",
        f"**Environment:** Staging — {BASE}  ",
        f"**Primary URL:** {data['staging_url']}  ",
        f"**Crawled:** {data['crawled_at']}  ",
        f"**Tester:** 5Four Digital (MD)  ",
        f"**Benchmark:** Corey Albuquerque pilot Nov 24 + 5Four retest Nov 25 (approved)",
        "",
        "---",
        "",
        "## 1. Report metadata",
        "",
        "| Field | Detail |",
        "|---|---|",
        f"| Location | {data['location_name']} |",
        f"| Staging URL | {data['staging_url']} |",
        f"| Expected / sheet phone | {data.get('expected_phone') or '—'} |",
        f"| Observed tel: on home | {data.get('observed_phone') or '—'} |",
        f"| Phone check | {data.get('phone_result', 'Unverified')} |",
        f"| Home Vendasta widgets | {data.get('home_vendasta', 0)} |",
        f"| popupContact present | {data.get('popup_contact')} |",
        f"| Privacy link detected | {data.get('privacy_link')} |",
        f"| Chat signal in HTML | {data.get('webchat_signal')} |",
        "| Message used on submits | DTE WEBSITE TEST — no follow-up needed |",
        "| SMS opt-ins | Left unchecked on labeled submits |",
        "",
        "## 2. Page availability",
        "",
        "| Page | URL | HTTP | Notes |",
        "|---|---|---|---|",
    ]
    for key, label in [
        ("home", "Home"),
        ("get_started", "Free Assessment"),
        ("contact", "Contact"),
        ("pricing", "Package Details / pricing"),
        ("package_details", "package-details (direct)"),
    ]:
        p = data["pages"].get(key, {})
        note = ""
        if key == "package_details" and p.get("status") == 404:
            note = "Expected Albuquerque-style path note if /pricing works"
        elif p.get("final_url") and p.get("final_url") != p.get("url"):
            note = f"Redirects to {p.get('final_url')}"
        lines.append(f"| {label} | `{p.get('url','')}` | {p.get('status')} | {note} |")

    lines += [
        "",
        "## 3. Full results vs benchmark",
        "",
        "| # | Check | Result | Test email | Notes |",
        "|---|---|---|---|---|",
    ]

    # Structural / crawl results; form submit results filled later by live QA
    live = data.get("live") or {}
    checks = [
        (1, "Home form", live.get("home_form", "Pending live submit"), live.get("home_email", "—"), live.get("home_notes", "Vendasta widget present" if data.get("home_vendasta") else "Widget not detected")),
        (2, "Free Assessment body", live.get("get_started", "Pending live submit" if data["pages"].get("get_started", {}).get("ok") else "Fail"), live.get("get_started_email", "—"), ""),
        (3, "Contact body", live.get("contact", "Pending live submit" if data["pages"].get("contact", {}).get("ok") else "Fail"), live.get("contact_email", "—"), ""),
        (4, "Shared footer on Package Details", live.get("pricing_footer", "Pending live submit" if data["pages"].get("pricing", {}).get("ok") else "Fail"), live.get("pricing_footer_email", "—"), "Use /pricing if package-details 404s"),
        (5, "Package Details modal", live.get("pricing_modal", "Pending live submit" if data.get("popup_contact") else "N/A"), live.get("pricing_modal_email", "—"), "popupContact" if data.get("popup_contact") else "Modal not detected in HTML"),
        (6, "Required fields and SMS controls", live.get("validation_sms", "Pending live submit"), "—", "Blank submit + independent SMS toggles"),
        (7, "PupChat", live.get("chat", "Partial" if data.get("webchat_signal") else "Unverified"), "—", "UI presence from crawl; inbox delivery pending"),
        (8, "Phone link", data.get("phone_result", "Unverified"), "—", f"Expected {data.get('expected_phone') or 'n/a'}"),
        (9, "Mobile and policy links", live.get("mobile_policy", "Pending live / Pass-structural" if data.get("privacy_link") else "Fail"), "—", "Privacy link " + ("found" if data.get("privacy_link") else "missing")),
    ]
    for row in checks:
        lines.append(f"| {row[0]} | {row[1]} | {row[2]} | {row[3]} | {row[4]} |")

    lines += [
        "",
        "## 4. Issues / notes",
        "",
    ]
    if data.get("issues"):
        lines += ["| Severity | Category | Detail | URL |", "|---|---|---|---|"]
        for iss in data["issues"]:
            lines.append(
                f"| {iss.get('severity')} | {iss.get('category')} | {iss.get('detail')} | {iss.get('url','')} |"
            )
    else:
        lines.append("_No structural issues logged._")

    lines += [
        "",
        "## 5. Next steps",
        "",
        "1. Complete any **Pending live submit** rows with labeled test emails.",
        "2. Confirm Vendasta + ServiceMinder receipts with client ops.",
        "3. Optionally verify PupChat inbox + call forwarding.",
        "",
        "---",
        "",
        "_Prepared by 5Four Digital · Staging only · Labeled test traffic — no follow-up needed_",
        "",
    ]
    dest.write_text("\n".join(lines), encoding="utf-8")


def main() -> None:
    OUT.mkdir(parents=True, exist_ok=True)
    per = OUT / "03-PER-LOCATION"
    per.mkdir(parents=True, exist_ok=True)
    raw_dir = OUT / "raw-crawl"
    raw_dir.mkdir(parents=True, exist_ok=True)

    phones = load_expected_phones()
    # Mark Albuquerque from approved retest
    all_results = []

    # Sequential is friendlier to staging; small pool still ok
    with ThreadPoolExecutor(max_workers=4) as ex:
        futs = {
            ex.submit(crawl_location, slug, name, typ, phones.get(slug, "")): (slug, name, typ)
            for slug, name, typ in LOCATIONS
        }
        for fut in as_completed(futs):
            slug, name, typ = futs[fut]
            try:
                data = fut.result()
            except Exception as e:  # noqa: BLE001
                data = {
                    "slug": slug,
                    "location_name": name,
                    "type": typ,
                    "staging_url": f"{BASE}/{slug}",
                    "expected_phone": phones.get(slug, ""),
                    "pages": {},
                    "issues": [{"severity": "Blocker", "category": "other", "detail": str(e), "url": f"{BASE}/{slug}"}],
                    "phone_result": "Fail",
                    "crawled_at": datetime.now().isoformat(timespec="seconds"),
                }
            if slug == "albuquerque":
                data["live"] = {
                    "home_form": "Pass",
                    "get_started": "Pass",
                    "contact": "Pass",
                    "pricing_footer": "Pass",
                    "pricing_modal": "Pass",
                    "validation_sms": "Pass",
                    "chat": "Partial",
                    "mobile_policy": "Pass",
                    "home_notes": "Skipped-Approved — Corey Nov 25 2026",
                }
                data["status"] = "Skipped-Approved"
            else:
                data["status"] = "Crawl complete — live submits pending"
            all_results.append(data)
            (raw_dir / f"{slug}.json").write_text(json.dumps(data, indent=2), encoding="utf-8")
            write_location_md(data, per / f"{slug}.md")
            print(f"OK {slug} phone={data.get('phone_result')} issues={len(data.get('issues') or [])}")

    all_results.sort(key=lambda d: d["slug"])
    (OUT / "raw-crawl" / "_all.json").write_text(json.dumps(all_results, indent=2), encoding="utf-8")

    # Master tracker
    tracker = OUT / "01-MASTER-TRACKER.csv"
    with tracker.open("w", encoding="utf-8", newline="") as f:
        w = csv.writer(f)
        w.writerow(
            [
                "slug",
                "location_name",
                "type",
                "staging_url",
                "status",
                "home_form",
                "get_started",
                "contact",
                "pricing_footer",
                "pricing_modal",
                "validation_sms",
                "chat",
                "phone",
                "mobile_policy",
                "issues_count",
                "approved_phone",
                "observed_phone",
                "tested_date",
                "tester",
                "notes",
            ]
        )
        for d in all_results:
            live = d.get("live") or {}
            w.writerow(
                [
                    d["slug"],
                    d["location_name"],
                    d["type"],
                    d["staging_url"],
                    d.get("status", ""),
                    live.get("home_form", "Pending"),
                    live.get("get_started", "Pending"),
                    live.get("contact", "Pending"),
                    live.get("pricing_footer", "Pending"),
                    live.get("pricing_modal", "Pending"),
                    live.get("validation_sms", "Pending"),
                    live.get("chat", "Partial" if d.get("webchat_signal") else "Pending"),
                    d.get("phone_result", ""),
                    live.get("mobile_policy", "Pending"),
                    len(d.get("issues") or []),
                    d.get("expected_phone", ""),
                    d.get("observed_phone", ""),
                    d.get("crawled_at", "")[:10],
                    "5Four / MD",
                    "; ".join(i.get("detail", "") for i in (d.get("issues") or [])[:2]),
                ]
            )

    issues_path = OUT / "02-ISSUES-LOG.csv"
    with issues_path.open("w", encoding="utf-8", newline="") as f:
        w = csv.writer(f)
        w.writerow(["slug", "severity", "category", "detail", "url", "workaround", "status"])
        for d in all_results:
            for iss in d.get("issues") or []:
                w.writerow(
                    [
                        d["slug"],
                        iss.get("severity"),
                        iss.get("category"),
                        iss.get("detail"),
                        iss.get("url", ""),
                        iss.get("workaround", ""),
                        "Open",
                    ]
                )

    blockers = sum(1 for d in all_results for i in d.get("issues") or [] if i.get("severity") == "Blocker")
    summary = OUT / "00-EXECUTIVE-SUMMARY.md"
    summary.write_text(
        "\n".join(
            [
                "# DTE Website Test Matrix — Multi-Location Rollout",
                "",
                f"**Updated:** {datetime.now().isoformat(timespec='seconds')}  ",
                "**Environment:** https://dogtrainings.wpenginepowered.com  ",
                "**Benchmark:** Corey Albuquerque pilot (approved Nov 25) + John rollout order  ",
                "**Owner:** 5Four Digital / MD",
                "",
                "## Status",
                "",
                f"- Locations in scope: **{len(all_results)}**",
                "- Albuquerque: **Skipped-Approved** (Corey Nov 25)",
                "- Structural crawl: **complete** for all listed locations",
                "- Live form submits: **in progress** (per-location docs seeded; pending rows marked)",
                f"- Structural blocker findings logged: **{blockers}**",
                "",
                "## Deliverables",
                "",
                "- `01-MASTER-TRACKER.csv`",
                "- `02-ISSUES-LOG.csv`",
                "- `03-PER-LOCATION/{slug}.md` — one file per location",
                "- `raw-crawl/{slug}.json`",
                "",
                "## Note on live submits",
                "",
                "Vendasta assessment widgets load via JS (`data-crm-form-widget`). Structural crawl confirms pages, phones, widgets, and path notes. Live Pass requires on-page confirmation after labeled submit — those rows are updated as interactive QA completes.",
                "",
            ]
        ),
        encoding="utf-8",
    )
    print(f"Done. {len(all_results)} locations. Blockers={blockers}. Out={OUT}")


if __name__ == "__main__":
    main()
