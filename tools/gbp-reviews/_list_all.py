#!/usr/bin/env python3
import csv
import json
from collections import defaultdict
from pathlib import Path

THEME = Path(__file__).resolve().parents[2]
rep = json.loads((THEME / "review" / "google_reviews_fresh_report.json").read_text(encoding="utf-8"))
rows = list(csv.DictReader((THEME / "review" / "google_reviews_fresh_all.csv").open(encoding="utf-8")))

counts = {}
ratings = {}
for r in rows:
    counts[r["place_id"]] = r.get("place_rating_count") or "?"
    ratings[r["place_id"]] = r.get("place_rating") or "?"

by_place = defaultdict(list)
partial = []
other = []
for slug, loc in sorted(rep["locations"].items()):
    st = loc.get("status") or ""
    title = loc.get("place_title") or ""
    pid = loc.get("place_id") or ""
    n = loc.get("five_star_count") or 0
    if st == "ok":
        by_place[(pid, title)].append((slug, n))
    elif st == "ok_no_five_star_in_api_sample":
        partial.append((slug, title, pid, counts.get(pid, "?"), ratings.get(pid, "?")))
    else:
        other.append((slug, st, title, pid))

print(f"DONE_MARKETS {len(by_place)}")
print(f"DONE_SLUGS {sum(len(v) for v in by_place.values())}")
for (pid, title), items in sorted(by_place.items(), key=lambda x: (x[0][1] or "").lower()):
    slugs = ", ".join(s for s, _ in items)
    five = items[0][1]
    print(
        f"{title} | google_reviews={counts.get(pid, '?')} | rating={ratings.get(pid, '?')} "
        f"| 5star_sample={five} | {slugs}"
    )

print(f"PARTIAL {len(partial)}")
for slug, title, pid, c, r in partial:
    print(f"{slug} | {title} | google_reviews={c} | rating={r} | no 5star text in API sample")

print(f"NOT_DONE {len(other)}")
for row in other:
    print(row)

print(f"TOTAL_SLUGS {len(rep['locations'])}")
print(f"CSV_ROWS {len(rows)}")
