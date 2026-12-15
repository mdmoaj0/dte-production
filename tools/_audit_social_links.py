#!/usr/bin/env python3
"""Live audit: production location FB/IG links vs Master Franchise Directory CSV."""
from __future__ import annotations

import csv
import html as html_lib
import json
import re
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from datetime import datetime
from pathlib import Path

SHEET = Path(
    r"c:\Users\mdmoa\.cursor\projects\d-Klizos-laragon-www-wp-content-themes-dogtrainingelite"
    r"\attachments\b172c9fc-9e60-4f30-8c39-81a1eba06d82"
    r"\Dog_Training_Elite_Complete_Meta_Social_Media_Directory.xlsx_-_Master_Franchise_Directory__3_.csv"
)
OUT = Path(
    r"d:\Klizos\laragon\www\wp-content\themes\dogtrainingelite"
    r"\clean_theme\tools\_social_link_audit.json"
)
REPORT = Path(
    r"d:\Klizos\laragon\www\wp-content\themes\dogtrainingelite"
    r"\clean_theme\tools\_social_link_audit.md"
)

# Franchise / Territory Name → live public slug(s). First live hit wins.
NAME_TO_SLUGS: dict[str, list[str]] = {
    "dog training elite huntsville": ["huntsville"],
    "dog training elite little rock": ["little-rock"],
    "dog training elite gilbert": ["gilbert"],
    "dog training elite mesa": ["mesa"],
    "dog training elite phoenix": ["phoenix"],
    "dog training elite scottsdale": ["scottsdale"],
    "dog training elite los angeles": ["los-angeles"],
    "dog training elite san francisco": ["san-francisco"],
    "dog training elite colorado": ["denver"],
    "dog training elite southern ct": ["connecticut"],
    "dog training elite broward": ["fort-lauderdale"],
    "dog training elite emerald coast": ["panama-city"],
    "dog training elite first coast": ["jacksonville"],
    "dog training elite greater tampa": ["tampa"],
    "dog training elite north orlando": ["north-orlando"],
    "dog training elite orlando": ["orlando-fl", "orlando"],
    "dog training elite palm beach county": ["palm-beach-county"],
    "dog training elite southwest florida": ["sarasota"],
    "dog training elite st petersburg": ["st-petersburg"],
    "dog training elite suncoast": ["suncoast"],
    "dog training elite treasure coast": ["port-st-lucie"],
    "dog training elite augusta": ["augusta"],
    "dog training elite northeast atlanta": ["atlanta"],
    "dog training elite savannah": ["savannah"],
    "dog training elite des moines": ["des-moines"],
    "dog training elite chicago": ["chicago", "chitown"],
    "dog training elite chicagoland north": ["chicagoland", "kenosha"],
    "dog training elite western chicago": ["naperville"],
    "dog training elite carmel / fishers": ["carmel-fishers"],
    "dog training elite indianapolis": ["indianapolis"],
    "dog training elite michiana": ["south-bend"],
    "dog training elite northeast indiana": ["fort-wayne"],
    "dog training elite kentuckiana": ["kentuckiana"],
    "dog training elite lexington": ["lexington"],
    "dog training elite louisville": ["louisville"],
    "dog training elite bristol - plymouth": ["southie", "boston"],
    "dog training elite annapolis": ["annapolis"],
    "dog training elite baltimore": ["baltimore"],
    "dog training elite central maryland": ["howard-county"],
    "dog training elite montgomery county": ["montgomery-county"],
    "dog training elite northern michigan": ["traverse-city"],
    "dog training elite southeast michigan": ["metro-detroit"],
    "dog training elite west michigan": ["grand-rapids"],
    "dog training elite twin cities": ["minneapolis"],
    "dog training elite kansas city": ["kansas-city"],
    "dog training elite springfield": ["springfield"],
    "dog training elite st louis": ["st-louis"],
    "dog training elite asheville": ["asheville"],
    "dog training elite charlotte": ["charlotte"],
    "dog training elite nc triangle - durham": ["durham"],
    "dog training elite nc triangle - raleigh": ["raleigh"],
    "dog training elite wilmington": ["wilmington"],
    "dog training elite omaha": ["omaha"],
    "dog training elite greater new hampshire": ["manchester"],
    "dog training elite northern central new jersey": ["bridgewater"],
    "dog training elite new mexico": ["albuquerque"],
    "dog training elite henderson": ["henderson"],
    "dog training elite reno": ["reno"],
    "dog training elite southwest las vegas": ["las-vegas"],
    "dog training elite westchester": ["westchester-county"],
    "dog training elite columbus": ["columbus"],
    "dog training elite greater cincinnati": ["cincinnati"],
    "dog training elite greater cleveland": ["greater-cleveland"],
    "dog training elite northeast ohio": ["northeast-ohio"],
    "dog training elite oklahoma - okc": ["oklahoma-city"],
    "dog training elite oklahoma - tulsa": ["tulsa"],
    "dog training elite mid oregon": ["mid-oregon"],
    "dog training elite greater philadelphia": ["greater-philadelphia"],
    "dog training elite lancaster": ["lancaster"],
    "dog training elite main line": ["west-philadelphia"],
    "dog training elite pittsburgh": ["pittsburgh"],
    "dog training elite rhode island": ["providence"],
    "dog training elite lowcountry": ["charleston"],
    "dog training elite midlands sc": ["columbia-sc"],
    "dog training elite upstate sc": ["greenville"],
    "dog training elite central nashville": ["nashville"],
    "dog training elite chattanooga": ["chattanooga"],
    "dog training elite clarksville": ["clarksville"],
    "dog training elite greater nashville - hendersonville": ["hendersonville"],
    "dog training elite greater nashville - murfreesboro": ["murfreesboro"],
    "dog training elite knoxville": ["knoxville"],
    "dog training elite austin": ["austintx", "austin"],
    "dog training elite coastal bend": ["corpus-christi"],
    "dog training elite dallas": ["dallas"],
    "dog training elite fort worth": ["fort-worth"],
    "dog training elite frisco": ["frisco"],
    "dog training elite hill country": ["hillcountry"],
    "dog training elite katy": ["katy"],
    "dog training elite north east houston": ["north-east-houston"],
    "dog training elite san antonio": ["san-antonio"],
    "dog training elite south houston": ["south-houston"],
    "dog training elite the woodlands": ["the-woodlands"],
    "dog training elite west houston": ["houston", "west-houston"],
    "dog training elite northern utah": ["davis-weber-county"],
    "dog training elite park city": ["park-city"],
    "dog training elite salt lake city": ["salt-lake-city"],
    "dog training elite st george": ["st-george"],
    "dog training elite utah county": ["utah-county"],
    "dog training elite richmond": ["richmond"],
    "dog training elite kenosha & racine": ["kenosha"],
    "dog training elite madison": ["madison"],
    "dog training elite milwaukee": ["milwaukee"],
    "dog training elite northeast wisconsin": ["green-bay"],
}


def norm_name(s: str) -> str:
    s = (s or "").lower().strip()
    s = s.replace("–", "-").replace("—", "-")
    s = re.sub(r"\s+", " ", s)
    return s


def norm_social(url: str, network: str) -> str:
    """Normalize FB/IG URL to comparable handle/path."""
    u = (url or "").strip()
    if not u:
        return ""
    u = html_lib.unescape(u)
    u = u.split("?")[0].split("#")[0]
    u = u.rstrip("/")
    u = re.sub(r"^https?://", "", u, flags=re.I)
    u = re.sub(r"^www\.", "", u, flags=re.I)
    u = u.lower()
    if network == "facebook":
        u = re.sub(r"^facebook\.com/", "", u)
        u = re.sub(r"^m\.facebook\.com/", "", u)
        # drop trailing /posts etc noise if any
        u = u.split("/")[0] if u and not u.startswith("profile.php") else u
    elif network == "instagram":
        u = re.sub(r"^instagram\.com/", "", u)
        u = u.split("/")[0]
        u = u.lstrip("@")
    return u


def fetch(url: str, timeout: int = 35) -> tuple[int, str]:
    req = urllib.request.Request(
        url,
        headers={
            "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) DTE-Social-Audit",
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


def extract_socials(page_html: str) -> dict:
    fb: list[str] = []
    ig: list[str] = []
    for m in re.finditer(
        r"""href=["'](https?://(?:www\.)?(?:facebook|instagram|m\.facebook)\.com[^"']+)["']""",
        page_html,
        flags=re.I,
    ):
        href = html_lib.unescape(m.group(1).strip())
        low = href.lower()
        if "facebook.com" in low or "m.facebook.com" in low:
            n = norm_social(href, "facebook")
            if n and n not in fb:
                fb.append(n)
        elif "instagram.com" in low:
            n = norm_social(href, "instagram")
            if n and n not in ig:
                ig.append(n)

    title = ""
    tm = re.search(r"<title>([^<]+)</title>", page_html, flags=re.I)
    if tm:
        title = html_lib.unescape(tm.group(1).strip())

    return {
        "facebook": fb[0] if fb else "",
        "instagram": ig[0] if ig else "",
        "facebook_all": fb[:5],
        "instagram_all": ig[:5],
        "title": title,
    }


def load_sheet() -> list[dict]:
    rows = []
    with SHEET.open("r", encoding="utf-8-sig", newline="") as f:
        reader = csv.reader(f)
        next(reader)  # grouped header
        next(reader)  # column names
        for fields in reader:
            if len(fields) < 17:
                continue
            name = (fields[0] or "").strip()
            if not name or name.lower().startswith("franchise"):
                continue
            rows.append(
                {
                    "name": name,
                    "city": (fields[1] or "").strip(),
                    "state": (fields[2] or "").strip(),
                    "sheet_fb_raw": (fields[13] or "").strip(),
                    "sheet_ig_raw": (fields[16] or "").strip(),
                    "sheet_fb": norm_social(fields[13] or "", "facebook"),
                    "sheet_ig": norm_social(fields[16] or "", "instagram"),
                    "notes": (fields[24] or "").strip() if len(fields) > 24 else "",
                }
            )
    return rows


def scrape_locations_index() -> dict[str, str]:
    code, body = fetch("https://www.dogtrainingelite.com/locations")
    out: dict[str, str] = {}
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


def compare_network(sheet_val: str, live_val: str, live_all: list[str]) -> str:
    if not sheet_val and not live_val:
        return "BOTH_EMPTY"
    if not sheet_val and live_val:
        return "LIVE_ONLY"
    if sheet_val and not live_val:
        return "MISSING_ON_SITE"
    if sheet_val == live_val or sheet_val in live_all:
        return "MATCH"
    return "MISMATCH"


def overall_status(fb_st: str, ig_st: str) -> str:
    bad = {"MISMATCH", "MISSING_ON_SITE", "LIVE_ONLY"}
    # BOTH_EMPTY is fine (directory has no link; site hides icon)
    if fb_st in bad or ig_st in bad:
        if "MISMATCH" in (fb_st, ig_st):
            return "MISMATCH"
        if "MISSING_ON_SITE" in (fb_st, ig_st):
            return "MISSING"
        return "EXTRA"
    return "MATCH"


def main() -> None:
    sheet = load_sheet()
    print(f"Sheet rows: {len(sheet)}")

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
        "facility-training",
    }
    live_slugs = sorted(s for s in loc_labels if s not in skip and re.fullmatch(r"[a-z0-9-]+", s))
    print(f"Live location-like slugs from /locations: {len(live_slugs)}")

    live_data: dict[str, dict] = {}

    def one(slug: str):
        url = f"https://www.dogtrainingelite.com/{slug}"
        code, body = fetch(url)
        info = {"slug": slug, "url": url, "status": code}
        if code == 200 and body and "<html" in body.lower():
            info.update(extract_socials(body))
        else:
            info.update(
                {
                    "facebook": "",
                    "instagram": "",
                    "facebook_all": [],
                    "instagram_all": [],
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

    # Extra mapped slugs
    extra = set()
    for row in sheet:
        for s in NAME_TO_SLUGS.get(norm_name(row["name"]), []):
            if s not in live_data and s not in skip:
                extra.add(s)
    if extra:
        print(f"Scraping {len(extra)} extra mapped slugs...")
        with ThreadPoolExecutor(max_workers=8) as pool:
            for fut in as_completed([pool.submit(one, s) for s in sorted(extra)]):
                slug, info = fut.result()
                live_data[slug] = info

    report_rows = []
    used = set()
    counts = {
        "match": 0,
        "mismatch": 0,
        "missing": 0,
        "extra": 0,
        "unmapped": 0,
        "fetch_fail": 0,
    }

    for row in sheet:
        key = norm_name(row["name"])
        candidates = NAME_TO_SLUGS.get(key, [])
        chosen = ""
        # Prefer a live slug whose socials match the sheet when several map.
        scored: list[tuple[int, str]] = []
        for s in candidates:
            info = live_data.get(s)
            if not info or info.get("status") != 200:
                continue
            score = 0
            fb = info.get("facebook") or ""
            ig = info.get("instagram") or ""
            fall = info.get("facebook_all") or []
            iall = info.get("instagram_all") or []
            if row["sheet_fb"] and (row["sheet_fb"] == fb or row["sheet_fb"] in fall):
                score += 2
            if row["sheet_ig"] and (row["sheet_ig"] == ig or row["sheet_ig"] in iall):
                score += 2
            if fb or ig:
                score += 1
            scored.append((score, s))
        if scored:
            scored.sort(key=lambda t: (-t[0], candidates.index(t[1]) if t[1] in candidates else 99))
            chosen = scored[0][1]
        elif candidates:
            chosen = candidates[0]

        live = live_data.get(chosen, {})
        if chosen:
            used.add(chosen)

        fb_st = compare_network(
            row["sheet_fb"], live.get("facebook") or "", live.get("facebook_all") or []
        )
        ig_st = compare_network(
            row["sheet_ig"], live.get("instagram") or "", live.get("instagram_all") or []
        )

        if not chosen:
            status = "UNMAPPED"
            counts["unmapped"] += 1
        elif live.get("status") != 200:
            status = "LIVE_FETCH_FAIL"
            counts["fetch_fail"] += 1
        else:
            status = overall_status(fb_st, ig_st)
            counts[status.lower()] = counts.get(status.lower(), 0) + 1

        report_rows.append(
            {
                "status": status,
                "fb_status": fb_st,
                "ig_status": ig_st,
                "name": row["name"],
                "city": row["city"],
                "state": row["state"],
                "slug": chosen,
                "sheet_fb": row["sheet_fb_raw"] or "(none)",
                "live_fb": (
                    f"https://www.facebook.com/{live.get('facebook')}"
                    if live.get("facebook")
                    else "(none)"
                ),
                "sheet_ig": row["sheet_ig_raw"] or "(none)",
                "live_ig": (
                    f"https://www.instagram.com/{live.get('instagram')}/"
                    if live.get("instagram")
                    else "(none)"
                ),
                "sheet_fb_norm": row["sheet_fb"],
                "live_fb_norm": live.get("facebook") or "",
                "sheet_ig_norm": row["sheet_ig"],
                "live_ig_norm": live.get("instagram") or "",
                "notes": row["notes"],
            }
        )

    live_only = []
    for slug, info in sorted(live_data.items()):
        if slug in used or slug in skip:
            continue
        if info.get("status") != 200:
            continue
        if not info.get("facebook") and not info.get("instagram"):
            continue
        live_only.append(
            {
                "slug": slug,
                "title": info.get("title") or "",
                "facebook": info.get("facebook") or "",
                "instagram": info.get("instagram") or "",
            }
        )

    # Sort: problems first, then name
    order = {"MISMATCH": 0, "MISSING": 1, "EXTRA": 2, "UNMAPPED": 3, "LIVE_FETCH_FAIL": 4, "MATCH": 5}
    report_rows.sort(key=lambda r: (order.get(r["status"], 9), r["name"].lower()))

    payload = {
        "scraped_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        "counts": counts,
        "sheet_rows": len(sheet),
        "live_scraped": len(live_data),
        "rows": report_rows,
        "live_only": live_only,
    }
    OUT.write_text(json.dumps(payload, indent=2), encoding="utf-8")

    lines = [
        "# Social link audit (live production)",
        "",
        f"Scraped at: {payload['scraped_at']}",
        "",
        "CSV Facebook URL + Instagram Profile URL vs live location homepage icons.",
        "",
        "## Summary",
        "",
    ]
    for k, v in counts.items():
        lines.append(f"- **{k}**: {v}")
    lines += [
        f"- **sheet_rows**: {len(sheet)}",
        f"- **live_scraped**: {len(live_data)}",
        "",
        "## Comparison table",
        "",
        "| SL | Status | Location | Website FB | Sheet FB | Website IG | Sheet IG |",
        "|---|---|---|---|---|---|---|",
    ]
    for i, r in enumerate(report_rows, 1):
        lines.append(
            f"| {i} | {r['status']} | {r['name']} | {r['live_fb']} | {r['sheet_fb']} "
            f"| {r['live_ig']} | {r['sheet_ig']} |"
        )

    if live_only:
        lines += [
            "",
            "## Live locations with socials but no matching sheet row",
            "",
            "| Website slug | Live title | Live FB | Live IG |",
            "|---|---|---|---|",
        ]
        for r in live_only:
            fb = r["facebook"] or "(none)"
            ig = r["instagram"] or "(none)"
            lines.append(f"| {r['slug']} | {r['title']} | {fb} | {ig} |")

    REPORT.write_text("\n".join(lines) + "\n", encoding="utf-8")
    print(json.dumps(counts, indent=2))
    print(f"Wrote {OUT}")
    print(f"Wrote {REPORT}")


if __name__ == "__main__":
    main()
