# Release Checklist

Pre-launch checklist for the AI Content Platform (Laravel API + Next.js frontend).
Pair with `docs/DEPLOYMENT.md` for the exact commands.

## 1. Environment setup
- [ ] Backend `.env` created from `.env.example`; `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] `APP_KEY` generated (`php artisan key:generate`).
- [ ] `APP_URL` + `FRONTEND_URL` set to real origins (FRONTEND_URL drives CORS).
- [ ] `GEMINI_API_KEY` set; `SOCIAL_POSTING_DRY_RUN=false`.
- [ ] Frontend `.env` set: `NEXT_PUBLIC_API_URL=https://<api-host>/api/v1`.
- [ ] Confirm no secrets committed (`git status`; `.env` is gitignored in both apps).

## 2. Database setup
- [ ] MySQL provisioned; `DB_*` configured.
- [ ] `php artisan migrate --force` run; verify all migrations applied.
- [ ] (Optional, non-prod demos only) `php artisan db:seed --class=DemoSeeder`.

## 3. Passport / auth
- [ ] `php artisan passport:keys --force` **or** `PASSPORT_PRIVATE_KEY`/`PUBLIC_KEY` env vars set.
- [ ] `php artisan passport:install` run once (seeds OAuth clients).
- [ ] Register + login return a bearer token; `GET /api/v1/user` works with it.

## 4. Queue setup
- [ ] `QUEUE_CONNECTION=database`; `jobs` + `failed_jobs` tables exist.
- [ ] Long-lived worker running: `php artisan queue:work --tries=3 --backoff=10 --max-time=3600`
      under systemd/Supervisor (auto-restart).
- [ ] Test publish → job processes → `PostLog` row recorded.

## 5. Scheduler setup
- [ ] Cron entry added: `* * * * * php artisan schedule:run` (drives `post:social` every minute).
- [ ] An active `Schedule` at the current minute dispatches a `PostPromptJob`.

## 6. Health check verification
- [ ] `GET /health` → `200` with `status: healthy` (application + database + queue all `ok`).
- [ ] `GET /up` (Laravel built-in) → `200`.
- [ ] Kill the DB briefly → `/health` returns `503` (fails closed) — then restore.

## 7. Build & test verification
- [ ] Backend: `php artisan test` green.
- [ ] Frontend: `npm ci && npm run lint && npm run build` all succeed.

## 8. Deployment verification (smoke test)
- [ ] Frontend loads; theme toggle + persistence work.
- [ ] Full journey: register → generate → AI edit → save → publish → schedule → analytics.
- [ ] Mobile (≤375px): nav drawer, stacked cards, scrollable charts.
- [ ] Unauthorized request to a protected route returns 401; cross-user access blocked.
- [ ] Logs are flowing and contain no secrets.

## 9. Post-launch
- [ ] Monitor `/health` (uptime check) + `failed_jobs` depth.
- [ ] Watch Gemini + social API error rates in logs.
