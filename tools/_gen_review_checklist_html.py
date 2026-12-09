#!/usr/bin/env python3
"""Build a local HTML checklist of leave-a-review / Google / Facebook links per location."""
from __future__ import annotations

import html
import re
from pathlib import Path

ROOT = Path(r"d:\Klizos\laragon\www\wp-content\themes\dogtrainingelite")
INC = ROOT / "clean_theme" / "inc"
OUT = ROOT / "tools" / "leave-review-checklist.html"
BASE = "https://www.dogtrainingelite.com"


def php_string_map(path: Path) -> dict[str, str]:
    text = path.read_text(encoding="utf-8")
    return dict(re.findall(r"'([a-z0-9-]+)'\s*=>\s*'([^']*)'", text))


def php_social_map(path: Path) -> dict[str, dict[str, str]]:
    text = path.read_text(encoding="utf-8")
    blocks = re.findall(r"'([a-z0-9-]+)'\s*=>\s*array\((.*?)\)\s*,", text, re.S)
    out: dict[str, dict[str, str]] = {}
    for slug, body in blocks:
        fb = re.search(r"'facebook'\s*=>\s*'([^']*)'", body)
        ig = re.search(r"'instagram'\s*=>\s*'([^']*)'", body)
        out[slug] = {
            "facebook": fb.group(1) if fb else "",
            "instagram": ig.group(1) if ig else "",
        }
    return out


def fb_reviews(url: str) -> str:
    url = (url or "").rstrip("/")
    if not url:
        return ""
    if url.lower().endswith("/reviews"):
        return url
    return url + "/reviews"


def title_from_slug(slug: str) -> str:
    return " ".join(p.upper() if p in {"ct", "nh", "nj", "nv", "sc", "fl", "tx", "az", "al", "ar", "ga", "ia", "il", "in", "ky", "md", "mi", "mn", "mo", "nc", "ne", "nm", "ny", "oh", "ok", "or", "pa", "ri", "tn", "ut", "va", "wi", "la", "dfw"} else p.title() for p in slug.split("-"))


def main() -> None:
    google = php_string_map(INC / "google-listings.php")
    social = php_social_map(INC / "location-social.php")
    slugs = sorted(set(google) | set(social))

    rows = []
    ok = warn = miss = 0
    for slug in slugs:
        g = (google.get(slug) or "").strip()
        fb = (social.get(slug, {}).get("facebook") or "").strip()
        ig = (social.get(slug, {}).get("instagram") or "").strip()
        fbr = fb_reviews(fb)
        leave = f"{BASE}/{slug}/about/reviews/leave-a-review"
        reviews = f"{BASE}/{slug}/about/reviews"
        has_g = bool(g)
        has_fb = bool(fb)
        if has_g and has_fb:
            status = "ok"
            ok += 1
        elif has_g or has_fb:
            status = "warn"
            warn += 1
        else:
            status = "miss"
            miss += 1

        def link(label: str, url: str, missing: bool = False) -> str:
            if not url:
                return f'<span class="miss">{html.escape(label)} — missing</span>'
            cls = "miss" if missing else ""
            return f'<a class="{cls}" href="{html.escape(url)}" target="_blank" rel="noopener">{html.escape(label)}</a>'

        rows.append(
            f"""
<tr class="{status}" data-slug="{html.escape(slug)}">
  <td class="slug"><strong>{html.escape(title_from_slug(slug))}</strong><br><code>{html.escape(slug)}</code></td>
  <td class="links">
    {link("Leave a review", leave)}
    {link("Reviews index", reviews)}
    {link("Google listing", g, missing=not has_g)}
    {link("Facebook reviews", fbr, missing=not has_fb)}
    {link("Instagram", ig, missing=not bool(ig))}
  </td>
  <td class="raw">
    <div><span>G</span> <code>{html.escape(g) if g else "—"}</code></div>
    <div><span>FB</span> <code>{html.escape(fb) if fb else "—"}</code></div>
  </td>
  <td class="check"><input type="checkbox" data-check="{html.escape(slug)}"></td>
</tr>"""
        )

    body = f"""<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>DTE Leave-a-Review Checklist</title>
<style>
  :root {{
    --bg: #0f1419;
    --card: #1a222c;
    --text: #e8eef4;
    --muted: #8b9aab;
    --ok: #1f6f4a;
    --warn: #8a6a12;
    --miss: #8a2030;
    --line: #2a3542;
    --accent: #4ea1ff;
  }}
  * {{ box-sizing: border-box; }}
  body {{
    margin: 0; font-family: "Segoe UI", system-ui, sans-serif;
    background: var(--bg); color: var(--text); line-height: 1.4;
  }}
  header {{
    position: sticky; top: 0; z-index: 5;
    background: rgba(15,20,25,.95); backdrop-filter: blur(8px);
    border-bottom: 1px solid var(--line); padding: 1rem 1.25rem;
  }}
  h1 {{ margin: 0 0 .35rem; font-size: 1.25rem; }}
  .meta {{ color: var(--muted); font-size: .9rem; display: flex; flex-wrap: wrap; gap: .75rem 1.25rem; align-items: center; }}
  .pill {{ display: inline-block; padding: .15rem .55rem; border-radius: 999px; font-size: .8rem; font-weight: 600; }}
  .pill.ok {{ background: var(--ok); }}
  .pill.warn {{ background: var(--warn); color: #fff; }}
  .pill.miss {{ background: var(--miss); }}
  .controls {{ display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .75rem; }}
  input[type=search], select {{
    background: var(--card); color: var(--text); border: 1px solid var(--line);
    border-radius: .4rem; padding: .45rem .65rem; min-width: 14rem;
  }}
  button {{
    background: #243041; color: var(--text); border: 1px solid var(--line);
    border-radius: .4rem; padding: .45rem .75rem; cursor: pointer;
  }}
  button:hover {{ border-color: var(--accent); }}
  main {{ padding: 1rem 1.25rem 3rem; }}
  table {{ width: 100%; border-collapse: collapse; }}
  th, td {{ border-bottom: 1px solid var(--line); padding: .85rem .6rem; vertical-align: top; text-align: left; }}
  th {{ color: var(--muted); font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; position: sticky; top: 7.5rem; background: var(--bg); }}
  tr.ok td:first-child {{ border-left: 3px solid #2f9e68; }}
  tr.warn td:first-child {{ border-left: 3px solid #d4a017; }}
  tr.miss td:first-child {{ border-left: 3px solid #e0455f; }}
  .slug code {{ color: var(--muted); font-size: .8rem; }}
  .links {{ display: flex; flex-wrap: wrap; gap: .4rem; }}
  .links a, .links span {{
    display: inline-block; padding: .35rem .55rem; border-radius: .35rem;
    background: var(--card); border: 1px solid var(--line); color: var(--accent);
    text-decoration: none; font-size: .82rem; font-weight: 600;
  }}
  .links a:hover {{ border-color: var(--accent); }}
  .links .miss {{ color: #ff8a9a; border-color: #5a2430; }}
  .raw {{ font-size: .75rem; color: var(--muted); max-width: 28rem; }}
  .raw code {{ display: inline-block; max-width: 24rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: bottom; color: #b7c4d3; }}
  .raw span {{ display: inline-block; width: 1.4rem; color: #6f8194; }}
  .check {{ width: 2.5rem; text-align: center; }}
  tr.done {{ opacity: .45; }}
  @media (max-width: 900px) {{
    .raw {{ display: none; }}
    th {{ top: 9.5rem; }}
  }}
</style>
</head>
<body>
<header>
  <h1>DTE leave-a-review checklist</h1>
  <div class="meta">
    <span>Generated from <code>clean_theme/inc/google-listings.php</code> + <code>location-social.php</code></span>
    <span class="pill ok">{ok} Google+FB</span>
    <span class="pill warn">{warn} partial</span>
    <span class="pill miss">{miss} both missing</span>
    <span id="done-count">0 checked</span>
  </div>
  <div class="controls">
    <input type="search" id="q" placeholder="Filter slug / title…">
    <select id="status">
      <option value="all">All statuses</option>
      <option value="ok">Google + Facebook</option>
      <option value="warn">Partial</option>
      <option value="miss">Both missing</option>
      <option value="unchecked">Unchecked only</option>
    </select>
    <button type="button" id="open-leave">Open visible Leave-a-review (max 10)</button>
    <button type="button" id="clear">Clear checks</button>
  </div>
</header>
<main>
<table>
  <thead>
    <tr>
      <th>Location</th>
      <th>Links</th>
      <th>Stored URLs</th>
      <th>✓</th>
    </tr>
  </thead>
  <tbody>
    {''.join(rows)}
  </tbody>
</table>
</main>
<script>
(function(){{
  const key = 'dte-leave-review-checklist-v1';
  const q = document.getElementById('q');
  const status = document.getElementById('status');
  const doneCount = document.getElementById('done-count');
  const rows = [...document.querySelectorAll('tbody tr')];
  let checked = {{}};
  try {{ checked = JSON.parse(localStorage.getItem(key) || '{{}}') || {{}}; }} catch (e) {{ checked = {{}}; }}

  function save() {{ localStorage.setItem(key, JSON.stringify(checked)); }}
  function syncChecks() {{
    let n = 0;
    rows.forEach(tr => {{
      const slug = tr.dataset.slug;
      const box = tr.querySelector('input[type=checkbox]');
      const on = !!checked[slug];
      box.checked = on;
      tr.classList.toggle('done', on);
      if (on) n++;
    }});
    doneCount.textContent = n + ' checked';
  }}
  function filter() {{
    const term = (q.value || '').trim().toLowerCase();
    const st = status.value;
    rows.forEach(tr => {{
      const hay = (tr.dataset.slug + ' ' + tr.textContent).toLowerCase();
      const matchTerm = !term || hay.includes(term);
      const isDone = !!checked[tr.dataset.slug];
      let matchStatus = true;
      if (st === 'ok' || st === 'warn' || st === 'miss') matchStatus = tr.classList.contains(st);
      if (st === 'unchecked') matchStatus = !isDone;
      tr.style.display = (matchTerm && matchStatus) ? '' : 'none';
    }});
  }}
  document.querySelectorAll('input[type=checkbox][data-check]').forEach(box => {{
    box.addEventListener('change', () => {{
      const slug = box.getAttribute('data-check');
      if (box.checked) checked[slug] = 1; else delete checked[slug];
      save(); syncChecks(); filter();
    }});
  }});
  q.addEventListener('input', filter);
  status.addEventListener('change', filter);
  document.getElementById('clear').addEventListener('click', () => {{
    checked = {{}}; save(); syncChecks(); filter();
  }});
  document.getElementById('open-leave').addEventListener('click', () => {{
    const visible = rows.filter(tr => tr.style.display !== 'none').slice(0, 10);
    visible.forEach(tr => {{
      const a = [...tr.querySelectorAll('a')].find(x => x.textContent.includes('Leave a review'));
      if (a) window.open(a.href, '_blank');
    }});
  }});
  syncChecks(); filter();
}})();
</script>
</body>
</html>
"""
    OUT.write_text(body, encoding="utf-8")
    print(f"wrote {OUT}")
    print(f"slugs={len(slugs)} ok={ok} warn={warn} miss={miss}")


if __name__ == "__main__":
    main()
