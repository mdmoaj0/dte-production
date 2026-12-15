#!/usr/bin/env python3
"""Probe why undone redirects still 200 — cache vs PHP miss."""
from __future__ import annotations

from urllib.error import HTTPError
from urllib.request import Request, build_opener, HTTPRedirectHandler, urlopen

BASE = "https://www.dogtrainingelite.com"


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):  # noqa: ANN001
        return None


OPENER = build_opener(NoRedirect)


def hop(url: str) -> dict:
    req = Request(
        url,
        headers={
            "User-Agent": "Mozilla/5.0 DTE-Redirect-Debug",
            "Cache-Control": "no-cache",
            "Pragma": "no-cache",
        },
    )
    try:
        with OPENER.open(req, timeout=35) as resp:
            headers = {k.lower(): v for k, v in resp.headers.items()}
            return {
                "code": int(resp.status),
                "location": "",
                "x-cache": headers.get("x-cache") or headers.get("x-nitro-cache") or "",
                "cf-cache": headers.get("cf-cache-status") or "",
                "server": headers.get("server") or "",
                "cache-control": headers.get("cache-control") or "",
            }
    except HTTPError as e:
        headers = {k.lower(): v for k, v in (e.headers.items() if e.headers else [])}
        return {
            "code": int(e.code),
            "location": (e.headers.get("Location") if e.headers else "") or "",
            "x-cache": headers.get("x-cache") or headers.get("x-nitro-cache") or "",
            "cf-cache": headers.get("cf-cache-status") or "",
            "server": headers.get("server") or "",
            "cache-control": headers.get("cache-control") or "",
        }


def main() -> None:
    samples = [
        "/montgomery-county",
        "/montgomery-county/pricing",
        "/denver/pricing",
        "/denver/contact",
        "/albuquerque/blog?post=fear-aggression",
        "/chicago/blog?post=puppy-training-class",
        "/franchise",  # known PASS control
        "/myrtle-beach",  # known PASS control
    ]
    for path in samples:
        for label, url in (
            ("normal", BASE + path),
            ("bust", BASE + path + ("&" if "?" in path else "?") + "dte_redir_test=1"),
        ):
            r = hop(url)
            print(
                f"{label:6} {path[:60]:60} code={r['code']} loc={r['location'][:70]} "
                f"xcache={r['x-cache'][:40]} cf={r['cf-cache']} cc={r['cache-control'][:50]}"
            )
        print("---")


if __name__ == "__main__":
    main()
