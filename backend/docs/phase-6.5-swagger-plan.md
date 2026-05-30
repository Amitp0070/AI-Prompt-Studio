# Phase 6.5 — Swagger / OpenAPI documentation

**Status:** ✅ shipped on `feat/phase-6.5-swagger`, merged to `main`.

**Why this mini-phase, why now:** Phase 6 shipped a real bearer-token API surface (`POST /api/generate`) but provided no developer-facing documentation. Anyone integrating against the API — the user's own scripts, future mobile clients, eventual third-party developers — needs to know the contract: paths, request shapes, response envelopes, error codes, auth requirements. README's "API authentication" section is a starting point but not a portal. Swagger UI is the SaaS-standard interactive docs.

This is a **mini-phase** (4 commits, ~half a day's work) sandwiched between Phase 6 (Passport, shipped) and the resumption of Phase 5b Stage C.1 (dashboard rewrite). It does not delay 5b in any meaningful way; the user explicitly requested it after Phase 6 and before 5b resumes.

---

## 1. Architecture decision record

### 1.1 Package choice — `darkaonline/l5-swagger ^9`

Picked because it's the de-facto Laravel Swagger choice:

- Wraps `zircote/swagger-php ^4` for OpenAPI 3.x scanning. Mature, well-maintained underlying library.
- Ships an artisan command (`php artisan l5-swagger:generate`), a config file, vendor-published UI route + assets.
- Supports both PHP 8 attributes and legacy docblock annotations. This phase uses **attributes only** (modern, type-checked, IDE-friendly).
- Compatible with Laravel 12 + PHP 8.2+ (the project's stack).

**Alternatives considered:**

- **`knuckleswtf/scribe`** — auto-introspects controller signatures and generates docs without annotations. Less control over examples + error responses, less SaaS-grade output. Wrong fit for a portal-style developer doc.
- **`vyuldashev/laravel-openapi`** — newer, less battle-tested, smaller community. Higher risk for a one-shot doc setup.
- **Hand-written `openapi.yaml`** — flexible but high maintenance: every schema change requires two edits (code + yaml). Drifts fast.

L5 Swagger wins on control + maturity + zero drift (attributes co-located with the code they document).

### 1.2 Scope decision — document only the real JSON API

The project today has exactly one bearer-auth JSON API: `POST /api/generate`. Plus Passport's auto-registered `/oauth/*` routes (relevant for token management).

The remaining "feature" routes — `/prompts`, `/publish`, `/social-accounts`, `/schedules`, `/post-logs`, `/profile` — are **session-authed Blade UI returning HTML and redirects, not JSON APIs**. Documenting them as APIs would either:

- Lie about their contract (they don't return JSON envelopes), or
- Force me to build JSON mirrors — which violates the user's stated rule *"DO NOT redesign route architecture unnecessarily"*.

Decision: Swagger documents only the real JSON API. The Swagger UI landing page carries an explicit note:

> Endpoints for managing prompts, social accounts, schedules, publications, and audit history are currently dashboard-only (session auth, Blade UI). A bearer-token JSON API for these resources will arrive in **Phase 7 (Publications)** and **Phase 8 (audit/history)**. This page documents only the API surface that exists today.

This is honest and forward-pointing.

### 1.3 Annotation strategy — PHP 8 attributes, co-located

- A dedicated **doc-attributes class** at `app/OpenApi/OpenApiSpec.php` holds the top-level `OA\Info`, `OA\Server`, `OA\SecurityScheme`, and `OA\Tag` attributes. This file has no runtime code — it exists only to be scanned by `swagger-php` so the global spec metadata isn't tangled up in any one controller.
- **Endpoint-level attributes** (`OA\Get`, `OA\Post`, `OA\Parameter`, `OA\RequestBody`, `OA\Response`) live **on the controller method they document** in `app/Http/Controllers/*`. Co-location keeps docs and code in sync.
- **Shared schemas** (request DTOs, response envelopes, error shapes) live in `app/OpenApi/Schemas/*.php` as standalone classes with `#[OA\Schema]` attributes. Referenced from endpoint attributes via `ref:` so each schema is defined once.

Why this layout:

- `app/OpenApi/` cleanly separates documentation code from runtime code — anyone grepping for "what's the API spec" lands in one directory.
- Endpoint attributes on the method they document means the doc and the code can't drift without someone noticing during review.
- Shared schemas with `ref:` avoid the "I changed the response shape in the controller but forgot to update three Swagger examples" trap.

### 1.4 Security scheme — Passport bearer flow

One `OA\SecurityScheme`:

```php
#[OA\SecurityScheme(
    securityScheme: 'BearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'Passport personal access token. Acquire via tinker: $user->createToken("name")->accessToken'
)]
```

Applied per-endpoint via `security: [['BearerAuth' => []]]`. Swagger UI surfaces an "Authorize" button that captures a token, stores it in the browser, and attaches `Authorization: Bearer <token>` to every "Try it out" request. The user's workflow:

1. Visit `/api/documentation`.
2. Click "Authorize", paste a personal access token.
3. Use "Try it out" on any endpoint to test against the live local server.

### 1.5 Routes + URLs

- **Swagger UI:** `GET /api/documentation` (L5 Swagger default; user-asked for `/api/documentation` or `/docs` or `/swagger` — picking the default because it's idiomatic).
- **Spec JSON:** `GET /docs/api-docs.json` (L5 Swagger default; used internally by the UI but also useful for codegen).
- **Spec OAS 3 YAML** (optional alt): same path with `.yaml` extension.

The route is **public** — no auth required to view the docs themselves (the docs are not secrets; the API behind them is). "Try it out" requests respect each endpoint's documented security.

### 1.6 Dev vs prod knobs

`.env.example` adds:

```env
# l5-swagger
L5_SWAGGER_GENERATE_ALWAYS=true     # dev: regenerate the JSON on every UI load
L5_SWAGGER_CONST_HOST=              # set to https://your-prod-host in prod
```

Prod runs `php artisan l5-swagger:generate` as a deploy step and sets `L5_SWAGGER_GENERATE_ALWAYS=false` so the generated JSON is served straight from disk (no per-request scan cost).

The generated JSON file at `storage/api-docs/api-docs.json` is **gitignored** — it's a build artifact, not source.

---

## 2. Commit-by-commit roadmap

| # | Subject | Touches |
|---|---|---|
| 1 | `docs:` Phase 6.5 plan + Swagger ADR | New: this file. Update: CONTINUATION.md §0 + §6 + §11. |
| 2 | `feat(deps):` install darkaonline/l5-swagger ^9 | composer.json/lock, config/l5-swagger.php (published), resources/views/vendor/l5-swagger/ (UI templates, published — only modified if customising), .env.example, .gitignore. |
| 3 | `feat(docs):` OpenAPI attributes + Passport security scheme | New: app/OpenApi/OpenApiSpec.php, app/OpenApi/Schemas/{ApiEnvelope.php, PromptResource.php, GeneratePromptRequest.php, ValidationError.php, GeminiError.php, UnauthenticatedError.php, RateLimitError.php}. Update: app/Http/Controllers/PromptController.php (attributes on generate(), no behaviour change). |
| 4 | `docs:` README "API documentation" section + UI smoke test + CONTINUATION shipped flip | README.md, docs/CONTINUATION.md, docs/phase-6.5-swagger-plan.md (status flip + lessons), tests/Feature/Ui/AdminRoutesSmokeTest.php (one new case asserting GET /api/documentation returns 200). |

### 2.1 Test trajectory

- Baseline: 66 passing / 208 assertions.
- After commit 4: **67 passing** (+1 smoke test asserting the UI route renders).

---

## 3. Risk register

| Risk | Mitigation |
|---|---|
| Generated JSON gets committed by accident. | `.gitignore` line `storage/api-docs/` in commit 2. Also: the file is small enough that even if committed, it's not a disaster — but the discipline is to keep build artifacts out. |
| Annotations drift from real code (e.g. controller signature changes, attribute stays stale). | Attributes are co-located with the method they document; any controller change should touch them too. PR review is the human guard. A future Phase 9 CI step could `l5-swagger:generate` and fail if the generated JSON has uncommitted changes — defer until CI exists. |
| Swagger UI exposes routes a user wasn't supposed to see. | Only routes with explicit `#[OA\Get]`/`#[OA\Post]` etc. attributes appear. No auto-discovery. Documenting only the one real API means the surface is the surface. |
| `swagger-php` scanning fails on PHP 8 attribute edge cases. | Use the supported `OpenApi\Attributes` namespace exclusively. No custom traits, no dynamic attributes. Generated JSON validated locally before commit. |
| Existing tests break because of `HasApiTokens` + annotation scanning side-effects. | Annotations are inert — they don't run. Tests stayed green throughout Phase 6 with `HasApiTokens` in place. Same expected here. |
| L5 Swagger's UI route conflicts with an existing app route. | Default is `/api/documentation`; the app has no route there. Verified via `php artisan route:list \| grep documentation` returns empty. |

---

## 4. Verification

The phase is done when **all** of:

1. `php artisan test` reports 67 passing.
2. `php artisan l5-swagger:generate` succeeds with zero warnings, writes `storage/api-docs/api-docs.json`.
3. `GET http://127.0.0.1:8000/api/documentation` (HTML) renders the Swagger UI in a browser, showing:
   - The "AI Prompt System API" title + description.
   - One server: `http://127.0.0.1:8000`.
   - One security scheme: `BearerAuth` (with the Authorize button).
   - The `POST /api/generate` endpoint with request body schema, response examples (201, 401, 422, 429, 502), and a `security: BearerAuth` lock icon.
   - The landing-page note explaining Phase 7/8 scope.
4. Authorize → paste a tinker-issued token → Try it out on `/api/generate` with `{"topic":"test"}` → returns 201 with the prompt envelope.
5. `git diff main feat/phase-6.5-swagger -- routes/ app/Http/Controllers/PromptController.php` shows **only**:
   - `routes/`: no changes (L5 Swagger registers its own routes via service provider).
   - `PromptController.php`: only attribute additions; no behavioural code change.
6. `docs/CONTINUATION.md`, `docs/phase-6.5-swagger-plan.md` (this file), and `README.md` all reflect the shipped state.

---

## 5. Doc-strategy commitment (continuation from Phase 6)

Per the Phase 6 plan §5 + CONTINUATION §6, this phase follows the same template:

- This ADR is committed **before** any code (commit 1).
- CONTINUATION is touched in commit 1 (status flip to in-flight) and commit 4 (status flip to shipped + new "Recommended next steps").
- README is touched only once at the end (commit 4) — external contract is the new `/api/documentation` URL.
- No mid-phase doc churn.

---

## 6. Lessons / surprises

### 6.1 Generator runs silently when no annotations exist

After commit 2 (install) but before commit 3 (annotations), running
`php artisan l5-swagger:generate` emits a single warning
("Required @OA\PathItem() not found") and does NOT create the
`storage/api-docs/` directory at all. I expected an error or an
empty stub file; the actual behaviour is "warn-and-skip". Fine in
practice — commit 3's first generate run wrote the real spec.

**Takeaway:** the smoke tests in commit 4 (`GET /api/documentation`
returns 200, `GET /docs` returns valid OpenAPI JSON) are essential
because the generator's no-op behaviour wouldn't otherwise alert
you to a missing-annotation regression. The test catches it.

### 6.2 Test count exceeded the plan by one

The plan forecasted 66 → 67 (one smoke test for the UI route).
Reality: 66 → 68 because I added a symmetric second test for the
JSON spec endpoint `GET /docs`. Both are cheap and they catch
genuinely different failure modes:

- `swagger_ui_route_renders` catches the UI shell route disappearing
  or 500-ing on Blade compilation.
- `swagger_json_spec_serves_openapi_document` catches the generator
  having written nothing or having written invalid JSON (asserts the
  4 mandatory top-level OpenAPI keys are present).

**Takeaway:** when the marginal cost of an extra cheap test is near
zero and it catches a distinct failure mode, just add it. Don't
artificially conform to the plan's count.

### 6.3 `doctrine/annotations` abandonment notice

Composer emits `doctrine/annotations is abandoned` when installing
`zircote/swagger-php`. The dep is for the legacy docblock-annotation
path; this project uses PHP 8 attributes exclusively, so the dep is
inert at runtime. Tracked for Phase 9 (composer audit + dep cleanup)
but not actioned now — fixing it would require either upstream
swagger-php dropping the dep or us pinning to a hypothetical
fork. Not worth it for an inert transitive.

### 6.4 Default vendor views are noise

`vendor:publish --provider=L5Swagger\L5SwaggerServiceProvider`
copies both the config file AND the UI templates into
`resources/views/vendor/l5-swagger/`. The UI templates are identical
to the package copies and the L5 Swagger UI works without them
(the controller renders from vendor/ when local copies are absent).

**Decision:** removed the vendored views from the commit since we
weren't customising them. If a future phase wants to brand the UI
(custom header / colours / company logo), `php artisan vendor:publish
--tag=l5-swagger-views` brings them back in one command.

