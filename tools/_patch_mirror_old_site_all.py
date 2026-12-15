#!/usr/bin/env python3
"""Replace selective Alex redirects with full Old Site sheet map in mirror.php."""
from __future__ import annotations

import re
from pathlib import Path

FUNCS = Path("clean_theme/tools/_old_site_sheet_redirects.php").read_text(encoding="utf-8")


def patch(path: Path) -> None:
    text = path.read_text(encoding="utf-8")

    # Trim Alex block from dte_exact_redirects (everything after +dogtrainingeliteinc until function end)
    marker = "        '/+dogtrainingeliteinc' => '/',"
    idx = text.find(marker)
    if idx < 0:
        raise SystemExit(f"marker missing in {path}")

    # Find closing of dte_exact_redirects after marker
    end_m = re.search(r"\n    \);\n\}\n\n/\*\*", text[idx:])
    if not end_m:
        raise SystemExit(f"exact close missing in {path}")
    end = idx + end_m.start()

    head = text[: idx + len(marker)]
    # Drop alex port-charlotte comment if present earlier
    head = head.replace(
        "        // Alex Old Site map: /port-charlotte → /sarasota (not the city page).\n",
        "",
    )
    rest = text[end:]  # starts with \n    );\n}\n\n/**

    # Insert sheet functions after exact redirects close
    inserted = "\n    );\n}\n\n" + FUNCS + "\n"
    # rest still has ); } — strip once
    rest = re.sub(r"^\s*\);\s*\}\s*", "", rest, count=1)
    text = head + inserted + rest

    # Wire path resolve — sheet map first
    if "dte_old_site_sheet_redirects()" not in text:
        needle = "    $old_paths = dte_old_path_redirects();"
        inject = (
            "    $sheet = dte_old_site_sheet_redirects();\n"
            "    if (isset($sheet[$incoming])) {\n"
            "        return $sheet[$incoming] === $incoming ? '' : $sheet[$incoming];\n"
            "    }\n"
            "    if (isset($sheet[$clean])) {\n"
            "        return $sheet[$clean] === $incoming ? '' : $sheet[$clean];\n"
            "    }\n"
            "\n"
            "    $old_paths = dte_old_path_redirects();"
        )
        if needle not in text:
            raise SystemExit(f"resolve needle missing in {path}")
        text = text.replace(needle, inject, 1)

    # Wire query lookup
    old_q = "    $map = dte_old_query_redirects();\n    return isset($map[$key]) ? $map[$key] : '';"
    new_q = (
        "    $map = dte_old_query_redirects();\n"
        "    if (isset($map[$key])) {\n"
        "        return $map[$key];\n"
        "    }\n"
        "    $sheet_q = dte_old_site_sheet_query_redirects();\n"
        "    return isset($sheet_q[$key]) ? $sheet_q[$key] : '';"
    )
    if "dte_old_site_sheet_query_redirects()" not in text.split("function dte_old_query_redirect(")[1][:800]:
        if old_q not in text:
            raise SystemExit(f"query needle missing in {path}")
        text = text.replace(old_q, new_q, 1)

    path.write_text(text, encoding="utf-8")
    print(f"patched {path} ({len(text)} bytes)")


def main() -> None:
    patch(Path("clean_theme/inc/mirror.php"))
    patch(Path("inc/mirror.php"))


if __name__ == "__main__":
    main()
