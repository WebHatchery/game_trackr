# GameTrackr

Personal game release & price intelligence dashboard: track upcoming games, release
dates, platforms, and the best AUD price across PC stores — with a wishlist,
target-price alerts, and release-delay notifications.

- `frontend/` — React 19 + TypeScript + Vite + Tailwind 4 (dark dashboard UI)
- `backend/` — PHP 8.1 REST API (`/api/v1`), Controller → Action → Repository layering
- `doc.md` — product vision · `PLAN.md` — implementation plan & phase status

## Running locally

Everything is verified through the shared publish flow, not dev servers:

```powershell
.\publish.ps1            # build + deploy to the local preview root
# then open http://127.0.0.1/game_trackr/
```

Database bootstrap (schema + dev seed when the games table is empty):

```powershell
cd backend; composer db:init
```

## Configuration (backend/.env*)

| Variable | Purpose |
| --- | --- |
| `DB_*` | MySQL connection (`game_trackr` database) |
| `JWT_SECRET`, `WEBHATCHERY_LOGIN_URL` | shared WebHatchery auth |
| `SYNC_TOKEN` | secret for `POST /sync/*` endpoints (`X-Sync-Token` header) |
| `IGDB_CLIENT_ID`, `IGDB_CLIENT_SECRET` | Twitch/IGDB app for metadata sync |
| `ITAD_API_KEY` | IsThereAnyDeal key for PC price sync |

Frontend env (`frontend/.env*`): `VITE_API_BASE_URL`, `VITE_BASE_PATH`, `VITE_LOGIN_URL`.

## Data ingestion

Both workers run via CLI (cron) or an HTTP trigger guarded by `X-Sync-Token`:

```powershell
php backend/bin/sync-igdb.php     # or POST /api/v1/sync/igdb
php backend/bin/sync-prices.php   # or POST /api/v1/sync/prices
```

- **IGDB** refreshes metadata and release dates; a changed date writes
  `release_date_changes` and raises `date_changed` alerts for wishlisting users.
- **ITAD** appends AUD price history for Steam / Green Man Gaming / Fanatical and
  raises `price_target` alerts when the best price meets a wishlist target.

## Tests

```powershell
cd backend; composer test; composer cs-check
npm -w @webhatchery/app-game-trackr-frontend run ci     # from D:\WebHatchery
```

## Notes

- Guest wishlists live in browser localStorage and merge into the account on sign-in.
- Prices are integer AUD cents everywhere; formatting happens in one place per stack.
- Game status (upcoming/released) is derived from `release_date` + precision — fuzzy
  dates ("2025", "Q3 2026") never appear in day-bounded dashboard windows.
