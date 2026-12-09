#!/usr/bin/env python3
import csv
from pathlib import Path

rows = list(csv.DictReader(Path("tools/location-phones-import.csv").open(encoding="utf-8-sig")))
by = {r["slug"]: r for r in rows}
need = [
    "houston",
    "tampa",
    "boston",
    "chicago",
    "austin",
    "cleveland",
    "philadelphia",
    "orlando",
    "south-houston",
    "west-houston",
    "suncoast",
    "west-philadelphia",
    "north-orlando",
    "northeast-ohio",
    "chicagoland",
    "austintx",
    "southie",
    "greater-cleveland",
    "greater-philadelphia",
    "hillcountry",
    "north-east-houston",
    "orlando-fl",
    "chitown",
]
for s in need:
    if s in by:
        print(f"{s:28} YES {by[s]['phone']}")
    else:
        print(f"{s:28} MISSING")
