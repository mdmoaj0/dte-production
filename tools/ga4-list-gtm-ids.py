#!/usr/bin/env python3
"""List G- stream IDs and linked Google-tag GTM- IDs for every DTE property.

GA Admin API dataStreams does not return GTM IDs. The public gtag.js for a
G- ID includes the linked Google tag (GTM-XXXX). Real GTM *containers*
need Tag Manager API scope tagmanager.readonly (this script tries it).

Auth: GA_ACCESS_TOKEN (analytics.readonly or analytics.edit).
"""

from __future__ import annotations

import json
import os
import re
import ssl
import sys
import time
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from pathlib import Path

ADMIN = "https://analyticsadmin.googleapis.com/v1beta"
GTM_API = "https://tagmanager.googleapis.com/tagmanager/v2"
JSON_PATH = Path(__file__).resolve().parents[1] / "inc" / "analytics-locations.json"
GTM_RE = re.compile(r"GTM-[A-Z0-9]+")


def token() -> str:
    tok = os.environ.get("GA_ACCESS_TOKEN", "").strip()
    if not tok:
        sys.exit("Set GA_ACCESS_TOKEN")
    return tok


def api_get(url: str, tok: str, timeout: int = 45) -> tuple[int, dict | None]:
    req = urllib.request.Request(url, headers={"Authorization": "Bearer " + tok})
    ctx = ssl.create_default_context()
    try:
        with urllib.request.urlopen(req, context=ctx, timeout=timeout) as res:
            raw = res.read().decode("utf-8")
            return res.status, json.loads(raw) if raw else {}
    except urllib.error.HTTPError as err:
        raw = err.read().decode("utf-8", errors="replace")
        try:
            parsed = json.loads(raw) if raw else {}
        except json.JSONDecodeError:
            parsed = {"error": {"message": raw}}
        return err.code, parsed
    except (TimeoutError, ConnectionResetError, urllib.error.URLError) as err:
        return 599, {"error": {"message": str(err)}}


def properties(config: dict) -> list[tuple[str, str, str]]:
    rows: list[tuple[str, str, str]] = []
    corp = config.get("corporate") or {}
    pid = str(corp.get("property_id") or "")
    if pid:
        rows.append(("corporate", str(corp.get("property_name") or "DTE Website"), pid))
    for slug, row in (config.get("locations") or {}).items():
        if not isinstance(row, dict):
            continue
        pid = str(row.get("property_id") or "")
        if pid:
            rows.append((str(slug), str(row.get("name") or slug), pid))
    return rows


def list_streams(tok: str, pid: str) -> list[dict]:
    last = "HTTP ?"
    for attempt in range(4):
        try:
            status, payload = api_get(f"{ADMIN}/properties/{pid}/dataStreams", tok)
        except Exception as err:  # noqa: BLE001
            last = str(err)
            time.sleep(1 + attempt)
            continue
        if status in (429, 500, 502, 503):
            last = f"HTTP {status}"
            time.sleep(1 + attempt)
            continue
        if status != 200 or not isinstance(payload, dict):
            return [{"error": f"HTTP {status}"}]
        return payload.get("dataStreams") or []
    return [{"error": last}]


def google_tags_for_measurement(gid: str) -> list[str]:
    if not gid.startswith("G-"):
        return []
    url = "https://www.googletagmanager.com/gtag/js?id=" + gid
    ctx = ssl.create_default_context()
    last_err = ""
    for attempt in range(3):
        req = urllib.request.Request(
            url,
            headers={"User-Agent": "dte-gtm-list/1", "Range": "bytes=0-65535"},
        )
        try:
            with urllib.request.urlopen(req, context=ctx, timeout=20) as res:
                body = res.read(65536).decode("utf-8", errors="replace")
            ids = sorted(set(GTM_RE.findall(body)))
            return ids
        except Exception as err:  # noqa: BLE001
            last_err = str(err)
            time.sleep(1 + attempt)
    return [f"ERR:{last_err}"]


def list_gtm_containers(tok: str, account_id: str) -> tuple[str, list[dict]]:
    status, payload = api_get(f"{GTM_API}/accounts/{account_id}/containers", tok)
    if status != 200:
        msg = payload
        if isinstance(payload, dict):
            msg = (payload.get("error") or {}).get("message") or payload
        return f"HTTP {status}: {msg}", []
    return "ok", payload.get("container") or [] if isinstance(payload, dict) else []


def main() -> int:
    tok = token()
    config = json.loads(JSON_PATH.read_text(encoding="utf-8"))
    props = properties(config)
    gtm_account = str((config.get("corporate") or {}).get("gtm_account_id") or "6322554634")

    print(f"Properties: {len(props)}", flush=True)
    print("Trying Tag Manager API (account %s)..." % gtm_account, flush=True)
    try:
        gtm_status, containers = list_gtm_containers(tok, gtm_account)
    except Exception as err:  # noqa: BLE001
        gtm_status, containers = f"failed: {err}", []
    print("Tag Manager:", gtm_status, flush=True)
    if containers:
        print()
        print("GTM CONTAINERS")
        for c in containers:
            print(
                "\t".join(
                    [
                        str(c.get("publicId") or ""),
                        str(c.get("name") or ""),
                        str(c.get("containerId") or ""),
                        ",".join(c.get("usageContext") or []),
                    ]
                )
            )
        print(flush=True)

    print("Listing GA4 web streams...", flush=True)
    rows: list[dict] = []

    def work_streams(item: tuple[str, str, str]) -> dict:
        slug, name, pid = item
        streams = list_streams(tok, pid)
        out_streams = []
        for stream in streams:
            if "error" in stream:
                out_streams.append(stream)
                continue
            web = stream.get("webStreamData") or {}
            out_streams.append(
                {
                    "stream_name": stream.get("displayName") or "",
                    "stream_url": web.get("defaultUri") or "",
                    "measurement_id": str(web.get("measurementId") or ""),
                    "google_tags": [],
                }
            )
        return {"slug": slug, "name": name, "property_id": pid, "streams": out_streams}

    with ThreadPoolExecutor(max_workers=8) as pool:
        futs = [pool.submit(work_streams, item) for item in props]
        done = 0
        for fut in as_completed(futs):
            row = fut.result()
            rows.append(row)
            done += 1
            if done % 10 == 0 or done == len(props):
                print(f"  streams {done}/{len(props)}", flush=True)

    gids = []
    seen = set()
    for row in rows:
        for s in row["streams"]:
            gid = s.get("measurement_id") or ""
            if gid.startswith("G-") and gid not in seen:
                seen.add(gid)
                gids.append(gid)

    print(f"Resolving Google tags for {len(gids)} measurement IDs...", flush=True)
    tag_map: dict[str, list[str]] = {}

    def work_tag(gid: str) -> tuple[str, list[str]]:
        return gid, google_tags_for_measurement(gid)

    with ThreadPoolExecutor(max_workers=4) as pool:
        futs = [pool.submit(work_tag, gid) for gid in gids]
        done = 0
        for fut in as_completed(futs):
            gid, tags = fut.result()
            tag_map[gid] = tags
            done += 1
            print(f"  tag {done}/{len(gids)} {gid} {','.join(tags) or '-'}", flush=True)

    for row in rows:
        for s in row["streams"]:
            s["google_tags"] = tag_map.get(s.get("measurement_id") or "", [])

    rows.sort(key=lambda r: r["slug"])
    print(flush=True)
    print("slug\tname\tproperty_id\tG-\tgoogle_tag_GTM\tstream")
    for row in rows:
        if not row["streams"]:
            print(f"{row['slug']}\t{row['name']}\t{row['property_id']}\t\t\tNO STREAM")
            continue
        for s in row["streams"]:
            if "error" in s:
                print(f"{row['slug']}\t{row['name']}\t{row['property_id']}\t\t\t{s['error']}")
                continue
            print(
                "\t".join(
                    [
                        row["slug"],
                        row["name"],
                        row["property_id"],
                        s.get("measurement_id") or "",
                        ",".join(s.get("google_tags") or []),
                        f"{s.get('stream_name') or ''} {s.get('stream_url') or ''}".strip(),
                    ]
                )
            )
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
