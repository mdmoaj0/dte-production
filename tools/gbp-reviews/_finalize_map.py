#!/usr/bin/env python3
import json
from collections import Counter
from pathlib import Path

ROOT = Path(__file__).resolve().parent
THEME = ROOT.parents[1]
cache = json.loads((ROOT / "place_id_cache.json").read_text(encoding="utf-8"))
report = json.loads((THEME / "review" / "google_reviews_fresh_report.json").read_text(encoding="utf-8"))

mapping = {"_comment": "slug → Places place_id from fresh sync (API/Playwright). Not from old review CSVs."}
for slug, loc in sorted(report["locations"].items()):
    pid = loc.get("place_id") or ""
    if pid.startswith("ChIJ"):
        mapping[slug] = pid

(ROOT / "location_map.json").write_text(json.dumps(mapping, indent=2), encoding="utf-8")

st = Counter(v["status"] for v in report["locations"].values())
ok_slugs = sum(1 for v in report["locations"].values() if v["status"].startswith("ok"))
empty = sum(1 for v in report["locations"].values() if v["status"] == "empty_listing")
places = {v["place_id"] for v in report["locations"].values() if (v.get("place_id") or "").startswith("ChIJ")}

report["summary"].update(
    {
        "slugs_ok": ok_slugs,
        "slugs_empty_listing": empty,
        "unique_place_ids_in_report": len(places),
        "status_counts": dict(st),
        "csv": str(THEME / "review" / "google_reviews_fresh_all.csv"),
    }
)
(THEME / "review" / "google_reviews_fresh_report.json").write_text(
    json.dumps(report, indent=2), encoding="utf-8"
)
print(json.dumps(report["summary"], indent=2))
print("location_map entries", len(mapping) - 1)
