# Project continuation context — `ai-prompt-system`

> **This document hands a fresh Claude session enough state to continue work immediately.**
> Paste it (or point Claude at the file path) at the start of a new session.
> Update the **"Current state"** section at the top after every chapter of work.

---

## ⚡ TL;DR — current state

| Field | Value |
|---|---|
| Project | **AI Prompt System** — Laravel 12 SaaS that turns a topic into an AI-generated social-media post via Google Gemini, then fans the post out to Facebook / Instagram / LinkedIn through queued jobs, with per-user scheduling and post logs. |
| Current branch | **`main`** (Phase 6.6 merged) |
| Phase | **Phase 6.6 shipped.** Swagger now covers the full HTTP surface — 22 paths, ~31 operations, 9 tag groups, both SessionAuth + BearerAuth schemes. 5b ready to resume at Stage C.1. Phase 7 (Publication lifecycle) + Phase 8 (audit/auth log/API log) queued after 5b finishes. |
| Last commit | Phase 6.6 merge commit; see `git log -1` |
| Tests | **70 passed / 236 assertions** — up from 68/214. Phase 6.6 added 2 smoke tests asserting ≥20 paths in the spec + both security schemes present + 11 named paths present. |
| Build | `npm run build` clean, ~55 KB CSS bundle |
| Push policy | **Never push to GitHub.** Work stays local; merge to local `main` between phases. The user explicitly forbade pushes. |
| Next concrete action | Resume Phase 5b at Stage C.1 — rewrite `resources/views/dashboard.blade.php` using the new design-system components. See [§13 Recommended next steps](#13-recommended-next-steps). |

---

## 1. What this project is

A multi-user web app. A user signs in, enters a "topic", and the app:

1. Calls **Google Gemini** to generate a social-media post about the topic.
2. Persists it as a `Prompt` row owned by the user.
3. Dispatches one **queued `PostPromptJob`** per active social account the user has connected.
4. The job posts the content (Facebook Graph, Instagram Graph, LinkedIn UGC Posts) and records the outcome in `PostLog`.
5. The user can also set **`Schedule`** rows that re-post a prompt at a fixed time of day; a `php artisan post:social` command runs every minute (via cron) and dispatches the jobs at the matching minute.

The MVP is functional end-to-end. The current phase is **visual polish** — converting the Breeze-default admin pages into a modern SaaS dashboard.

---

## 2. Tech stack

| Layer | Tech | Notes |
|---|---|---|
| Language | PHP **8.2** | XAMPP local; required by Laravel 12 |
| Framework | **Laravel 12** (^12.0) | New skeleton style (bootstrap/app.php fluent config) |
| Auth (web) | **Laravel Breeze (Blade)** ^2.4 | Login / register / password reset / email verify / profile. Sanctum was **removed** in Phase 2 (commit `5021072`). |
| Auth (API) | **Laravel Passport** ^12 (Phase 6) | Bearer tokens via `HasApiTokens` on `User`. Personal access tokens for scripted/mobile callers. RSA keys live in `storage/oauth-*.key` (gitignored). The `api` guard (driver: `passport`) is separate from `web` (session); both resolve to the same `User`. |
| DB | **MySQL** (XAMPP, MariaDB 10.4) in dev; same in prod target. SQLite `:memory:` in tests (`phpunit.xml`). |
| Frontend | **Blade + Tailwind v3 + Alpine.js**. **No React/Inertia/Vue.** Tailwind was migrated v4 → v3 when Breeze was installed (commit `e3b7c95`). |
| Icons | **Heroicons (outline v2)** inlined via `<x-icon>` Blade component. No CDN, no JS lib. |
| Build | Vite 7 with `laravel-vite-plugin` |
| Queue | `database` driver (jobs in MySQL `jobs` table). Run with `php artisan queue:work`. |
| Scheduler | Laravel cron via `php artisan schedule:run` every minute (production). Locally invoked manually or via `composer run dev`. |
| AI | **Google Gemini** (`gemini-flash-latest` by default). Service file is `app/Services/GeminiService.php` — was originally `OpenAIService` but **calls Gemini**; renamed in Phase 1 commit `1982345`. |
| Social APIs | Facebook Graph (`/{page_id}/feed`), Instagram Graph (two-step media container + publish), LinkedIn UGC Posts. **Twitter was deliberately removed** in Phase 4. |

---

## 3. Repository layout

Repo root is `D:\Amit\ai-prompt-system`. Standard Laravel layout. Files added by this project:

```
app/
  Console/Commands/PostToSocial.php           # scheduler tick; reads Schedule rows
  Enums/
    PostLogStatus.php                         # Success | Failed
    PromptStatus.php                          # Pending | Posted
  Exceptions/
    GeminiException.php                       # typed exception (missing key, HTTP failure, malformed)
  Http/
    Controllers/
      Auth/*                                  # Breeze controllers (untouched)
      DashboardController.php                 # /dashboard
      PostLogController.php                   # /post-logs (filterable)
      ProfileController.php                   # Breeze (untouched)
      PromptController.php                    # /api/generate (JSON API); no longer auto-publishes
      PromptManagementController.php          # /prompts/* (UI); no longer auto-publishes
      PublishController.php                   # /publish (Publish Center) — manual selective publish
      ScheduleController.php                  # /schedules/*
      SocialAccountController.php             # /social-accounts/*
    Requests/
      GeneratePromptRequest.php               # topic: required|string|3..200
      PublishPromptRequest.php                # prompt_id + account_ids[] (ownership via exists:…,user_id,X), schedule_mode (now|later), publish_at
      StoreSocialAccountRequest.php           # platform, access_token, page_id, required_if linkedin -> author_urn
      UpdateSocialAccountRequest.php          # ownership check in authorize()
      Auth/LoginRequest.php                   # Breeze
      ProfileUpdateRequest.php                # Breeze
    Resources/PromptResource.php              # API envelope shape
  Jobs/PostPromptJob.php                      # queued per-platform post; failed() -> PostLog
  OpenApi/                                    # NEW (Phase 6.5): attribute-only doc classes for Swagger
    OpenApiSpec.php                           # OA\Info + OA\Server + OA\SecurityScheme (BearerAuth)
    Schemas/
      ApiEnvelope.php                         # SuccessEnvelope + ErrorEnvelope reusable shapes
      GeneratePromptRequest.php               # POST /api/generate body schema
      PromptResource.php                      # data field schema for successful generate responses
      ValidationError.php                     # Laravel's native 422 shape
  Models/
    PostLog.php                               # status PostLogStatus, belongsTo Prompt
    Prompt.php                                # status PromptStatus, belongsTo User, hasMany Schedule, hasMany PostLog (logs())
    Schedule.php                              # belongsTo User, belongsTo Prompt, scopeActive()
    SocialAccount.php                         # belongsTo User, access_token cast 'encrypted'
    User.php                                  # hasMany prompts/schedules/socialAccounts; +HasApiTokens (Passport, Phase 6)
  Services/
    GeminiService.php                         # throws GeminiException on failures
    SocialPostService.php                     # post($prompt) -> broadcast to all accounts;
                                              # postToAccounts($prompt, $ids, ?$publishAt) -> selective + optional delayed dispatch
  View/Components/
    AppLayout.php                             # Breeze
    GuestLayout.php                           # Breeze

config/auth.php                                # web + api (Passport) guards; Phase 6
config/l5-swagger.php                          # NEW (Phase 6.5): Swagger config; published defaults
config/passport.php                            # NEW (Phase 6): Passport config; published defaults
config/services.php                            # gemini.* and social.dry_run blocks

database/
  factories/                                  # User (Breeze) + Prompt, Schedule, SocialAccount, PostLog
  migrations/                                 # 18 migrations — 13 app + 5 Passport (oauth_*); see §4

storage/
  api-docs/api-docs.json                      # generated OpenAPI 3.0 spec (Phase 6.5) — gitignored build artifact
  oauth-private.key                           # RSA private key (Passport, Phase 6) — gitignored
  oauth-public.key                            # RSA public key (Passport, Phase 6) — gitignored

resources/
  css/app.css                                 # Tailwind + body slate-50 + focus rings
  js/app.js + bootstrap.js                    # default Breeze JS + Alpine wired in via app.js
  views/
    layouts/
      app.blade.php                           # 5b: sidebar + topbar shell
      guest.blade.php                         # Breeze; still centred-card (5b H.1 rewrites)
      partials/sidebar.blade.php              # NEW 5b: dark sidebar; Publish Center entry added;
                                              # "Social accounts" relabeled "Accounts"
    components/
      icon.blade.php                          # NEW 5b
      card / button / badge / stat / empty-state / page-header / flash / sidebar-link
                                              # 5b additions
      application-logo / dropdown / dropdown-link / modal / nav-link /
        responsive-nav-link / input-label / input-error / text-input /
        primary-button / secondary-button / danger-button / auth-session-status
                                              # Breeze; nav-link + responsive-nav-link are
                                              # now unused (kept; remove in cleanup pass)
    auth/                                     # Breeze: login, register, forgot, reset, verify, confirm
    profile/                                  # Breeze: edit + 3 partials
    dashboard.blade.php                       # Phase 5 styling (replaced in 5b C.1)
    welcome.blade.php                         # Phase 5 styling (replaced in 5b I.1)
    prompts/{index,create,show}.blade.php
    publish/index.blade.php                   # NEW: Publish Center — pick prompt + accounts + when
    social-accounts/{index,create,edit,_form}.blade.php
    schedules/{index,create,edit,_form}.blade.php
    post-logs/index.blade.php

routes/
  api.php                                     # POST /api/generate (auth:api Passport + throttle:10,1)
  web.php                                     # GET / + auth-protected /dashboard, /profile, /prompts,
                                              # /social-accounts, /publish (GET+POST), /schedules, /post-logs
                                              # PLUS auto-registered by L5 Swagger (Phase 6.5):
                                              #   GET /api/documentation (Swagger UI shell)
                                              #   GET /docs (OpenAPI 3.0 JSON spec)
                                              #   GET /docs/asset/{asset} (UI assets)
                                              #   GET /api/oauth2-callback (OAuth2 redirect; inert in our bearer-only flow)
  auth.php                                    # Breeze (untouched)
  console.php                                 # Schedule::command('post:social')->everyMinute()->withoutOverlapping()

tailwind.config.js                            # brand alias, boxShadow.soft, borderRadius.xl
tests/Feature/
  Api/GeneratePromptTest.php                  # 8 cases; happy-path no longer asserts a job is dispatched
  Auth/* + ProfileTest.php                    # Breeze
  Console/PostToSocialTest.php                # 4 cases
  Jobs/PostPromptJobTest.php                  # 6 cases
  Publish/PublishCenterTest.php               # 8 cases — NEW (Publish Center detour)
  Security/UserIsolationTest.php              # 3 cases
  Ui/AdminRoutesSmokeTest.php                 # 5 cases; /publish added to the route provider
  Validation/SocialAccountValidationTest.php  # 5 cases
tests/Unit/ExampleTest.php                    # placeholder, untouched

docs/
  CONTINUATION.md                             # THIS FILE — update at the top after each work chapter
  development-plan.md                         # phased roadmap (§5 of that doc has the Progress table — keep current)
  publishing-flow-plan.md                     # NEW: minimal extension plan for the Publish Center detour
  qa-report.md                                # end-of-Phase-5 QA findings (still pending CRITICAL-1 fix)
  ui-redesign-plan.md                         # Phase 5b roadmap
  README.md                                   # short index of the docs folder

README.md                                     # project-level setup / endpoints / queues / limitations
```

---

## 4. Architecture

### 4.1 Data model

```
User ─┬─< Prompt    ─< Schedule
      │              ╲
      │               ─< PostLog
      ├─< SocialAccount
      └─< Schedule
```

Every owned model has a `user_id` NOT NULL cascade-on-delete FK to `users`. **Cross-user access is enforced at the controller level via `$this->authorizeOwnership($request, $model)` helpers** in `PromptManagementController`, `SocialAccountController`, `ScheduleController`. Schedules also constrain `prompt_id` via `exists:prompts,id,user_id,<auth-id>` in the validator.

Migrations in order:
- `0001_01_01_000000` users (Breeze default + email_verified_at, remember_token)
- `0001_01_01_000001` cache
- `0001_01_01_000002` jobs (queue tables — jobs, job_batches, failed_jobs)
- `2026_04_19_162201` prompts (title, content, image_url, status enum)
- `2026_04_19_162241` schedules (post_time time, is_active bool)
- `2026_04_19_173425` social_accounts (platform enum, access_token text, page_id)
- `2026_04_19_173659` post_logs (prompt_id FK, platform, response text, status enum)
- `2026_05_21_120000` add **prompt_id** FK on schedules (the original create migration omitted it)
- `2026_05_21_130000–130002` add **user_id** FK on prompts, schedules, social_accounts
- `2026_05_21_140000` drop **twitter** from social_accounts.platform enum (MySQL ALTER MODIFY)
- `2026_05_21_140001` add **author_urn** nullable string on social_accounts

### 4.2 Request flow

> **Generation no longer auto-publishes** (Publish Center detour, commit `4ab152e`). Generating a prompt only persists the row; publishing is a separate, user-initiated action via the Publish Center.

**UI generation path** (`PromptManagementController::store`):

1. `POST /prompts` from the topic form.
2. `GeneratePromptRequest` validates `topic` (3..200 chars).
3. Controller calls `GeminiService::generatePrompt($topic)`. On `GeminiException` (missing key / HTTP failure / malformed JSON) → `back()->withInput()->with('error', ...)`.
4. Persist via `$request->user()->prompts()->create(['title' => $topic, 'content' => $content])`.
5. Redirect to `prompts.show` with flash: `"Prompt generated. Visit Publish Center to send it to your connected accounts."`

**API generation path** (`PromptController::generate`):

1. `POST /api/generate` from a Passport-token-authenticated client (Phase 6). `Authorization: Bearer <jwt>`. Tokens issued via `$user->createToken('name')->accessToken` in tinker.
2. Same validation, same Gemini call, same persist.
3. Returns `{ ok: true, data: PromptResource }` (201) on success, `{ ok: false, error: { code, message } }` on Gemini failure (502), `{ message: ..., errors: { topic: [...] } }` on validation (422). 401 on missing/invalid token. No publish side-effect.

> **CRITICAL-1 (was: api/generate unreachable from a browser session) — resolved in Phase 6.** The route is now guarded by `auth:api` (Passport), which uses bearer tokens, not session cookies. The dashboard does not call this endpoint; the UI generation path stays on the web POST `/prompts` route.

**Manual publish path** (`PublishController::store` — new in the Publish Center detour):

1. `POST /publish` from the Publish Center form.
2. `PublishPromptRequest` validates `prompt_id` (`exists:prompts,id,user_id,X`), `account_ids[]` (same `exists:…,user_id,X` rule, `min:1 max:20`), `schedule_mode` in `{now, later}`, `publish_at` required-if `later` + `after_or_equal:now`.
3. Controller calls `SocialPostService::postToAccounts($prompt, $accountIds, $publishAt?)`.
4. If `publish_at` is in the future, each `PostPromptJob` is queued with `->delay($publishAt)` and sits in the existing `jobs` table — Laravel's delayed dispatch, **no new infrastructure**.
5. Redirect to `publish.index` with a `status` flash (e.g. `"Queued N post(s)."` or `"Scheduled N post(s) for …"`).

> **V1 scope cut:** there is no UI to cancel a scheduled publish. Each delayed job lives in `jobs` and can only be removed by hand. See `docs/publishing-flow-plan.md` §3, §11 and §11 OPEN-1 below.

### 4.3 Async + scheduler

- `PostPromptJob` is queued (`ShouldQueue`), `tries=3`, `backoff=10s`.
- `handle()` early-returns with `PostLog{success, response: '[DRY RUN]'}` when `config('services.social.dry_run')` is truthy. Otherwise it routes per-platform to Facebook / Instagram / LinkedIn, `->throw()`-ing on non-2xx so failure flows through retries → `failed()` hook, which writes `PostLog{failed, response: $e->getMessage()}`.
- `app/Console/Commands/PostToSocial.php` runs **every minute** (`routes/console.php`), reads `Schedule::active()->whereTime('post_time', now()->format('H:i:00'))->with('prompt.user.socialAccounts')->get()`, and dispatches a `PostPromptJob` per matching schedule's owner's active social account.
- Supports `php artisan post:social --now=HH:MM` for deterministic testing.
- **The recurring `Schedule` cron path is untouched by the Publish Center detour.** It still uses the "broadcast to all accounts" semantics (effectively the `post()` variant) — only the on-demand generation paths stopped auto-publishing. The two `SocialPostService` methods serve different callers: `post()` for the recurring `Schedule` cron and any future broadcast caller, `postToAccounts()` for the Publish Center.

---

## 5. Completed phases

Each phase has a single feature branch (still present locally for archaeology) and was merged into local `main` with `--no-ff`. Per-phase summary:

| Phase | Branch | Headline | Status |
|---|---|---|---|
| 0 | `chore/phase-0-hygiene` | Misplaced SQLite at repo root → `database/database.sqlite`; double `.php.php` migration filename; real README; `.env.example` documents required keys; commit `package-lock.json` | ✅ done |
| 1 | `feat/phase-1-backend-hardening` | Rename `OpenAIService` → `GeminiService`; centralized `config/services.php`; typed `GeminiException` with three named factory methods; `GeneratePromptRequest` (`topic` 3..200); `{ok,data}/{ok,error}` envelope; rate limit `throttle:10,1`; encrypt `SocialAccount.access_token`; FK on `schedules.prompt_id`; `PromptStatus` + `PostLogStatus` enums; factories; 7-case feature test | ✅ done |
| 2 | `feat/phase-2-auth` | Install Laravel Breeze (Blade); `user_id` FK on prompts/schedules/social_accounts; full relationships; controller scoping via `$request->user()->...`; require `auth` on `/api/generate`; remove `laravel/sanctum`; `UserIsolationTest` | ✅ done |
| 3 | `feat/phase-3-queues` | `PostPromptJob` queued + `failed()` hook → PostLog; `SOCIAL_POSTING_DRY_RUN` honoured in the job; `SocialPostService::post()` reduced from 120 → 24 lines (now dispatches per account); scheduler **every minute** reading `Schedule` rows | ✅ done |
| 4 | `feat/phase-4-platforms` | Drop `twitter` from enum + job; `author_urn` column + runtime check in `postToLinkedIn`; `StoreSocialAccountRequest`/`UpdateSocialAccountRequest` with `required_if:platform,linkedin` rule | ✅ done |
| 5 | `feat/phase-5-ui` | All admin routes + 5 controllers + 14 Blade views: dashboard, prompts CRUD, social accounts CRUD with Alpine URN toggle, schedules CRUD, post logs with filters, real landing page, top nav. `AdminRoutesSmokeTest` (5 cases) | ✅ done |

Per-phase test counts at merge: P1 → 9, P2 → 36, P3 → 44, P4 → 51, P5 → 56, mid-5b (post-Publish Center) → 64, Phase 6 (Passport) → 66/208, Phase 6.5 (Swagger narrow) → 68/214, Phase 6.6 (Swagger full coverage) → **70/236**.

---

## 6. Shipped phase — Phase 6.6 Swagger coverage expansion

**Status:** ✅ shipped on `feat/phase-6.6-swagger-coverage` and merged to `main`. See [`docs/phase-6.6-swagger-coverage-plan.md`](phase-6.6-swagger-coverage-plan.md) for the architecture decision record.

> **Scope reversal of Phase 6.5.** Phase 6.5 had deliberately scoped Swagger to the JSON-API surface only. The user pushed back: the Swagger portal should document every authenticated flow in the platform, not just the bearer API. Phase 6.6 delivered that — annotated the full HTTP surface honestly (web routes documented as HTML/redirect-returning, not pretending they return JSON), added a `SessionAuth` security scheme alongside the existing `BearerAuth`, and built shared schema/response/resource attribute classes for reuse.

**Phase 6.6 outcome (verified in the generated `storage/api-docs/api-docs.json`):**
- **22 documented paths** (covering ~31 method operations) across **9 tag groups**:
  Auth, Profile, Prompts (web), Publish Center, Post Logs, Social Accounts, Schedules, API: Prompts, API: OAuth (Passport).
- **Two security schemes** side-by-side: `SessionAuth` (cookie) + `BearerAuth` (Passport JWT). Authorize panel offers both.
- **Honest documentation** of HTML/redirect responses for web routes (no fabricated JSON envelopes); explicit 302 + Location + Set-Cookie header documentation.
- **Doc-class pattern** for Passport vendor controllers — `app/OpenApi/Passport/` holds 3 attribute-only classes that document `/oauth/token`, `/oauth/personal-access-tokens`, `/oauth/tokens`, `DELETE /oauth/tokens/{token_id}` without modifying vendor code.

**Phase 6.6 delivered (7 commits on `feat/phase-6.6-swagger-coverage`):**
- `docs:` Phase 6.6 plan + new tags + SessionAuth scheme.
- `feat(docs):` shared response + resource schemas (10 new schemas in `app/OpenApi/Schemas/CommonResponses.php` + `Resources.php`).
- `feat(docs):` Breeze auth annotations (7 endpoints).
- `feat(docs):` Prompt + Publish + PostLog annotations (7 endpoints).
- `feat(docs):` SocialAccount + Schedule + Profile annotations (12 endpoints).
- `feat(docs):` Passport token endpoint docs (4 endpoints via attribute-only classes).
- `docs:` README + CONTINUATION wrap + smoke tests + merge.

**Test trajectory:** 68/214 → **70/236** (2 new smoke tests asserting ≥20 paths in the spec + both security schemes present + 11 named paths present).

---

## 6b. Shipped phase — Phase 6.5 Swagger / OpenAPI documentation (narrow scope; expanded by 6.6)

**Status:** ✅ shipped on `feat/phase-6.5-swagger` and merged to `main`. See [`docs/phase-6.5-swagger-plan.md`](phase-6.5-swagger-plan.md) for the architecture decision record.

> **Mini-phase inserted between Phase 6 and 5b's resumption** per the user's explicit ask. Phase 6 shipped a real bearer-token API surface; Phase 6.5 added the developer-facing portal (Swagger UI at `/api/documentation`, raw spec at `/docs`). Scope is deliberately limited to the *real* JSON API (`POST /api/generate` + Passport's `/oauth/*`); the dashboard-only resources are explicitly excluded with a forward-pointer note in the UI.

**Phase 6.5 outcome:** SaaS-grade interactive API documentation portal. Click **Authorize** in the UI → paste a tinker-issued personal access token → **Try it out** on `/api/generate` directly from the browser, with the Bearer header attached automatically.

**Phase 6.5 delivered (4 commits on `feat/phase-6.5-swagger`):**
- `docs:` Phase 6.5 plan + Swagger ADR (`docs/phase-6.5-swagger-plan.md` created; CONTINUATION §6 active-phase row).
- `feat(deps):` `darkaonline/l5-swagger ^9.0.0` installed, config published, `.env.example` keys, `.gitignore` for `storage/api-docs/`.
- `feat(docs):` `app/OpenApi/` directory with `OpenApiSpec.php` (Info / Server / SecurityScheme: BearerAuth) + 5 shared schema attribute classes; `#[OA\Post]` attributes on `PromptController::generate` documenting all 5 response codes (201, 401, 422, 429, 502).
- `docs:` README "API documentation" section (~70 lines covering UI URL, regeneration command, how-to-add-an-endpoint, production setup); 2 smoke tests for `/api/documentation` + `/docs` in `AdminRoutesSmokeTest`; CONTINUATION end-of-phase doc updates; Phase 6.5 plan doc status flip + lessons section.

**Test trajectory:** 66/208 → **68/214** (2 new smoke tests).

---

## 6b. Shipped phase — Phase 6 Laravel Passport (hybrid auth)

**Status:** ✅ shipped on `feat/phase-6-passport` and merged to `main` (Phase 6 commit 7). See [`docs/phase-6-passport-plan.md`](phase-6-passport-plan.md) for the architecture decision record + lessons-learned.

> **Sequencing decision (user-locked):** *"Interleave: cleanup + Passport now, then back to 5b."* 5b Stages A + B done; Publish Center detour shipped; **Phase 6 inserted here**; **next: resume 5b Stage C.1 (dashboard rewrite)**. Phase 7 (Publication lifecycle), Phase 8 (audit + auth log + API request log + history UI) come AFTER 5b finishes. Phase 6's original "Ops & DX" scope (CI, Larastan, Husky, deploy docs) was renamed to **Phase 9**.

**Phase 6 outcome:** hybrid auth — Breeze sessions for the Blade dashboard (unchanged), Passport bearer tokens for `/api/*`. Fully additive; no existing route or controller behaviour changed from a logged-in browser. **CRITICAL-1 resolved** as a side-effect of flipping `/api/generate` to `auth:api`.

**Phase 6 delivered (commits, in order on `feat/phase-6-passport`):**
- `docs:` Phase 6 plan + architecture decision record (`docs/phase-6-passport-plan.md` created; `CONTINUATION.md` §6/§9 updated; `development-plan.md` §4.5 phase rename Ops&DX→Passport; README endpoint placeholder).
- `feat(deps):` `laravel/passport ^12.4.3` installed, config published, RSA keys generated to `storage/oauth-*.key` (gitignored), `.env.example` PASSPORT_* keys, personal access client seeded.
- `feat(auth):` `api` guard added to `config/auth.php` (driver: `passport`, provider: `users`); `HasApiTokens` trait added to `User` model.
- `feat(api):` `/api/generate` middleware flipped to `auth:api`; 7 actingAs sites retargeted to `'api'` guard; new `test_accepts_personal_access_bearer_token` (real JWT bearer end-to-end); 5 Passport migrations published into `database/migrations/` (commit also corrects an earlier wrong diagnosis — the package does NOT auto-load migrations; publishing is required).
- `docs:` README "API authentication" section (tinker + curl examples); CONTINUATION §0 + §2 + §3 + §4.2 + §11 + §13 + §14 updated; Phase 6 plan marked shipped + lessons section filled.
- `test:` end-to-end publish smoke (the deferred B.5 commit 5 from `publishing-flow-plan.md` §8).

**Test trajectory:** 64/195 → 65/200 (after commit 4) → 66/?? after commit 6.

---

## 6b. Paused phase — 5b SaaS UI redesign

**Branch:** `feat/publishing-flow` (12 commits in; paused mid-flight at Stage C).

> Phase 5b began on `feat/saas-ui-redesign` (Stages A + B). After Stage B the work continued on `feat/publishing-flow`, which branched from `64b6887` (the first version of this doc) and carries the Publish Center detour. The older branch `feat/saas-ui-redesign` is still on disk and has a single extra commit (`f853060`) — the *over-architected* first attempt at the publish flow that was abandoned per `docs/publishing-flow-plan.md` §0. Treat `feat/saas-ui-redesign` as archived; all live 5b work continues on `feat/publishing-flow`.

**Goal:** convert the functional Phase 5 admin UI into a Linear/Notion/Vercel-style SaaS dashboard. No backend changes during the visual stages. (The Publish Center detour is the one explicit exception — see B.5 below.) Stays in Blade + Tailwind v3 + Alpine.

Full roadmap lives in [`docs/ui-redesign-plan.md`](ui-redesign-plan.md). Detour plan lives in [`docs/publishing-flow-plan.md`](publishing-flow-plan.md). High-level stage list:

| Stage | What | Status |
|---|---|---|
| A | Foundation: Tailwind theme + `<x-icon>` Heroicons + 8 design-system components | ✅ done (3 commits) |
| B | Sidebar + topbar shell, mobile Alpine drawer, delete old navigation partial | ✅ done (2 commits) |
| B.5 | **Publish Center detour** — thin manual publishing flow (`/publish` GET+POST, controller, form-request, view, sidebar entry). Disables auto-publish on generation. Adds `SocialPostService::postToAccounts`. | ✅ done (6 commits + 1 plan-doc commit; commit 5 from the detour plan — end-to-end smoke test — never landed) |
| **C** | **Dashboard rewrite using new components** | **🔧 NEXT** |
| D | Prompts: index / create / show | ⏳ |
| E | Social accounts: card grid + tile platform picker | ⏳ |
| F | Schedules: index + form (folds `MEDIUM-1` from QA — schedule time display "09" bug) | ⏳ |
| G | Post logs: filter chips + expandable response rows | ⏳ |
| H | Auth pages: split layout + 6 auth views | ⏳ |
| I | Landing page reskin (folds `MINOR-4` — version leak in footer) | ⏳ |
| J | Profile pages reskin | ⏳ |
| K | Polish pass: loading states, consistency sweep, plan doc update, merge | ⏳ |

**User-locked decisions** (re-confirm before deviating):

- **Review cadence:** pause for visual approval after stages A, B, C. Then roll D → K continuously.
- **Sidebar look:** dark `slate-900`, Vercel-style.
- **Auth pages:** split layout (brand panel + form panel).

**Stage A delivered:**

- `tailwind.config.js`: `colors.brand = colors.indigo`, `boxShadow.soft` + `.soft-lg`, `borderRadius.xl`
- `resources/css/app.css`: body `bg-slate-50`, Figtree OpenType features, focus ring tokens, `tracking-tight` on headings
- `<x-icon>` with 24 Heroicons + brand marks for FB/IG/LI

**Stage B delivered:**

- `resources/views/layouts/app.blade.php` rewritten as sidebar + topbar shell with Alpine `navOpen` scope
- `resources/views/layouts/partials/sidebar.blade.php` — brand block + Workspace nav + user card with avatar + Profile + Log out
- Mobile drawer w/ Alpine `x-transition` slide-in
- `<x-flash>` mounted at body root
- `resources/views/layouts/navigation.blade.php` deleted

**Publish Center (B.5) delivered:**

- `chore(api): disable auto-publish on generation paths` (`4ab152e`) — `$service->post($prompt)` calls removed from `PromptController::generate` and `PromptManagementController::store`. Flash reworded. `GeneratePromptTest` happy-path flipped (no longer asserts a dispatched job).
- `feat(services): postToAccounts` (`5ab57c4`) — additive method on `SocialPostService` (~20 lines). Existing `post()` untouched. Optional `$publishAt` Carbon → Laravel delayed-dispatch.
- `feat(api): PublishController + POST /publish` (`be771d0`) — `PublishController`, `PublishPromptRequest`, two routes (`publish.index`, `publish.store`), `PublishCenterTest` with 8 cases (cross-user prompt 422, cross-user account 422, no-selection 422, now → immediate dispatch, later → delayed dispatch, etc.).
- `feat(ui): Publish Center page + sidebar entry` (`6a40faa`) — `resources/views/publish/index.blade.php` (radio-card prompts list, platform-card account picker, "now / later" picker, Alpine state). Sidebar gets a Publish Center row; "Social accounts" relabeled "Accounts" in the nav.
- `test(ui): /publish in AdminRoutesSmokeTest` (`6db7d22`) — extends the smoke test's route provider; no new method.

**Publish Center — known cleanup item:** an uncommitted `dd("jhbfhbd")` sits at the top of `PublishController::store()` line 41 plus a missing EOF newline. Will hard-stop any `POST /publish` until removed. See [§11 MINOR-6](#11-known-risks-and-issues) and [§13](#13-recommended-next-steps).

**What the detour did NOT touch:** `app/Jobs/PostPromptJob.php`, any model, any migration, `PostToSocial` console command, the `Schedule` cron. The new design-system components were *used* by the Publish Center view but not edited.

---

## 7. Design system (Phase 5b — currently in flight)

These are the **only** styling primitives new code should use going forward. Don't add ad-hoc Tailwind for repeated patterns; extend a component instead.

### 7.1 Locked design tokens

| Token | Choice |
|---|---|
| Font | Figtree (already loaded via bunny.net) |
| Neutrals | **Slate** (50–900) — page bg `slate-50`, default text `slate-900`, secondary text `slate-500/600/700`, borders `slate-200`. **Do not** use `gray-*` for new code. |
| Accent | `colors.brand` aliased to `indigo` in `tailwind.config.js`. Use `brand-500`, `brand-600`, etc. |
| Status | success → emerald, danger → rose, warning → amber, info → sky, neutral → slate. **Do not** use the generic Tailwind `green-100/text-green-800` look — use `<x-badge variant="...">`. |
| Card radius | `rounded-xl` (`0.875rem`). |
| Shadows | `shadow-soft` / `shadow-soft-lg` (defined in `tailwind.config.js`). Avoid the default `shadow-md`/`-lg`/`-xl` outside of the layout shell. |
| Sidebar | `bg-slate-900`. Inactive items `text-slate-300`. Hover `bg-slate-800/60`. Active `bg-slate-800 text-white` + `brand-500` left accent bar. |
| Dark mode | **Out of scope for 5b.** Do not add a dark mode toggle. |

### 7.2 Components (under `resources/views/components/`)

| Component | Use it for | Props |
|---|---|---|
| `<x-icon name="...">` | All icons | `name`, `class` (size + colour via Tailwind) |
| `<x-card>` | Any grouped surface | `title`, `description`, `:padding`; slots `actions`, `footer`, default |
| `<x-button>` | All buttons / button-styled links | `variant=primary\|secondary\|ghost\|danger`, `size=sm\|md`, `href`, `icon`, `iconAfter`, `type` |
| `<x-badge>` | Status pills | `variant=success\|warning\|danger\|info\|neutral`, `:dot=true` |
| `<x-stat>` | Dashboard tile | `label`, `value`, `icon`, `href`, `cta`, `iconColor` |
| `<x-empty-state>` | Empty UI | `icon`, `title`, `description`; CTA in default slot |
| `<x-page-header>` | Topbar slot | `title`, `description`; slot `actions` |
| `<x-flash>` | Toast wrapper (mounted in layout) | (no props — reads session) |
| `<x-sidebar-link>` | Sidebar nav row | `href`, `icon`, `:active` |

**Breeze components stay** (`<x-text-input>`, `<x-input-label>`, `<x-input-error>`, `<x-primary-button>`, `<x-dropdown>`, etc.). They're used by Breeze auth + profile views. Do not delete them yet — see [§9](#9-rules--what-not-to-change).

**Deprecated / orphan components** (still on disk, do not use in new code): `<x-nav-link>`, `<x-responsive-nav-link>`. They were used by the deleted top-only navigation. Removal is a separate cleanup decision.

### 7.3 Reuse rules

1. **For visual styling of repeated patterns: use the component.** For one-off layout: raw Tailwind is fine.
2. New buttons → `<x-button>`. Don't write bare `<button class="bg-gray-800 px-4 py-2...">` outside of Breeze auth views.
3. New status pills → `<x-badge>`. Don't write `bg-green-100 text-green-800 ...` inline.
4. New cards → `<x-card>`. Don't write `<div class="bg-white rounded-lg shadow-sm p-6">` for grouped content.
5. Form inputs **stay on Breeze** components for now (`<x-text-input>`, `<x-input-label>`). Phase 5b doesn't replace them.
6. Pages talk to the layout via the `header` slot (`<x-slot name="header">…</x-slot>`). Use `<x-page-header>` inside that slot.

---

## 8. Conventions and patterns already used

- **One feature branch per phase**, merged to local `main` with `--no-ff`. **No GitHub pushes.**
- **One commit per logical change**, each with: subject (conventional-commits style `feat(scope): ...`), body explaining *what*, *why*, *impact*, *risk*, and a `Co-Authored-By: Claude Opus 4.7 (1M context) <noreply@anthropic.com>` trailer.
- **Plans/reports live in `docs/`** (a standing user rule). `docs/CONTINUATION.md`, `docs/development-plan.md`, `docs/ui-redesign-plan.md`, `docs/qa-report.md`.
- **Tasks tracked via TaskCreate/TaskUpdate** during execution. Cleanup is optional — old completed tasks may stay for archaeology.
- **`composer run dev`** is the canonical local dev command (runs `php artisan serve` + `queue:listen` + `pail` + `npm run dev` concurrently).
- **Tests are the contract.** Every functional commit either keeps the suite green or moves it green within the same PR (a temporarily-red commit inside a PR is OK if explicitly noted — see Phase 2 commit `f545561` for an example).
- **MySQL in dev, in-memory SQLite in tests.** `phpunit.xml` sets `DB_CONNECTION=sqlite, DB_DATABASE=:memory:`.
- **`.env.example`** documents required vars; `.env` is gitignored. `GEMINI_API_KEY=` is empty in dev — every Gemini call hits the "missing key" error branch unless the user sets a real key.
- **Dry-run by default in dev:** `SOCIAL_POSTING_DRY_RUN=true` is set in the dev `.env` (not the example). Real social APIs aren't called locally.
- **Ownership enforcement**: every controller action that takes an owned model has a `authorizeOwnership($request, $model)` helper that throws `AuthorizationException` (→ 403) when `$model->user_id !== $request->user()->id`.
- **Eager-load relations** in list/show queries to avoid N+1 (e.g., `Schedule::active()->with(['prompt.user.socialAccounts'])` in the scheduler command).
- **All Heroicons inline** via `<x-icon>`. Adding a new icon means dropping its SVG `<path>` into the `@switch` in `resources/views/components/icon.blade.php`, sorted alphabetically.
- **Naming** — slate over gray for new code; `brand-*` over `indigo-*` for new code; `<x-button>` over raw Tailwind buttons; `<x-badge>` over raw pills.

---

## 9. Rules — what NOT to change

These are non-negotiable unless the user explicitly asks for an exception:

1. **No GitHub pushes.** Local merges only.
2. **No SPA frameworks.** React, Inertia, Vue are out. The stack is Blade + Tailwind + Alpine.
3. **No backend rewrites during Phase 5b.** Controllers, models, services, jobs, and migrations are stable. UI changes only. **Scoped to 5b** — Phase 6+ explicitly adds new architecture (Passport, Publication lifecycle, audit log) per the new user-locked roadmap.
4. **No new architecture layers during Phase 5b's UI stages.** No DDD aggregates, no action classes, no repository patterns during visual polish. The Service + FormRequest + Resource layout was the Phase 5b contract. **Scoped to 5b** — Phase 6 adds the Passport auth layer; Phase 7 will add the Publication domain model; Phase 8 will add audit/auth/API-log infrastructure. Each comes with its own `docs/phase-N-<topic>-plan.md` architecture decision record.
5. **No dark mode** during Phase 5b.
6. **Don't reintroduce `laravel/sanctum`** without user approval — it was removed in P2 commit `5021072` after the explicit decision to use session auth.
7. **Don't add Twitter posting back** — it was deliberately removed in P4 (`5021072`'s neighbour migration). Any reintroduction needs the real X API v2 OAuth flow, not the placeholder it had.
8. **Don't touch Breeze auth controllers** (`app/Http/Controllers/Auth/*`). They work; the user wants the look polished, not the logic changed.
9. **Don't delete the Breeze components** that are now orphaned (`<x-nav-link>`, `<x-responsive-nav-link>`, etc.) until the user signs off — Phase 6 cleanup territory.
10. **Don't change the `<x-app-layout>` API contract.** Pages pass `<x-slot name="header">`; that contract must continue to work because Breeze pages assume it.
11. **Don't introduce dependencies** without a paragraph in the commit body explaining why. Current direct deps: `laravel/breeze` (dev), `laravel/framework`, `laravel/pail`, `laravel/pint`, `laravel/sail`, `laravel/tinker`, `mockery/mockery`, `phpunit/phpunit`, `tailwindcss`, `alpinejs`, `@tailwindcss/forms`, `axios`, `concurrently`, `laravel-vite-plugin`, `postcss`, `autoprefixer`, `vite`.
12. **Don't push migrations that re-edit historical migrations.** Always add a new dated migration file. (Phase 1/2/4 follow this rule scrupulously — keep it.)

---

## 10. Git / branch strategy

- **Trunk:** `main`, local only.
- **Feature branch per phase** off `main`, named `feat/phase-N-...`. Phase 5b began on `feat/saas-ui-redesign`; the Publish Center detour restarted on a new branch `feat/publishing-flow` (after the over-architected first attempt on the original branch was abandoned per `publishing-flow-plan.md` §0). Live 5b work continues on `feat/publishing-flow`. Merge with `--no-ff` so the phase commit is visible in `git log`.
- All previous feature branches (phase-0 through phase-5, plus the archived `feat/saas-ui-redesign`) are still on disk for reference.
- **Commits**: small, one logical change each, conventional-commits subject (e.g. `feat(ui):`, `chore(deps):`, `fix(linkedin):`, `test(api):`, `docs(plan):`, `refactor(services):`).
- Every commit body answers: **what** / **why** / **impact** / **risk**. Co-author trailer `Co-Authored-By: Claude Opus 4.7 (1M context) <noreply@anthropic.com>`.
- Before committing: `php artisan test`, `npm run build` (if frontend touched), `php -l` on edited PHP files.
- **Never use `--no-verify`** or `git commit --amend` of a published commit. Always create new commits.

---

## 11. Known risks and issues

Tracked in `docs/qa-report.md`. Highlights:

| Code | What | Status |
|---|---|---|
| ~~CRITICAL-1~~ | ~~`POST /api/generate` returns 401 for an authenticated browser session.~~ | **✅ Resolved in Phase 6.** Route flipped to `auth:api` (Passport). Bearer-token flow replaces the broken session reachability. |
| **MEDIUM-1** | Schedule list shows `09` instead of `09:30` due to `Str::before(':', 5)` misuse. | **Folded into Phase 5b Stage F.1** (we're rewriting the file anyway). |
| **MEDIUM-3** | 7 composer security advisories on `symfony/*` (mostly DoS — Yaml ReDoS, billion-laughs, etc.). | Phase 6 (CI + `composer update`). |
| **MEDIUM-4** | `/dashboard` lost `'verified'` middleware in 5.1 (intentional for local dev). | Deploy doc note in Phase 6. |
| **MEDIUM-5** | Dead `+ ['is_active' => ...]` postscript in `ScheduleController::validateInput()`. | Phase 5b Stage F.2 or a separate fix PR. |
| **MINOR-1..5** | Test-log pollution, stale docblock, surprising show-→-edit redirect, framework version leak in footer (folded into Stage I.1), README polish. | Phase 6 + 5b sweep. |
| ~~MINOR-6~~ | ~~Stray `dd("jhbfhbd")` at the top of `PublishController::store()` line 41.~~ | **✅ Resolved.** The `dd()` was cleaned outside this session; the EOF-newline issue was fixed in the working tree at the start of Phase 6 (no commit needed — see Phase 6 plan §2 "Commit 0"). |
| **OPEN-1** | V1 Publish Center has **no UI to cancel a scheduled publish**. Each `PostPromptJob` is queued with `->delay($publishAt)` and lives in the `jobs` table; cancelling requires deleting the row by hand (or whatever later mechanism we build). Per `publishing-flow-plan.md` §3 + §11, this is an acknowledged scope cut for V1 — revisit when the basic flow proves out. | Deferred. The natural next step is the `Publication` model — **planned for Phase 7** per the new roadmap (after 5b resumes + finishes). |
| **OPEN-2** | **No UI yet for Passport token management.** Issuing a personal access token requires a tinker session: `User::find(?)->createToken('name')->accessToken`. Revoking requires deleting a row from `oauth_access_tokens`. | Deferred. Folds into Phase 5b Stage J profile reskin OR Phase 7. README §"API authentication" documents the tinker path for now. |

Other risk areas to be aware of:
- **GEMINI_API_KEY is empty in `.env`.** Every prompt generation through the UI lands on the friendly "missing key" error branch. Set a real key (https://aistudio.google.com/apikey) before testing the happy path.
- **The dev queue worker is fragile** if you pass `--stop-when-empty=false` (it's a switch, not key=value — that mistake was logged in `storage/logs/laravel.log` already).
- **MySQL must be on** (XAMPP control panel → start MySQL/MariaDB) before any artisan command that touches the DB. Apache is **not** required (Laravel serves itself on `:8000`); it's only needed if you want `phpMyAdmin` at `http://localhost/phpmyadmin`.

---

## 12. Pending tasks (Phase 5b — execution order)

> The numeric task IDs from the earlier session (`#71`–`#92`) have been dropped — they were ephemeral and don't survive across sessions. The order is unchanged.

- [x] P5b.A.1 Tailwind theme extension
- [x] P5b.A.2 Icon component
- [x] P5b.A.3 Design-system components
- [x] P5b.B.1 Layout shell
- [x] P5b.B.2 Remove old navigation partial
- [x] **P5b.B.5 Publish Center detour** (6 commits + 1 plan-doc commit on `feat/publishing-flow`)
- [x] **P5b.B.5-cleanup** Stray `dd()` + EOF newline. Resolved before Phase 6 started (no commit needed).
- [x] **Phase 6 — Laravel Passport** (6 commits on `feat/phase-6-passport`; merged to `main`). Hybrid auth shipped. See `docs/phase-6-passport-plan.md`.
- [x] **Phase 6.5 — Swagger / OpenAPI documentation (narrow)** (4 commits on `feat/phase-6.5-swagger`; merged to `main`). Interactive UI at `/api/documentation`; scoped to /api/generate + /oauth/*. See `docs/phase-6.5-swagger-plan.md`.
- [x] **Phase 6.6 — Swagger coverage expansion** (7 commits on `feat/phase-6.6-swagger-coverage`; merged to `main`). 22 paths, 9 tag groups, both SessionAuth + BearerAuth schemes. See `docs/phase-6.6-swagger-coverage-plan.md`.
- [ ] **P5b.C.1 Dashboard rewrite ← NEXT** (5b resumes here)
- [ ] P5b.D.1 Prompts index polish
- [ ] P5b.D.2 Prompts create
- [ ] P5b.D.3 Prompts show two-column detail
- [ ] P5b.E.1 Social accounts card grid
- [ ] P5b.E.2 Social accounts platform picker
- [ ] P5b.F.1 Schedules index polish (folds MEDIUM-1)
- [ ] P5b.F.2 Schedules form polish
- [ ] P5b.G.1 Post logs polish
- [ ] P5b.H.1 Guest layout split
- [ ] P5b.H.2 Login + register polish
- [ ] P5b.H.3 Other auth pages
- [ ] P5b.I.1 Landing page reskin (folds MINOR-4)
- [ ] P5b.J.1 Profile pages reskin
- [ ] P5b.K.1 Form loading states
- [ ] P5b.K.2 Consistency sweep
- [ ] P5b.K.3 Plan progress + merge

After Phase 5b: open a `fix/qa-pass-1` PR to address the remaining QA findings (CRITICAL-1 in particular), then Phase 6 (Ops & DX — GitHub Actions CI, Larastan, Husky pre-commit, README deploy guide).

---

## 13. Recommended next steps

Phase 6 (Passport) is shipped. Next two steps, in order.

### Step 1 — Resume Phase 5b at Stage C.1 (dashboard rewrite)

File to rewrite: `resources/views/dashboard.blade.php`. Controller (`DashboardController@index`) already passes:

```php
'stats' => ['prompts' => N, 'social_accounts' => N, 'schedules' => N],
'recent_prompts' => Collection,
'recent_logs' => Collection,
```

The redesign should:

1. **Welcome banner** at the top: `"Welcome back, {{ Str::before(auth()->user()->name, ' ') }}"`. Subtitle: small helper line about what to do next.
2. **3 stat tiles** via `<x-stat>` with icons (sparkles for prompts, link for social accounts, calendar for schedules). Each tile is clickable (`href` to its section).
3. **Two `<x-card>` panels side by side** (`grid lg:grid-cols-2`): "Recent prompts" + "Recent posts". Use `<x-empty-state>` inside when the collection is empty.
4. **Getting-started checklist** on cold start (when `$stats['prompts'] === 0 && $stats['social_accounts'] === 0`): three items with `<x-icon name="check-circle">` (pending) / completed states.
5. The page-header slot becomes a `<x-page-header title="Dashboard" description="…">`. **Open design call:** the original plan was a single "Generate prompt" primary `<x-button icon="plus">` in the actions slot. With the Publish Center now live, consider adding a secondary `<x-button variant="ghost" icon="paper-airplane" href="{{ route('publish.index') }}">Publish</x-button>` next to it. Flag for the user when starting C.1 — don't pre-decide.

After committing, **spot-check at `http://127.0.0.1:8000/dashboard`** (register a new user first via `/register` — DB was reset during the QA pass and may still be empty).

Then proceed through D / E / F / G / H / I / J / K continuously (no more pauses) per the locked review cadence.

---

## 14. How to start a new Claude session against this project

Send Claude this as the first message:

> I'm continuing work on the `ai-prompt-system` project at `D:\Amit\ai-prompt-system`. Read `docs/CONTINUATION.md` first — it has the full architecture, completed phases, conventions, and current pending tasks. Then act as my senior engineer per the workflow described there. Don't push to GitHub. Don't break the test suite (currently 70 passing / 236 assertions on `main` after Phases 6 / 6.5 / 6.6 all merged — Laravel Passport + full Swagger coverage of 22 paths and 9 tag groups at `/api/documentation`). Pick up at the "Recommended next steps" section.

That single sentence + this file is enough to continue without re-analysis.

---

## 15. Updating this document

Treat the **"⚡ TL;DR — current state"** block at the top of this file as the canonical "where are we?" pointer. Update it after every chapter of meaningful work — at minimum:

- `Current branch`
- `Phase` + stage
- `Last commit on branch`
- `Tests` count
- `Next concrete action`

The rest of the document only needs updating when a structural change happens (new model, new dep, new architectural rule). For routine commits, the top block is enough.
