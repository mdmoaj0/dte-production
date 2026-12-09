#!/usr/bin/env python3
"""Build tools/location-tracking-import.csv from analytics-locations.json + sheet G- map."""

from __future__ import annotations

import csv
import json
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
JSON_PATH = ROOT / "inc" / "analytics-locations.json"
TSV_PATH = Path(r"C:\Users\mdmoa\AppData\Local\Temp\dte-z-map.tsv")
OUT_PATH = ROOT / "tools" / "location-tracking-import.csv"
BLOCKED = {"GTM-W8Q93ZN5", "G-RVYGLQ3P87", "GTM-W5L6R523", "GTM-P59BWML", "G-Z0LBF0W6QT"}


def snippet(gid: str) -> str:
    return (
        f'<script async src="https://www.googletagmanager.com/gtag/js?id={gid}"></script>\n'
        "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}"
        f"gtag('js',new Date());gtag('config','{gid}');</script>"
    )


def load_tsv() -> dict[str, str]:
    by_pid: dict[str, str] = {}
    if not TSV_PATH.is_file():
        return by_pid
    for line in TSV_PATH.read_text(encoding="utf-8").splitlines()[1:]:
        parts = line.split("\t")
        if len(parts) < 4:
            continue
        pid = parts[2].strip()
        gid = parts[3].strip().upper()
        if pid and gid.startswith("G-"):
            by_pid[pid] = gid
    return by_pid


def main() -> None:
    data = json.loads(JSON_PATH.read_text(encoding="utf-8"))
    by_pid = load_tsv()
    rows = []
    for slug, row in (data.get("locations") or {}).items():
        if not isinstance(row, dict):
            continue
        pid = str(row.get("property_id") or "").strip()
        gid = str(row.get("measurement_id") or "").strip().upper()
        if not gid.startswith("G-"):
            gid = by_pid.get(pid, "")
        if gid in BLOCKED:
            gid = ""
        url = str(row.get("stream_url") or f"https://dogtrainingelite.com/{slug}").strip()
        rows.append(
            {
                "slug": slug,
                "url": url,
                "name": str(row.get("name") or slug),
                "measurement_id": gid,
                "tracking_scripts": snippet(gid) if gid else "",
            }
        )

    with OUT_PATH.open("w", encoding="utf-8", newline="") as handle:
        writer = csv.DictWriter(
            handle,
            fieldnames=["slug", "url", "name", "measurement_id", "tracking_scripts"],
            quoting=csv.QUOTE_MINIMAL,
            lineterminator="\n",
        )
        writer.writeheader()
        writer.writerows(rows)

    filled = sum(1 for row in rows if row["measurement_id"])
    empty = [row["slug"] for row in rows if not row["measurement_id"]]
    print(f"Wrote {OUT_PATH} ({filled} scripts, {len(empty)} empty: {', '.join(empty) or 'none'})")


if __name__ == "__main__":
    main()
