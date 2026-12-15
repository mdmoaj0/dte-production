#!/usr/bin/env python3
"""Live audit: production location homepage phones vs CallRail Multi-Organic sheet."""
from __future__ import annotations

import csv
import html as html_lib
import json
import re
import time
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from pathlib import Path

SHEET = Path(
    r"c:\Users\mdmoa\.cursor\projects\d-Klizos-laragon-www-wp-content-themes-dogtrainingelite"
    r"\attachments\b172c9fc-9e60-4f30-8c39-81a1eba06d82"
    r"\Dog_Training_Elite_CTM_Numbers_-_CTM_Settings__1_.csv"
)
OUT = Path(
    r"d:\Klizos\laragon\www\wp-content\themes\dogtrainingelite"
    r"\clean_theme\tools\_callrail_phone_audit.json"
)
REPORT = Path(
    r"d:\Klizos\laragon\www\wp-content\themes\dogtrainingelite"
    r"\clean_theme\tools\_callrail_phone_audit.md"
)

# Sheet account / region hints → public slug(s). First existing live slug wins when verifying.
MANUAL = {
    "gilbert": ["gilbert"],
    "phoenix": ["phoenix"],
    "mesa": ["mesa"],
    "scottsdale": ["scottsdale"],
    "asheville": ["asheville"],
    "austin": ["austintx", "austin"],
    "broward": ["fort-lauderdale"],
    "louisville": ["louisville"],
    "lexington": ["lexington"],
    "baltimore": ["baltimore"],
    "howard": ["howard-county"],
    "annapolis": ["annapolis"],
    "central nashville": ["nashville"],
    "clarksville": ["clarksville"],
    "knoxville": ["knoxville"],
    "charlotte": ["charlotte"],
    "chattanooga": ["chattanooga"],
    "kenosha": ["kenosha"],
    "chicago)": ["chitown", "chicago"],  # Chicagoland (Chicago)
    "chicagoland (chicago": ["chitown", "chicago"],
    "chicago - chitown": ["chitown"],
    "chicago-chitown": ["chitown"],
    "michiana (chicago": ["chitown"],
    "coastal bend": ["corpus-christi"],
    "colorado": ["denver"],
    "columbus": ["columbus"],
    "des moines": ["des-moines"],
    "dallas": ["dallas"],
    "frisco": ["frisco"],
    "forth worth": ["fort-worth"],
    "fort worth": ["fort-worth"],
    "emerald coast": ["panama-city"],
    "first coast": ["jacksonville"],
    "greater cincinnati": ["cincinnati"],
    "greater cleveland": ["greater-cleveland"],
    "hendersonville": ["hendersonville"],
    "murfreesboro": ["murfreesboro"],
    "greater new hampshire": ["manchester"],
    "greater philadelphia)": ["greater-philadelphia"],  # bare Greater Philadelphia
    "lancaster": ["lancaster"],
    "pittsburgh": ["pittsburgh"],
    "greater tampa": ["tampa"],
    "henderson": ["henderson"],
    "hill country": ["hillcountry"],
    "huntsville": ["huntsville"],
    "huntersville": ["huntsville"],
    "indianapolis (carmel": ["carmel-fishers"],
    "indianapolis)": ["indianapolis"],
    "carmel": ["carmel-fishers"],
    "fishers": ["carmel-fishers"],
    "indianapolis)": ["indianapolis"],
    "dog training elite indianapolis": ["indianapolis"],
    "greater philadelphia)": ["greater-philadelphia"],
    "dog training elite greater philadelphia": ["greater-philadelphia"],
    "lancaster": ["lancaster"],
    "park city": ["park-city"],
    "northern utah)": ["davis-weber-county"],
    "dog training elite northern utah": ["davis-weber-county"],
    "tulsa": ["tulsa"],
    "oklahoma city)": ["oklahoma-city"],
    "dog training elite oklahoma city": ["oklahoma-city"],
    "dog training elite orlando": ["orlando-fl", "orlando"],
    "tampa": ["suncoast", "tampa"],
    "suncoast (tampa": ["suncoast"],
    "kansas city": ["kansas-city"],
    "kentuckiana": ["kentuckiana"],
    "little rock": ["little-rock"],
    "los angeles": ["los-angeles"],
    "charleston": ["charleston"],
    "savannah": ["savannah"],
    "augusta": ["augusta"],
    "main line": ["west-philadelphia"],
    "south bend": ["south-bend"],
    "chitown": ["chitown"],
    "chi-town": ["chitown"],
    "chicago - chitown": ["chitown"],
    "mid oregon": ["mid-oregon"],
    "midlands": ["columbia-sc"],
    "madison": ["madison"],
    "milwaukee": ["milwaukee"],
    "raleigh": ["raleigh"],
    "durham": ["durham"],
    "new mexico": ["albuquerque"],
    "north central new jersey": ["bridgewater"],
    "north east houston": ["north-east-houston"],
    "north orlando": ["north-orlando"],
    "northeast atlanta": ["atlanta"],
    "fort wayne": ["fort-wayne"],
    "northeast ohio": ["northeast-ohio", "cleveland"],
    "green bay": ["green-bay"],
    "northern michigan": ["traverse-city"],
    "park city": ["park-city"],
    "northern utah)": ["davis-weber-county"],
    "northern utah (park": ["park-city"],
    "oklahoma city)": ["oklahoma-city"],
    "tulsa": ["tulsa"],
    "omaha": ["omaha"],
    "orlando)": ["orlando-fl", "orlando"],
    "reno": ["reno"],
    "rhode island": ["providence"],
    "richmond": ["richmond"],
    "salt lake city": ["salt-lake-city"],
    "san francisco": ["san-francisco"],
    "san fransisco": ["san-francisco"],
    "bristol": ["southie", "boston"],
    "south boston": ["southie", "boston"],
    "south houston": ["south-houston"],
    "southeast michigan": ["metro-detroit"],
    "new haven": ["connecticut"],
    "southern ct": ["connecticut"],
    "sarasota": ["sarasota"],
    "southwest florida": ["sarasota"],
    "southwest las vegas": ["las-vegas"],
    "springfield": ["springfield"],
    "st. george": ["st-george"],
    "st george": ["st-george"],
    "st. louis": ["st-louis"],
    "st louis": ["st-louis"],
    "suncoast (tampa": ["suncoast"],
    "st. petersburg": ["st-petersburg"],
    "clearwater": ["suncoast", "st-petersburg"],
    "san antonio": ["san-antonio"],
    "treasure coast": ["port-st-lucie"],
    "twin cities": ["minneapolis"],
    "greenville": ["greenville"],
    "utah county": ["utah-county"],
    "west houston (houston": ["west-houston"],
    "katy": ["katy"],
    "the woodlands": ["the-woodlands"],
    "west michigan": ["grand-rapids"],
    "west palm beach": ["palm-beach-county"],
    "westchester": ["westchester-county"],
    "naperville": ["naperville"],
    "western chicago": ["naperville"],
    "wilmington": ["wilmington"],
}


def digits(s: str) -> str:
    return re.sub(r"\D+", "", s or "")


def norm(s: str) -> str:
    return re.sub(r"\s+", " ", (s or "").lower()).strip()


def fetch(url: str, timeout: int = 35) -> tuple[int, str]:
    req = urllib.request.Request(
        url,
        headers={
            "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) DTE-Phone-Audit",
            "Cache-Control": "no-cache",
            "Accept": "text/html",
        },
    )
    try:
        with urllib.request.urlopen(req, timeout=timeout) as resp:
            return int(resp.status), resp.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        body = e.read().decode("utf-8", "replace") if e.fp else ""
        return int(e.code), body
    except Exception as e:
        return 0, str(e)


def extract_live_phone(page_html: str) -> dict:
    """Prefer header tel: links; fall back to first non-tracking tel on page."""
    tels = re.findall(r'href=["\']tel:([^"\']+)["\']', page_html, flags=re.I)
    cleaned = []
    for t in tels:
        d = digits(t)
        if len(d) >= 10:
            cleaned.append(d[-10:])
    # Unique preserve order
    uniq = []
    for d in cleaned:
        if d not in uniq:
            uniq.append(d)

    # Header slice for context
    header = ""
    m = re.search(r"(?is)<header\b[^>]*>.*?</header>", page_html)
    if m:
        header = m.group(0)
    header_tels = []
    for t in re.findall(r'href=["\']tel:([^"\']+)["\']', header, flags=re.I):
        d = digits(t)
        if len(d) >= 10:
            d = d[-10:]
            if d not in header_tels:
                header_tels.append(d)

    primary = header_tels[0] if header_tels else (uniq[0] if uniq else "")
    title = ""
    tm = re.search(r"<title>([^<]+)</title>", page_html, flags=re.I)
    if tm:
        title = html_lib.unescape(tm.group(1).strip())

    return {
        "primary": primary,
        "header_phones": header_tels,
        "all_phones": uniq[:8],
        "title": title,
    }


def load_sheet() -> list[dict]:
    rows = []
    with SHEET.open("r", encoding="utf-8-sig", newline="") as f:
        reader = csv.reader(f)
        header = next(reader)
        # skip until data
        for fields in reader:
            if len(fields) < 5:
                continue
            region = (fields[2] or "").strip()
            account = (fields[3] or "").strip()
            phone = (fields[4] or "").strip()
            if not region or not phone:
                continue
            rows.append(
                {
                    "region": region,
                    "account": account,
                    "sheet_phone_raw": phone,
                    "sheet_phone": digits(phone)[-10:] if digits(phone) else "",
                    "no_ctm": "no active ctm" in phone.lower(),
                }
            )
    return rows


def guess_slugs(account: str, region: str) -> list[str]:
    """Map sheet account/region → candidate live slugs. Parenthetical city wins."""

    def matches_from(text: str) -> list[str]:
        blob = norm(text)
        found: list[str] = []
        for k in sorted(MANUAL.keys(), key=len, reverse=True):
            if k in blob:
                for s in MANUAL[k]:
                    if s not in found:
                        found.append(s)
        return found

    hits: list[str] = []

    def prepend(slugs: list[str]) -> None:
        for s in reversed(slugs):
            if s in hits:
                hits.remove(s)
            hits.insert(0, s)

    def append(slugs: list[str]) -> None:
        for s in slugs:
            if s not in hits:
                hits.append(s)

    # 1) Parenthetical city in account (studio-specific) — highest priority
    m = re.search(r"\(([^)]+)\)\s*$", account)
    if m:
        city = norm(m.group(1))
        city_slug = re.sub(r"[^a-z0-9]+", "-", city).strip("-")
        city_hits = matches_from(city)
        if city_slug and city_slug not in city_hits:
            city_hits.insert(0, city_slug)
        prepend(city_hits)

    # 2) Full account name
    append(matches_from(account))

    # 3) Region hub last
    append(matches_from(region))
    return hits


def scrape_locations_index() -> dict[str, str]:
    """slug -> anchor label from /locations if possible."""
    code, body = fetch("https://www.dogtrainingelite.com/locations")
    out = {}
    if code != 200:
        return out
    for m in re.finditer(
        r'href=["\'](?:https://www\.dogtrainingelite\.com)?(/[a-z0-9-]+)/?["\'][^>]*>(.*?)</a>',
        body,
        flags=re.I | re.S,
    ):
        slug = m.group(1).strip("/")
        label = re.sub(r"<[^>]+>", "", m.group(2))
        label = re.sub(r"\s+", " ", html_lib.unescape(label)).strip()
        if slug and label and len(label) < 80:
            out.setdefault(slug, label)
    return out


def main() -> None:
    sheet = load_sheet()
    print(f"Sheet rows: {len(sheet)}")

    # Candidate slugs from sheet mapping + known production list scrape
    loc_labels = scrape_locations_index()
    skip = {
        "behavior-solutions",
        "blog",
        "locations",
        "contact",
        "pricing",
        "get-started",
        "privacy-policy",
        "accessibility",
        "sitemap",
        "about",
        "training",
        "classes",
        "franchise",
        "careers",
    }
    live_slugs = sorted(s for s in loc_labels if s not in skip and re.fullmatch(r"[a-z0-9-]+", s))
    print(f"Live location-like slugs from /locations: {len(live_slugs)}")

    # Scrape every live location homepage
    live_data: dict[str, dict] = {}

    def one(slug: str):
        url = f"https://www.dogtrainingelite.com/{slug}"
        code, body = fetch(url)
        info = {"slug": slug, "url": url, "status": code}
        if code == 200 and body and "<html" in body.lower():
            info.update(extract_live_phone(body))
        else:
            info.update(
                {
                    "primary": "",
                    "header_phones": [],
                    "all_phones": [],
                    "title": "",
                    "error": body[:200],
                }
            )
        return slug, info

    print("Scraping live location homepages...")
    with ThreadPoolExecutor(max_workers=12) as pool:
        futs = [pool.submit(one, s) for s in live_slugs]
        done = 0
        for fut in as_completed(futs):
            slug, info = fut.result()
            live_data[slug] = info
            done += 1
            if done % 20 == 0:
                print(f"  {done}/{len(live_slugs)}")

    # Also ensure mapped slugs not on /locations are scraped
    extra = set()
    for row in sheet:
        for s in guess_slugs(row["account"], row["region"]):
            if s not in live_data and s not in skip:
                extra.add(s)
    if extra:
        print(f"Scraping {len(extra)} extra mapped slugs...")
        with ThreadPoolExecutor(max_workers=8) as pool:
            for fut in as_completed([pool.submit(one, s) for s in sorted(extra)]):
                slug, info = fut.result()
                live_data[slug] = info

    # Match sheet rows to live
    report_rows = []
    used_slugs = set()
    for row in sheet:
        candidates = guess_slugs(row["account"], row["region"])
        # Prefer candidates that returned 200 with a phone
        chosen = ""
        for s in candidates:
            info = live_data.get(s)
            if info and info.get("status") == 200 and (info.get("primary") or info.get("title")):
                chosen = s
                break
        if not chosen and candidates:
            chosen = candidates[0]

        live = live_data.get(chosen, {})
        live_phone = live.get("primary") or ""
        sheet_phone = row["sheet_phone"]
        if row["no_ctm"]:
            status = "NO_CTM_IN_SHEET"
        elif not chosen:
            status = "UNMAPPED"
        elif live.get("status") != 200:
            status = "LIVE_FETCH_FAIL"
        elif not live_phone:
            status = "NO_LIVE_PHONE"
        elif not sheet_phone:
            status = "NO_SHEET_PHONE"
        elif live_phone == sheet_phone:
            status = "MATCH"
        elif sheet_phone in (live.get("all_phones") or []) or sheet_phone in (
            live.get("header_phones") or []
        ):
            status = "MATCH_SECONDARY"
        else:
            status = "MISMATCH"

        if chosen:
            used_slugs.add(chosen)

        report_rows.append(
            {
                "sheet_region": row["region"],
                "sheet_account": row["account"],
                "sheet_phone": row["sheet_phone_raw"],
                "sheet_phone_digits": sheet_phone,
                "website_slug": chosen,
                "website_url": f"https://www.dogtrainingelite.com/{chosen}" if chosen else "",
                "website_title": live.get("title", ""),
                "website_phone_digits": live_phone,
                "website_header_phones": live.get("header_phones") or [],
                "status": status,
            }
        )

    # Live locations with no sheet mapping
    orphan_live = []
    for slug, info in sorted(live_data.items()):
        if slug in used_slugs or slug in skip:
            continue
        if info.get("status") != 200:
            continue
        orphan_live.append(
            {
                "website_slug": slug,
                "website_url": info.get("url"),
                "website_title": info.get("title"),
                "website_phone_digits": info.get("primary"),
                "status": "LIVE_ONLY_NO_SHEET_ROW",
            }
        )

    summary = {
        "match": sum(1 for r in report_rows if r["status"] == "MATCH"),
        "match_secondary": sum(1 for r in report_rows if r["status"] == "MATCH_SECONDARY"),
        "mismatch": sum(1 for r in report_rows if r["status"] == "MISMATCH"),
        "unmapped": sum(1 for r in report_rows if r["status"] == "UNMAPPED"),
        "no_live_phone": sum(1 for r in report_rows if r["status"] == "NO_LIVE_PHONE"),
        "no_ctm": sum(1 for r in report_rows if r["status"] == "NO_CTM_IN_SHEET"),
        "fetch_fail": sum(1 for r in report_rows if r["status"] == "LIVE_FETCH_FAIL"),
        "live_only": len(orphan_live),
        "sheet_rows": len(report_rows),
        "live_scraped": len(live_data),
    }

    payload = {
        "summary": summary,
        "compared": report_rows,
        "live_only": orphan_live,
        "scraped_at": time.strftime("%Y-%m-%d %H:%M:%S"),
    }
    OUT.write_text(json.dumps(payload, indent=2), encoding="utf-8")

    # Markdown report
    lines = []
    lines.append("# CallRail phone audit (live production)")
    lines.append("")
    lines.append(f"Scraped at: {payload['scraped_at']}")
    lines.append("")
    lines.append("Sheet column **C** = DTE Location (region), column **E** = Multi-Organic Tracking Number (website number).")
    lines.append("")
    lines.append("## Summary")
    lines.append("")
    for k, v in summary.items():
        lines.append(f"- **{k}**: {v}")
    lines.append("")
    lines.append("## Comparison table")
    lines.append("")
    lines.append("| Status | Sheet location (C) | Sheet account | Sheet # (E) | Website slug | Live homepage # |")
    lines.append("|---|---|---|---|---|---|")
    order = {
        "MISMATCH": 0,
        "NO_LIVE_PHONE": 1,
        "UNMAPPED": 2,
        "LIVE_FETCH_FAIL": 3,
        "NO_CTM_IN_SHEET": 4,
        "MATCH_SECONDARY": 5,
        "MATCH": 6,
    }
    for r in sorted(report_rows, key=lambda x: (order.get(x["status"], 9), x["sheet_region"], x["sheet_account"])):
        live_fmt = r["website_phone_digits"]
        if live_fmt and len(live_fmt) == 10:
            live_fmt = f"({live_fmt[:3]}) {live_fmt[3:6]}-{live_fmt[6:]}"
        lines.append(
            "| {status} | {region} | {account} | {sheet} | {slug} | {live} |".format(
                status=r["status"],
                region=r["sheet_region"].replace("|", "/"),
                account=r["sheet_account"].replace("|", "/"),
                sheet=r["sheet_phone"] or "—",
                slug=r["website_slug"] or "—",
                live=live_fmt or "—",
            )
        )

    if orphan_live:
        lines.append("")
        lines.append("## Live locations with no matching sheet row")
        lines.append("")
        lines.append("| Website slug | Live title | Live homepage # |")
        lines.append("|---|---|---|")
        for r in orphan_live:
            live_fmt = r["website_phone_digits"] or ""
            if live_fmt and len(live_fmt) == 10:
                live_fmt = f"({live_fmt[:3]}) {live_fmt[3:6]}-{live_fmt[6:]}"
            lines.append(
                f"| {r['website_slug']} | {(r.get('website_title') or '').replace('|','/')} | {live_fmt or '—'} |"
            )

    REPORT.write_text("\n".join(lines) + "\n", encoding="utf-8")
    print(json.dumps(summary, indent=2))
    print(f"Wrote {OUT}")
    print(f"Wrote {REPORT}")


if __name__ == "__main__":
    main()
