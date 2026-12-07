# Dog Training Elite — Production Theme

Clean production package of the approved WordPress theme. Same runtime paths and features as the working theme; development junk removed.

## Deploy

1. Upload the **contents** of this folder to:
   `wp-content/themes/dogtrainingelite/`
2. Activate **Dog Training Elite** in Appearance → Themes.
3. Confirm Pages, Customizer panels, Locations, and Privacy Policy still work.

Do not nest an extra folder. `functions.php` and `style.css` must sit at the theme root.

## Included (required for production)

| Path | Purpose |
| --- | --- |
| `*.php` templates | Page templates (Home, About, Training, Classes, Blog, Privacy Policy, Location Page, …) |
| `template-parts/` | Pixel-faithful page markup parts |
| `inc/` | Theme logic (mirror, Customizer, pages, locations, blog, analytics, A2P, SEO, …) |
| `backend/` | Form submissions API / admin |
| `assets/` | Admin + Customizer + fonts CSS/JS |
| `site/public/scripts/` | Front-end scripts (leads, maps, analytics, hydrate) |
| `site/restored-pages/` | Location HTML documents (Denver, Montgomery, …) |
| `site/404.html`, `site/404-location.html` | Not-found shells |
| `site/media/oak/themes/` | Local theme/vendor assets (Leaflet, etc.); other media from Supabase |
| `pages.csv`, `faqs.csv`, `gallery.csv`, `instagram.csv`, `team.csv`, `extracted_locations.csv`, `extracted_reviews.csv` | Seed / import data |

## Excluded on purpose (not required at runtime)

- `tools/`, `docs/`, `scripts/mirror/` — QA, docs, crawl pipelines
- `site/node_modules/`, `site/.next/`, Next.js app files — Vercel mirror leftover
- `site/cache/`, `_tmp*` — local caches and scratch files
- Full `site/media/oak/files` binaries (~GB) — served from Supabase; drop in locally if you need offline media
- Playbooks, contracts, workspace files, `file-test.php`

## Functionality preserved

All approved features remain: mirrored/template pages, Customizer editing, locations admin, blog, form leads, analytics/GTM, A2P SMS consent + Privacy Policy SMS Terms, Rank Math / SEO hooks, sitemaps, 404s.

## Note on media

If `site/media/oak` exists, the theme prefers local files and falls back to Supabase for missing paths. Production can run with the slim `oak/themes` copy included here plus remote media.
