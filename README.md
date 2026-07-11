# App Template

Generic WebHatchery starter app aligned with the current `apps/` layout:

- `frontend/`: React + TypeScript + Vite
- `backend/`: PHP 8.1+ API bootstrap
- `publish.ps1`: delegates to the shared root publish script
- `.env`: deploy targets come from `D:\WebHatchery\.env` (`PREVIEW_ROOT`, `PRODUCTION_ROOT`, FTP)

## Intended Use

1. Copy `app_template` to a new app folder under `apps/`.
2. Update package/composer metadata (`name`, `description`) and env values.
3. Build out feature-specific pages, API routes, services, and storage.
4. Run `.\publish.ps1` to deploy — this also registers/refreshes the app in
   `project_roost` automatically, so there is no separate registry step.

## Frontend

Dependencies and the lockfile are centralized in the **root** npm workspace at
`D:\WebHatchery`. Do **not** run `npm install` inside this `frontend/` folder.

```powershell
# from D:\WebHatchery (once, creates shared node_modules)
npm install
# run this app's dev server
npm -w @webhatchery/app-<name>-frontend run dev
```

Expected local URL: `http://localhost:5173` (dev). Verify the published app at
`http://127.0.0.1/<project_slug>/` after running `publish.ps1`.

## Backend

```powershell
cd backend
composer install
composer start
```

Expected local API base: `http://localhost:8000/api/v1`

## Publish

```powershell
.\publish.ps1 -All
```

This template keeps the baseline generic on purpose and is meant to be extended per app.
