# AI Prompt Studio

An AI-powered content workspace: generate social media content with AI, refine it with
one-click AI edits, organize it in a library, publish to social platforms, schedule recurring
posts, and track everything with built-in analytics.

A **Laravel 12 API** (Passport bearer auth) + a **Next.js 16** frontend.

---

## Features

- **AI Content Generation** — generate social posts from a topic via Google Gemini.
- **AI Editing** — one-click refinements (Rewrite, Shorten, Expand, More professional/casual,
  Improve, Fix grammar) or a custom instruction, with before/after preview → Replace / Save-as-copy.
- **Content Library** — search, filter (Draft / Published / Scheduled), sort, paginate; list & grid
  views; view / edit / duplicate / delete.
- **Publishing** — pick content + connected accounts and publish now or schedule for later;
  per-attempt publish logs.
- **Scheduling** — recurring daily schedules with active/paused status and "next run" preview.
- **Analytics** — dashboard stats + content/AI-usage/scheduling insights with charts.
- **Activity Center** — unified, newest-first feed (created / edited / refined / published / scheduled).
- **Dashboard** — at-a-glance stats, content status breakdown, and a getting-started checklist.
- **Social Accounts** — connect LinkedIn, Facebook, and Instagram.

---

## Tech Stack

**Backend**
- Laravel 12 (PHP 8.2+)
- Laravel Passport (OAuth2 bearer tokens)
- MySQL
- Database queue + scheduler; Google Gemini integration

**Frontend**
- Next.js 16 (App Router)
- TypeScript
- Tailwind CSS v4
- shadcn/ui (Radix), TanStack Query, Axios

---

## Project Structure

```
AI-Prompt-Studio/
├── backend/      # Laravel 12 API (ai-prompt-system)
├── frontend/     # Next.js 16 app (ai-prompt-frontend)
├── docs/
│   ├── DEPLOYMENT.md
│   ├── RELEASE_CHECKLIST.md
│   ├── KNOWN_LIMITATIONS.md
│   └── CHANGELOG.md
└── README.md
```

---

## Setup Instructions

### Prerequisites
- PHP 8.2+, Composer, MySQL 8+
- Node.js 20+, npm
- A Google Gemini API key

### Backend Setup
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# set DB_*, GEMINI_API_KEY, FRONTEND_URL in .env
php artisan migrate
php artisan passport:keys        # or set PASSPORT_PRIVATE_KEY / PASSPORT_PUBLIC_KEY
php artisan passport:install     # seeds OAuth clients
```

### Frontend Setup
```bash
cd frontend
npm install
cp .env.example .env.local
# set NEXT_PUBLIC_API_URL (e.g. http://127.0.0.1:8000/api/v1)
```

### Environment Variables

**Backend (`backend/.env`)** — see `backend/.env.example`:
`APP_KEY`, `APP_URL`, `FRONTEND_URL` (CORS), `DB_*`, `QUEUE_CONNECTION=database`,
`GEMINI_API_KEY`, `SOCIAL_POSTING_DRY_RUN`, `PASSPORT_PRIVATE_KEY` / `PASSPORT_PUBLIC_KEY`, `MAIL_*`.

**Frontend (`frontend/.env.local`)** — see `frontend/.env.example`:
`NEXT_PUBLIC_API_URL`.

> No secrets are committed — `.env` files are gitignored. Copy the `.env.example` templates.

### Running Locally
```bash
# Terminal 1 — backend API
cd backend && php artisan serve            # http://127.0.0.1:8000

# Terminal 2 — queue worker (publishing + scheduled posts)
cd backend && php artisan queue:work

# Terminal 3 — frontend
cd frontend && npm run dev                 # http://localhost:3000
```
Optional demo data: `cd backend && php artisan db:seed --class=DemoSeeder`
(creates `demo@example.com` / `password`).

### Build Commands
```bash
# Backend
cd backend && php artisan test

# Frontend
cd frontend && npm run lint && npm run build
```

### Deployment Notes
See **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)** and **[docs/RELEASE_CHECKLIST.md](docs/RELEASE_CHECKLIST.md)**
for full backend/frontend deployment, environment variables, migrations, queue worker, scheduler
cron, and health-check verification. Health endpoint: `GET /health` (app + database + queue).

---

## Architecture Overview

- **API-first:** the Next.js app is a pure client of the Laravel `/api/v1/*` JSON API
  (`{ ok, data }` envelope), authenticated with **Passport bearer tokens**.
- **Auth:** register/login issue a bearer token; the SPA attaches it via an Axios interceptor;
  all `/api/v1/*` routes are behind `auth:api` with per-user ownership checks.
- **Async work:** publishing runs through queued `PostPromptJob`s (retry + failure logging);
  recurring posts are dispatched by the `post:social` scheduler command.
- **AI:** generation and editing call Google Gemini server-side; AI edits are recorded for analytics.
- **Data model:** `User`, `Prompt`, `SocialAccount`, `Schedule`, `PostLog`, `AiRefinement`.
  Content status (draft / scheduled / published) is **derived**, not stored.

---

## Screenshots

> _Placeholder — add screenshots of the Dashboard, AI Studio, Content Library, Publish Center,
> Scheduling, and Analytics here._

| Dashboard | AI Studio | Analytics |
| --- | --- | --- |
| _(screenshot)_ | _(screenshot)_ | _(screenshot)_ |

---

## Known Limitations
See **[docs/KNOWN_LIMITATIONS.md](docs/KNOWN_LIMITATIONS.md)**. Highlights:
- Bearer token stored in `localStorage` (inherent to the Passport-bearer SPA design).
- Hard dependencies on Google Gemini (generation/editing) and social platform APIs (publishing).
- Scheduling is recurring **daily** time only; no APM/error-tracking service wired.

## Future Roadmap
- httpOnly-cookie auth option to remove the `localStorage` token risk.
- Templates, tags & collections for richer content organization.
- Per-date / per-platform scheduling.
- APM + error tracking (e.g. Sentry) and richer analytics (caching, longer ranges).
- Additional platforms (e.g. X/Twitter, Threads).

---

## License
Proprietary — all rights reserved (update as appropriate).
