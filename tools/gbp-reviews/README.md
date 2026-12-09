# Google reviews → DTE (cached sync)

Public location pages **never call Google**. They only read `wp_dte_reviews`
(5 distinct 5-star reviews per location).

## What works for a franchise network

| Path | Needs | Reviews |
|---|---|---|
| **Places API (New)** | API key + Place IDs | Up to 5 public reviews per place (filter to 5★) |
| **GBP Reviews v4** | OAuth + manager on each GBP | Full review history |

Ninthroot-style “owner” sync needs GBP manager access on every studio.
Places API is the practical first path with the Place IDs we already store.

## 1) Enable + key (Cloud Console)

Project: `my-project-10574-1687852236288`

1. Enable **Places API (New)** (`places.googleapis.com`) — already started in your console.
2. **APIs & Services → Credentials → Create credentials → API key**
3. Restrict the key to **Places API (New)** only.
4. Put it in `.env` (never commit):

```powershell
cd tools\gbp-reviews
copy .env.example .env
notepad .env
```

Set:

```
GOOGLE_PLACES_API_KEY=your_key_here
DTE_SLUG_FILTER=fort-lauderdale
```

Optional OAuth (GBP owner path):

```
GOOGLE_CLIENT_ID=1001971883937-230u2djf2mcqe5qvbcrsps555f5p0tkb.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=...
```

Add redirect `http://localhost:8765/` on the OAuth client, then:

```powershell
.\.venv\Scripts\python oauth_login.py
.\.venv\Scripts\python list_locations.py
```

## 2) Sync CSV

```powershell
.\.venv\Scripts\python sync_reviews.py --source places --out ..\..\review\gbp_sync.csv
```

## 3) Import into WordPress

WP Admin → Management → Reviews → import `review/gbp_sync.csv`  
(or replace/merge into `review/all data/all_locations_reviews.csv` and re-seed).

Theme already shows **5 distinct 5★** reviews per location from that table.

## Files

- `oauth_login.py` — GBP OAuth token
- `list_locations.py` — dump accounts/locations
- `sync_reviews.py` — Places and/or GBP → CSV
- `location_map.json` — slug → place_id or `accounts/.../locations/...`
