#!/usr/bin/env python3
"""List GBP accounts + locations after OAuth. Helps build location_map.json."""
from __future__ import annotations

import json
from pathlib import Path

import requests
from google.auth.transport.requests import Request
from google.oauth2.credentials import Credentials

ROOT = Path(__file__).resolve().parent
TOKEN = ROOT / "token.json"
OUT = ROOT / "locations_raw.json"


def creds() -> Credentials:
    if not TOKEN.is_file():
        raise SystemExit("Run oauth_login.py first")
    c = Credentials.from_authorized_user_file(str(TOKEN))
    if not c.valid:
        if c.expired and c.refresh_token:
            c.refresh(Request())
            TOKEN.write_text(c.to_json(), encoding="utf-8")
        else:
            raise SystemExit("Token invalid — re-run oauth_login.py")
    return c


def get_json(url: str, token: str, params: dict | None = None) -> dict:
    r = requests.get(
        url,
        headers={"Authorization": f"Bearer {token}"},
        params=params or {},
        timeout=60,
    )
    if r.status_code >= 400:
        raise SystemExit(f"{r.status_code} {url}\n{r.text[:800]}")
    return r.json() if r.text else {}


def main() -> None:
    c = creds()
    token = c.token
    accounts = get_json(
        "https://mybusinessaccountmanagement.googleapis.com/v1/accounts", token
    ).get("accounts", [])
    print(f"accounts: {len(accounts)}")
    all_locs = []
    for acc in accounts:
        name = acc.get("name", "")  # accounts/123
        print(f"- {name}  {acc.get('accountName') or acc.get('type')}")
        page = None
        while True:
            params = {"pageSize": 100, "readMask": "name,title,storefrontAddress,metadata"}
            if page:
                params["pageToken"] = page
            data = get_json(
                f"https://mybusinessbusinessinformation.googleapis.com/v1/{name}/locations",
                token,
                params,
            )
            locs = data.get("locations", [])
            for loc in locs:
                title = loc.get("title", "")
                loc_name = loc.get("name", "")  # locations/456 OR accounts/x/locations/y
                print(f"  {title}  [{loc_name}]")
                all_locs.append({"account": name, "location": loc_name, "title": title, "raw": loc})
            page = data.get("nextPageToken")
            if not page:
                break
    OUT.write_text(json.dumps({"accounts": accounts, "locations": all_locs}, indent=2), encoding="utf-8")
    print(f"wrote {OUT}")


if __name__ == "__main__":
    main()
