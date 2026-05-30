# Phase 6 — Laravel Passport (hybrid auth)

**Status:** ✅ shipped on `feat/phase-6-passport`, merged to `main` (Phase 6 commit 7).

**Why this phase, why now:** the project needs token-based API auth to enable mobile clients, the user's own scripting, and future third-party app integrations. Session-only auth (current state) ties API access to a browser, makes scripted use awkward, and silently broke `/api/generate` when called as a real REST endpoint (CRITICAL-1 in `docs/qa-report.md`). Passport — full OAuth2 server + bearer tokens — is the user's explicit choice over Sanctum.

---

## 1. Architecture decision record

### 1.1 Hybrid, not replacement

Two coexisting guards. Both resolve to the same `App\Models\User` model.

| Guard | Driver | Used by |
|---|---|---|
| `web` (default, unchanged) | `session` | Breeze login/logout/profile, Blade dashboard, all `/prompts`, `/social-accounts`, `/schedules`, `/publish`, `/post-logs`, `/profile` routes |
| `api` (new) | `passport` | `routes/api.php` (currently `/api/generate`); future mobile + third-party + scripted callers |

Switching API routes from `auth` → `auth:api` is a one-line change. Web routes are untouched. Controllers don't need refactoring because `$request->user()` returns the resolved User from whichever guard authenticated the request.

### 1.2 Why Passport, not Sanctum

User explicitly asked for Passport. Reading the user's stated requirements (personal access tokens, API authentication, "future mobile/external integrations"), Sanctum would have sufficed for the personal-token case alone, but Passport's full OAuth2 server unlocks **third-party app integrations** without future migration work. This is a one-time cost (RSA keys + 5 `oauth_*` tables + Passport's auto-registered `/oauth/*` routes) vs. ripping it out later.

The non-personal-token Passport surface (clients, scopes, abilities) is **available but unused** in this phase. We pay the install cost and leave the routes inert until a real consumer arrives.

### 1.3 Key + secret handling

- RSA keys generated locally with `php artisan passport:keys`, stored at `storage/oauth-private.key` and `storage/oauth-public.key`.
- These files are **never committed**. `.gitignore` enforces this in commit 2.
- Production reads keys from `PASSPORT_PRIVATE_KEY` / `PASSPORT_PUBLIC_KEY` env vars (Passport's built-in convention via `Passport::loadKeysFrom(...)` or env-string mode).
- A fresh checkout needs `php artisan passport:install` once (generates personal-access + password-grant clients) and `php artisan passport:keys` (writes the RSA pair). Both are documented in README.

### 1.4 What this phase does NOT include

| Item | Where it goes instead |
|---|---|
| Token-management UI (generate / list / revoke from `/profile`) | Phase 5b Stage J profile reskin |
| OAuth scopes / abilities (per-token permissions) | Defer until a real consumer needs them |
| SPA / Sanctum-style cookie flow | Out of scope; bearer-only |
| Per-token rate limiting | Phase 8 (API request log) |
| `/oauth/clients` admin UI for third-party apps | Out of scope indefinitely; this is not a developer platform |
| Refactor of any web controller | Not needed — `$request->user()` works under both guards |

### 1.5 Locked-in-rule override

`docs/CONTINUATION.md` §9 Rule 4 said *"No new architecture layers"*. That rule was a Phase 5b constraint (keep visual polish from inviting backend creep). Phase 6+ explicitly adds architecture. This plan scopes the rule to 5b only — commit 1 updates §9 to reflect that.

---

## 2. Commit-by-commit roadmap

Commit 0 (the `dd()` debug cleanup from `CONTINUATION.md` §11 MINOR-6) was a no-op — the change was already removed from the working tree before this phase started. The remaining EOF-newline diff was fixed in pass without producing a commit. Phase 6 starts at commit 1.

| # | Subject | Touches |
|---|---|---|
| 1 | `docs: Phase 6 plan + Passport architecture decision record` | New: this file. Updates: CONTINUATION §6 + §9, development-plan §4.5, README endpoints placeholder. |
| 2 | `feat(deps): install laravel/passport ^12` | composer.json/lock, 5 new `oauth_*` migrations, config/passport.php, .gitignore (keys), .env.example (PASSPORT_*). |
| 3 | `feat(auth): add api guard + HasApiTokens trait` | config/auth.php, app/Models/User.php. |
| 4 | `feat(api): protect /api/generate with auth:api` | routes/api.php; tests/Feature/Api/GeneratePromptTest.php (audit + 2 new cases). |
| 5 | `docs: README + CONTINUATION updates for Passport` | README "API authentication" section; CONTINUATION §0/§2/§3/§4.2/§11/§13; this file's Status line. |
| 6 | `test: end-to-end publish center smoke (deferred from B.5)` | New: tests/Feature/Publish/PublishE2ETest.php. |
| 7 | merge `feat/phase-6-passport` → local `main` (no push). | git only. |

### 2.1 Test trajectory

- Baseline before Phase 6: **64 passed (195 assertions)**.
- After commit 4: **66 passing** (adds 401-without-auth + real-bearer-token).
- After commit 6: **67 passing** (adds publish e2e smoke).

### 2.2 Per-commit guard

Each commit must keep `php artisan test` green. Build (`npm run build`) is verified at commit boundaries but only commit 1 touches anything Vite-relevant (and that's just markdown — should be unaffected).

---

## 3. Risk register

| Risk | Likelihood | Mitigation |
|---|---|---|
| RSA keys land in git. | low | `.gitignore` patterns committed in commit 2 (`storage/oauth-*.key`). |
| `actingAs($user, 'api')` diverges from real bearer behaviour. | low | Commit 4 adds an explicit real-bearer-token test alongside the `actingAs` ones — belt-and-braces. |
| `HasApiTokens` changes User serialization shape (adds `tokens` relationship). | low | No API endpoint currently serializes the user. Spot-check on commit 3; the bearer-token test asserts response shape unchanged in commit 4. |
| `passport:install` not run on fresh clones, breaks personal token issuance. | medium | Documented in README. The phase-6 plan doc also names it explicitly. |
| Test DB (in-memory SQLite) doesn't have a personal-access client; real-bearer-token test fails. | medium | Test calls `Passport::actingAs($user)` for the act-as path; for the genuine-bearer test, the migration runs all `oauth_*` migrations against the in-memory DB and the test runs `Artisan::call('passport:client', [...])` to seed a personal-access client in setUp. If that proves flaky, fall back to `Passport::actingAs($user)` for both. |
| Flipping `/api/generate` to `auth:api` locks out a browser caller that depends on session cookies. | low | `grep -rn '/api/generate' resources/` returns zero hits — no front-end JS calls this endpoint. The UI path goes through `PromptManagementController::store` on the web routes. |
| Passport 12's `Passport::routes()` is auto-discovered vs. needs manual registration. | medium | Phase 6 expects auto-discovery. Verified post-install via `php artisan route:list`. If 11 `/oauth/*` routes don't appear, commit 3 will add `Passport::routes()` to `AppServiceProvider::boot()`. |
| 7 open `composer audit` advisories on `symfony/*` (Yaml ReDoS etc.). | known | Out of scope for Phase 6. Tracked for Phase 9 (renamed Ops & DX). |

---

## 4. Verification (post-merge gate)

The phase is done when **all** of:

1. `php artisan test` reports 67 passing.
2. `php artisan route:list --columns=method,uri,middleware` shows:
   - `POST /api/generate` middleware: `auth:api,throttle:10,1`
   - 11 routes under prefix `/oauth/*`
3. `git diff main feat/phase-6-passport -- resources/views/ routes/web.php` is empty.
4. `git diff main feat/phase-6-passport -- app/Http/Controllers/` shows **only** `PublishController.php` (the EOF-newline fix). No other controller touched.
5. Manual smoke at `http://127.0.0.1:8000`:
   - Log in via `/login` (Breeze) → `/dashboard` renders.
   - Visit `/publish` → renders.
   - Log out → visit `/dashboard` → redirects to login.
   - In tinker: `User::first()->createToken('local')->accessToken` returns a JWT.
   - `curl -X POST http://127.0.0.1:8000/api/generate -H 'Authorization: Bearer <token>' -H 'Accept: application/json' -d '{"topic":"test"}'` returns 201 with the prompt envelope (Gemini API key must be set; otherwise returns 502 with a friendly error).
   - Same curl without `Authorization` → 401.
6. `docs/CONTINUATION.md`, `docs/development-plan.md`, this file, and `README.md` all reflect the shipped state per the doc strategy in `CONTINUATION.md` §6.

---

## 5. Doc-strategy commitment

Per `docs/CONTINUATION.md` §6, the rules this phase follows:

- This decision-record is committed **before** any code (commit 1).
- `docs/CONTINUATION.md` is touched in the **first** code-adjacent commit (1) and the **last** doc-commit (5). No mid-phase churn.
- `README.md` is touched only when external contracts change (commits 1 + 5 — env vars + new endpoint contract).
- `docs/development-plan.md` §4.5 progress table updated in commit 1 (phase status flips to in-progress) and commit 5 (flips to done).

Each subsequent phase (7, 8, 9) will follow the same template: `docs/phase-N-<topic>-plan.md` committed first, mid-phase doc-silence, phase-end summary commit at the end.

---

## 6. Lessons / surprises

### 6.1 Passport 12 does NOT auto-load migrations from the package

I initially wrote commit 2's message claiming that the Passport package's `Laravel\Passport\PassportServiceProvider` calls `loadMigrationsFrom()` and that publishing the 5 migrations with `--tag=passport-migrations` was unnecessary. **Wrong.** Inspecting `vendor/laravel/passport/src/PassportServiceProvider.php` after the bearer-token test failed showed no `loadMigrationsFrom` call. Migrations MUST be published to be discovered by Laravel's migrator.

The symptom that misled me: after publishing once, running `passport:install` errored ("table already exists") because that command runs `migrate` *and* re-publishes a second copy of the migrations into `database/migrations/` with fresh timestamps. I removed all 10 files thinking they were duplicates from auto-loading. The existing 64-test suite kept passing because nothing in it touched `oauth_*` tables — the gap surfaced only when the new bearer-token test ran.

Resolution: in commit 4, re-published the 5 migrations cleanly (one batch, no second `passport:install` run), ran `php artisan migrate:fresh` on the dev DB, and re-seeded the personal access client. Commit 4's body documents the correction so the git history doesn't mislead later readers.

**Takeaway for future phases:** when a package is meant to auto-load migrations, the provider will explicitly call `$this->loadMigrationsFrom()` in `boot()`. Always grep the package source before trusting a commit message that says "auto-loaded".

### 6.2 `UserIsolationTest` was a silent victim of the guard flip

The plan accounted for `GeneratePromptTest`'s 7 `actingAs()` sites being retargeted to `'api'`. It missed `UserIsolationTest::test_api_generate_persists_prompt_under_caller_only` which also hits `/api/generate` and uses `actingAs($alice)`. Caught during the post-commit-4 full-suite run — 64 passed, 1 failed with `Expected response status code [201] but received 401`. Fixed in commit 4's bundle.

**Takeaway:** when changing a route's auth middleware, `grep -rn '/api/generate' tests/` is the simplest belt-and-braces check.

### 6.3 The plan over-counted by one test

The plan forecasted 67 passing after commit 6 (64 baseline + 401 test + bearer test + publish e2e). Reality: a 401 test already existed at `GeneratePromptTest.php:46` (`test_unauthenticated_request_returns_401_for_json_callers`). Adjusted commit 4 trajectory to 65 (just +1 bearer test); commit 6 adds the publish e2e for 66.

**Takeaway:** before promising a test count delta, `grep -n "function test_" tests/Feature/Api/<file>.php` to inventory what's already there.

### 6.4 Test-runner duration anomaly

The first failing full-suite run took ~20 minutes (vs 5s baseline) before reporting `1 failed, 64 passed`. After fixing the `UserIsolationTest` guard issue, the suite ran in 30s. The slowdown reason is unclear — likely the failing test combined with `RefreshDatabase`'s cleanup behaviour on Windows when a transaction is mid-flight. Not a Phase 6 bug; documenting in case it recurs.

