# GameTrackr — Implementation Plan

> **Status (2026-07-12):** Phases 0–6 implemented and verified on the local preview.
> Outstanding: add `IGDB_CLIENT_ID`/`IGDB_CLIENT_SECRET` and `ITAD_API_KEY` to
> `backend/.env.preview` for live ingestion; production publish (`.\publish.ps1 -Production`)
> pending owner sign-off; production cron wiring for the two sync workers.

Personal game release & price intelligence dashboard (see `doc.md`, target design `ui_potential.png`).
Stack: template already in place — React 19 + Vite + TS + Zustand frontend, PHP 8.1 micro-router backend, MySQL, shared WebHatchery auth.

**MVP sidebar scope:** Dashboard, Search/Browse, Wishlist, Releases, Settings.
Deals / Backlog / Collection / Stats from the mockup are Phase 2 — do not scaffold them.

**MVP data-source scope:** IGDB for metadata/dates, IsThereAnyDeal for all PC prices (AUD).
Console prices = manual admin entry only. Steam Deck Verified = deferred (no official API).
Currency = AUD only.

---

## Phase 0 — Rename & housekeeping

- `frontend/package.json`: name → `@webhatchery/app-game-trackr-frontend`, description updated.
- `backend/composer.json`: name → `webhatchery/game-trackr-backend`.
- Delete `frontend/dist/`, `*.tsbuildinfo`; add to `.gitignore` (create if missing).
- `backend/.env.example` with every var the app will need (no code defaults, per standards):
  `DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, CORS_ORIGIN, API_BASE_PATH,
   JWT_SECRET, WEB_HATCHERY_LOGIN_URL,
   IGDB_CLIENT_ID, IGDB_CLIENT_SECRET, ITAD_API_KEY, SYNC_TOKEN`
- Verify: `npm install` at root picks up the renamed workspace; `composer test` still passes.

## Phase 1 — Schema + DB bootstrap

`backend/database/001_create_tables.sql` (replaces empty `schema.sql`):

- **games** — id PK, igdb_id UNIQUE NULL, title, release_date DATE NULL,
  release_date_precision ENUM('day','month','quarter','year','tba') NOT NULL DEFAULT 'tba',
  developer, publisher, cover_url, summary TEXT, hype INT, created_at, updated_at.
  Status (upcoming/released) is **derived** from release_date at query time — no column.
- **platforms** — id, slug, name, short_label (badge text). Seed: pc, ps5, xbox-series, switch-2, switch, steam-deck.
- **game_platforms** — game_id, platform_id (composite PK).
- **genres** / **game_genres** — same shape as platforms.
- **game_stores** — id, game_id, store ENUM('steam','gmg','fanatical','psn','xbox','eshop','itad'),
  external_id, url. UNIQUE(game_id, store). Needed before any price can be fetched.
- **prices** — id, game_id, store, price_cents INT, regular_price_cents INT NULL,
  currency CHAR(3) DEFAULT 'AUD', on_sale BOOL, checked_at. INDEX(game_id, store, checked_at).
  Never pruned — historical low is `MIN(price_cents)` per game.
- **release_date_changes** — id, game_id, old_date, old_precision, new_date, new_precision, detected_at.
  Written by the IGDB sync when a date differs; powers the "Date changed" dashboard section.
- **wishlist_items** — id, user_id (from JWT, no local users table), game_id,
  status ENUM('interested','day_one','waiting_for_sale'), target_price_cents INT NULL,
  notes TEXT, created_at. UNIQUE(user_id, game_id).
- **alerts** — id, user_id, game_id, type ENUM('price_target','released','date_changed'),
  payload JSON, triggered_at, seen_at NULL. Written by workers, read by the frontend bell.

`bin/db-init.php`: connect via PDO from env, run migration files in `database/` in sorted
order, then `database/seed_dev.sql` (~10 hand-entered games incl. fuzzy dates like GTA VI "2025",
platforms, a few price rows) so every later phase has data without API keys.

- Verify: `composer db:init` then a `SELECT` sanity check.

## Phase 2 — Backend API (reads seed data; auth-guarded writes)

New dirs per standards: `src/Actions/`, `src/Repositories/`, `src/Models/`.
Controllers stay thin → Actions hold logic/validation → Repositories hold PDO prepared statements.

- `src/Core/Database.php` — lazy PDO singleton from env (fail fast, no defaults).
- `src/Middleware/WebHatcheryJwtMiddleware.php` — copy the quiet_recall pattern:
  HS256 decode with `Env::required('JWT_SECRET')`, uses `Request::getHeader('Authorization')`
  (already has the mod_php fallbacks), 401 body includes
  `login_url => Env::required('WEB_HATCHERY_LOGIN_URL')`. Router gains a way to wrap a
  handler in middleware (add `Router::group()` or a per-route third arg — smallest change wins).

Endpoints (`/api/v1`), public unless marked 🔒:

| Route | Purpose |
|---|---|
| `GET /health` | exists |
| `GET /games?search=&platform=&status=&page=` | browse/search |
| `GET /games/{id}` | detail: platforms, genres, stores, latest price per store, historical low, date-change history |
| `GET /releases/dashboard` | one call for the four sections: week (7d), month (30d), just-released (14d back), date-changed (30d back) — wishlist-scoped when a valid token is present, global otherwise |
| 🔒 `GET /wishlist` | items joined with game + best current price |
| 🔒 `POST /wishlist` | add {game_id, status, target_price, notes} |
| 🔒 `PUT /wishlist/{gameId}` / `DELETE /wishlist/{gameId}` | update / remove |
| 🔒 `GET /alerts` / `POST /alerts/{id}/seen` | notification bell |

Prices are embedded in game/wishlist responses (no separate prices endpoint needed for MVP).
Money crosses the API as cents + formatted string; formatting lives in one backend Model helper.

- Tests: PHPUnit for the fuzzy-date bucketing logic (the 7-day window must exclude
  precision != 'day') and wishlist Action validation.
- Verify: `composer test`; `php -S localhost:8000 public/index.php` + curl each route
  (guest 401 on 🔒 routes must return `login_url`, never redirect).

## Phase 3 — Frontend MVP (matches mockup, seed data)

Guest model: **localStorage wishlist** via Zustand `persist`
(`useWishlistStore`, storage key `game-trackr-wishlist-guest`). When logged in the store
proxies the API instead; on first login after guest use, POST each guest item (merge), then
clear the guest copy. Browsing never requires login; a 401 from wishlist routes shows a
"Sign in to sync" prompt — never a redirect (Axios interceptor already correct).

Structure:

- `src/layouts/AppLayout.tsx` — sidebar (5 MVP items + platform filter + currency display),
  topbar (search box, bell, user chip). Dark theme per mockup; Tailwind only.
- Pages: `DashboardPage` (stat cards, Coming This Week strip, wishlist table excerpt,
  right rail: price drops + upcoming list), `BrowsePage`, `WishlistPage`,
  `GameDetailPage` (`/games/:id` — price table with best-price highlight, historical low,
  target-price control), `SettingsPage` (owned platforms → drives platform filter, stored per
  user; localStorage for guests).
- Components: `GameCard`, `PlatformBadges`, `PriceTable`, `ReleaseCountdown`,
  `WishlistStatusPill`, `StatCard`, `FuzzyDate` (renders "2025" / "Q3 2025" / "12 May 2026").
  Keep each < 150 lines.
- `src/api/`: `games.ts`, `releases.ts`, `wishlist.ts`, `alerts.ts` typed against
  `src/types/index.ts` (API response shapes as `class` where imported as values, per standards).
- State: `useWishlistStore`, `useSettingsStore` (owned platforms), existing `useAuthStore`.
  Server data via plain hooks + axios (no React Query dependency unless already in root workspace — check first).

- Verify each slice by `.\publish.ps1` → `http://127.0.0.1/game_trackr/` (never Vite URL,
  never write to htdocs). `npm -w @webhatchery/app-game-trackr-frontend run ci`.

## Phase 4 — IGDB ingestion

- `src/External/IgdbClient.php` — Twitch client-credentials token (cached in
  `storage/igdb_token.json` with expiry), POST queries to `api.igdb.com/v4`.
- `src/Actions/SyncGamesAction.php` — for each game with `igdb_id`: refresh metadata,
  map IGDB `release_dates` (category field) → our precision enum; on date change, write
  `release_date_changes` + `alerts(type=date_changed)` for wishlisting users.
- Admin add-game flow: `GET /igdb/search?q=` 🔒 + `POST /games/import {igdb_id}` 🔒
  so Browse can grow the catalog from the UI (any authed user may import; imports are global).
- Trigger: `bin/sync-igdb.php` for CLI/cron **plus** `POST /sync/igdb` guarded by
  `X-Sync-Token: SYNC_TOKEN` env check — poor-man's cron until the production host's
  scheduler is confirmed.
- Verify: run `php bin/sync-igdb.php` against 2–3 real igdb_ids; confirm a forced stale date
  produces a `release_date_changes` row.

## Phase 5 — ITAD prices + target-price alerts

- `src/External/ItadClient.php` — lookup by Steam appid / title → ITAD game id (stored in
  `game_stores(store='itad')`), fetch current prices for region AU, shops: Steam, GMG, Fanatical.
- `src/Actions/SyncPricesAction.php` — insert one `prices` row per store per run;
  after each game: if best price ≤ any wishlist `target_price_cents`, insert
  `alerts(type=price_target)` (dedupe: skip if an unseen identical alert exists).
  Same dual trigger pattern as Phase 4 (`bin/sync-prices.php` + token-guarded route).
- Frontend: price-drop rail on Dashboard reads real data; "Alert armed" state on GameDetail.
- Verify: sync a real released game (e.g. seed Baldur's Gate 3 with its Steam appid),
  set a target above current price, run sync, alert appears in the bell.

## Phase 6 — Polish & deploy

- Dashboard empty states (new user, no wishlist), loading skeletons, error toasts.
- `composer cs-check`, full frontend `ci`, PHPUnit green.
- `.\publish.ps1 -DryRun` review → `.\publish.ps1` → verify all pages at
  `http://127.0.0.1/game_trackr/` as guest and logged in → `.\publish.ps1 -Production` when accepted.

---

## Decisions locked in (revisit only deliberately)

1. AUD only; prices stored as integer cents.
2. Guest wishlist = localStorage, merged on login. No anonymous server accounts.
3. Game status derived from release_date, not stored.
4. Console prices manual-entry only in MVP; Deck Verified deferred.
5. ITAD is the sole PC price source (no per-store scraping).
6. Sync = CLI script + token-guarded HTTP route; real cron wiring decided at deploy time.
