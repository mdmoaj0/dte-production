#!/usr/bin/env python3
"""
Sync 5-star Google reviews into a DTE CSV (author,rating,date,body,seen_on_page).

Preferred path when you have GBP manager OAuth: My Business v4 reviews.list
Fallback path: Places API (New) Place Details reviews (max 5 per place).

Public WordPress pages never call Google — import the CSV into wp_dte_reviews.
"""
from __future__ import annotations

import argparse
import csv
import json
import os
import re
from datetime import datetime, timezone
from pathlib import Path

import requests
from dotenv import load_dotenv
from google.auth.transport.requests import Request
from google.oauth2.credentials import Credentials

ROOT = Path(__file__).resolve().parent
THEME = ROOT.parents[1]
TOKEN = ROOT / "token.json"
MAP_FILE = ROOT / "location_map.json"
STAR = {"ONE": 1, "TWO": 2, "THREE": 3, "FOUR": 4, "FIVE": 5}


def load_env() -> None:
    load_dotenv(ROOT / ".env")


def gbp_creds() -> Credentials | None:
    if not TOKEN.is_file():
        return None
    c = Credentials.from_authorized_user_file(str(TOKEN))
    if not c.valid:
        if c.expired and c.refresh_token:
            c.refresh(Request())
            TOKEN.write_text(c.to_json(), encoding="utf-8")
        else:
            return None
    return c


def parse_google_listings() -> dict[str, str]:
    text = (THEME / "clean_theme" / "inc" / "google-listings.php").read_text(encoding="utf-8")
    return dict(re.findall(r"'([a-z0-9-]+)'\s*=>\s*'([^']*)'", text))


def place_id_from_url(url: str) -> str:
    url = (url or "").strip()
    if not url:
        return ""
    m = re.search(r"place_id:([A-Za-z0-9_-]+)", url)
    if m:
        return m.group(1)
    m = re.search(r"!1s(0x[0-9a-f]+:0x[0-9a-f]+)", url, re.I)
    if m:
        return ""  # hex cid — needs Places resolve; skip for now
    m = re.search(r"/g/([0-9a-z_]+)", url, re.I)
    if m:
        return ""  # maps feature id
    return ""


def fetch_gbp_reviews(token: str, account_loc: str) -> list[dict]:
    """account_loc like accounts/123/locations/456"""
    out: list[dict] = []
    page = None
    while True:
        params = {"pageSize": 50, "orderBy": "rating desc"}
        if page:
            params["pageToken"] = page
        r = requests.get(
            f"https://mybusiness.googleapis.com/v4/{account_loc}/reviews",
            headers={"Authorization": f"Bearer {token}"},
            params=params,
            timeout=60,
        )
        if r.status_code >= 400:
            raise RuntimeError(f"GBP reviews {r.status_code}: {r.text[:500]}")
        data = r.json()
        for rev in data.get("reviews", []):
            rating = STAR.get(str(rev.get("starRating", "")), 0)
            if rating != 5:
                continue
            comment = (rev.get("comment") or "").strip()
            # Strip Google translated prefixes when present.
            if "(Translated by Google)" in comment:
                parts = comment.split("(Original)", 1)
                comment = parts[-1].strip() if len(parts) > 1 else comment
            if not comment:
                continue
            author = ((rev.get("reviewer") or {}).get("displayName") or "Google user").strip()
            created = rev.get("createTime") or rev.get("updateTime") or ""
            try:
                dt = datetime.fromisoformat(created.replace("Z", "+00:00")).astimezone(timezone.utc)
                date = dt.strftime("%Y-%m-%d %H:%M:%S")
            except Exception:
                date = datetime.now(timezone.utc).strftime("%Y-%m-%d %H:%M:%S")
            out.append(
                {
                    "author": author,
                    "rating": 5,
                    "date": date,
                    "body": comment,
                }
            )
        page = data.get("nextPageToken")
        if not page:
            break
    # Distinct authors, newest first, max 5.
    seen = set()
    picked = []
    for row in out:
        key = row["author"].lower()
        if key in seen:
            continue
        seen.add(key)
        picked.append(row)
        if len(picked) >= 5:
            break
    return picked


def fetch_places_reviews(api_key: str, place_id: str) -> list[dict]:
    url = f"https://places.googleapis.com/v1/places/{place_id}"
    r = requests.get(
        url,
        headers={
            "X-Goog-Api-Key": api_key,
            "X-Goog-FieldMask": "id,displayName,reviews",
        },
        timeout=60,
    )
    if r.status_code >= 400:
        raise RuntimeError(f"Places {place_id} {r.status_code}: {r.text[:400]}")
    data = r.json()
    picked = []
    seen = set()
    for rev in data.get("reviews") or []:
        rating = int(rev.get("rating") or 0)
        if rating != 5:
            continue
        text = ((rev.get("text") or {}).get("text") or "").strip()
        if not text:
            continue
        author = ((rev.get("authorAttribution") or {}).get("displayName") or "Google user").strip()
        key = author.lower()
        if key in seen:
            continue
        seen.add(key)
        created = rev.get("publishTime") or ""
        try:
            dt = datetime.fromisoformat(created.replace("Z", "+00:00")).astimezone(timezone.utc)
            date = dt.strftime("%Y-%m-%d %H:%M:%S")
        except Exception:
            date = datetime.now(timezone.utc).strftime("%Y-%m-%d %H:%M:%S")
        picked.append({"author": author, "rating": 5, "date": date, "body": text})
        if len(picked) >= 5:
            break
    return picked


def main() -> None:
    load_env()
    ap = argparse.ArgumentParser()
    ap.add_argument("--out", default=str(THEME / "review" / "gbp_sync.csv"))
    ap.add_argument("--dry-run", action="store_true")
    ap.add_argument("--source", choices=("auto", "gbp", "places"), default="auto")
    args = ap.parse_args()

    mapping = {}
    if MAP_FILE.is_file():
        mapping = json.loads(MAP_FILE.read_text(encoding="utf-8"))

    listings = parse_google_listings()
    slug_filter = {
        s.strip() for s in (os.getenv("DTE_SLUG_FILTER") or "").split(",") if s.strip()
    }

    rows: list[dict] = []
    c = gbp_creds()
    places_key = (os.getenv("GOOGLE_PLACES_API_KEY") or "").strip()

    # GBP path: location_map.json entries { "fort-lauderdale": "accounts/x/locations/y" }
    if args.source in ("auto", "gbp") and c and mapping:
        token = c.token
        for slug, loc in mapping.items():
            if slug_filter and slug not in slug_filter:
                continue
            if not loc or loc.startswith("http") or loc.startswith("ChIJ"):
                continue
            try:
                reviews = fetch_gbp_reviews(token, loc)
            except Exception as e:
                print(f"GBP fail {slug}: {e}")
                continue
            print(f"GBP {slug}: {len(reviews)} five-star")
            for rev in reviews:
                rows.append({**rev, "seen_on_page": f"/{slug}"})

    # Places path: place_id from google-listings or map value starting with ChIJ
    if args.source in ("auto", "places"):
        if not places_key and args.source == "places":
            raise SystemExit("Set GOOGLE_PLACES_API_KEY in .env")
        if places_key:
            # Deduplicate by place id → first slug wins, then alias copy.
            by_place: dict[str, list[str]] = {}
            for slug, url in listings.items():
                if slug_filter and slug not in slug_filter:
                    continue
                pid = ""
                if mapping.get(slug, "").startswith("ChIJ"):
                    pid = mapping[slug]
                else:
                    pid = place_id_from_url(url)
                if not pid:
                    continue
                by_place.setdefault(pid, []).append(slug)
            for pid, slugs in by_place.items():
                try:
                    reviews = fetch_places_reviews(places_key, pid)
                except Exception as e:
                    print(f"Places fail {pid}: {e}")
                    continue
                print(f"Places {pid}: {len(reviews)} five-star → {slugs[0]}")
                for slug in slugs:
                    for rev in reviews:
                        rows.append({**rev, "seen_on_page": f"/{slug}"})

    print(f"total rows: {len(rows)}")
    if args.dry_run:
        return

    out = Path(args.out)
    out.parent.mkdir(parents=True, exist_ok=True)
    with out.open("w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=["author", "rating", "date", "body", "seen_on_page"])
        w.writeheader()
        w.writerows(rows)
    print(f"wrote {out}")


if __name__ == "__main__":
    main()
