# QA report — end-to-end walkthrough of Phases 0 through 5

Date: 2026-05-21
Tester: senior engineer pass (curl + cookie-session walkthrough + log + code review)
Branch: `main` (post Phase 5 merge, commit `62dbd87`)

> **Test method note.** Claude in Chrome was not connected on this machine, so visual browser checks (mobile responsive, console errors, hover states, Alpine toggle visuals) were not performed. Everything else — auth, CRUD, validation, cross-user isolation, queue/scheduler, logs, code review — was exercised end-to-end via `curl` with a persistent cookie jar against `http://127.0.0.1:8000`, with MySQL running under XAMPP and `php artisan queue:work` consuming jobs in a background worker.

---

## 1. Walkthrough summary — what was tested

Setup:
- `php artisan migrate:fresh` (clean DB)
- `php artisan queue:work --tries=1` (background)
- `php artisan serve` (already running on :8000)
- `.env`: `DB_CONNECTION=mysql`, `QUEUE_CONNECTION=database`, `SOCIAL_POSTING_DRY_RUN=true`, `GEMINI_API_KEY=` (empty)

42 tests run via curl + 2 secondary users + jobs/queue end-to-end.

| # | Step | Result |
|---|---|---|
| T1 | GET / (landing) | 200, 4.7 KB, "AI Prompt System" present |
| T2 | GET /dashboard (anon) | 302 → /login |
| T3 | GET /prompts (anon) | 302 → /login |
| T4 | GET /post-logs (anon) | 302 → /login |
| T5 | GET /register | 200, CSRF token extracted |
| T6 | POST /register (Alice) | 302 → /dashboard, user created |
| T7 | DB state | row `id=1 alice@qa.test` |
| T8 | GET /dashboard (auth) | 200, 15.9 KB, all sections rendered |
| T9 | GET /prompts (empty) | 200, "No prompts yet" |
| T10 | GET /prompts/create | 200, topic input present |
| T11 | POST /prompts (no Gemini key) | 302 → /prompts/create, flash error "Prompt generation failed: GEMINI_API_KEY is not configured." |
| T12 | GET /social-accounts (empty) | 200, empty state |
| T13 | POST /social-accounts (facebook) | 302 → /social-accounts, persisted |
| T14 | POST /social-accounts (linkedin **without** author_urn) | 302 → /social-accounts/create, validation error "LinkedIn accounts require an author URN" |
| T15 | POST /social-accounts (linkedin **with** author_urn) | 302, persisted |
| T16 | DB state | 2 SocialAccount rows for user_id=1 |
| T17 | GET /schedules (empty) | 200, empty state |
| T18 | GET /schedules/create | 200, prompt dropdown contains seeded prompt |
| T19 | POST /schedules (valid) | 302 → /schedules, persisted |
| T20 | POST /schedules (prompt_id=999) | 302 back with validation error (✓ cross-user prompt rule works) |
| T21 | POST /schedules (post_time="invalid") | 302 back with validation error |
| T22 | DB state | 1 Schedule row, post_time=09:30:00, is_active=1 |
| T23 | `post:social --now=09:30` | "Dispatched 2 job(s) across 1 schedule(s)" |
| T24 | `jobs` table | 2 pending, 0 failed |
| T25 | After 3s wait, `post_logs` table | 2 rows, both status=success, response="[DRY RUN]" |
| T26 | GET /post-logs | 200, both rows visible |
| T27 | GET /post-logs?status=failed | 200, empty state |
| T28 | GET /post-logs?platform=facebook | 200, only fb row |
| T29 | Dashboard stats | 1 / 2 / 1 (prompts / accounts / schedules) — correct |
| T30 | Register Bob | 302 → /dashboard |
| T31 | Bob GET /prompts | empty; Alice's prompt invisible ✓ |
| T32 | Bob GET /prompts/1 (Alice's) | **403** ✓ |
| T33 | Bob GET /schedules/1/edit | **403** ✓ |
| T34 | Bob GET /social-accounts/1/edit | **403** ✓ |
| T36 | POST /api/generate (anon) | 401 |
| T37 | POST /api/generate (Alice's session cookie) | **401 — see CRITICAL-1 below** |
| T39 | GET /prompts/1 timeline | 2 success pills, 2 "DRY RUN" entries |
| T40 | GET /profile | 200, Breeze profile sections present |
| T41 | Schedule list `09:30` rendering | **shows "09" only — see MEDIUM-1 below** |
| T42 | Schedule edit pre-fill | value="09:30" ✓, prompt option selected ✓ |
| - | Full `php artisan test` | **56 passed, 167 assertions, 6.17s** ✓ |
| - | `composer audit` | **7 advisories on symfony/* — see MEDIUM-3 below** |

---

## 2. Findings

### 2.1 Critical issues

**CRITICAL-1 — `/api/generate` is unreachable from a browser session**
- **Severity:** Critical for the documented API; not blocking the UI flow.
- **Symptom:** Logged-in user sends `POST /api/generate` with the session cookie → `401 Unauthenticated`. Confirmed in test T37.
- **Affected files:**
  - `routes/api.php` (route + `auth` middleware)
  - `bootstrap/app.php` (Laravel 12 routing config; api group does not include `web`/session middleware)
- **Root cause:** Laravel 12's `api` route group ships without `\Illuminate\Session\Middleware\StartSession`, so the default `web` guard (session-based) has no session to read. Phase 2 removed `laravel/sanctum`. There is now no API auth strategy that works end-to-end. The PromptManagementController::store UI flow bypasses `/api/generate` entirely, so the issue does not surface in manual UI clicking — only when someone tries to actually call the API as documented in `README.md`. Tests pass because `actingAs()` shortcuts the session layer.
- **Why tests didn't catch it:** `Tests\Feature\Api\GeneratePromptTest::setUp()` uses `$this->actingAs($this->user)` which directly stuffs the user into the auth resolver bypass — it never exercises the cookie/session path that a real client would.
- **Recommended fix (smallest change):** Move the `Route::post('/generate', ...)` group from `routes/api.php` into `routes/web.php` under the same `auth` middleware. The URL stays `/api/generate` if you `Route::prefix('api')->group(...)` around it. This puts the route in the session-aware `web` group and the existing `auth` middleware + the test suite both keep working.
- **Alternative fix:** Re-add `laravel/sanctum` and put `auth:sanctum,web` on the api group, then issue tokens for API callers. Bigger blast radius.

### 2.2 Medium issues

**MEDIUM-1 — Schedule list shows "09" instead of "09:30"**
- **Severity:** Medium (visible UI bug).
- **Symptom:** `/schedules` index shows just "09" in the Time column for a 09:30:00 schedule. Confirmed in test T41 plus an isolated tinker repro: `Str::of("09:30:00")->before(":", 5) === "09"`.
- **Affected file:** `resources/views/schedules/index.blade.php:43`
- **Root cause:** `Str::before($search)` takes one argument; the `5` I passed is silently discarded. It returns everything before the first colon, so a `time` column reads as just the hour. The edit form's pre-fill code uses `Str::limit(..., 5, '')` which is correct, so only the index is wrong.
- **Recommended fix:** Replace `Str::of($schedule->post_time)->before(':', 5)` with `Str::of($schedule->post_time)->limit(5, '')`, OR cast `post_time` to `'datetime:H:i'` on the Schedule model and render `{{ $schedule->post_time }}` (cleaner, requires migration aware-ness).

**MEDIUM-2 — README documents an unreachable endpoint**
- **Severity:** Medium (docs drift, related to CRITICAL-1).
- **Symptom:** `README.md` "Endpoints" section says `/api/generate` accepts a JSON body and returns `{ok,data}`/`{ok,error}` and "requires authentication". With CRITICAL-1, no client can satisfy that authentication.
- **Affected file:** `README.md`
- **Recommended fix:** Pair with CRITICAL-1. After the route moves to web.php, the URL and auth story still work as documented. No README change needed except possibly a note that the endpoint is session-cookie-only (not token).

**MEDIUM-3 — Composer dependency security advisories (7 outstanding)**
- **Severity:** Medium (production exposure; mostly DoS vectors).
- **Symptom:** `composer audit` reports 7 advisories, all in `symfony/*` packages bundled with Laravel 12. Examples:
  - CVE-2026-45065 (UrlGenerator host-injection)
  - CVE-2026-45304 (symfony/yaml billion-laughs)
  - CVE-2026-45305 (symfony/yaml ReDoS)
  - CVE-2026-45133 (symfony/yaml unbounded recursion)
- **Affected file:** `composer.lock`
- **Root cause:** Composer install pulled bare-minimum versions; patches available in `symfony/yaml >=7.4.12`, `symfony/routing >=7.4.12`, etc.
- **Recommended fix:** `composer update --with-all-dependencies` (Phase 6) and add `composer audit` to CI.

**MEDIUM-4 — `verified` middleware dropped from `/dashboard`**
- **Severity:** Medium (production-only concern; safe for local dev).
- **Symptom:** Newly registered users land directly on `/dashboard` without verifying email.
- **Affected file:** `routes/web.php` (the `/dashboard` route was changed from `middleware(['auth','verified'])` to `middleware('auth')` in Phase 5.1).
- **Root cause:** Breeze's `verified` middleware blocks unverified users, but `MAIL_MAILER=log` in local dev means verification mails never reach a user. Dropping it was deliberate for local-dev usability but it carries into production unless re-added.
- **Recommended fix:** Document in `docs/development-plan.md` Phase 6 deployment notes that the production `routes/web.php` should put `'verified'` back, and that `MAIL_MAILER` must be configured. OR conditionally apply `verified` based on `App::environment()`. Don't change the local-dev behaviour.

**MEDIUM-5 — Dead post-processing on `Schedule.is_active`**
- **Severity:** Low-medium (dead code, slight bug risk).
- **Symptom:** `ScheduleController::validateInput()` returns `$request->validate([...]) + ['is_active' => $request->boolean('is_active')]`. The `+` array union keeps the LEFT side when keys collide. Since `is_active` is already in the validator's rules (`'sometimes', 'boolean'`) and the form always sends it (hidden `0` + checkbox `1`), the validated array always contains `is_active`. The `+` postscript is a no-op.
- **Affected file:** `app/Http/Controllers/ScheduleController.php:99`
- **Root cause:** I wrote the union expecting the validated array to *not* contain `is_active` when unchecked, then added the boolean cast as a fallback. With the hidden-0/checkbox-1 pattern, that fallback path never fires.
- **Recommended fix:** Remove the trailing `+ [...]`. The boolean cast on the Schedule model (Phase 1.15) handles string "0"/"1" cleanly.

### 2.3 Minor / polish issues

**MINOR-1 — Mixed test + local output in `storage/logs/laravel.log`**
- **Severity:** Minor (log hygiene).
- **Symptom:** `laravel.log` contains entries from both `testing.WARNING` (test suite) and `local.WARNING` (real curl walkthrough), making log scanning during dev confusing.
- **Affected files:** `phpunit.xml`, `config/logging.php`
- **Recommended fix:** Add `<env name="LOG_CHANNEL" value="null"/>` to `phpunit.xml` so the test suite doesn't pollute the dev log.

**MINOR-2 — Stale stub-mention in `PromptManagementController` docblock**
- **Severity:** Minor (misleading comment).
- **Symptom:** The class docblock still says *"Step 5.1 ships a stub so the routes resolve; step 5.3 fills in each method."* — but 5.3 has long since landed.
- **Affected file:** `app/Http/Controllers/PromptManagementController.php`
- **Recommended fix:** Trim the docblock; keep only the "what this class does vs. PromptController" comparison.

**MINOR-3 — `show` action on social-accounts and schedules redirects to edit**
- **Severity:** Minor (architectural choice).
- **Symptom:** `GET /social-accounts/1` → `302 /social-accounts/1/edit`. Likewise `/schedules/1`. Anyone who bookmarks the show URL gets a redirect.
- **Affected files:** `app/Http/Controllers/SocialAccountController.php`, `app/Http/Controllers/ScheduleController.php`
- **Root cause:** Intentional — I chose to skip a dedicated show page for resources that are essentially configuration. Documented in the controller code.
- **Recommended fix:** Either keep + leave docs, or change `Route::resource(...)` to `->except(['show'])` so the route doesn't exist at all (cleaner).

**MINOR-4 — Welcome page leaks Laravel and PHP versions to anonymous visitors**
- **Severity:** Minor (mild fingerprinting).
- **Symptom:** Footer reads `Laravel 12.56.0 · PHP 8.2.12`.
- **Affected file:** `resources/views/welcome.blade.php`
- **Recommended fix:** Remove from the public footer; framework version is fine in the authenticated admin footer if needed.

**MINOR-5 — README quick-start doesn't tell new contributors to run `composer run dev`**
- **Severity:** Minor (onboarding friction).
- **Symptom:** The "Setup" block ends with `php artisan serve`. A new contributor running just that won't have a queue worker, won't see post logs appear, won't get Vite HMR. `composer run dev` is the canonical "everything at once" command, mentioned only in the "Queues" section.
- **Affected file:** `README.md`
- **Recommended fix:** Add a "Run the dev stack" subsection right after Setup pointing at `composer run dev`.

### 2.4 Browser-only items NOT tested (no Chrome MCP available)

| Area | What couldn't be verified |
|---|---|
| Mobile responsiveness | Hamburger menu open/close, table overflow on narrow viewports, form readability |
| Console errors | Alpine.js wiring on `social-accounts/create` (the `x-data="{ platform }"` toggle), CSRF JS, Vite hot-reload |
| Network panel | XHR errors, missing assets, slow loads |
| Tailwind styling | Whether the dashboard tile alignment is correct visually, color contrast on status pills, hover/focus states |
| Form accessibility | Tab order, ARIA labels, screen-reader friendliness |
| Submit-button loading states | Whether long Gemini calls show a spinner (we have no spinner; the UI hangs on the request) |
| Page transitions | Flash banner color / fade |

Recommend running through these on a real browser before declaring Phase 5 truly done. The HTML structure is sound (all routes return valid Blade output) but I can't certify the visual polish without a browser.

---

## 3. Backend integration issues (summary)

- CRITICAL-1: api routes don't share session with web → `/api/generate` 401 for browser callers.
- MEDIUM-4: dropped `verified` middleware on `/dashboard` for dev usability, hasn't been re-added for prod.
- MEDIUM-5: dead post-processing on `is_active` in ScheduleController.

Everything else (Gemini error path, encrypted token at rest, queue dispatch, scheduler tick, cross-user 403s, FK cascades) verified working in real walkthrough.

## 4. UI / UX issues (summary)

- MEDIUM-1: schedule list shows "09" instead of "09:30" (Str::before misuse).
- MINOR-3: show routes silently redirect to edit (surprising URL behaviour).
- MINOR-4: PHP/Laravel version leaked on public footer.
- Untested: mobile responsive, console errors, loading-state on slow Gemini calls.

## 5. Broken flows list

1. **`POST /api/generate` from a browser session** — fully broken (CRITICAL-1). Workaround: use the UI form at `/prompts/create`, which doesn't go through this endpoint.

That is the only flow that returns wrong output. Everything else (register → dashboard → create-account → schedule → tick → log) works end to end.

---

## 6. Recommended fixing order

Land as a single small "qa fixes" PR, one commit per fix. Each is independent so reverts stay cheap.

1. **MEDIUM-1** (schedule "09" bug) — 2-line view fix, no risk. Quick win.
2. **CRITICAL-1** (`/api/generate` unreachable) — move route into `routes/web.php` under an `auth` middleware group, keep the URL prefix `/api`. Update the test if it asserted on the `api.php` location.
3. **MEDIUM-5** (dead `is_active` postscript) — trim 1 line, no behaviour change.
4. **MINOR-2** (stale docblock) — comment edit.
5. **MINOR-4** (version leak on landing footer) — remove one line.
6. **MINOR-1** (test log pollution) — add `<env name="LOG_CHANNEL" value="null"/>` to `phpunit.xml`.
7. **MEDIUM-4** (`verified` middleware doc note) — deploy section in README + plan doc note. No code change.
8. **MEDIUM-2** (README endpoint docs) — sweep paired with CRITICAL-1.
9. **MEDIUM-3** (composer audit / update) — defer to Phase 6 alongside CI + Larastan.
10. **MINOR-3** (show-as-edit redirect) — optional; only do if you specifically dislike the redirect.
11. **MINOR-5** (README quick-start polish) — optional.

Branch and commit naming: `fix/qa-pass-1` → individual commits with `fix(...)` / `chore(...)` / `docs(...)` prefixes, mirroring how Phase 0-5 commits were structured. Full test suite re-run after each commit; expect `56 passed → 56 passed` (or +1 if we add an integration test for CRITICAL-1).

## 7. Safe execution strategy

- One feature branch off `main` (`fix/qa-pass-1`).
- One commit per fix above (10 small commits, none of which touch the same file as another except possibly README).
- After CRITICAL-1: add a new integration test under `tests/Feature/Api/` that uses the *actual session* (via `$this->post(...)` after `$this->post('/login', ...)`) rather than `actingAs`, to verify the cookie flow works. This stops the same bug from re-appearing.
- After MEDIUM-1: optionally add a render-assertion in `AdminRoutesSmokeTest` that grabs the schedule index HTML and asserts `09:30` appears (not `09`).
- Run `php artisan test` after each commit.
- Run `composer audit` at the end; expect MEDIUM-3 still flagged until Phase 6.
- No `migrate:fresh` needed for any of the fixes (no schema changes).
- No queue worker restart needed.
- Merge `fix/qa-pass-1` into `main` locally; do **not** push (per the user's standing instruction).

---

## 8. Sign-off

Everything described in the plan as "shipped" actually ships. 56 tests pass, all 5 admin route groups behave as designed, cross-user isolation holds at every checked boundary, the queue + scheduler pipeline runs end-to-end and writes the expected PostLog rows.

The two things that need fixing before moving to Phase 6 are CRITICAL-1 (`/api/generate` is currently undeliverable) and MEDIUM-1 (the schedule list time display). The rest is polish + docs + a Phase 6 security-update sweep.
