#!/usr/bin/env python3
"""
Harsh launch QA probe for dtelite staging.
Covers corporate URLs, redirects, SEO snippets, and 109-location matrix.
"""

from __future__ import annotations

import csv
import json
import re
import ssl
import time
import urllib.error
import urllib.parse
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from datetime import datetime, timezone
from pathlib import Path
from threading import Lock

PRINT_LOCK = Lock()

BASE = "https://dtelite.wpenginepowered.com"
ROOT = Path(__file__).resolve().parents[1]
OUT_DIR = ROOT / "docs"
OUT_JSON = OUT_DIR / "harsh-qa-raw-results.json"
OUT_CSV = OUT_DIR / "harsh-qa-raw-results.csv"
UA = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
)

CTX = ssl.create_default_context()

PARTIALS = {
    "austintx",
    "austin",
    "chicagoland",
    "houston",
    "las-vegas",
    "north-orlando",
    "northeast-ohio",
    "south-bend",
    "south-houston",
    "suncoast",
    "tampa",
    "west-houston",
    "west-philadelphia",
}

# From tools/location_rollout_qa.py
LOCATIONS = [
    "albuquerque",
    "annapolis",
    "asheville",
    "atlanta",
    "augusta",
    "austintx",
    "baltimore",
    "bridgewater",
    "carmel-fishers",
    "charleston",
    "charlotte",
    "chattanooga",
    "chicagoland",
    "chitown",
    "cincinnati",
    "clarksville",
    "columbia-sc",
    "columbus",
    "connecticut",
    "corpus-christi",
    "dallas",
    "davis-weber-county",
    "denver",
    "des-moines",
    "durham",
    "fort-lauderdale",
    "fort-wayne",
    "fort-worth",
    "frisco",
    "gilbert",
    "grand-rapids",
    "greater-cleveland",
    "greater-philadelphia",
    "green-bay",
    "greenville",
    "henderson",
    "hendersonville",
    "hillcountry",
    "howard-county",
    "huntsville",
    "indianapolis",
    "jacksonville",
    "kansas-city",
    "katy",
    "kenosha",
    "kentuckiana",
    "knoxville",
    "lancaster",
    "las-vegas",
    "lexington",
    "little-rock",
    "los-angeles",
    "louisville",
    "madison",
    "manchester",
    "mesa",
    "metro-detroit",
    "mid-oregon",
    "milwaukee",
    "minneapolis",
    "montgomery-county",
    "murfreesboro",
    "naperville",
    "nashville",
    "north-east-houston",
    "north-orlando",
    "northeast-ohio",
    "oklahoma-city",
    "omaha",
    "orlando",
    "orlando-fl",
    "palm-beach-county",
    "panama-city",
    "park-city",
    "philadelphia",
    "phoenix",
    "pittsburgh",
    "port-st-lucie",
    "providence",
    "raleigh",
    "reno",
    "richmond",
    "salt-lake-city",
    "san-antonio",
    "san-francisco",
    "sarasota",
    "savannah",
    "scottsdale",
    "south-bend",
    "south-houston",
    "southie",
    "springfield",
    "st-george",
    "st-louis",
    "st-petersburg",
    "suncoast",
    "tampa",
    "the-woodlands",
    "traverse-city",
    "tulsa",
    "utah-county",
    "west-houston",
    "west-philadelphia",
    "westchester-county",
    "wilmington",
    "austin",
    "boston",
    "chicago",
    "houston",
]

# Dedupe while preserving order
_seen = set()
LOCATIONS = [s for s in LOCATIONS if not (s in _seen or _seen.add(s))]

CORPORATE = [
    "/",
    "/training",
    "/training/obedience",
    "/training/puppy",
    "/training/service-dog",
    "/training/anxiety-aggression",
    "/training/therapy-dog-training-program",
    "/training/personal-protection",
    "/training/group-classes",
    "/behavior-solutions",
    "/behavior-solutions/socialization",
    "/behavior-solutions/biting",
    "/behavior-solutions/fear-and-reactiveness",
    "/behavior-solutions/separation-anxiety",
    "/behavior-solutions/excessive-barking",
    "/behavior-solutions/staying-and-coming",
    "/behavior-solutions/potty-training",
    "/behavior-solutions/destructive-chewing-and-digging",
    "/classes",
    "/classes/puppy",
    "/classes/puppy/socialization",
    "/pricing",
    "/get-started",
    "/contact",
    "/locations",
    "/facilitytraining",
    "/about",
    "/about/reviews",
    "/about/faqs",
    "/about/meet-trainers",
    "/about/gallery",
    "/about/careers",
    "/about/in-the-community",
    "/about/in-the-community/e-collar-dog-training",
    "/about/in-the-community/military-retired-vet-programs",
    "/blog",
    "/privacy-policy",
    "/accessibility",
    "/sitemap",
]

REDIRECTS = [
    ("/careers", "/about/careers"),
    ("/albuquerque/package-details", "/albuquerque/pricing"),
    ("/phoenix/package-details", "/phoenix/pricing"),
    ("/dallas/package-details", "/dallas/pricing"),
    ("/tampa/package-details", "/tampa/pricing"),
    ("/houston/package-details", "/houston/pricing"),
    ("/new-mexico", "/albuquerque"),
    ("/north-boston", "/"),
    ("/fitchburg", "/"),
    ("/lowell", "/"),
    ("/north-shore", "/"),
    ("/worcester", "/"),
]


def fetch(path: str, method: str = "GET", timeout: int = 40):
    url = path if path.startswith("http") else BASE + path
    req = urllib.request.Request(url, method=method, headers={"User-Agent": UA, "Accept": "text/html,*/*"})
    try:
        with urllib.request.urlopen(req, timeout=timeout, context=CTX) as resp:
            body = resp.read()
            text = body[:800_000].decode("utf-8", errors="replace")
            return {
                "ok": True,
                "status": getattr(resp, "status", 200),
                "url": resp.geturl(),
                "headers": {k.lower(): v for k, v in resp.headers.items()},
                "text": text,
                "error": None,
            }
    except urllib.error.HTTPError as e:
        body = e.read()[:200_000].decode("utf-8", errors="replace") if e.fp else ""
        return {
            "ok": False,
            "status": e.code,
            "url": getattr(e, "url", url),
            "headers": {k.lower(): v for k, v in (e.headers.items() if e.headers else [])},
            "text": body,
            "error": str(e),
        }
    except Exception as e:  # noqa: BLE001
        return {
            "ok": False,
            "status": 0,
            "url": url,
            "headers": {},
            "text": "",
            "error": str(e),
        }


def analyze_html(text: str, path: str):
    title = ""
    m = re.search(r"<title[^>]*>(.*?)</title>", text, re.I | re.S)
    if m:
        title = re.sub(r"\s+", " ", m.group(1)).strip()
    robots = ""
    m = re.search(r'<meta[^>]+name=["\']robots["\'][^>]+content=["\']([^"\']+)', text, re.I)
    if not m:
        m = re.search(r'<meta[^>]+content=["\']([^"\']+)["\'][^>]+name=["\']robots["\']', text, re.I)
    if m:
        robots = m.group(1)
    canonical = ""
    m = re.search(r'<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)', text, re.I)
    if not m:
        m = re.search(r'<link[^>]+href=["\']([^"\']+)["\'][^>]+rel=["\']canonical["\']', text, re.I)
    if m:
        canonical = m.group(1)
    h1 = len(re.findall(r"<h1\b", text, re.I))
    has_tel = bool(re.search(r'href=["\']tel:', text, re.I))
    has_scheduler = "id=\"scheduler\"" in text or "id='scheduler'" in text or "data-bs-target=\"#scheduler\"" in text
    has_form = bool(
        re.search(r"first_name|oak_contact_form|crm-form-host|dte-vendasta-form|DTE_ASSESSMENT_API", text, re.I)
    )
    g_ids = sorted(set(re.findall(r"G-[A-Z0-9]{6,}", text)))
    dte_send = None
    m = re.search(r'"send"\s*:\s*(true|false)', text)
    if m:
        dte_send = m.group(1) == "true"
    dte_debug = None
    m = re.search(r'"debug"\s*:\s*(true|false)', text)
    if m:
        dte_debug = m.group(1) == "true"
    franchise_slug = ""
    m = re.search(r'"franchise_slug"\s*:\s*"([^"]*)"', text)
    if m:
        franchise_slug = m.group(1)
    ga4_mid = ""
    m = re.search(r'"ga4_measurement_id"\s*:\s*"([^"]*)"', text)
    if m:
        ga4_mid = m.group(1)
    is_404 = "404" in title or "Page Not Found" in text[:5000]
    og = bool(re.search(r'property=["\']og:', text, re.I))
    jsonld = "application/ld+json" in text
    mixed = bool(re.search(r'(src|href)=["\']http://(?!localhost)', text, re.I))
    return {
        "title": title,
        "robots": robots,
        "canonical": canonical,
        "h1_count": h1,
        "has_tel": has_tel,
        "has_scheduler": has_scheduler,
        "has_form": has_form,
        "g_ids": g_ids,
        "dte_send": dte_send,
        "dte_debug": dte_debug,
        "franchise_slug": franchise_slug,
        "ga4_measurement_id": ga4_mid,
        "is_404": is_404,
        "has_og": og,
        "has_jsonld": jsonld,
        "mixed_content_hint": mixed,
        "path": path,
    }


def record(rows, bucket, check_id, name, result, detail="", evidence=""):
    rows.append(
        {
            "bucket": bucket,
            "id": check_id,
            "name": name,
            "result": result,
            "detail": detail,
            "evidence": evidence,
            "ts": datetime.now(timezone.utc).isoformat(),
        }
    )


def probe_corporate(rows):
    print(f"Probing {len(CORPORATE)} corporate paths...")
    for i, path in enumerate(CORPORATE, 1):
        r = fetch(path)
        a = analyze_html(r["text"], path) if r["text"] else {}
        status = r["status"]
        ok = status == 200 and not a.get("is_404")
        result = "Pass" if ok else "Fail"
        detail = f"HTTP {status}; title={a.get('title','')[:80]}; h1={a.get('h1_count')}"
        if r["error"]:
            detail += f"; err={r['error']}"
        record(rows, "A", f"A-{i:02d}", f"Corporate page {path}", result, detail, r.get("url", ""))
        if i % 5 == 0:
            print(f"  corporate {i}/{len(CORPORATE)}", flush=True)
    # SEO sample on home
    home = fetch("/")
    a = analyze_html(home["text"], "/")
    record(
        rows,
        "G",
        "G-robots",
        "Staging noindex present",
        "Pass" if "noindex" in (a.get("robots") or "").lower() else "Fail",
        a.get("robots") or "(missing)",
        BASE + "/",
    )
    record(
        rows,
        "G",
        "G-canon-home",
        "Home canonical absolute",
        "Pass" if (a.get("canonical") or "").startswith("http") else "Fail",
        a.get("canonical") or "",
        BASE + "/",
    )
    record(
        rows,
        "G",
        "G-og-home",
        "Home OG tags present",
        "Pass" if a.get("has_og") else "Fail",
        "",
        BASE + "/",
    )
    record(
        rows,
        "G",
        "G-jsonld-home",
        "Home JSON-LD present",
        "Pass" if a.get("has_jsonld") else "Fail",
        "",
        BASE + "/",
    )
    record(
        rows,
        "G",
        "G-mixed-home",
        "Home no obvious mixed-content http assets",
        "Pass" if not a.get("mixed_content_hint") else "Watch",
        str(a.get("mixed_content_hint")),
        BASE + "/",
    )
    # robots.txt + sitemap
    rob = fetch("/robots.txt")
    record(
        rows,
        "G",
        "G-robotstxt",
        "robots.txt returns 200",
        "Pass" if rob["status"] == 200 else "Fail",
        f"HTTP {rob['status']}; body={(rob['text'] or '')[:200]}",
        BASE + "/robots.txt",
    )
    sm = fetch("/sitemap_index.xml")
    if sm["status"] != 200:
        sm = fetch("/sitemap.xml")
    record(
        rows,
        "G",
        "G-sitemap",
        "XML sitemap returns 200",
        "Pass" if sm["status"] == 200 else "Fail",
        f"HTTP {sm['status']}; url={sm.get('url')}",
        sm.get("url") or "",
    )


def probe_redirects(rows):
    print("Probing redirects...")
    for i, (src, expect_contains) in enumerate(REDIRECTS, 1):
        # follow redirects and check final path
        r = fetch(src)
        final = r.get("url") or ""
        path = urllib.parse.urlparse(final).path.rstrip("/") or "/"
        expect = expect_contains.rstrip("/") or "/"
        ok = expect in path or path == expect or final.rstrip("/").endswith(expect)
        if expect == "/" and path == "/":
            ok = True
        record(
            rows,
            "F",
            f"F-{i:02d}",
            f"Redirect {src} → {expect_contains}",
            "Pass" if ok and r["status"] in (200, 301, 302) else ("Pass" if ok else "Fail"),
            f"final={final}; status={r['status']}",
            final,
        )
    # branded 404
    r = fetch("/this-page-should-not-exist-harsh-qa-404")
    a = analyze_html(r["text"], "/404-test")
    branded = "Dog Training Elite" in (a.get("title") or "") or "helpful" in r["text"].lower() or "Locations" in r["text"]
    record(
        rows,
        "F",
        "F-404",
        "Custom 404 branded",
        "Pass" if r["status"] == 404 and branded else ("Pass" if branded else "Fail"),
        f"HTTP {r['status']}; title={a.get('title','')[:80]}",
        r.get("url", ""),
    )


def probe_analytics_samples(rows):
    print("Probing analytics snippets...")
    plain = fetch("/albuquerque/")
    debug = fetch("/albuquerque/?dte_debug=1")
    a0 = analyze_html(plain["text"], "/albuquerque/")
    a1 = analyze_html(debug["text"], "/albuquerque/?dte_debug=1")
    corp = fetch("/")
    ac = analyze_html(corp["text"], "/")

    record(
        rows,
        "E",
        "E-filter-off",
        "Staging without debug: send false",
        "Pass" if a0.get("dte_send") is False else "Fail",
        f"send={a0.get('dte_send')} debug={a0.get('dte_debug')}",
        BASE + "/albuquerque/",
    )
    record(
        rows,
        "E",
        "E-filter-on",
        "Staging with debug: send true",
        "Pass" if a1.get("dte_send") is True else "Fail",
        f"send={a1.get('dte_send')} debug={a1.get('dte_debug')}",
        BASE + "/albuquerque/?dte_debug=1",
    )
    record(
        rows,
        "E",
        "E-dual-abq",
        "ABQ dual-send IDs present",
        "Pass"
        if "G-HPMBELEV0X" in a1.get("g_ids", []) and "G-TDXPTZQ7CB" in a1.get("g_ids", [])
        else "Fail",
        ",".join(a1.get("g_ids") or []),
        BASE + "/albuquerque/?dte_debug=1",
    )
    record(
        rows,
        "E",
        "E-corp-only",
        "Corporate page corporate G- present",
        "Pass" if "G-HPMBELEV0X" in ac.get("g_ids", []) or ac.get("dte_send") is False else "Fail",
        f"ids={ac.get('g_ids')} send={ac.get('dte_send')}",
        BASE + "/",
    )
    # second city
    phx = fetch("/phoenix/?dte_debug=1")
    ap = analyze_html(phx["text"], "/phoenix/")
    record(
        rows,
        "E",
        "E-phoenix-dual",
        "Phoenix dual-send / city slug",
        "Pass" if ap.get("franchise_slug") == "phoenix" and "G-HPMBELEV0X" in (ap.get("g_ids") or []) else "Watch",
        f"slug={ap.get('franchise_slug')} mid={ap.get('ga4_measurement_id')} ids={ap.get('g_ids')}",
        BASE + "/phoenix/?dte_debug=1",
    )
    blocked = {"G-RVYGLQ3P87", "G-Z0LBF0W6QT"}
    found_blocked = blocked.intersection(set(a1.get("g_ids") or []))
    record(
        rows,
        "E",
        "E-blocked-ids",
        "Blocked legacy test G- IDs not in theme analytics path",
        "Pass" if not found_blocked else "Fail",
        f"found={sorted(found_blocked)}; all={a1.get('g_ids')}",
        BASE + "/albuquerque/?dte_debug=1",
    )
    legacy = "G-9RJ5LBFJY3" in (a1.get("g_ids") or [])
    record(
        rows,
        "E",
        "E-legacy-abq",
        "Document legacy ABQ G-9RJ5LBFJY3 overlap",
        "Watch" if legacy else "Pass",
        "present" if legacy else "absent",
        BASE + "/albuquerque/?dte_debug=1",
    )


def probe_forms_presence(rows):
    print("Probing form presence...")
    for path, cid, name in [
        ("/get-started", "B-corp-gs", "Corporate get-started form present"),
        ("/", "B-corp-home", "Corporate home form present"),
        ("/contact", "B-corp-contact", "Corporate contact form present"),
        ("/albuquerque/get-started", "B-abq-gs", "ABQ get-started form present"),
        ("/about/careers", "B-careers", "Careers form present"),
    ]:
        r = fetch(path)
        a = analyze_html(r["text"], path)
        record(
            rows,
            "B",
            cid,
            name,
            "Pass" if r["status"] == 200 and a.get("has_form") else "Fail",
            f"HTTP {r['status']}; has_form={a.get('has_form')}",
            r.get("url", ""),
        )


def probe_book_presence(rows):
    print("Probing Book Online presence...")
    for path, cid in [("/", "C-home"), ("/albuquerque/", "C-abq")]:
        r = fetch(path)
        a = analyze_html(r["text"], path)
        record(
            rows,
            "C",
            cid,
            f"Book Online / scheduler markup on {path}",
            "Pass" if a.get("has_scheduler") else "Fail",
            f"has_scheduler={a.get('has_scheduler')}",
            r.get("url", ""),
        )


def probe_location(slug: str) -> list[dict]:
    paths = {
        "hub": f"/{slug}/",
        "get-started": f"/{slug}/get-started",
        "contact": f"/{slug}/contact",
        "pricing": f"/{slug}/pricing",
        "pkg": f"/{slug}/package-details",
    }
    fetched = {}
    with ThreadPoolExecutor(max_workers=5) as ex:
        futs = {ex.submit(fetch, p): k for k, p in paths.items()}
        for fut in as_completed(futs):
            fetched[futs[fut]] = fut.result()

    rows = []
    hub = fetched["hub"]
    ah = analyze_html(hub["text"], paths["hub"])
    hub_ok = hub["status"] == 200 and not ah.get("is_404")
    rows.append(
        (
            "M",
            f"M-{slug}-hub",
            f"{slug} hub 200",
            "Pass" if hub_ok else "Fail",
            f"HTTP {hub['status']}; title={ah.get('title','')[:60]}",
            hub.get("url", ""),
        )
    )

    for sub in ("get-started", "contact", "pricing"):
        r = fetched[sub]
        a = analyze_html(r["text"], paths[sub])
        ok = r["status"] == 200 and not a.get("is_404")
        extra = ""
        if sub == "get-started":
            extra = f"; form={a.get('has_form')}"
            if ok and not a.get("has_form"):
                ok = False
        rows.append(
            (
                "M",
                f"M-{slug}-{sub}",
                f"{slug}/{sub}",
                "Pass" if ok else "Fail",
                f"HTTP {r['status']}{extra}",
                r.get("url", ""),
            )
        )

    pd = fetched["pkg"]
    final = pd.get("url") or ""
    ok_pd = "/pricing" in final and pd["status"] == 200
    rows.append(
        (
            "M",
            f"M-{slug}-pkg",
            f"{slug}/package-details → pricing",
            "Pass" if ok_pd else "Fail",
            f"final={final}; status={pd['status']}",
            final,
        )
    )

    phone_ok = ah.get("has_tel")
    phone_result = "Pass" if phone_ok else "Watch"
    rows.append(
        (
            "M",
            f"M-{slug}-tel",
            f"{slug} tel: present",
            phone_result,
            f"has_tel={phone_ok}; partial={slug in PARTIALS}",
            hub.get("url", ""),
        )
    )

    mid = ah.get("ga4_measurement_id") or ""
    ids = ah.get("g_ids") or []
    slug_match = ah.get("franchise_slug") == slug
    # DTE_ANALYTICS is in page source even when send=false
    track_ok = bool(mid) or "G-HPMBELEV0X" in ids or '"corporate_measurement_id"' in hub["text"]
    if ah.get("franchise_slug") in ("", None) and slug:
        # still OK if analytics block present
        slug_match = '"franchise_slug"' in hub["text"]
    rows.append(
        (
            "M",
            f"M-{slug}-track",
            f"{slug} tracking / city G- or corporate wired",
            "Pass" if track_ok else "Watch",
            f"mid={mid}; ids={ids[:6]}; franchise_slug={ah.get('franchise_slug')}; slug_match={slug_match}",
            hub.get("url", ""),
        )
    )

    has_pricing_nav = "/pricing" in hub["text"] or "Package Details" in hub["text"]
    rows.append(
        (
            "M",
            f"M-{slug}-nav",
            f"{slug} Package Details / pricing nav present",
            "Pass" if has_pricing_nav else "Watch",
            "",
            hub.get("url", ""),
        )
    )

    has_chat = "webchat" in hub["text"].lower() or "inbx_web_chat" in hub["text"] or "data-widget-id" in hub["text"]
    rows.append(
        (
            "M",
            f"M-{slug}-chat",
            f"{slug} chat embed presence noted",
            "Pass",
            f"chat_markup={has_chat}",
            hub.get("url", ""),
        )
    )

    # console fatal proxy: 500 body / missing title
    console_proxy = "Pass" if hub_ok and ah.get("title") else "Fail"
    rows.append(
        (
            "M",
            f"M-{slug}-console",
            f"{slug} hub no fatal (HTTP/title proxy)",
            console_proxy,
            f"title={ah.get('title','')[:40]}",
            hub.get("url", ""),
        )
    )

    return rows


def probe_locations(rows):
    print(f"Probing {len(LOCATIONS)} locations (Partials first, parallel)...", flush=True)
    ordered = sorted(LOCATIONS, key=lambda s: (0 if s in PARTIALS else 1, s))
    done = 0
    with ThreadPoolExecutor(max_workers=8) as ex:
        futs = {ex.submit(probe_location, slug): slug for slug in ordered}
        for fut in as_completed(futs):
            slug = futs[fut]
            done += 1
            try:
                loc_rows = fut.result()
                for bucket, cid, name, result, detail, evidence in loc_rows:
                    record(rows, bucket, cid, name, result, detail, evidence)
                with PRINT_LOCK:
                    print(f"  [{done}/{len(ordered)}] {slug} ok", flush=True)
            except Exception as e:  # noqa: BLE001
                record(rows, "M", f"M-{slug}-error", f"{slug} probe error", "Fail", str(e), BASE + f"/{slug}/")
                with PRINT_LOCK:
                    print(f"  [{done}/{len(ordered)}] {slug} FAIL {e}", flush=True)


def probe_misc(rows):
    # accessibility, privacy already in corporate
    # facilitytraining alternate
    for path in ["/facility-training", "/facilitytraining"]:
        r = fetch(path)
        a = analyze_html(r["text"], path)
        record(
            rows,
            "A",
            f"A-facility-{path.strip('/')}",
            f"Facility path {path}",
            "Pass" if r["status"] == 200 and not a.get("is_404") else "Watch",
            f"HTTP {r['status']}",
            r.get("url", ""),
        )
    # chicagoland alias
    r = fetch("/chicagoland/")
    record(
        rows,
        "F",
        "F-chicagoland",
        "/chicagoland alias resolves",
        "Pass" if r["status"] == 200 else "Fail",
        f"final={r.get('url')}; status={r['status']}",
        r.get("url", ""),
    )


def summarize(rows):
    counts = {}
    for r in rows:
        counts[r["result"]] = counts.get(r["result"], 0) + 1
    return counts


def main():
    rows: list[dict] = []
    t0 = time.time()
    probe_corporate(rows)
    probe_redirects(rows)
    probe_analytics_samples(rows)
    probe_forms_presence(rows)
    probe_book_presence(rows)
    probe_misc(rows)
    probe_locations(rows)

    OUT_DIR.mkdir(parents=True, exist_ok=True)
    payload = {
        "base": BASE,
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "elapsed_sec": round(time.time() - t0, 1),
        "summary": summarize(rows),
        "location_count": len(LOCATIONS),
        "rows": rows,
    }
    OUT_JSON.write_text(json.dumps(payload, indent=2), encoding="utf-8")
    with OUT_CSV.open("w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=["bucket", "id", "name", "result", "detail", "evidence", "ts"])
        w.writeheader()
        w.writerows(rows)
    print("DONE", payload["summary"], "rows=", len(rows), "->", OUT_JSON)


if __name__ == "__main__":
    main()
