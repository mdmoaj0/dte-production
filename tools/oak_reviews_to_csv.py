"""Parse Oak location reviews markdown into extracted_reviews.csv columns."""

from __future__ import annotations

import csv
import shutil
import sys
from datetime import datetime
from pathlib import Path

ROOT = Path(r"d:\Klizos\laragon\www\wp-content\themes\dogtrainingelite")
SRC_DIR = ROOT / "tools" / "reviews_by_location"

HEAD_MONTHS = "Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec"

import re

HEAD = re.compile(
    rf"^\s*(?P<author>.+?)\s+(?P<mon>{HEAD_MONTHS})\.\s+"
    r"(?P<day>\d{1,2}),\s+(?P<year>\d{4})\s+-\s+google\s*$"
)
STOP = re.compile(r"^##\s+(Get Your Free Assessment|About )")


def parse_reviews(text: str, seen_on_page: str) -> list[dict[str, str]]:
    lines = text.splitlines()
    rows: list[dict[str, str]] = []
    i = 0
    while i < len(lines):
        m = HEAD.match(lines[i])
        if not m:
            i += 1
            continue
        author = m.group("author").strip()
        dt = datetime.strptime(
            f"{m.group('mon')} {m.group('day')} {m.group('year')}",
            "%b %d %Y",
        )
        i += 1
        body_lines: list[str] = []
        while i < len(lines) and not HEAD.match(lines[i]) and not STOP.match(lines[i]):
            body_lines.append(lines[i].strip())
            i += 1
        body = " ".join(x for x in body_lines if x).strip()
        if not author or not body:
            continue
        rows.append(
            {
                "author": author,
                "rating": "5",
                "date": dt.strftime("%Y-%m-%d 12:00:00"),
                "body": body,
                "seen_on_page": seen_on_page,
            }
        )
    return rows


def write_csv(path: Path, rows: list[dict[str, str]]) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    with path.open("w", encoding="utf-8", newline="") as handle:
        writer = csv.DictWriter(
            handle,
            fieldnames=["author", "rating", "date", "body", "seen_on_page"],
        )
        writer.writeheader()
        writer.writerows(rows)


def main() -> None:
    slug = sys.argv[1] if len(sys.argv) > 1 else "austin"
    src = SRC_DIR / f"{slug}_oak.md"
    if not src.exists():
        raise SystemExit(f"Missing source: {src}")
    rows = parse_reviews(src.read_text(encoding="utf-8"), f"/{slug}")
    out_clean = ROOT / "clean_theme" / f"extracted_reviews_{slug}.csv"
    out_root = ROOT / f"extracted_reviews_{slug}.csv"
    out_loc = SRC_DIR / f"{slug}.csv"
    write_csv(out_clean, rows)
    shutil.copyfile(out_clean, out_root)
    shutil.copyfile(out_clean, out_loc)
    print(f"{len(rows)} reviews -> {out_clean}")
    if rows:
        print(f"first {rows[0]['author']} {rows[0]['date']}")
        print(f"last {rows[-1]['author']} {rows[-1]['date']}")


if __name__ == "__main__":
    main()
