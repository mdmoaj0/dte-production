#!/usr/bin/env python3
"""Create GA4 key events on every DTE Elite Edge property via Admin API.

Default events (tracker list still missing on properties):
  phone_click
  phone_call

Does not set a $1 default value. Counting method: ONCE_PER_EVENT.
Skips an event if it already exists on that property.

Auth (pick one):
  set GA_ACCESS_TOKEN=<oauth token with analytics.edit>
  or: gcloud auth login  then  gcloud auth print-access-token

Usage:
  python tools/ga4-create-key-events.py
  python tools/ga4-create-key-events.py --apply
  python tools/ga4-create-key-events.py --apply --events phone_click,phone_call
"""

from __future__ import annotations

import argparse
import json
import os
import ssl
import subprocess
import sys
import time
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from http.client import RemoteDisconnected
from pathlib import Path

API = "https://analyticsadmin.googleapis.com/v1beta"
# Remaining events to register on every sheet property (Admin API = key events).
DEFAULT_EVENTS = [
    "location_selected",
    "phone_click",
    "phone_call",
]
JSON_PATH = Path(__file__).resolve().parents[1] / "inc" / "analytics-locations.json"
IDS_PATH = Path(__file__).resolve().parent / "ga4-property-ids.txt"


def access_token() -> str:
    env = os.environ.get("GA_ACCESS_TOKEN", "").strip()
    if env:
        return env
    try:
        out = subprocess.check_output(
            ["gcloud", "auth", "print-access-token"],
            stderr=subprocess.STDOUT,
            text=True,
            timeout=30,
        )
        token = out.strip()
        if token and not token.lower().startswith("error"):
            return token
    except (OSError, subprocess.CalledProcessError, subprocess.TimeoutExpired):
        pass
    sys.exit(
        "No access token. Run: gcloud auth login\n"
        "Then: gcloud auth print-access-token\n"
        "Or set GA_ACCESS_TOKEN to an OAuth token with scope "
        "https://www.googleapis.com/auth/analytics.edit"
    )


def api_json(method: str, url: str, token: str, body: dict | None = None) -> tuple[int, dict | list | None]:
    data = None if body is None else json.dumps(body).encode("utf-8")
    last_err: Exception | None = None
    for attempt in range(4):
        req = urllib.request.Request(
            url,
            data=data,
            method=method,
            headers={
                "Authorization": "Bearer " + token,
                "Content-Type": "application/json",
            },
        )
        ctx = ssl.create_default_context()
        try:
            with urllib.request.urlopen(req, context=ctx, timeout=45) as res:
                raw = res.read().decode("utf-8")
                return res.status, json.loads(raw) if raw else {}
        except urllib.error.HTTPError as err:
            raw = err.read().decode("utf-8", errors="replace")
            if err.code in (429, 500, 502, 503) and attempt < 3:
                time.sleep(2 * (attempt + 1))
                continue
            try:
                parsed = json.loads(raw) if raw else {}
            except json.JSONDecodeError:
                parsed = {"error": {"message": raw}}
            return err.code, parsed
        except (urllib.error.URLError, RemoteDisconnected, TimeoutError, ConnectionResetError) as err:
            last_err = err
            time.sleep(2 * (attempt + 1))
    raise RuntimeError(f"{method} {url} failed after retries: {last_err}")


def property_ids(config: dict) -> list[tuple[str, str]]:
    by_id: dict[str, str] = {}
    corp = config.get("corporate") or {}
    cid = str(corp.get("property_id") or "").strip()
    if cid.isdigit():
        by_id[cid] = "corporate / DTE Website"
    for slug, loc in (config.get("locations") or {}).items():
        if not isinstance(loc, dict):
            continue
        pid = str(loc.get("property_id") or "").strip()
        if pid.isdigit():
            name = str(loc.get("name") or slug)
            by_id[pid] = f"{slug} / {name}"
    ordered: list[tuple[str, str]] = []
    seen: set[str] = set()
    if IDS_PATH.is_file():
        for line in IDS_PATH.read_text(encoding="utf-8").splitlines():
            pid = line.strip()
            if not pid.isdigit() or pid in seen:
                continue
            seen.add(pid)
            ordered.append((by_id.get(pid, pid), pid))
    if cid.isdigit() and cid not in seen:
        ordered.insert(0, (by_id.get(cid, "corporate / DTE Website"), cid))
        seen.add(cid)
    for pid, label in by_id.items():
        if pid not in seen:
            ordered.append((label, pid))
            seen.add(pid)
    return ordered


def list_key_events(token: str, property_id: str) -> set[str]:
    names: set[str] = set()
    page = ""
    while True:
        url = f"{API}/properties/{property_id}/keyEvents?pageSize=200"
        if page:
            url += "&pageToken=" + urllib.request.quote(page)
        status, payload = api_json("GET", url, token)
        if status == 401:
            sys.exit("Token rejected (401). Re-auth with analytics.edit on Elite Edge Microsites.")
        if status != 200 or not isinstance(payload, dict):
            raise RuntimeError(f"list keyEvents {property_id} HTTP {status}: {payload}")
        for item in payload.get("keyEvents") or []:
            names.add(str(item.get("eventName") or ""))
        page = str(payload.get("nextPageToken") or "")
        if not page:
            break
    return names


def create_key_event(token: str, property_id: str, event_name: str) -> tuple[int, dict | list | None]:
    url = f"{API}/properties/{property_id}/keyEvents"
    body = {
        "eventName": event_name,
        "countingMethod": "ONCE_PER_EVENT",
    }
    status, payload = api_json("POST", url, token, body)
    if status == 429:
        time.sleep(2)
        status, payload = api_json("POST", url, token, body)
    return status, payload


def process_property(
    token: str,
    label: str,
    pid: str,
    events: list[str],
    apply: bool,
    index: int,
    total: int,
) -> tuple[int, int, int, list[str]]:
    created = skipped = failed = 0
    lines: list[str] = []
    try:
        existing = list_key_events(token, pid)
    except RuntimeError as err:
        lines.append(f"[{index}/{total}] FAIL list {label} ({pid}): {err}")
        return 0, 0, len(events), lines

    for event in events:
        if event in existing:
            lines.append(f"[{index}/{total}] skip {label} ({pid}) {event} (already a key event)")
            skipped += 1
            continue
        if not apply:
            lines.append(f"[{index}/{total}] dry-run {label} ({pid}) would create {event}")
            created += 1
            continue
        status, payload = create_key_event(token, pid, event)
        if status in (200, 201):
            lines.append(f"[{index}/{total}] created {label} ({pid}) {event}")
            created += 1
        elif status == 409:
            lines.append(f"[{index}/{total}] skip {label} ({pid}) {event} (409 exists)")
            skipped += 1
        else:
            msg = payload
            if isinstance(payload, dict):
                msg = (payload.get("error") or {}).get("message") or payload
            lines.append(f"[{index}/{total}] FAIL {label} ({pid}) {event} HTTP {status}: {msg}")
            failed += 1
    return created, skipped, failed, lines


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--apply", action="store_true", help="Create events. Default is dry-run.")
    parser.add_argument(
        "--events",
        default=",".join(DEFAULT_EVENTS),
        help="Comma-separated event names (default: location_selected,phone_click,phone_call)",
    )
    args = parser.parse_args()
    events = [e.strip() for e in args.events.split(",") if e.strip()]
    if not events:
        sys.exit("No event names.")

    config = json.loads(JSON_PATH.read_text(encoding="utf-8"))
    props = property_ids(config)
    print(f"Properties: {len(props)}", flush=True)
    print(f"Events: {', '.join(events)}", flush=True)
    print(f"Mode: {'APPLY' if args.apply else 'DRY-RUN'}", flush=True)
    print("Counting: ONCE_PER_EVENT. No $1 defaultValue.", flush=True)
    print(flush=True)

    print("Getting access token...", flush=True)
    token = access_token()
    print("Token OK. Calling Admin API (4 workers)...", flush=True)
    created = skipped = failed = 0
    total = len(props)

    with ThreadPoolExecutor(max_workers=4) as pool:
        futs = [
            pool.submit(process_property, token, label, pid, events, args.apply, i, total)
            for i, (label, pid) in enumerate(props, 1)
        ]
        for fut in as_completed(futs):
            c, s, f, lines = fut.result()
            created += c
            skipped += s
            failed += f
            for line in lines:
                print(line, flush=True)

    print(flush=True)
    print(f"created/would-create={created} skipped={skipped} failed={failed}", flush=True)
    if not args.apply:
        print("Re-run with --apply to create them.")
    return 1 if failed else 0


if __name__ == "__main__":
    raise SystemExit(main())
