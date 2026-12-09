#!/usr/bin/env python3
"""
Fresh Places API pull for EVERY google-listings slug.

- Does NOT read theme review CSVs or wp_dte_reviews.
- Source: Google Places API (New) Place Details reviews only.
- Resolve Place IDs via: listing URL → Text Search (strict DTE) → Playwright Maps page.
- Keep 5-star reviews with text (Places returns ~5 sample reviews/place).
"""
from __future__ import annotations

import csv
import json
import os
import re
import time
from datetime import datetime, timezone
from pathlib import Path
from urllib.parse import unquote_plus, unquote

import requests
from dotenv import load_dotenv

ROOT = Path(__file__).resolve().parent
THEME = ROOT.parents[1]
LISTINGS = THEME / "clean_theme" / "inc" / "google-listings.php"
CACHE = ROOT / "place_id_cache.json"
OUT_CSV = THEME / "review" / "google_reviews_fresh_all.csv"
OUT_REPORT = THEME / "review" / "google_reviews_fresh_report.json"

SESSION = requests.Session()
SESSION.headers.update(
    {
        "User-Agent": (
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64) "
            "AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
        ),
        "Accept-Language": "en-US,en;q=0.9",
    }
)

_BROWSER = None
_PAGE = None


def load_env() -> str:
    load_dotenv(ROOT / ".env", override=True)
    key = (os.getenv("GOOGLE_PLACES_API_KEY") or "").strip()
    if not key:
        raise SystemExit("GOOGLE_PLACES_API_KEY missing in tools/gbp-reviews/.env")
    return key


def parse_listings() -> dict[str, str]:
    text = LISTINGS.read_text(encoding="utf-8")
    return dict(re.findall(r"'([a-z0-9-]+)'\s*=>\s*'([^']*)'", text))


def is_dte_name(name: str) -> bool:
    n = (name or "").lower()
    return "dog training elite" in n


def tokens(s: str) -> set[str]:
    stop = {
        "dog",
        "training",
        "elite",
        "the",
        "and",
        "of",
        "for",
        "a",
        "an",
        "in",
        "to",
        "facility",
        "county",
    }
    parts = re.findall(r"[a-z0-9]+", (s or "").lower())
    return {p for p in parts if len(p) > 2 and p not in stop}


def title_compatible(maps_title: str, place_name: str, slug: str) -> bool:
    """Reject obvious cross-market matches when we have a Maps title or slug hint."""
    if not is_dte_name(place_name):
        return False
    hint = tokens(maps_title) or tokens(slug.replace("-", " "))
    if not hint:
        return True
    name_toks = tokens(place_name)
    # Allow if any meaningful token overlaps, or place name is generic DTE-only.
    if not name_toks:
        return True
    if hint & name_toks:
        return True
    # Maps title exact-ish contained in place name or vice versa
    mt = re.sub(r"\s+", " ", (maps_title or "").lower()).strip()
    pn = re.sub(r"\s+", " ", (place_name or "").lower()).strip()
    if mt and (mt in pn or pn in mt):
        return True
    return False


def place_id_from_text(text: str) -> str:
    if not text:
        return ""
    m = re.search(r"place_id[=:]([A-Za-z0-9_-]+)", text)
    if m:
        return m.group(1)
    m = re.search(r"(ChIJ[A-Za-z0-9_-]{20,})", text)
    if m:
        return m.group(1)
    return ""


def maps_title_from_url(url: str) -> str:
    m = re.search(r"/maps/place/([^/@?]+)", url or "")
    if not m:
        return ""
    return unquote_plus(m.group(1)).replace("+", " ").strip()


def feature_id_from_url(url: str) -> str:
    m = re.search(r"(?:!1s|ftid=)(0x[0-9a-fA-F]+:0x[0-9a-fA-F]+)", url or "")
    return m.group(1) if m else ""


def kgmid_from_url(url: str) -> str:
    m = re.search(r"(?:kgmid=|/g/|16s%2Fg%2F|16s/g/)([11][a-zA-Z0-9_]+)", url or "")
    if m:
        g = m.group(1)
        return g if g.startswith("1") or g.startswith("/g/") else f"11{g}" if False else g
    m = re.search(r"/g/(1[a-zA-Z0-9_]+)", unquote(url or ""))
    return m.group(1) if m else ""


def resolve_short_url(url: str) -> str:
    try:
        r = SESSION.get(url, allow_redirects=True, timeout=30)
        return str(r.url or "")
    except Exception:
        return ""


def maps_lat_lng(url: str) -> tuple[float, float] | None:
    m = re.search(r"@(-?\d+\.\d+),(-?\d+\.\d+)", url or "")
    if not m:
        return None
    return float(m.group(1)), float(m.group(2))


def text_search(key: str, query: str, bias: tuple[float, float] | None = None) -> list[dict]:
    body: dict = {
        "textQuery": query,
        "maxResultCount": 8,
        "languageCode": "en",
        "regionCode": "US",
    }
    if bias:
        body["locationBias"] = {
            "circle": {
                "center": {"latitude": bias[0], "longitude": bias[1]},
                "radius": 50000.0,
            }
        }
    r = SESSION.post(
        "https://places.googleapis.com/v1/places:searchText",
        headers={
            "X-Goog-Api-Key": key,
            "X-Goog-FieldMask": "places.id,places.displayName,places.formattedAddress",
            "Content-Type": "application/json",
        },
        json=body,
        timeout=60,
    )
    if r.status_code >= 400:
        print(f"  search HTTP {r.status_code}: {r.text[:160]}")
        return []
    return r.json().get("places") or []


def pick_dte_place(
    places: list[dict], maps_title: str, slug: str
) -> tuple[str, str]:
    for p in places:
        name = ((p.get("displayName") or {}).get("text") or "").strip()
        pid = (p.get("id") or "").replace("places/", "")
        if pid and title_compatible(maps_title, name, slug):
            return pid, name
    return "", ""


def ensure_browser():
    global _BROWSER, _PAGE
    if _PAGE is not None:
        return _PAGE
    from playwright.sync_api import sync_playwright

    pw = sync_playwright().start()
    _BROWSER = pw.chromium.launch(headless=True)
    context = _BROWSER.new_context(
        locale="en-US",
        geolocation={"latitude": 39.5, "longitude": -98.35},
        permissions=["geolocation"],
        user_agent=(
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
            "(KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36"
        ),
    )
    _PAGE = context.new_page()
    # stash playwright for cleanup
    _PAGE._dte_pw = pw  # type: ignore[attr-defined]
    return _PAGE


def close_browser():
    global _BROWSER, _PAGE
    try:
        if _PAGE is not None:
            pw = getattr(_PAGE, "_dte_pw", None)
            _PAGE.context.close()
            if _BROWSER:
                _BROWSER.close()
            if pw:
                pw.stop()
    except Exception:
        pass
    _BROWSER = None
    _PAGE = None


def _extract_place_id_js() -> str:
    # Kept as a plain JS function body string — avoid Python escape hell.
    return r"""() => {
      const out = {placeId: '', title: '', href: location.href, stateLen: 0};
      const titleEl = document.querySelector('h1') || document.querySelector('[role="main"] h1');
      out.title = ((titleEl && titleEl.innerText) || '').trim();

      const collect = (text) => {
        if (!text) return '';
        let m = text.match(/placeid=([A-Za-z0-9_-]{20,})/i);
        if (m) return m[1];
        m = text.match(/placeid\\u003d([A-Za-z0-9_-]{20,})/i);
        if (m) return m[1];
        m = text.match(/ChIJ[A-Za-z0-9_-]{20,}/);
        if (m) return m[0];
        return '';
      };

      try {
        const s = JSON.stringify(window.APP_INITIALIZATION_STATE || null);
        out.stateLen = s.length;
        out.placeId = collect(s);
      } catch (e) {}

      if (!out.placeId) {
        out.placeId = collect(document.documentElement.innerHTML);
      }
      return out;
    }"""


def place_id_from_maps_page(url: str, title_hint: str = "") -> tuple[str, str]:
    """Open Maps/Search URL in Chromium; extract ChIJ from init state / review links."""
    if not url:
        return "", ""
    page = ensure_browser()
    try:
        page.goto(url, wait_until="domcontentloaded", timeout=60000)
        # Wait until init state exists or timeout.
        try:
            page.wait_for_function(
                "() => !!(window.APP_INITIALIZATION_STATE)",
                timeout=15000,
            )
        except Exception:
            pass
        page.wait_for_timeout(2000)
        data = page.evaluate(_extract_place_id_js())
        pid = (data or {}).get("placeId") or ""
        title = (data or {}).get("title") or title_hint or maps_title_from_url(url)
        if pid.startswith("ChIJ"):
            return pid, title
        page.wait_for_timeout(4000)
        data = page.evaluate(_extract_place_id_js())
        pid = (data or {}).get("placeId") or ""
        title = (data or {}).get("title") or title
        if pid.startswith("ChIJ"):
            return pid, title
        print(
            f"  playwright no ChIJ stateLen={(data or {}).get('stateLen')} "
            f"({(data or {}).get('href','')[:100]})"
        )
        return "", title
    except Exception as e:
        print(f"  playwright error: {e}")
        return "", title_hint


def maps_open_url(final_url: str, title_hint: str, bias: tuple[float, float] | None, fid: str) -> str:
    if "/maps/place/" in (final_url or "") or fid:
        return final_url
    if title_hint and bias:
        lat, lng = bias
        q = title_hint.replace(" ", "+")
        return f"https://www.google.com/maps/search/{q}/@{lat},{lng},12z"
    if title_hint:
        return f"https://www.google.com/maps/search/{title_hint.replace(' ', '+')}"
    return final_url


def resolve_place_id(key: str, slug: str, url: str, cache: dict[str, str]) -> tuple[str, str, str]:
    """Return (place_id, title, method)."""
    cached = cache.get(slug) or ""
    if cached.startswith("ChIJ"):
        return cached, cache.get(f"{slug}__title") or "", "cache"

    # Direct place_id in listing
    pid = place_id_from_text(url)
    if pid:
        return pid, "", "listing_place_id"

    final = url
    title_hint = maps_title_from_url(url)
    bias = maps_lat_lng(url)
    fid = feature_id_from_url(url)

    if any(h in url for h in ("share.google", "maps.app.goo.gl", "goo.gl/", "g.page/")):
        final = resolve_short_url(url) or url
        print(f"  short → {final[:120]}")
        pid = place_id_from_text(final)
        if pid:
            return pid, maps_title_from_url(final), "short_redirect_id"
        title_hint = maps_title_from_url(final) or title_hint
        bias = maps_lat_lng(final) or bias
        fid = feature_id_from_url(final) or fid
        # Search redirects often carry q= and kgmid=
        if not title_hint:
            mq = re.search(r"[?&]q=([^&]+)", final)
            if mq:
                title_hint = unquote_plus(mq.group(1)).replace("+", " ").strip()

    # Exact title from Maps URL / Text Search
    queries: list[str] = []
    if title_hint:
        queries.append(title_hint)
        if is_dte_name(title_hint):
            queries.append(f'"{title_hint}"')
    queries.append(f'Dog Training Elite {slug.replace("-", " ")}')
    queries.append(f'"Dog Training Elite" {slug.replace("-", " ")}')

    seen_q = set()
    for q in queries:
        q = q.strip()
        if not q or q in seen_q:
            continue
        seen_q.add(q)
        places = text_search(key, q, bias)
        time.sleep(0.1)
        pid, name = pick_dte_place(places, title_hint or slug.replace("-", " "), slug)
        if pid:
            return pid, name, f"text:{q}"
        print(f"  no DTE match for '{q}' ({len(places)} hits) bias={bias}")

    # Playwright fallback — required for many franchise listings missing from Text Search
    open_url = maps_open_url(final, title_hint, bias, fid)
    # Plain google.com/search listings rarely expose ChIJ — force a Maps search query.
    if "google.com/search" in (open_url or "") or not open_url:
        q = title_hint or f"Dog Training Elite {slug.replace('-', ' ')}"
        open_url = f"https://www.google.com/maps/search/{q.replace(' ', '+')}"
    print(f"  playwright → {open_url[:120]}")
    pid, title = place_id_from_maps_page(open_url, title_hint)
    if pid:
        return pid, title or title_hint, "playwright_maps"

    # Last resort: Maps search by slug/city name
    q = title_hint if is_dte_name(title_hint or "") else f"Dog Training Elite {slug.replace('-', ' ')}"
    maps_q = f"https://www.google.com/maps/search/{q.replace(' ', '+')}"
    if maps_q != open_url:
        print(f"  playwright maps-search → {maps_q[:120]}")
        pid, title = place_id_from_maps_page(maps_q, q)
        if pid:
            return pid, title or q, "playwright_maps_search"

    return "", title_hint, "miss"


def fetch_five_star(key: str, place_id: str) -> tuple[list[dict], str, float | None, int | None]:
    pid = place_id.replace("places/", "")
    r = SESSION.get(
        f"https://places.googleapis.com/v1/places/{pid}",
        headers={
            "X-Goog-Api-Key": key,
            "X-Goog-FieldMask": "id,displayName,rating,userRatingCount,reviews",
        },
        timeout=60,
    )
    if r.status_code >= 400:
        return [], "", None, None
    data = r.json()
    title = ((data.get("displayName") or {}).get("text") or "").strip()
    if title and not is_dte_name(title):
        return [], title, data.get("rating"), data.get("userRatingCount")

    picked: list[dict] = []
    seen = set()
    for rev in data.get("reviews") or []:
        if int(rev.get("rating") or 0) != 5:
            continue
        text = ((rev.get("text") or {}).get("text") or "").strip()
        if not text:
            continue
        author = ((rev.get("authorAttribution") or {}).get("displayName") or "Google user").strip()
        if author.lower() in seen:
            continue
        seen.add(author.lower())
        created = rev.get("publishTime") or ""
        try:
            dt = datetime.fromisoformat(created.replace("Z", "+00:00")).astimezone(timezone.utc)
            date = dt.strftime("%Y-%m-%d %H:%M:%S")
        except Exception:
            date = datetime.now(timezone.utc).strftime("%Y-%m-%d %H:%M:%S")
        picked.append({"author": author, "rating": 5, "date": date, "body": text})
    return picked, title, data.get("rating"), data.get("userRatingCount")


def main() -> None:
    key = load_env()
    listings = parse_listings()
    cache: dict[str, str] = {}

    by_url: dict[str, list[str]] = {}
    for slug, url in sorted(listings.items()):
        by_url.setdefault((url or "").strip(), []).append(slug)

    rows: list[dict] = []
    report = {
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "source": "places_api_new_fresh_strict_dte_playwright",
        "note": (
            "Only places named Dog Training Elite*. Place Details max ~5 reviews; "
            "5-star filter applied. Place IDs from listing/Text Search/Playwright Maps. "
            "Not from local CSVs."
        ),
        "locations": {},
        "summary": {},
    }

    ok = miss = empty_listing = rejected = 0
    try:
        for url, slugs in by_url.items():
            primary = slugs[0]
            print(f"\n== {primary} (+{len(slugs)-1}) ==")
            base = {
                "slugs": slugs,
                "listing_url": url,
                "place_id": "",
                "place_title": "",
                "five_star_count": 0,
                "status": "",
                "method": "",
            }

            if not url:
                empty_listing += 1
                base["status"] = "empty_listing"
                for slug in slugs:
                    report["locations"][slug] = {**base, "slugs": [slug]}
                print("  empty listing")
                continue

            pid, title_hint, method = resolve_place_id(key, primary, url, cache)
            base["method"] = method
            if not pid:
                miss += 1
                base["status"] = "place_id_not_found"
                base["place_title"] = title_hint
                for slug in slugs:
                    report["locations"][slug] = {**base, "slugs": [slug]}
                print("  MISS")
                continue

            reviews, title, rating, count = fetch_five_star(key, pid)
            time.sleep(0.1)
            base["place_id"] = pid
            base["place_title"] = title or title_hint
            base["five_star_count"] = len(reviews)

            if title and not is_dte_name(title):
                rejected += 1
                base["status"] = "rejected_not_dte"
                for slug in slugs:
                    report["locations"][slug] = {**base, "slugs": [slug]}
                print(f"  REJECT not DTE: {title}")
                continue

            if not title and not reviews:
                miss += 1
                base["status"] = "details_failed"
                for slug in slugs:
                    report["locations"][slug] = {**base, "slugs": [slug]}
                print("  details failed")
                continue

            # Extra geo sanity when Maps title is known
            if title_hint and is_dte_name(title_hint) and title and not title_compatible(
                title_hint, title, primary
            ):
                rejected += 1
                base["status"] = "rejected_geo_mismatch"
                for slug in slugs:
                    report["locations"][slug] = {**base, "slugs": [slug]}
                print(f"  REJECT geo mismatch: maps='{title_hint}' place='{title}'")
                continue

            ok += 1
            base["status"] = "ok" if reviews else "ok_no_five_star_in_api_sample"
            print(f"  OK {title} [{pid}] five-star={len(reviews)} via {method}")

            for slug in slugs:
                cache[slug] = pid
                cache[f"{slug}__title"] = title or title_hint
                report["locations"][slug] = {**base, "slugs": [slug]}
                for rev in reviews:
                    rows.append(
                        {
                            "author": rev["author"],
                            "rating": 5,
                            "date": rev["date"],
                            "body": rev["body"],
                            "seen_on_page": f"/{slug}",
                            "place_id": pid,
                            "place_title": title,
                            "place_rating": rating if rating is not None else "",
                            "place_rating_count": count if count is not None else "",
                        }
                    )

            CACHE.write_text(json.dumps(cache, indent=2, sort_keys=True), encoding="utf-8")
    finally:
        close_browser()

    OUT_CSV.parent.mkdir(parents=True, exist_ok=True)
    with OUT_CSV.open("w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(
            f,
            fieldnames=[
                "author",
                "rating",
                "date",
                "body",
                "seen_on_page",
                "place_id",
                "place_title",
                "place_rating",
                "place_rating_count",
            ],
        )
        w.writeheader()
        w.writerows(rows)

    studios = {r["place_id"] for r in rows}
    report["summary"] = {
        "listing_groups": len(by_url),
        "slug_count": len(listings),
        "resolved_ok": ok,
        "place_id_miss": miss,
        "empty_listing": empty_listing,
        "rejected_not_dte": rejected,
        "unique_dte_place_ids": len(studios),
        "review_rows": len(rows),
        "csv": str(OUT_CSV),
        "report": str(OUT_REPORT),
    }
    OUT_REPORT.write_text(json.dumps(report, indent=2), encoding="utf-8")
    print("\nDONE")
    print(json.dumps(report["summary"], indent=2))


if __name__ == "__main__":
    main()
