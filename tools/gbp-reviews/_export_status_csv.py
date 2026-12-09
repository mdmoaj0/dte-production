#!/usr/bin/env python3
import csv
import json
from collections import defaultdict
from pathlib import Path

THEME = Path(__file__).resolve().parents[2]
OUT = THEME / "review" / "google_reviews_fresh_status.csv"

rep = json.loads((THEME / "review" / "google_reviews_fresh_report.json").read_text(encoding="utf-8"))
rows_csv = list(
    csv.DictReader((THEME / "review" / "google_reviews_fresh_all.csv").open(encoding="utf-8"))
)

counts = {}
ratings = {}
for r in rows_csv:
    counts[r["place_id"]] = r.get("place_rating_count") or ""
    ratings[r["place_id"]] = r.get("place_rating") or ""

by_place = defaultdict(list)
partial = []
other = []
for slug, loc in sorted(rep["locations"].items()):
    st = loc.get("status") or ""
    title = loc.get("place_title") or ""
    pid = loc.get("place_id") or ""
    n = loc.get("five_star_count") or 0
    method = loc.get("method") or ""
    if st == "ok":
        by_place[(pid, title)].append((slug, n, method, st))
    elif st == "ok_no_five_star_in_api_sample":
        partial.append((slug, title, pid, method, st))
    else:
        other.append((slug, title, pid, method, st))

out_rows = []
for (pid, title), items in sorted(by_place.items(), key=lambda x: (x[0][1] or "").lower()):
    slugs = "|".join(s for s, _, _, _ in items)
    five = items[0][1]
    method = items[0][2]
    out_rows.append(
        {
            "status": "done",
            "place_title": title,
            "place_id": pid,
            "google_review_count": counts.get(pid, ""),
            "google_rating": ratings.get(pid, ""),
            "five_star_sample_count": five,
            "slug_count": len(items),
            "slugs": slugs,
            "method": method,
        }
    )

for slug, title, pid, method, st in partial:
    out_rows.append(
        {
            "status": "partial_no_5star_sample",
            "place_title": title,
            "place_id": pid,
            "google_review_count": counts.get(pid, ""),
            "google_rating": ratings.get(pid, ""),
            "five_star_sample_count": 0,
            "slug_count": 1,
            "slugs": slug,
            "method": method,
        }
    )

for slug, title, pid, method, st in other:
    out_rows.append(
        {
            "status": st or "not_done",
            "place_title": title,
            "place_id": pid,
            "google_review_count": "",
            "google_rating": "",
            "five_star_sample_count": 0,
            "slug_count": 1,
            "slugs": slug,
            "method": method,
        }
    )

with OUT.open("w", newline="", encoding="utf-8") as f:
    w = csv.DictWriter(
        f,
        fieldnames=[
            "status",
            "place_title",
            "place_id",
            "google_review_count",
            "google_rating",
            "five_star_sample_count",
            "slug_count",
            "slugs",
            "method",
        ],
    )
    w.writeheader()
    w.writerows(out_rows)

print(OUT)
print("rows", len(out_rows))
