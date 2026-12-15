#!/usr/bin/env python3
"""Replace wrong full Old Site map with Main+Old (Alex) migration redirects."""
from __future__ import annotations

import re
from pathlib import Path

GEN = Path("clean_theme/tools/_migration_redirects_generated.php").read_text(encoding="utf-8")
# Strip opening php tag from generated file — functions only
GEN_FUNCS = re.sub(r"^<\?php\s*", "", GEN).strip() + "\n"


def patch(path: Path) -> None:
    text = path.read_text(encoding="utf-8")

    # Remove previous old-site sheet functions if present
    text = re.sub(
        r"\n/\*\*\n \* Old Site Redirect Map \(sheet\):.*?\nfunction dte_old_site_sheet_redirects\(\) \{.*?\n\}\n",
        "\n",
        text,
        count=1,
        flags=re.S,
    )
    text = re.sub(
        r"\n/\*\*\n \* Old Site Redirect Map query-string rows.*?\nfunction dte_old_site_sheet_query_redirects\(\) \{.*?\n\}\n",
        "\n",
        text,
        count=1,
        flags=re.S,
    )
    # Also remove if comment style differs
    text = re.sub(
        r"\nfunction dte_old_site_sheet_redirects\(\) \{.*?\n\}\n",
        "\n",
        text,
        count=1,
        flags=re.S,
    )
    text = re.sub(
        r"\nfunction dte_old_site_sheet_query_redirects\(\) \{.*?\n\}\n",
        "\n",
        text,
        count=1,
        flags=re.S,
    )

    # Remove migration funcs if re-running
    text = re.sub(
        r"\n/\*\*\n \* Generated from SEO migration workbook.*?\nfunction dte_migration_sheet_redirects\(\) \{.*?\n\}\n",
        "\n",
        text,
        count=1,
        flags=re.S,
    )
    text = re.sub(
        r"\nfunction dte_migration_sheet_query_redirects\(\) \{.*?\n\}\n",
        "\n",
        text,
        count=1,
        flags=re.S,
    )

    # Insert after dte_exact_redirects()
    m = re.search(r"function dte_exact_redirects\(\) \{.*?\n\}\n", text, flags=re.S)
    if not m:
        raise SystemExit(f"dte_exact_redirects not found in {path}")
    insert_at = m.end()
    text = text[:insert_at] + "\n" + GEN_FUNCS + "\n" + text[insert_at:]

    # Wire path resolve
    text = text.replace("dte_old_site_sheet_redirects()", "dte_migration_sheet_redirects()")
    text = text.replace("dte_old_site_sheet_query_redirects()", "dte_migration_sheet_query_redirects()")

    # Ensure path resolve block exists
    if "$sheet = dte_migration_sheet_redirects();" not in text:
        needle = "    $old_paths = dte_old_path_redirects();"
        inject = (
            "    $sheet = dte_migration_sheet_redirects();\n"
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

    # Ensure query merge exists
    if "dte_migration_sheet_query_redirects()" not in text.split("function dte_old_query_redirect(")[1][:1200]:
        old_q = "    $map = dte_old_query_redirects();\n    return isset($map[$key]) ? $map[$key] : '';"
        new_q = (
            "    $map = dte_old_query_redirects();\n"
            "    if (isset($map[$key])) {\n"
            "        return $map[$key];\n"
            "    }\n"
            "    $sheet_q = dte_migration_sheet_query_redirects();\n"
            "    return isset($sheet_q[$key]) ? $sheet_q[$key] : '';"
        )
        if old_q in text:
            text = text.replace(old_q, new_q, 1)

    path.write_text(text, encoding="utf-8")
    print(f"patched {path} ({len(text)} bytes)")


def main() -> None:
    patch(Path("clean_theme/inc/mirror.php"))
    patch(Path("inc/mirror.php"))


if __name__ == "__main__":
    main()
