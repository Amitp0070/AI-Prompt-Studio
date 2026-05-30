# AI-Prompt-System — Architectural Review & Development Plan

## Context

You asked me to act as your senior engineer on the freshly cloned `ai-prompt-system` repo, review the architecture, and produce a phased development plan **before any code changes**. This document captures (1) what the codebase actually is, (2) where it differs from what you described, (3) what is weak/broken, and (4) a feature-by-feature plan you can approve incrementally.

No files in the repo will be modified until you approve the plan.

---

## 1. Reality vs. Stated Stack

| You said | Reality in the repo |
|---|---|
| Frontend: **React** | **No React code exists.** Frontend is a single static Blade page (`resources/views/welcome.blade.php`) with Vite + Tailwind v4 + Axios bootstrap. `package.json` has zero React deps. |
| Backend: **Laravel** | ✅ Laravel **12.0**, PHP **8.2+** |
| Database: **MySQL** | Configured as **SQLite** by default in `.env.example`. A SQLite file `ai-prompt` (102 KB, no extension) sits at the repo root — should be `database/database.sqlite`. MySQL is supported but not the active driver. |

The "ai-prompt" thing that looks like a folder in `git status` is actually that misplaced SQLite database file. This is the first thing that should be cleaned up.

---

## 2. How the Project Works Today

### Architecture in one paragraph
A Laravel 12 app exposes a single unauthenticated endpoint `POST /api/generate` that takes a `topic`, calls Google **Gemini** (via a class confusingly named `OpenAIService`), stores the result as a `Prompt` row, then synchronously fan-outs to Facebook / Instagram / LinkedIn / Twitter via `SocialPostService`. A scheduled console command `post:social` runs **every 5 minutes** and does the same thing automatically with the hardcoded topic `"motivation"`. There is no UI for any of this beyond the default Laravel welcome page.

### Entry points
- HTTP: [public/index.php](ai-prompt-system/public/index.php) → [bootstrap/app.php](ai-prompt-system/bootstrap/app.php) (modern Laravel 12 fluent config)
- Console: [routes/console.php](ai-prompt-system/routes/console.php) registers `post:social` every 5 min
- API: [routes/api.php](ai-prompt-system/routes/api.php) — one route only

### Routing
- `GET /` → `welcome.blade.php` ([routes/web.php](ai-prompt-system/routes/web.php))
- `POST /api/generate` → `PromptController@generate` ([routes/api.php](ai-prompt-system/routes/api.php))
- No `routes/auth.php`, no login/register/dashboard routes despite the Blade template linking to them

### Controllers, Services, Commands
- [app/Http/Controllers/PromptController.php](ai-prompt-system/app/Http/Controllers/PromptController.php) — single `generate()` action, no validation, no auth, no try/catch
- [app/Services/OpenAIService.php](ai-prompt-system/app/Services/OpenAIService.php) — misnamed; actually calls Gemini (`gemini-flash-latest`). Uses `env('GEMINI_API_KEY')` directly. Prompt is built with string interpolation.
- [app/Services/SocialPostService.php](ai-prompt-system/app/Services/SocialPostService.php) — `match` over platform: Facebook/Instagram look functional, **LinkedIn has a hardcoded placeholder `urn:li:person:YOUR_LINKEDIN_ID`**, **Twitter returns a dummy "OAuth complex" response and is logged as success** (silent failure).
- [app/Console/Commands/PostToSocial.php](ai-prompt-system/app/Console/Commands/PostToSocial.php) — scheduled every 5 min, fixed topic `"motivation"`. 288 Gemini calls/day, no kill switch.

### Models & Relationships
- `User` ([app/Models/User.php](ai-prompt-system/app/Models/User.php)) — standard, **not connected to any other model**
- `Prompt` — `title, content, image_url, status` — has many `Schedule`, many `PostLog`; **no `user_id`**
- `Schedule` — `prompt_id, post_time, is_active` — belongsTo `Prompt`
- `SocialAccount` — `platform, access_token, page_id` — **access_token stored as plaintext text column**
- `PostLog` — `prompt_id, platform, response, status`

### Migrations
Files in [database/migrations/](ai-prompt-system/database/migrations):
- Bug: `2026_04_19_173659_create_post_logs_table.php.php` — **double `.php.php` extension**
- Bug: `create_schedules_table.php` defines `post_time`/`is_active` but **omits the `prompt_id` foreign key** that the Eloquent model expects
- `status` columns are plain enums in DB but plain strings in PHP — no Eloquent enum casts

### Authentication
- `config/auth.php` configures `web` guard with sessions
- `laravel/sanctum ^4.3` is installed but **never wired up** — no middleware, no token routes, no `HasApiTokens` trait on User
- No Breeze/Jetstream/Fortify scaffolding
- `POST /api/generate` is fully public

### Frontend
- `resources/views/welcome.blade.php` — static Tailwind page with `@auth` links to `/dashboard`, `/login`, `/register` that don't resolve
- `resources/js/app.js` → `bootstrap.js` (just sets `axios.defaults.headers['X-Requested-With']`)
- No components, no router, no pages

### Tests
- Two placeholder tests (`tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`). Zero real coverage.

### Tooling present
- Laravel Pint (PHP formatter)
- PHPUnit 11
- Pail (log streamer)
- `composer run dev` runs `php artisan serve` + `queue:listen` + `pail` + `npm run dev` concurrently

### Tooling missing
- ESLint, Prettier, frontend tests, pre-commit hooks, CI workflow, Larastan/PHPStan, README beyond Laravel boilerplate

---

## 3. Weak Areas & Broken Patterns (prioritized)

### P0 — Security / correctness, must fix
1. **`/api/generate` is publicly callable** — anyone can spend your Gemini quota and post to your social accounts.
2. **Social `access_token` stored as plaintext** in DB — should be `encrypted` cast.
3. **Gemini API key handling** — read from `.env` (OK) but no failure path if missing; key not in `.env.example` so onboarding silently breaks.
4. **No input validation** on `topic` — passed straight into the LLM prompt via string interpolation (prompt-injection-friendly).
5. **LinkedIn integration broken** (hardcoded `YOUR_LINKEDIN_ID`).
6. **Twitter integration is a silent no-op** that logs `status='success'` — your `PostLog` table lies.
7. **Migration filename bug** `create_post_logs_table.php.php`.
8. **Schedule table missing FK to prompts** — relationship will not work as written.

### P1 — Reliability / design
9. **Synchronous social posting** inside the HTTP request — slow APIs will hang/timeout the user. Should be a queued job.
10. **Scheduler runs every 5 min with a fixed topic** — 288 generations/day, no cap, no variety. DB will bloat; you'll hit Gemini quotas fast.
11. **No error handling** in `OpenAIService` (`$response['candidates'][0]…` will fatally null-chain on a Gemini error). No try/catch in `PromptController`.
12. **Misnamed class** `OpenAIService` actually calls Gemini — will confuse every future contributor.
13. **No relationships from `User`** — multi-user posture impossible without schema changes.
14. **Sanctum installed but unused** — either wire it up or remove it.
15. **No tests for any real path.**

### P2 — Hygiene
16. SQLite file `ai-prompt` at repo root (wrong location, no extension).
17. README is the default Laravel marketing copy — no project-specific docs.
18. No `config/cors.php` published (will matter the moment a real SPA is added).
19. No CI, no lint config for JS, no pre-commit hooks.
20. `dd()` debug calls left commented in `PromptController` and `OpenAIService`.

---

## 4. Decisions (Locked In)

You answered the strategic questions. The plan below reflects these choices:

| # | Decision | Choice |
|---|---|---|
| 1 | Frontend direction | **Blade-only for this round.** No React/Inertia install. Build the admin UI in Blade + Tailwind + minimal Alpine/vanilla JS where needed. |
| 2 | Auth scope | **Multi-user.** Each user owns their own prompts, social accounts, schedules. Adds `user_id` columns + query scoping + Laravel Breeze (Blade flavour) for auth scaffolding. |
| 3 | Production DB | **MySQL.** Switch `DB_CONNECTION` to `mysql`; keep SQLite `:memory:` for the test suite. |
| 4 | Twitter | **Remove.** Drop `twitter` from the platform enum, remove its branch from `SocialPostService::post`, no Twitter option in the UI. Can be added back later. |

---

## 4.5 Progress

Status as of the most recent commit on `main`. Update this section at the start of each phase.

| Phase | Status | Notes |
|---|---|---|
| 0 — Repo hygiene | ✅ done | 6 commits; merged to main. Misplaced SQLite moved, double-`.php.php` fixed, real README, `.env.example` documented. |
| 1 — Backend hardening | ✅ done | 14 commits; merged. GeminiService rename, typed `GeminiException`, `GeneratePromptRequest` validation, `{ok,data}`/`{ok,error}` envelope, throttle, encrypted token, FK on schedules, enum casts, factories, 7-test feature suite. |
| 2 — Multi-user auth | ✅ done | 10 commits; merged. Laravel Breeze (Blade), `user_id` FKs on prompts/schedules/social_accounts, model relationships, `/api/generate` requires `auth`, Sanctum removed, `UserIsolationTest`. **36 tests passing.** |
| 3 — Async + scheduling | ✅ done | 8 commits; merged. PostPromptJob queued with retries + failed() -> PostLog; SOCIAL_POSTING_DRY_RUN gate; service refactored from 120 -> 24 lines; scheduler now Schedule-table-driven, every minute. **44 tests passing.** |
| 4 — Platform cleanup | ✅ done | 7 commits; merged. Twitter dropped from enum + job; LinkedIn `author_urn` column + runtime check + form-request validation. **51 tests passing.** |
| 5 — Blade admin UI | ✅ done | 8 commits; merged. Dashboard, prompts/social-accounts/schedules CRUD, post-logs view. **56 tests passing at merge.** |
| 5b — SaaS UI redesign | ⏸️ paused mid-flight at Stage C | Stages A + B done; Publish Center detour (B.5) shipped on `feat/publishing-flow`. Stages C–K remain. **Resumes after Phase 6.** See `docs/ui-redesign-plan.md` + `docs/publishing-flow-plan.md`. |
| 6 — Laravel Passport | 🔧 in progress | Branch `feat/phase-6-passport`. Hybrid auth: Breeze sessions for Blade dashboard (unchanged) + Passport bearer tokens for `/api/*`. Fully additive. **Renamed from "Ops & DX"** to reflect the new user-locked roadmap (auth + observability prioritised over CI tooling). See `docs/phase-6-passport-plan.md`. |
| 7 — Publication lifecycle | ⏳ pending | After 5b resumes + finishes. New `publications` table (Option C: separate from `post_logs`), state machine (draft → pending → queued → processing → scheduled → sent → failed → cancelled → retried), cancellation UI. |
| 8 — Audit + auth log + API request log | ⏳ pending | After Phase 7. `spatie/laravel-activitylog` for entity audit; `auth_events` table for login/logout/failed; `LogApiRequests` middleware for `/api/*` traffic; `/activity` timeline UI. |
| 9 — Ops & DX (formerly Phase 6) | ⏳ pending | GitHub Actions CI, Larastan, Husky pre-commit, deploy docs, composer security advisories sweep. Pushed back from Phase 6's original slot. |

---

## 5. Proposed Phased Development Plan (overview)

> **Source of truth for execution is now Section 10 — Line-by-Line Execution Steps.** This section remains as a high-level summary of each phase's intent. Section 10 expands it into per-commit steps you can run, review, and ship one at a time.

Phases are ordered so each one leaves the app in a working, deployable state. Nothing in a later phase depends on you having approved phases that come after it.

### Phase 0 — Repo hygiene (small, safe, no behaviour change)
- Move the misplaced `ai-prompt` SQLite file to `database/database.sqlite`; add the new path to `.gitignore`.
- Rename `…create_post_logs_table.php.php` → `…create_post_logs_table.php`.
- Add `GEMINI_API_KEY=` and the MySQL `DB_*` block (uncommented) to `.env.example` with comments.
- Remove commented-out `dd()` calls in `PromptController` and `OpenAIService`.
- Replace boilerplate `README.md` with project-specific docs (setup, env vars, how to run, current limitations).
- Strip the broken `@auth`/login/register/dashboard links from `welcome.blade.php` (they will come back properly in Phase 2 via Breeze).

### Phase 1 — Backend hardening (no API contract change yet)
- Rename `OpenAIService` → `GeminiService` (file move + class rename + DI usages).
- Add a `FormRequest` (`GeneratePromptRequest`) for `POST /api/generate` — `topic`: required, string, 3–200 chars, sanitized.
- Wrap `PromptController::generate()` in try/catch; return structured error JSON (`{ ok, data, error: { code, message } }`).
- Fix `GeminiService` to handle missing key / non-200 / missing-keys-in-response gracefully (throws a typed `GeminiException` the controller maps to 502).
- Add `encrypted` cast on `SocialAccount::$casts['access_token']`.
- New migration to add `foreignId('prompt_id')->constrained()->cascadeOnDelete()` to `schedules` (do NOT edit the historic migration if it has already run anywhere).
- Add native PHP enums + Eloquent enum casts for `Prompt.status` and `PostLog.status`.
- Add `throttle:10,1` middleware to `/api/generate`.
- Feature tests: happy path, validation 422, Gemini failure via `Http::fake()`.

### Phase 2 — Multi-user authentication
- Install **Laravel Breeze (Blade flavour)** — gives login/register/password-reset/email-verify routes + Blade views out of the box.
- Add `user_id` foreign keys via new migrations to: `prompts`, `schedules`, `social_accounts`. Backfill existing rows to the first user (or wipe — clarify before running).
- Add `User::prompts()`, `User::socialAccounts()`, `User::schedules()` relationships.
- Add `belongsTo(User)` on `Prompt`, `Schedule`, `SocialAccount`.
- Global scope or explicit `auth()->user()->prompts()` query in every controller — pick one and document it.
- Apply `auth` middleware to `/api/generate` (Breeze gives us session-based auth; Sanctum SPA cookie mode if we later want JS calls — but Blade-only means session auth is enough).
- Remove unused Sanctum package from `composer.json` if we don't need API tokens (or keep it for future).
- Tests: anonymous → redirect to login; authenticated → 200; user A cannot see user B's data.

### Phase 3 — Async + scheduling fixes
- Create `PostPromptJob` (queued). `SocialPostService::post()` dispatches one job per active `SocialAccount`.
- `PromptController::generate()` persists the `Prompt` and returns 201 immediately; posting happens in the background.
- Replace the fixed-topic `everyFiveMinutes()` scheduler with a `Schedule`-table-driven approach: the command runs `everyMinute()`, reads active `Schedule` rows whose `post_time` matches the current minute, dispatches `PostPromptJob` for each.
- `QUEUE_CONNECTION=database` (already configured) — make sure `composer run dev` runs `queue:listen`.
- `failed_jobs` monitoring; failed dispatch writes a `PostLog` row with `status=failed`.

### Phase 4 — Platform integrations cleanup
- **Drop Twitter:** new migration to update `social_accounts.platform` enum to `('facebook','instagram','linkedin')`; remove the Twitter branch from `SocialPostService::post`; remove Twitter from any UI options.
- **LinkedIn:** add `author_urn` column to `social_accounts`; replace the hardcoded `YOUR_LINKEDIN_ID` with `$account->author_urn`. Validate on save.
- Add a `dry_run` mode (env flag `SOCIAL_POSTING_DRY_RUN=true`) so local development stops hitting real APIs. When on, `PostLog` records `status=success, response='[DRY RUN]'`.

### Phase 5 — Blade admin UI
Because we're going Blade + multi-user, every operator-facing flow needs a page. Build with Breeze's existing layout + Tailwind, no SPA framework:
- Dashboard (`/dashboard`) — recent prompts, last post status per platform, quick "Generate now" button.
- Prompts: list, create form (calls `/api/generate`), detail page with `PostLog` timeline.
- Social Accounts CRUD: connect/disconnect Facebook / Instagram / LinkedIn. Token input is masked; `author_urn` field for LinkedIn.
- Schedules CRUD: pick a prompt + time + active flag.
- Post Logs view: filterable by platform/status.
- Use Alpine.js (3 KB) for any small interactive bits — no React needed.

### Phase 5b — SaaS UI redesign (paused mid-flight)
Started after Phase 5 merged. Stages A + B (foundation + sidebar shell) shipped on `feat/saas-ui-redesign`; Publish Center detour (B.5) shipped on `feat/publishing-flow`. **Paused at Stage C** by user direction to interleave Phase 6 first.
- See `docs/ui-redesign-plan.md` for the full stage list (A through K).
- See `docs/publishing-flow-plan.md` for the B.5 Publish Center detour (manual selective publishing flow).

### Phase 6 — Laravel Passport (hybrid auth)
**Renamed from "Ops & DX"** per the user-locked roadmap (auth + observability prioritised over CI tooling; Ops & DX moved to Phase 9).
- `composer require laravel/passport ^12`; publish migrations + config.
- Add `api` guard (driver: `passport`) to `config/auth.php`, alongside existing `web` (session) guard. Both resolve to the same `User` model.
- Add `HasApiTokens` trait to `User`.
- Flip `/api/generate` middleware from `auth` → `auth:api` (this resolves CRITICAL-1 from `docs/qa-report.md`).
- Personal access tokens via tinker (UI deferred to Phase 5b Stage J or Phase 7).
- See `docs/phase-6-passport-plan.md` for the full architecture decision record + commit-by-commit roadmap.

### Phase 7 — Publication lifecycle (after 5b resumes + finishes)
- New `publications` table as parent lifecycle row owning 1–N `post_logs` (per-attempt event log; kept exactly as-is).
- State enum: `draft → pending → queued → processing → scheduled → sent → failed → cancelled → retried`.
- Refactor `PublishController::store` + `PostPromptJob` to thread `publication_id` and update state on each transition.
- New `/publications` UI replacing or augmenting `/post-logs`: filters, state badges, expandable error rows, cancellation button on scheduled rows.

### Phase 8 — Audit + auth log + API request log
- `spatie/laravel-activitylog` for entity audit (`Prompt`, `SocialAccount`, `Schedule`, `Publication`, `User`).
- `auth_events` table written by Laravel auth event listeners (`Login`, `Logout`, `Failed`, `Lockout`, `PasswordReset`).
- `LogApiRequests` middleware writing `api_requests` rows (user_id, token_id, method, path, status, ip, duration_ms).
- Unified `/activity` timeline merging all three sources chronologically.

### Phase 9 — Ops & DX (was Phase 6)
- `.github/workflows/ci.yml` — runs `composer install`, `pint --test`, `php artisan test` on every PR.
- Larastan baseline at level 5.
- Pre-commit hook (Husky + lint-staged) running Pint on staged PHP files.
- README deploy section: MySQL prod config, queue worker (supervisord snippet), scheduler cron entry, Gemini key rotation, Passport key rotation.
- `composer audit` sweep (currently 7 advisories on `symfony/*`).

---

## 6. Files Most Likely to Change (reference, for when we start)

Backend
- [routes/api.php](ai-prompt-system/routes/api.php) — auth + throttle + validation
- [app/Http/Controllers/PromptController.php](ai-prompt-system/app/Http/Controllers/PromptController.php) — error handling, queue dispatch
- [app/Services/OpenAIService.php](ai-prompt-system/app/Services/OpenAIService.php) — rename, hardening
- [app/Services/SocialPostService.php](ai-prompt-system/app/Services/SocialPostService.php) — LinkedIn config, Twitter decision, become a job-dispatcher rather than a synchronous fan-out
- [app/Console/Commands/PostToSocial.php](ai-prompt-system/app/Console/Commands/PostToSocial.php) — read from `Schedule` instead of running blindly
- [routes/console.php](ai-prompt-system/routes/console.php) — change cadence to `everyMinute()` keyed on `Schedule.post_time`
- [app/Models/SocialAccount.php](ai-prompt-system/app/Models/SocialAccount.php) — `encrypted` cast, `author_urn` field
- [database/migrations/2026_04_19_162241_create_schedules_table.php](ai-prompt-system/database/migrations/2026_04_19_162241_create_schedules_table.php) — add FK (new migration; do not edit historic one if it's been run anywhere)
- [database/migrations/2026_04_19_173659_create_post_logs_table.php.php](ai-prompt-system/database/migrations/2026_04_19_173659_create_post_logs_table.php.php) — rename

Frontend (only if SPA path chosen)
- `package.json` — add React, react-router, react-query/zustand, eslint, vitest
- `resources/js/app.js` + new `resources/js/App.jsx`, `resources/js/pages/*`, `resources/js/api/client.js`

Config
- [.env.example](ai-prompt-system/.env.example) — add `GEMINI_API_KEY`, document
- [README.md](ai-prompt-system/README.md) — replace with real docs

---

## 7. How We'll Verify Each Phase

- **Phase 0:** `php artisan migrate:fresh` succeeds against MySQL; `git status` clean; `composer run dev` boots without 404s in Blade; `.env.example` documents every required key.
- **Phase 1:** `php artisan test` green; `curl POST /api/generate` returns 422 on bad input, 201 on good input, structured error JSON on Gemini failure (simulated with `Http::fake()`); rate-limit returns 429 after the 10th request.
- **Phase 2:** anonymous request → redirect to `/login`; authenticated user → 201; user A's prompts/social accounts invisible to user B (test asserts on Eloquent + on rendered Blade).
- **Phase 3:** `/api/generate` returns within ~200 ms; jobs visible in `jobs` table and consumed by `queue:work`; `PostLog` rows reflect real outcomes including failures.
- **Phase 4:** Twitter is gone from enum/UI/service (grep proves zero references); LinkedIn posts use the per-account `author_urn`; with `SOCIAL_POSTING_DRY_RUN=true`, no outbound HTTP is made (verified via `Http::preventStrayRequests()`).
- **Phase 5:** Manual click-through in the browser: register → login → generate → see in history → connect a social account → schedule a post → view log. Each page renders without errors for a fresh user.
- **Phase 6:** Open a PR; CI green; pre-commit hook blocks a deliberately mis-formatted file.

---

## 8. Commit Strategy

One PR per phase. Within a phase, multiple small commits — one logical change each — so reverts are cheap. Every commit message includes:
- *what changed* (one line subject)
- *why* (one short paragraph)
- *risk / impact* (one line)

I will not bundle unrelated fixes into a single commit, and I will not refactor adjacent code "while we're in there" unless you ask for it.

---

## 9. Working Defaults for Open Clarifications

I'll proceed with these defaults unless you say otherwise; I'll re-confirm at the relevant step:
- **Phase 1 service rename:** keep **Gemini**, rename class to `GeminiService`. (Switching to OpenAI is bigger work and you already have a Gemini key path.)
- **Phase 2 backfill:** **wipe** the MySQL DB before adding `user_id` columns. The MySQL DB is greenfield (`php artisan migrate` ran on an empty schema today), so wiping costs nothing. I will re-confirm before running.
- **Phase 3 scheduler TZ:** **server timezone** for now (simpler). Per-user TZ can come later if you add users in multiple regions.
- **Phase 6 CI host:** **GitHub Actions** (repo is on GitHub).

---

## 10. Line-by-Line Execution Steps

Each step below is sized to be one commit. Most include the proposed commit subject so the diffs stay readable. Verification is what I'll run after the change to prove nothing broke. **One PR per phase**, so steps within a phase land on a single feature branch.

### Phase 1 — Backend hardening (branch `feat/phase-1-backend-hardening`)

**1.1 Rename `OpenAIService` → `GeminiService`**
- Files: `app/Services/OpenAIService.php` → `app/Services/GeminiService.php`; update class name + every importer (`app/Http/Controllers/PromptController.php`, `app/Console/Commands/PostToSocial.php`).
- Verify: `php artisan tinker` → `app(App\Services\GeminiService::class)` returns instance; `grep -r OpenAIService` returns no hits.
- Commit: `refactor(services): rename OpenAIService to GeminiService`

**1.2 Centralize Gemini config in `config/services.php`**
- Files: `config/services.php` — add `'gemini' => ['api_key' => env('GEMINI_API_KEY'), 'model' => env('GEMINI_MODEL', 'gemini-flash-latest')]`. Update `GeminiService` to read `config('services.gemini.api_key')` instead of `env()`.
- Verify: `php artisan config:show services.gemini` shows values.
- Commit: `refactor(services): centralize Gemini config in services.php`

**1.3 Add typed `GeminiException`**
- Files: `app/Exceptions/GeminiException.php` (new).
- Verify: `php -l` clean.
- Commit: `feat(services): typed GeminiException`

**1.4 Harden `GeminiService` error handling**
- Files: `app/Services/GeminiService.php`. Throw `GeminiException` when: API key missing, HTTP response is `failed()`, or response JSON lacks the expected `candidates[0].content.parts[0].text` path.
- Verify: feature test in step 1.18.
- Commit: `feat(services): GeminiService throws on missing key, HTTP failure, malformed response`

**1.5 Add `GeneratePromptRequest` form request**
- Files: `app/Http/Requests/GeneratePromptRequest.php` (new). Rules: `topic` → `required|string|min:3|max:200`. `authorize()` returns `true` for now (auth added in Phase 2).
- Verify: `php -l` clean.
- Commit: `feat(api): GeneratePromptRequest validation`

**1.6 Wire `GeneratePromptRequest` into `PromptController`**
- Files: `app/Http/Controllers/PromptController.php` — replace `Request` with `GeneratePromptRequest` and use `$request->validated('topic')`.
- Verify: `curl -X POST localhost:8000/api/generate -H "Accept: application/json"` → 422 with field errors; with `topic=ai` → 422 (min:3); with `topic=hello` → still works (will fail Gemini call without key — see 1.4).
- Commit: `feat(api): use GeneratePromptRequest in PromptController`

**1.7 Structured JSON error envelope + try/catch in controller**
- Files: `app/Http/Controllers/PromptController.php`. Wrap in try/catch; map `GeminiException` → 502 with `{ok:false, error:{code,message}}`; on success return `{ok:true, data: PromptResource}`. Create `app/Http/Resources/PromptResource.php`.
- Verify: feature tests in 1.17-1.18 cover both branches.
- Commit: `feat(api): structured success/error envelope on /api/generate`

**1.8 Rate-limit `/api/generate`**
- Files: `routes/api.php` — wrap route with `->middleware('throttle:10,1')`.
- Verify: 11 rapid `curl` calls → last returns 429 with `Retry-After` header.
- Commit: `feat(api): throttle /api/generate to 10 req/min`

**1.9 Encrypt `SocialAccount.access_token` at rest**
- Files: `app/Models/SocialAccount.php` — add `protected $casts = ['access_token' => 'encrypted', 'platform' => 'string'];`. Note: existing rows must be re-saved to encrypt; for our greenfield DB, no-op.
- Verify: tinker — `SocialAccount::factory()->create()` then query raw column via `DB::table('social_accounts')->first()->access_token` shows base64 garbage, while `$model->access_token` decrypts cleanly.
- Commit: `feat(security): encrypt SocialAccount.access_token at rest`

**1.10 Add `prompt_id` FK to `schedules`**
- Files: `database/migrations/{ts}_add_prompt_id_to_schedules.php` (new). `Schema::table('schedules', fn($t) => $t->foreignId('prompt_id')->after('id')->constrained()->cascadeOnDelete());`
- Verify: `php artisan migrate`; `DESCRIBE schedules` shows the FK; inserting a row with invalid `prompt_id` fails.
- Commit: `feat(db): add prompt_id FK to schedules`

**1.11 `PromptStatus` enum**
- Files: `app/Enums/PromptStatus.php` (new) — `Pending`, `Posted` as string-backed cases (`pending`, `posted`).
- Commit: `feat(models): PromptStatus enum`

**1.12 Cast `Prompt.status` to `PromptStatus`**
- Files: `app/Models/Prompt.php` — add `$casts = ['status' => PromptStatus::class];`.
- Verify: tinker — `Prompt::factory()->create()->status` returns `PromptStatus::Pending`.
- Commit: `feat(models): cast Prompt.status to PromptStatus enum`

**1.13 `PostLogStatus` enum**
- Files: `app/Enums/PostLogStatus.php` (new) — `Success`, `Failed`.
- Commit: `feat(models): PostLogStatus enum`

**1.14 Cast `PostLog.status` to enum**
- Files: `app/Models/PostLog.php` — add cast.
- Commit: `feat(models): cast PostLog.status to PostLogStatus enum`

**1.15 Add missing factories**
- Files: `database/factories/PromptFactory.php`, `SocialAccountFactory.php`, `ScheduleFactory.php`, `PostLogFactory.php` (all new).
- Verify: tinker — `Prompt::factory()->create()` etc. succeed.
- Commit: `test: factories for Prompt, SocialAccount, Schedule, PostLog`

**1.16 Feature test — happy path**
- Files: `tests/Feature/Api/GeneratePromptTest.php` (new). `Http::fake([...gemini... => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'hello']]]]]], 200)])`. POST → 201 with `{ok:true, data:{...}}`; assert `prompts` row created.
- Verify: `php artisan test --filter=GeneratePromptTest::test_generates_prompt_successfully`.
- Commit: `test(api): happy path for /api/generate`

**1.17 Feature test — validation 422**
- Files: same. Empty body, short topic, long topic.
- Commit: `test(api): validation cases for /api/generate`

**1.18 Feature test — Gemini failure → 502**
- Files: same. `Http::fake([...gemini... => Http::response(['error' => 'oops'], 500)])`. Assert 502 with error envelope, no prompt row created.
- Commit: `test(api): upstream Gemini failure path`

**1.19 Phase 1 PR**
- Open PR `feat/phase-1-backend-hardening` → `main`. CI not yet wired (that's Phase 6), so manual review.

---

### Phase 2 — Multi-user authentication (branch `feat/phase-2-auth`)

**2.0 Confirm wipe-vs-backfill** (interactive checkpoint, no code)
- Re-confirm wipe decision. If you've added real prompts/accounts/schedules by then, switch to backfill.

**2.1 Install Laravel Breeze (Blade flavour)**
- `composer require laravel/breeze --dev`
- `php artisan breeze:install blade --no-interaction`
- `npm install`
- Verify: `routes/auth.php` exists; `/login` and `/register` render; `php artisan migrate` runs Breeze's added migrations cleanly.
- Commit: `feat(auth): install Laravel Breeze (Blade)`

**2.2 Add `user_id` to `prompts`**
- Files: `database/migrations/{ts}_add_user_id_to_prompts.php`. `$t->foreignId('user_id')->after('id')->constrained()->cascadeOnDelete();`
- Pre-step if wiping: `php artisan migrate:fresh` (re-confirms 2.0).
- Verify: `DESCRIBE prompts`.
- Commit: `feat(db): add user_id to prompts`

**2.3 Add `user_id` to `schedules`**
- Same pattern. Commit: `feat(db): add user_id to schedules`

**2.4 Add `user_id` to `social_accounts`**
- Same pattern. Commit: `feat(db): add user_id to social_accounts`

**2.5 `User` relationships**
- Files: `app/Models/User.php` — `prompts()`, `socialAccounts()`, `schedules()` (`hasMany`).
- Verify: tinker — `User::first()->prompts` returns Collection.
- Commit: `feat(models): User hasMany prompts/socialAccounts/schedules`

**2.6 `belongsTo(User)` on owned models**
- Files: `app/Models/Prompt.php`, `Schedule.php`, `SocialAccount.php` — add `user()` relation and include `user_id` in `$fillable`.
- Commit: `feat(models): belongsTo User on owned models`

**2.7 Scope `PromptController::generate` to current user**
- Files: `app/Http/Controllers/PromptController.php`. Replace `Prompt::create(...)` with `$request->user()->prompts()->create(...)`.
- Verify: covered by tests in 2.10.
- Commit: `feat(api): scope prompt creation to authenticated user`

**2.8 Require auth on `/api/generate`**
- Files: `routes/api.php` — wrap in `Route::middleware('auth')->group(...)`.
- Verify: anonymous POST → 401/redirect; with `actingAs($user)` → 201.
- Commit: `feat(api): require auth on /api/generate`

**2.9 Decide on Sanctum**
- Files: `composer.json`. Since Blade-only with session cookies suffices, remove `laravel/sanctum`. (Keep if you anticipate token-based API consumers soon.)
- Verify: `composer remove laravel/sanctum`; tests still pass.
- Commit: `chore(deps): remove unused laravel/sanctum`

**2.10 Update existing tests for auth**
- Files: `tests/Feature/Api/GeneratePromptTest.php` — add `User::factory()->create()` + `actingAs()` to existing tests. Add `test_unauthenticated_request_returns_401`.
- Commit: `test(api): authenticate test cases for /api/generate`

**2.11 User-isolation test**
- Files: `tests/Feature/Security/UserIsolationTest.php` (new). User A creates a prompt; assert `userB->prompts` doesn't include it; assert direct route access for user B fails.
- Commit: `test(security): prompt isolation between users`

**2.12 Phase 2 PR**

---

### Phase 3 — Async + scheduling (branch `feat/phase-3-queues`)

**3.1 `PostPromptJob`**
- `php artisan make:job PostPromptJob`. Files: `app/Jobs/PostPromptJob.php`. Constructor takes `SocialAccount $account` + `Prompt $prompt`. Move per-platform HTTP logic from `SocialPostService` into `handle()`.
- Verify: tinker — `PostPromptJob::dispatchSync($acct, $prompt)` runs.
- Commit: `feat(jobs): introduce PostPromptJob`

**3.2 Refactor `SocialPostService::post` to dispatch**
- Files: `app/Services/SocialPostService.php` — replace synchronous loop with `foreach ($accounts as $a) { PostPromptJob::dispatch($a, $prompt); }`.
- Verify: `Bus::fake()` test in 3.7 asserts dispatch count.
- Commit: `refactor(services): SocialPostService dispatches jobs`

**3.3 `SOCIAL_POSTING_DRY_RUN` config + honour it in job**
- Files: `config/services.php` — add `'social' => ['dry_run' => env('SOCIAL_POSTING_DRY_RUN', false)]`. In `PostPromptJob::handle()`, early-return + write `PostLog{status: success, response: '[DRY RUN]'}` when dry-run is on.
- Verify: with `SOCIAL_POSTING_DRY_RUN=true`, `Http::preventStrayRequests()` test passes.
- Commit: `feat(jobs): honour SOCIAL_POSTING_DRY_RUN`

**3.4 Job `failed()` handler**
- Files: `app/Jobs/PostPromptJob.php` — `failed(Throwable $e)` writes `PostLog{status: failed, response: $e->getMessage()}`.
- Verify: test in 3.7.
- Commit: `feat(jobs): log job failures to PostLog`

**3.5 Drive scheduler from `Schedule` rows**
- Files: `app/Console/Commands/PostToSocial.php`. New handle(): `Schedule::active()->whereTime('post_time', now()->format('H:i:00'))->with('prompt.user.socialAccounts')->each(...)`. For each schedule, dispatch a `PostPromptJob` per active social account of that prompt's user.
- Commit: `feat(console): drive PostToSocial from Schedule table`

**3.6 Run scheduler every minute**
- Files: `routes/console.php` — `Schedule::command('post:social')->everyMinute();` (replaces `everyFiveMinutes`).
- Verify: `php artisan schedule:list` shows every-minute entry.
- Commit: `feat(console): scheduler runs every minute`

**3.7 Job tests (success + failure)**
- Files: `tests/Feature/Jobs/PostPromptJobTest.php` (new). `Http::fake()` per platform; assert `PostLog` rows; force exception → assert `failed()` ran.
- Commit: `test(jobs): cover PostPromptJob`

**3.8 Scheduler command test**
- Files: `tests/Feature/Console/PostToSocialTest.php` (new). Travel time to a known minute, seed an active `Schedule` with that `post_time`, `Bus::fake()`, run command, assert dispatch count.
- Commit: `test(console): cover PostToSocial command`

**3.9 Update README dev workflow**
- Files: `README.md` — note `php artisan queue:work` requirement; mention `composer run dev` already includes `queue:listen`.
- Commit: `docs: note queue worker requirement`

**3.10 Phase 3 PR**

---

### Phase 4 — Platform cleanup (branch `feat/phase-4-platforms`)

**4.1 Delete any existing twitter rows**
- Pre-step (data, not code): `DELETE FROM social_accounts WHERE platform='twitter';`. With confirmation. Skippable if no such rows.
- No commit (data op).

**4.2 Migration: drop `twitter` from platform enum**
- Files: `database/migrations/{ts}_drop_twitter_from_social_accounts.php`. MySQL: `DB::statement("ALTER TABLE social_accounts MODIFY platform ENUM('facebook','instagram','linkedin') NOT NULL");`
- Verify: `DESCRIBE social_accounts`.
- Commit: `feat(db): drop twitter from social_accounts platform`

**4.3 Remove Twitter branch from `PostPromptJob`**
- Files: `app/Jobs/PostPromptJob.php`. Remove `twitter` case from `match`. Remove any Twitter-related references in `app/Services/SocialPostService.php` legacy code.
- Verify: `grep -ri twitter` returns no hits in `app/`.
- Commit: `refactor(jobs): remove unimplemented Twitter posting`

**4.4 Add `author_urn` column to `social_accounts`**
- Files: `database/migrations/{ts}_add_author_urn_to_social_accounts.php`. `$t->string('author_urn')->nullable()->after('page_id');`
- Files: `app/Models/SocialAccount.php` — add `author_urn` to `$fillable`.
- Commit: `feat(db): add author_urn to social_accounts`

**4.5 LinkedIn posting uses `$account->author_urn`**
- Files: `app/Jobs/PostPromptJob.php`. Replace `urn:li:person:YOUR_LINKEDIN_ID` with `$this->account->author_urn`. Throw if null.
- Commit: `fix(linkedin): use per-account author_urn`

**4.6 Validation: `author_urn` required when platform=linkedin**
- Files: `app/Http/Requests/StoreSocialAccountRequest.php` (new), `UpdateSocialAccountRequest.php` (new). Rule: `author_urn` → `required_if:platform,linkedin|nullable|string|max:255`.
- Commit: `feat(api): require author_urn when platform=linkedin`

**4.7 Tests**
- Files: `tests/Feature/Jobs/PostPromptJobTest.php` — LinkedIn-with-author_urn happy path + null-author_urn failure.
- Files: `tests/Feature/Validation/SocialAccountValidationTest.php` — required_if rule.
- Commit: `test: cover LinkedIn author_urn rules`

**4.8 Phase 4 PR**

---

### Phase 5 — Blade admin UI (branch `feat/phase-5-ui`)

**5.1 Scaffold admin routes**
- Files: `routes/web.php`. Inside `Route::middleware('auth')->group()`: `/dashboard`, `Route::resource('prompts', PromptManagementController::class)->only(['index','create','store','show','destroy'])`, `Route::resource('social-accounts', ...)`, `Route::resource('schedules', ...)`, `Route::get('/post-logs', [PostLogController::class, 'index'])`.
- Verify: `php artisan route:list`.
- Commit: `feat(routes): scaffold admin routes`

**5.2 `DashboardController` + view**
- Files: `app/Http/Controllers/DashboardController.php` (new). Returns counts + latest 5 prompts + latest 5 post logs, all scoped to `$request->user()`.
- Files: `resources/views/dashboard.blade.php` — replace Breeze's stub with a stats grid (prompts/accounts/schedules counts) + two side-by-side cards (recent prompts, recent posts).
- Commit: `feat(ui): dashboard with stats and recent activity`

**5.3 `PromptManagementController`**
- Files: `app/Http/Controllers/PromptManagementController.php` (new). `index` lists user's prompts; `create` shows the topic form; `store` validates with `GeneratePromptRequest`, calls `GeminiService`, persists prompt, dispatches `SocialPostService::post`, redirects to `show`; `show` renders prompt detail + post log timeline; `destroy` deletes.
- Commit: `feat(ui): PromptManagementController`

**5.4 Prompt views**
- Files: `resources/views/prompts/index.blade.php`, `create.blade.php`, `show.blade.php`. Use `x-app-layout` (from Breeze). Tailwind table for index; form (`@csrf`, textarea, submit) for create; show page renders `content` + a vertical timeline of `PostLog` rows.
- Commit: `feat(ui): prompt list / create / show views`

**5.5 `SocialAccountController`**
- Files: `app/Http/Controllers/SocialAccountController.php` (new). Full resource. Uses `StoreSocialAccountRequest` / `UpdateSocialAccountRequest`.
- Commit: `feat(ui): SocialAccountController`

**5.6 Social account views**
- Files: `resources/views/social-accounts/{index,create,edit}.blade.php`. Platform `<select>` (facebook/instagram/linkedin), masked token `<input type="password">`, `page_id`, `author_urn` (shown via `x-show="platform === 'linkedin'"` once Alpine is wired in 5.12).
- Commit: `feat(ui): social account views`

**5.7 `ScheduleController`**
- Files: `app/Http/Controllers/ScheduleController.php` (new). Full resource.
- Commit: `feat(ui): ScheduleController`

**5.8 Schedule views**
- Files: `resources/views/schedules/{index,create,edit}.blade.php`. `<select>` of user's prompts; `<input type="time">` for `post_time`; `<input type="checkbox">` for `is_active`.
- Commit: `feat(ui): schedule views`

**5.9 `PostLogController` + view**
- Files: `app/Http/Controllers/PostLogController.php` (new). Index with query-string filters: `platform`, `status`, `from`, `to`. Paginate 25.
- Files: `resources/views/post-logs/index.blade.php`. Filter bar above table.
- Commit: `feat(ui): post logs list with filters`

**5.10 Admin nav links**
- Files: `resources/views/layouts/navigation.blade.php` (from Breeze). Add: Dashboard / Prompts / Social Accounts / Schedules / Post Logs. Both desktop and responsive variants.
- Commit: `feat(ui): admin nav links`

**5.11 Real landing page**
- Files: `resources/views/welcome.blade.php` — full rewrite. Hero ("AI Prompt System"), 3-feature grid, CTAs (Log in / Get Started). Keep auth conditionals so logged-in users see "Dashboard" instead.
- Commit: `feat(ui): real landing page for AI Prompt System`

**5.12 Install Alpine.js for small interactivity**
- `npm install alpinejs`. Files: `resources/js/app.js` — `import Alpine from 'alpinejs'; window.Alpine = Alpine; Alpine.start();`. `npm run build`.
- Commit: `feat(ui): add Alpine.js`

**5.13 UI smoke tests**
- Files: `tests/Feature/Ui/AdminRoutesSmokeTest.php` (new). For each admin route, `actingAs($user)` and assert 200 (or 302 for store/destroy redirects).
- Commit: `test(ui): smoke test admin routes`

**5.14 Manual browser walk-through** (no commit)
- Register a new account → land on dashboard → create a prompt → see it in `/prompts` → add a social account (dry-run mode on) → schedule it → see `PostLog` appear within a minute via `queue:work`.

**5.15 Phase 5 PR**

---

### Phase 6 — Ops & DX (branch `feat/phase-6-ops`)

**6.1 GitHub Actions CI**
- Files: `.github/workflows/ci.yml` (new). Jobs: PHP 8.2 + Composer cache + `composer install` + `vendor/bin/pint --test` + `php artisan test`. Use a `services: mysql` block (MySQL 8) with `DB_CONNECTION=mysql` for the test job; in-memory SQLite for unit tests is fine but feature tests can use the MySQL service for fidelity.
- Verify: open a noop PR; CI green.
- Commit: `ci: GitHub Actions pipeline (pint + tests)`

**6.2 Larastan**
- `composer require --dev "larastan/larastan:^3.0"`. Files: `phpstan.neon` — extend Larastan, paths: app, level: 5.
- Verify: `vendor/bin/phpstan analyse` clean (or generate baseline with `--generate-baseline`).
- Commit: `chore(static): Larastan at level 5`

**6.3 Husky + lint-staged**
- `npm install --save-dev husky lint-staged`. `npx husky init`. Files: `.husky/pre-commit` runs `npx lint-staged`. `package.json` `lint-staged` block: `*.php` → `vendor/bin/pint --dirty`.
- Verify: stage a deliberately mis-formatted PHP file; commit; hook reformats it.
- Commit: `chore(hooks): pre-commit Pint via Husky`

**6.4 README — production deployment section**
- Files: `README.md`. Add: MySQL production config, supervisord snippet for `php artisan queue:work`, cron entry for `php artisan schedule:run`, Gemini key rotation note.
- Commit: `docs: production deployment guide`

**6.5 Phase 6 PR**

---

### Tracking

When I start a phase I'll create one TaskCreate per step above (sub-tasks of a phase task), mark them `in_progress` as I work, and `completed` after each commit. That gives you a live checklist matching this section.

### Stop / pivot points

You can stop me between any two steps. Steps within a phase share a feature branch but each commit is independent, so partial work can ship as a smaller PR if you change priorities.
