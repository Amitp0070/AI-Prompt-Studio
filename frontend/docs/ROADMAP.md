# Roadmap

New **Next.js 16** frontend (`D:\Amit\ai-prompt-frontend`) for the existing **Laravel 12** AI
Content Creation Platform (`D:\Amit\ai-prompt-system`). Laravel stays the backend; the SPA talks
to it over a JSON API using **Laravel Passport bearer tokens**.

Core journey: **Generate → Edit → Preview → Publish → Schedule → Track.**
The **AI Studio** is the centerpiece — not analytics.

## Stack

Next.js 16 App Router · TypeScript · Tailwind v4 · shadcn/ui (radix-nova) · next-themes ·
Geist + Geist Mono · Lucide · TanStack Query · axios · react-hook-form + zod.

## API contract (`/api/v1`, Passport bearer)

Envelope: success `{ ok: true, data, ...meta }`; error `{ ok: false, error: { code, message } }`;
validation → 422 with Laravel `errors` map.

| Phase | Endpoints |
|-------|-----------|
| **1** | `POST /register`, `POST /login`, `POST /logout`, `GET /user`, `PUT /profile`, `GET /dashboard/summary`, `GET/POST /prompts`, `GET/DELETE /prompts/{id}` |
| 2 | Social accounts, publish, scheduling |
| 3 | Analytics, advanced |

## Phases

| Phase | Scope | Status |
|-------|-------|--------|
| **1** | Backend Phase-1 API + foundation (project, theme, Passport auth client, API client, providers) | API ✅ · Foundation ✅ |
| 1 (cont.) | App shell (sidebar + topbar + theme toggle), **AI Studio** | ⏳ |
| 2 | Prompt generation, history, detail, content preview | ⬜ |
| 3 | Social accounts, publishing, scheduling | ⬜ |
| 4 | Dashboard, analytics | ⬜ |
| 5 | Landing + marketing pages | ⬜ |
| 6 | QA, responsive, a11y, **Blade removal (only after full parity)** | ⬜ |

## Page / API status

| Surface | Page | API | Status |
|---------|------|-----|--------|
| Auth | login / register | ✅ | ⏳ pages |
| Dashboard | summary | ✅ | ⬜ |
| AI Studio | generate/edit/preview | ✅ (`POST /prompts`) | ⬜ |
| Prompts | history / detail | ✅ | ⬜ |
| Social / Publish / Schedule | — | ⬜ (Phase 2) | ⬜ |
| Analytics | — | ⬜ (Phase 3) | ⬜ |

## Constraints

- Auth is **Passport bearer tokens** — never Sanctum.
- Reuse existing Laravel services / models / FormRequests / business logic.
- Blade views are **not removed** until the Next.js equivalent reaches full parity (Phase 6).
- Two dev servers: Laravel `:8000`, Next `:3000`. CORS allows `FRONTEND_URL`.
