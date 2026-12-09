#!/usr/bin/env python3
"""One-time OAuth login for Google Business Profile reviews sync."""
from __future__ import annotations

import json
from pathlib import Path

from dotenv import load_dotenv
from google_auth_oauthlib.flow import InstalledAppFlow
import os

ROOT = Path(__file__).resolve().parent
TOKEN = ROOT / "token.json"
SCOPES = ["https://www.googleapis.com/auth/business.manage"]


def main() -> None:
    load_dotenv(ROOT / ".env")
    client_id = os.getenv("GOOGLE_CLIENT_ID", "").strip()
    client_secret = os.getenv("GOOGLE_CLIENT_SECRET", "").strip()
    redirect = os.getenv("GOOGLE_REDIRECT_URI", "http://localhost:8765/").strip()
    if not client_id or not client_secret or client_secret == "replace_me":
        raise SystemExit(
            "Set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in tools/gbp-reviews/.env"
        )

    client_config = {
        "installed": {
            "client_id": client_id,
            "client_secret": client_secret,
            "auth_uri": "https://accounts.google.com/o/oauth2/auth",
            "token_uri": "https://oauth2.googleapis.com/token",
            "redirect_uris": [redirect, "http://localhost"],
        }
    }
    flow = InstalledAppFlow.from_client_config(client_config, SCOPES)
    creds = flow.run_local_server(port=8765, prompt="consent", access_type="offline")
    TOKEN.write_text(creds.to_json(), encoding="utf-8")
    print(f"Saved {TOKEN}")


if __name__ == "__main__":
    main()
