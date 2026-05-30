# Phase 6.6 — Swagger coverage expansion (scope reversal of 6.5)

**Status:** ✅ shipped on `feat/phase-6.6-swagger-coverage`, merged to `main`.

**Why this mini-phase, why now:** Phase 6.5 shipped Swagger UI with deliberately narrow scope — only `POST /api/generate` and Passport's `/oauth/*` were annotated. The reasoning was honest (web routes return HTML/redirects, not JSON; OpenAPI is a JSON-API doc tool) but the user pushed back: the Swagger portal should document **every authenticated flow** in the platform, not just the bearer-API. This phase delivers that reversal.

This is a mini-phase like 6.5. 7 commits, ~1 day of work. Inserted before 5b's resumption per the user's repeated "interleave the docs-and-platform work now, then back to 5b" pattern.

---

## 1. Architecture decision record

### 1.1 The scope reversal

Phase 6.5 ADR §1.2 said:

> The remaining "feature" routes — `/prompts`, `/publish`, `/social-accounts`, `/schedules`, `/post-logs`, `/profile` — are **session-authed Blade UI returning HTML and redirects, not JSON APIs**. Documenting them as APIs would either: lie about their contract, or force me to build JSON mirrors — which violates "DO NOT redesign route architecture unnecessarily".

Phase 6.6 overrides that decision. The user is the project owner; they want full coverage; the framing reversal is theirs to make. What this phase does NOT do: invent JSON mirror endpoints. The web routes get documented **as the HTTP endpoints they are** — accept form-encoded bodies, respond with 302 redirects + session flashes (or with 422 JSON when `Accept: application/json` is sent, which is Laravel's built-in content-negotiation behaviour). This is honest documentation of the real contract, not a fabrication.

### 1.2 What gets documented

| Group | Endpoints | Controllers |
|---|---|---|
| **Auth (Breeze)** | POST `/login`, `/register`, `/logout`, `/forgot-password`, `/reset-password`, `/email/verification-notification`, `/confirm-password`; PUT `/password` | `AuthenticatedSessionController`, `RegisteredUserController`, `PasswordResetLinkController`, `NewPasswordController`, `EmailVerificationNotificationController`, `ConfirmablePasswordController`, `PasswordController` |
| **Profile** | PATCH `/profile`, DELETE `/profile` | `ProfileController` |
| **Prompts** | GET `/prompts`, POST `/prompts`, GET `/prompts/{id}`, DELETE `/prompts/{id}` | `PromptManagementController` |
| **Publish Center** | GET `/publish`, POST `/publish` | `PublishController` |
| **Post Logs** | GET `/post-logs` | `PostLogController` |
| **Social Accounts** | GET `/social-accounts`, POST `/social-accounts`, GET `/social-accounts/{id}`, PUT/PATCH `/social-accounts/{id}`, DELETE `/social-accounts/{id}` | `SocialAccountController` |
| **Schedules** | GET `/schedules`, POST `/schedules`, GET `/schedules/{id}`, PUT/PATCH `/schedules/{id}`, DELETE `/schedules/{id}` | `ScheduleController` |
| **API: Prompts** | POST `/api/generate` (already in 6.5) | `PromptController` |
| **API: OAuth (Passport)** | POST `/oauth/token`, POST `/oauth/personal-access-tokens`, GET `/oauth/tokens`, DELETE `/oauth/tokens/{token_id}` | Passport's own; documented via attribute-only doc classes under `app/OpenApi/Passport/`. |

Total: ~31 endpoints across 9 logical groups.

### 1.3 What does NOT get documented

- **GET HTML form pages** (`GET /login`, `GET /register`, `GET /forgot-password`, `GET /reset-password/{token}`, `GET /verify-email`, `GET /confirm-password`, `GET /prompts/create`, `GET /social-accounts/create`, `GET /social-accounts/{id}/edit`, `GET /schedules/create`, `GET /schedules/{id}/edit`, `GET /profile`, `GET /dashboard`, `GET /`). These return HTML form templates; documenting them in Swagger is noise (no body, no useful response shape, no auth nuance).
- **L5 Swagger's own routes** (`/docs`, `/api/documentation`, `/docs/asset/{asset}`, `/api/oauth2-callback`). Meta-routes; documenting them in their own output is circular.
- **Passport routes we don't expose for direct use** (`GET /oauth/clients`, `POST /oauth/clients/{client_id}`, `DELETE /oauth/clients/{client_id}`, `GET /oauth/scopes`, `GET /oauth/personal-access-tokens`). These exist but aren't part of the documented public surface; the project doesn't run an OAuth2 app marketplace. Documented IF/WHEN a real consumer needs them.
- **Endpoints that don't exist yet** (publication lifecycle status/history/cancel, audit log, auth log, activity timeline, current-user JSON, token refresh UI). These arrive in Phase 7 + Phase 8. The Swagger UI landing description names them as "Coming in Phase 7/8" — not faked as existing.

### 1.4 Two security schemes side-by-side

- **`BearerAuth`** (already defined in Phase 6.5) — for `/api/*` and `/oauth/*` token routes.
- **`SessionAuth`** (new) — for web routes. Type `apiKey`, in `cookie`, name `laravel_session`. Description points users to `POST /login` for cookie acquisition.

The Swagger UI Authorize panel will offer BOTH. A consumer can authorize either (or both) and "Try it out" will attach the right credentials per-endpoint.

### 1.5 Honest documentation of HTML/redirect routes

Web routes get a deliberately accurate annotation:

- **Request body**: `application/x-www-form-urlencoded` (the actual format Blade forms POST as) AND `application/json` (Laravel's content-negotiation auto-accepts JSON too).
- **Successful response (POST/PUT/PATCH/DELETE)**: `302` redirect with a `Location` header + a session flash. Body documented as `text/html` (Laravel's flash partials).
- **Successful response (GET show/index)**: `200` with body `text/html` (the Blade view).
- **Validation failure**: `422` JSON if `Accept: application/json`; otherwise `302` back to the previous page with `errors` in session.
- **Auth failure**: `302` to `/login` (web routes), or `401` JSON if `Accept: application/json`.
- **Ownership failure**: `403` Forbidden via `authorizeOwnership()`.

This means Swagger "Try it out" works honestly:
- For GET pages, it shows the HTML response.
- For POST/PUT/DELETE, it shows the 302 redirect.
- Setting `Accept: application/json` in the request gets the JSON variant where applicable.

No lies. The docs match the runtime.

### 1.6 Doc-class layout for Passport endpoints

Passport's own controllers live under `vendor/laravel/passport/src/Http/Controllers/` and we don't edit vendor code. To annotate them, this phase adds **attribute-only doc classes** under `app/OpenApi/Passport/`:

```
app/OpenApi/Passport/
├── PassportOAuthTokenDocs.php           # POST /oauth/token (the OAuth2 grant flow — most common: password grant)
├── PassportPersonalAccessTokenDocs.php  # POST /oauth/personal-access-tokens (issue a PAT)
└── PassportTokenManagementDocs.php      # GET /oauth/tokens, DELETE /oauth/tokens/{token_id}
```

Each has a class with `#[OA\Post(path: '/oauth/token', ...)]` style attributes attached to placeholder methods that swagger-php scans. The classes are never instantiated at runtime; they're scan targets only. Same pattern as `app/OpenApi/OpenApiSpec.php`.

---

## 2. Commit-by-commit roadmap (7 commits)

| # | Subject | Touches |
|---|---|---|
| 1 | `docs:` Phase 6.6 plan + new tags + SessionAuth scheme | This file; CONTINUATION.md §0 + §6 (active phase row); `app/OpenApi/OpenApiSpec.php` (new SessionAuth scheme, 9 new tags). |
| 2 | `feat(docs):` shared response schemas | `app/OpenApi/Schemas/*` — new SessionRedirect, Unauthenticated, Forbidden, NotFound, RateLimit, GenericFormRequest helper. |
| 3 | `feat(docs):` Breeze auth annotations | `LoginRequest.php` (Breeze form-request — attribute only, no behaviour change) + 7 Breeze controller files get attribute additions. |
| 4 | `feat(docs):` Prompt + Publish + PostLog annotations | `PromptManagementController.php`, `PublishController.php`, `PostLogController.php`. |
| 5 | `feat(docs):` SocialAccount + Schedule + Profile annotations | `SocialAccountController.php`, `ScheduleController.php`, `ProfileController.php`. |
| 6 | `feat(docs):` Passport token endpoint docs | `app/OpenApi/Passport/PassportOAuthTokenDocs.php`, `PassportPersonalAccessTokenDocs.php`, `PassportTokenManagementDocs.php`. |
| 7 | `docs:` README + CONTINUATION wrap + smoke tests + merge | README "API documentation" section gets full new contents; CONTINUATION §0/§3/§5/§6/§12/§14; smoke tests assert ≥30 endpoints in `/docs` spec; merge to main. |

### 2.1 Test trajectory

- Baseline: 68/214.
- After commit 7: **70/220**+ (target). New smoke tests:
  - `swagger_spec_contains_at_least_30_documented_paths` — asserts the generated JSON has ≥30 paths.
  - `swagger_spec_declares_both_security_schemes` — asserts both BearerAuth + SessionAuth are present.

---

## 3. Risk register

| Risk | Mitigation |
|---|---|
| Annotating every route adds 600-1200 lines of attribute code. Future drift risk. | Co-located with the controller methods they document. PR review catches drift. Phase 9's planned CI step (run `l5-swagger:generate` and fail if diff is non-empty) is the structural fix. |
| Passport's vendor controllers can't be annotated directly. | Doc-class pattern under `app/OpenApi/Passport/` — same approach used for the global `OpenApiSpec.php` in Phase 6.5. swagger-php scans `app/` recursively. |
| Session-auth routes returning HTML are awkward in OpenAPI. | Documented as `text/html` + `application/json` content types. Each endpoint's description explains the dual-content-type behaviour. |
| The Swagger UI Authorize panel showing two schemes might confuse users. | Each endpoint's `security` field is explicit (e.g. `[['SessionAuth' => []]]`). The Authorize panel description for both schemes explains which is used where. README documents the workflow. |
| Generated JSON balloons (~31 paths × ~80 lines each = ~2500 lines). | It's a build artifact (gitignored). Swagger UI handles it fine. |
| Breeze form-request classes don't currently have form-request-level attributes (e.g. `LoginRequest` validates implicitly in the controller). | Add `#[OA\RequestBody]` attributes inline on the endpoint, referencing schema classes I create. Don't touch Breeze form-request code. |
| Some endpoints return 302 with Location + flash session. Swagger spec needs to express this clearly. | Each redirect response explicitly: `new OA\Response(response: 302, description: 'Redirect to /<dest>', headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string'))])`. |

---

## 4. Verification

Phase 6.6 is done when **all** of:

1. `php artisan test` reports ≥70 passing.
2. `php artisan l5-swagger:generate` writes the spec with zero warnings.
3. `GET /docs` JSON has ≥30 entries under `paths`.
4. `GET /docs` JSON has both `BearerAuth` and `SessionAuth` under `components.securitySchemes`.
5. Visit `http://127.0.0.1:8000/api/documentation` in a browser: nine grouped sections (one per tag), each containing its endpoints with full request/response/error documentation.
6. Authorize panel shows both BearerAuth (with token input) and SessionAuth (with cookie input).
7. `git diff main feat/phase-6.6-swagger-coverage -- app/Http/Controllers/` shows only attribute additions — no behavioural code changes to any controller.
8. `docs/CONTINUATION.md`, `docs/phase-6.6-swagger-coverage-plan.md`, `README.md` reflect the shipped state.

---

## 5. Doc strategy

Same as Phase 6.5 — this ADR is committed before any code; CONTINUATION is touched in commit 1 + commit 7; README is touched only in commit 7; no mid-phase churn.

---

## 6. Lessons / surprises

### 6.1 Scope reversals are honest when documented up-front

Phase 6.5's narrow scope was a defensible call: OpenAPI is a JSON-API tool, the dashboard web routes return HTML, documenting them as APIs feels like a lie. But the user wanted full coverage and the right move was to deliver it.

What made this work without burning trust: the Phase 6.6 ADR explicitly says "this reverses Phase 6.5 §1.2" and explains the override. Future readers see both decisions side by side and understand the reasoning chain. The Phase 6.5 plan doc's status header was updated to "(narrow scope; expanded by 6.6)" so a fresh reader doesn't follow 6.5's old framing as current.

**Takeaway:** when reversing a prior decision, name the prior decision and explain the trigger. Don't pretend the new approach was always the plan.

### 6.2 Documenting HTML/redirect routes works fine in OpenAPI

The "documenting HTML routes as APIs is a lie" concern turned out to be overstated. OpenAPI 3.x supports `text/html` content types just fine. Each web POST is honestly documented as:
- request body: `application/x-www-form-urlencoded` (what Blade forms actually send)
- success response: `302` with explicit `Location` + `Set-Cookie` headers
- validation failure: `422 JSON` (Laravel's `Accept: application/json` content negotiation)

This is **accurate documentation of the runtime contract**, not a fabrication. A developer reading the docs learns exactly what the dashboard accepts and returns. The "Try it out" button works correctly — it shows the 302, the Location header, and the Set-Cookie value.

### 6.3 The doc-class pattern scales to vendor controllers

`app/OpenApi/OpenApiSpec.php` set the template in Phase 6.5: a class with no runtime code, used only as a scan target for swagger-php attributes. Phase 6.6 extended this to:
- `app/OpenApi/Schemas/*` — 10 reusable schema classes for shared response shapes (CommonResponses) and persistent domain shapes (Resources).
- `app/OpenApi/Passport/*` — 3 doc classes for Passport's vendor-controlled endpoints.

The pattern is sound: separation of concerns (docs co-located with what they document, or pulled into its own namespace when the controller is in vendor/), reference-by-ref (no schema duplication), zero runtime cost.

### 6.4 Path count != operation count

A single OpenAPI path entry (`/social-accounts/{social_account}`) can hold multiple operations (GET show, PUT update, DELETE destroy). The Phase 6.6 plan §4 verification gate originally said "≥30 paths" because I conflated paths with operations. Actual paths after the phase: **22**, but those 22 carry roughly 31 method operations. The smoke test was updated to assert ≥20 paths (with margin for future minor changes) and the verification copy reworded.

### 6.5 Two security schemes work cleanly in Swagger UI

The Authorize panel showing both `BearerAuth` and `SessionAuth` works exactly as you'd hope — the user can populate either or both. Per-endpoint `security:` arrays steer which credential gets attached on Try-It-Out. No conflicts, no double-auth attempts. Worth confirming because it was a risk in §3.

### 6.6 Path count smoke tests are cheaper than doc-drift CI

The Phase 6.6 plan §3 worried about doc drift as the platform evolves. The mitigation was "Phase 9 CI step". In practice, the cheaper interim guard — the smoke test asserting that ~11 named paths exist in the spec — catches the most common regression (someone deletes an attribute block and ships it). The full CI doc-drift check is still the right Phase 9 work, but the smoke test is the 5-line interim.

