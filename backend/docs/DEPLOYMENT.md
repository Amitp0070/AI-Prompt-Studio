# Deployment Guide

Production deployment for the AI Content Platform: a **Laravel 12 API**
(`ai-prompt-system`) + a **Next.js 16 frontend** (`ai-prompt-frontend`).

> Secrets are never committed. `.env` is gitignored in both projects; copy the
> committed `.env.example` files and fill real values per environment.

---

## 1. Backend (Laravel API)

### Requirements
- PHP 8.2+, Composer, MySQL 8 (or compatible), a queue worker process, and a
  cron entry for the scheduler.

### Environment variables (`.env`)
Copy `ai-prompt-system/.env.example` → `.env` and set:

| Var | Notes |
|---|---|
| `APP_KEY` | `php artisan key:generate` (32-byte app key). **Required.** |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` in production |
| `APP_URL` | API origin, e.g. `https://api.example.com` |
| `FRONTEND_URL` | Frontend origin for CORS, e.g. `https://app.example.com` |
| `DB_*` | MySQL host/port/database/username/password |
| `QUEUE_CONNECTION` | `database` (jobs + failed_jobs tables) |
| `GEMINI_API_KEY` | Google Gemini key (server-side only; never exposed) |
| `GEMINI_MODEL` / `GEMINI_ENDPOINT` / `GEMINI_TIMEOUT` | optional overrides |
| `SOCIAL_POSTING_DRY_RUN` | `false` in production (`true` skips real social posts) |
| `PASSPORT_PRIVATE_KEY` / `PASSPORT_PUBLIC_KEY` | PEM strings (preferred over on-disk keys in prod) |
| `MAIL_*` | SMTP for password/auth mail (`MAIL_MAILER=log` if unused) |

### Build / release commands
```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate            # first deploy only (if APP_KEY unset)
php artisan migrate --force         # run DB migrations
php artisan passport:keys --force   # OR set PASSPORT_*_KEY env vars instead
php artisan passport:install        # first deploy: seed OAuth clients
php artisan config:cache
php artisan route:cache
php artisan event:cache
```

### Queue worker (required for publishing + scheduled posts)
Run a long-lived worker (systemd / Supervisor / container sidecar):
```bash
php artisan queue:work --tries=3 --backoff=10 --max-time=3600
```

### Scheduler (recurring schedules)
Add one cron entry; Laravel dispatches `post:social` every minute internally:
```cron
* * * * * cd /path/to/ai-prompt-system && php artisan schedule:run >> /dev/null 2>&1
```

### Health check
`GET /health` → `200` healthy / `503` degraded, reporting app + database +
queue (pending/failed counts). Laravel's built-in `GET /up` is also available.

---

## 2. Frontend (Next.js)

### Environment variables (`.env` / host dashboard)
Copy `ai-prompt-frontend/.env.example`:

| Var | Notes |
|---|---|
| `NEXT_PUBLIC_API_URL` | Backend API base incl. `/api/v1`, e.g. `https://api.example.com/api/v1` |

### Build / run commands
```bash
npm ci
npm run lint
npm run build
npm run start        # or deploy to a Next.js host (Vercel/Node)
```

---

## 3. Deploy order & checklist
1. Provision DB; set backend `.env`; `migrate --force`; `passport:install`.
2. Start the queue worker and add the scheduler cron.
3. Set `FRONTEND_URL` (CORS) on the backend to the deployed frontend origin.
4. Set frontend `NEXT_PUBLIC_API_URL` to the deployed API; build + deploy.
5. Verify `GET /health` returns `200`; smoke-test register → generate → publish.

## 4. Rollback
- Backend: redeploy previous release; `php artisan migrate:rollback` only if a
  migration must be reverted (analytics/index migrations are safe to roll back).
- Frontend: redeploy the previous build artifact.
