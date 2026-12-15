# Live redirect audit (production)

Scraped at: 2026-12-10 19:40:05 (after cache clear)  
Fetch-fail slow retry: ~19:42

## Summary

- Redirects tested: **4393** (Main Redirect Map + Old Site Apply/not-map-target)
- Keep pages tested: **6**
- **PASS**: **4393** (4354 on full sweep + 39 timeouts that all 301 on slow retry)
- **NOT redirected**: **0**
- **Wrong target**: **0**
- **Keep OK**: **6**
- **Keep FAIL**: **0**

## Keep pages (must stay live) — all OK

| SL | Path | Status |
|---|---|---|
| 1 | `/atlanta/cities-we-serve/dog-training-marietta` | KEEP_OK |
| 2 | `/atlanta/training/service-dog/medical-response-dog-training` | KEEP_OK |
| 3 | `/atlanta/training/service-dog/mobility-support` | KEEP_OK |
| 4 | `/cincinnati/training/service-dog/medical-response-dog-training` | KEEP_OK |
| 5 | `/denver` | KEEP_OK |
| 6 | `/suncoast` | KEEP_OK |

## Notes

Full sweep after cache clear: **4354 PASS**, **0 NOT_REDIRECTED**, **39 FETCH_FAIL** (SSL/read timeouts under load — not redirect misses).

Slow retry of those 39: **39/39 correct 301**.

**Verdict: all migration redirects + Keep rules pass after cache clear.**
