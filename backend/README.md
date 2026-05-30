# AI Prompt System

A Laravel 12 application that uses Google Gemini to generate social-media posts and publishes them to connected platforms (Facebook, Instagram, LinkedIn). Posts can be triggered ad-hoc via an API call or scheduled to run automatically.

> **Status:** under active hardening. See *Current limitations* below for known gaps.

---

## Stack

- **Backend:** Laravel 12, PHP 8.2+
- **Database:** MySQL (production) / SQLite (local dev or tests)
- **Frontend:** Server-rendered Blade + Vite 7 + Tailwind CSS v4
- **AI provider:** Google Gemini (`gemini-flash-latest`)
- **Queue / cache / sessions:** database driver

---

## Prerequisites

- PHP 8.2+ with the usual Laravel extensions (`mbstring`, `pdo_mysql`, `bcmath`, `xml`, `curl`, `intl`)
- Composer 2
- Node.js 20+
- MySQL 8 (or SQLite for local dev)
- A Google Gemini API key — get one at https://aistudio.google.com/apikey

---

## Setup

```bash
git clone <repo-url>
cd ai-prompt-system

composer install
cp .env.example .env
php artisan key:generate

# Edit .env and provide GEMINI_API_KEY and DB credentials.
# For local SQLite dev, set DB_CONNECTION=sqlite and create the file:
#   touch database/database.sqlite

php artisan migrate

# Phase 6: Passport bearer-token auth. Run once per environment:
php artisan passport:keys                   # RSA pair (gitignored)
php artisan passport:client --personal      # seeds personal access client
#   ^ Capture the printed Client ID + Secret if you want; they're already
#     persisted in oauth_personal_access_clients. The secret is not
#     needed for issuing personal tokens via $user->createToken().

npm install
npm run build
```

Run the full dev stack (server + queue + log tail + Vite) with:

```bash
composer run dev
```

Or just the HTTP server:

```bash
php artisan serve
```

---

## Environment variables

| Variable | Purpose |
|---|---|
| `APP_KEY` | Laravel encryption key. Generate with `php artisan key:generate`. |
| `APP_URL` | Public base URL. |
| `DB_CONNECTION` | `mysql` (default) or `sqlite`. |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL credentials. |
| `GEMINI_API_KEY` | Google Gemini API key. Required to generate prompts. |
| `SOCIAL_POSTING_DRY_RUN` | `true` to skip real social-network calls in local dev. |
| `QUEUE_CONNECTION` | Defaults to `database`. Run `php artisan queue:work` to process jobs. |

See `.env.example` for the full list.

---

## Endpoints

| Method | Path | Purpose |
|---|---|---|
| `GET` | `/` | Landing page (Blade). |
| `POST` | `/api/generate` | Generate a prompt for a given `topic`. Bearer-auth (Passport). |
| `GET` | `/api/documentation` | **Interactive Swagger UI** for the JSON API. See [API documentation](#api-documentation). |
| `GET` | `/docs` | Raw OpenAPI 3.0 JSON spec for the API. Same source the Swagger UI reads. |

The `POST /api/generate` body:
```json
{ "topic": "morning motivation" }
```

The endpoint requires authentication. Successful responses use the `{ "ok": true, "data": <PromptResource> }` envelope; errors use `{ "ok": false, "error": { "code": "...", "message": "..." } }`.

> **Generation no longer auto-publishes** (Publish Center detour, mid-5b). The endpoint persists the prompt and returns 201; publishing is a separate, user-initiated action via the Publish Center (`POST /publish`, web route). See [`docs/publishing-flow-plan.md`](docs/publishing-flow-plan.md).

### API authentication

The `/api/*` surface uses **Laravel Passport** with bearer tokens (Phase 6). The Blade dashboard never calls these routes — the UI generation path is the web route `POST /prompts` (`PromptManagementController::store`). Bearer-token auth is for scripted use, future mobile clients, and third-party integrations.

To issue a personal access token for yourself:

```bash
php artisan tinker
> $token = \App\Models\User::find(1)->createToken('local-cli')->accessToken;
> echo $token;
# Copy the printed JWT (981 chars, starts with eyJ0eXAiOiJKV1Q...).
```

To call the endpoint:

```bash
curl -X POST http://127.0.0.1:8000/api/generate \
     -H "Authorization: Bearer <token>" \
     -H "Accept: application/json" \
     -H "Content-Type: application/json" \
     -d '{"topic":"productivity tips"}'
```

Responses:
- `201` with `{"ok":true,"data":<PromptResource>}` — generated and persisted.
- `401` — missing or invalid token.
- `422` — `topic` validation failure.
- `429` — rate limited (10 requests/minute per user).
- `502` with `{"ok":false,"error":{"code":"gemini_*","message":"..."}}` — upstream failure.

To revoke a token: delete the row from `oauth_access_tokens` (a future UI for this lands in Phase 5b Stage J or Phase 7).

See [`docs/phase-6-passport-plan.md`](docs/phase-6-passport-plan.md) for the architecture decision record (hybrid Breeze-sessions + Passport-tokens design, key handling, OAuth scope status, and what Phase 6 deliberately did NOT include).

---

## API documentation

Interactive Swagger UI lives at **`/api/documentation`** (Phase 6.5). Visit `http://127.0.0.1:8000/api/documentation` locally to:

- Read the current bearer-auth JSON API contract (request/response shapes, error codes, rate limits).
- Click **Authorize**, paste a personal access token (see [§API authentication](#api-authentication) above), and use **Try it out** to call the API directly from the browser.

The raw OpenAPI 3.0 JSON spec is served at **`/docs`** — useful for generating client SDKs, importing into Postman/Insomnia, or wiring into a frontend type-codegen pipeline.

### What's documented

After **Phase 6.6** (Swagger coverage expansion), the docs cover the **full HTTP surface** of the SaaS platform, grouped into 9 tag sections in the UI:

| Tag | Endpoints | Auth |
|---|---|---|
| **Auth** | login, logout, register, forgot-password, reset-password, change-password, confirm-password, resend-email-verification | session cookie (and unauthenticated for the public ones) |
| **Profile** | PATCH /profile, DELETE /profile | SessionAuth |
| **Prompts (web)** | GET/POST /prompts, GET/DELETE /prompts/{id} | SessionAuth |
| **Publish Center** | GET/POST /publish | SessionAuth |
| **Post Logs** | GET /post-logs (filterable) | SessionAuth |
| **Social Accounts** | full CRUD on /social-accounts | SessionAuth |
| **Schedules** | full CRUD on /schedules | SessionAuth |
| **API: Prompts** | POST /api/generate | BearerAuth (Passport) |
| **API: OAuth (Passport)** | POST /oauth/token, POST /oauth/personal-access-tokens, GET /oauth/tokens, DELETE /oauth/tokens/{id} | BearerAuth for some, SessionAuth for issuance |

**Two security schemes** are declared side-by-side in the Authorize panel:

- **`SessionAuth`** — cookie-based (`laravel_session`). For all `/`-rooted dashboard routes and Passport's session-gated token-issuance endpoints. Acquired by submitting `POST /login`; copy the resulting cookie value from your browser DevTools into the Authorize panel for "Try it out".
- **`BearerAuth`** — Passport bearer JWT. For `/api/*` and `/oauth/token`-type endpoints. Acquired via tinker or via `POST /oauth/personal-access-tokens`. Send as `Authorization: Bearer <token>`.

### Honest framing of web-route responses

Web routes (`/`-rooted, session-auth) accept `application/x-www-form-urlencoded` request bodies and respond with **302 redirects + session flashes** on success, not JSON envelopes. Each endpoint's documented `200`/`302` response shape is what you actually receive at runtime. Setting `Accept: application/json` on a web route changes the validation-failure response to `422 JSON` (Laravel's content negotiation) but does NOT make successful responses JSON. The dedicated JSON API contract is the `/api/*` surface only.

### What's still NOT documented

These features are planned but not built; their documentation arrives with the code:

- **Phase 7** — Publication lifecycle (state machine, cancellation endpoint, scheduled-publish status) + JSON API mirror of `/publications`.
- **Phase 8** — Audit log, auth event log, API request log, unified activity timeline + JSON read APIs for all three.

The Swagger UI landing description (visible at the top of `/api/documentation`) explicitly names these as "Coming in Phase 7/8".

### Regenerating the docs

The docs are generated from PHP 8 attributes on controller methods (`#[OA\Post(...)]` etc.) and from the global spec metadata in `app/OpenApi/OpenApiSpec.php`. Shared request/response schemas live in `app/OpenApi/Schemas/`.

```bash
# Manual regenerate (also auto-runs on every UI load in dev when
# L5_SWAGGER_GENERATE_ALWAYS=true is set, which is the .env.example default).
php artisan l5-swagger:generate
```

The output is written to `storage/api-docs/api-docs.json` (gitignored — it's a build artifact).

### Adding a new endpoint to the docs

When you add a new endpoint, add an attribute block to the controller method. Pick the right tag (matches an existing one in [`app/OpenApi/OpenApiSpec.php`](app/OpenApi/OpenApiSpec.php), or add a new `OA\Tag` there if it's a genuinely new domain). Pick the right security scheme: `SessionAuth` for `/`-rooted routes, `BearerAuth` for `/api/*`.

```php
use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/your-endpoint',
    operationId: 'yourOperation',
    tags: ['YourTag'],
    summary: 'One-line summary',
    description: 'Multi-paragraph Markdown description...',
    security: [['BearerAuth' => []]],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: '#/components/schemas/YourRequestSchema'),
    ),
    responses: [
        new OA\Response(response: 201, description: '...', content: new OA\JsonContent(/* ... */)),
        new OA\Response(response: 401, description: 'Missing token.'),
        // ...
    ],
)]
public function yourMethod(YourFormRequest $request): JsonResponse
{
    // ...
}
```

For reusable schemas (e.g. a shared response shape), add a new file under `app/OpenApi/Schemas/`:

```php
#[OA\Schema(
    schema: 'YourSchema',
    type: 'object',
    properties: [/* ... */],
)]
class YourSchema { /* attribute-only class; no runtime code */ }
```

Reference it from endpoint attributes via `ref: '#/components/schemas/YourSchema'`.

See [`docs/phase-6.5-swagger-plan.md`](docs/phase-6.5-swagger-plan.md) for the full architecture decision record (package choice, scope decision, annotation strategy, dev-vs-prod knobs).

### Production setup

In production, set `L5_SWAGGER_GENERATE_ALWAYS=false` in `.env` and run `php artisan l5-swagger:generate` as part of your deploy pipeline. This avoids the per-request scan cost. Also set `L5_SWAGGER_CONST_HOST=https://your-real-host` so the "Try it out" requests target the right server.

---

## Queues

Social posting and any other deferred work runs through the database queue. To process jobs you need a worker:

```bash
php artisan queue:work
```

In local dev, `composer run dev` already runs `queue:listen` alongside the HTTP server, Vite, and the log streamer, so jobs are picked up automatically.

In production, run `queue:work` under a process supervisor (supervisord, systemd) so it restarts on failure. See the *Deployment* section for a sample supervisord config (added in Phase 6).

Failed jobs land in the `failed_jobs` table after their retry budget exhausts; the `PostPromptJob::failed()` hook also writes a `PostLog` row with `status=failed` so users can see the failure in the UI without grepping logs.

---

## Scheduled tasks

`post:social` runs **every minute** (in production via cron + `schedule:run`). It reads every active `Schedule` row whose `post_time` matches the current minute and dispatches one `PostPromptJob` per active social account of the schedule's owner. No prompts are generated by the scheduler itself — it only re-posts content the user already created via `/api/generate`.

To run a single tick manually (useful for debugging):

```bash
php artisan post:social               # uses the current wall-clock minute
php artisan post:social --now=09:30   # pretend it's 09:30 for selection
```

To enable scheduling in production, add to crontab:
```
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

---

## Tests

```bash
php artisan test
```

Tests use an in-memory SQLite database (configured in `phpunit.xml`).

---

## Current limitations

These are tracked and being addressed phase-by-phase. See `docs/development-plan.md` for full details and current progress.

- LinkedIn integration currently uses a hardcoded placeholder for `author_urn` and will not work without per-account configuration (Phase 4).
- Twitter is still in the supported platform list as a no-op placeholder and will be removed (Phase 4).
- There is no admin UI yet for managing prompts, social accounts, or schedules — only the `/profile` page and `/api/generate` endpoint (Phase 5).
- No CI / Larastan / pre-commit formatting hook (Phase 6).

---

## License

MIT.
