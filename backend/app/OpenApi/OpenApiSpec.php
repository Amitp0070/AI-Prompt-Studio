<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Top-level OpenAPI specification metadata.
 *
 * This class has no runtime code — it exists only as a scan target
 * for zircote/swagger-php (invoked by `php artisan l5-swagger:generate`).
 * Endpoint-level attributes (#[OA\Get], #[OA\Post], ...) live on the
 * controller methods they document. Shared request/response schemas
 * live in app/OpenApi/Schemas/*.
 *
 * Why a dedicated class instead of attaching this metadata to a
 * controller? Because the spec metadata (info, servers, security
 * scheme, tags) is global to the whole API — it doesn't belong to
 * any one endpoint. Keeping it in its own file means future readers
 * grepping for "what's the API spec" land in one obvious place.
 *
 * To regenerate the JSON spec after attribute changes:
 *   php artisan l5-swagger:generate
 *
 * In dev with L5_SWAGGER_GENERATE_ALWAYS=true, every page load of
 * /api/documentation regenerates automatically — no manual command.
 */
#[OA\Info(
    version: '2.0.0',
    title: 'AI Prompt System API',
    description: <<<MARKDOWN
        Full HTTP surface documentation for the AI Prompt System SaaS platform.

        ## Two authentication models, side by side

        The platform exposes its functionality through **two** authentication models:

        - **`SessionAuth` (cookie-based)** — the Blade dashboard. Users sign in via
          `POST /login` (Breeze), the session cookie `laravel_session` is set, and
          subsequent web routes (`/dashboard`, `/prompts`, `/publish`, `/social-accounts`,
          `/schedules`, `/post-logs`, `/profile`) are authenticated by that cookie.
        - **`BearerAuth` (Passport JWT)** — the JSON API surface. External callers
          acquire a personal access token via the user's tinker session and send it
          as `Authorization: Bearer <token>`. Currently scopes the `/api/*` namespace
          and Passport's own `/oauth/*` token-management endpoints.

        Both authentication schemes resolve to the same `App\\Models\\User`. The
        Authorize panel above lets you provide credentials for either (or both).

        ## What's documented here

        - **Auth** — Breeze session login/register/logout + password management.
        - **Profile** — profile update + account deletion.
        - **Prompts (web)** — dashboard CRUD over generated prompts.
        - **Publish Center** — manual selective publishing to connected social accounts.
        - **Post Logs** — per-attempt event log of social-platform posts.
        - **Social Accounts** — CRUD over the user's connected platforms (Facebook, Instagram, LinkedIn).
        - **Schedules** — CRUD over recurring time-based posting schedules.
        - **API: Prompts** — JSON `POST /api/generate` under `BearerAuth`.
        - **API: OAuth (Passport)** — token acquisition, listing, revocation.

        ## What's NOT here (yet)

        These features are planned but not built; their documentation arrives with the code:

        - **Phase 7** — Publication lifecycle (state machine, cancellation API,
          scheduled-publish UI) and a JSON API mirror of the `/publications` resource.
        - **Phase 8** — Audit log, auth event log, API request log, unified activity
          timeline, JSON read APIs for all three.

        See `docs/development-plan.md` §4.5 and `docs/CONTINUATION.md` §6 for the roadmap.

        ## Honest framing of web-route responses

        Web routes (everything outside `/api/*` and `/oauth/*`) are session-authenticated
        Blade UI. They accept `application/x-www-form-urlencoded` request bodies, and
        their successful POST/PUT/PATCH/DELETE responses are **302 redirects** with a
        session flash — not JSON. Each endpoint's documented `200`/`302` responses are
        what you actually receive at runtime. Setting `Accept: application/json` on a
        web route changes the validation-failure response to `422 JSON` (Laravel's
        built-in content negotiation) but does NOT make successful responses JSON.

        Use **Try it out** liberally — the docs match the runtime.
        MARKDOWN,
    contact: new OA\Contact(name: 'AI Prompt System maintainers'),
)]
#[OA\Server(
    url: 'http://127.0.0.1:8000',
    description: 'Local development',
)]
#[OA\SecurityScheme(
    securityScheme: 'BearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: <<<DESC
        Passport personal access token (JWT). Send as `Authorization: Bearer <token>`.

        **To acquire one in local dev:**

        ```bash
        php artisan tinker
        > \$user = App\\Models\\User::find(1);
        > echo \$user->createToken('local-cli')->accessToken;
        ```

        Tokens are persisted in `oauth_access_tokens` and live until manually revoked
        (DELETE /oauth/tokens/{token_id}).
        DESC,
)]
#[OA\SecurityScheme(
    securityScheme: 'SessionAuth',
    type: 'apiKey',
    in: 'cookie',
    name: 'laravel_session',
    description: <<<DESC
        Laravel session cookie. **Acquired automatically** by sending a successful
        `POST /login` request — the response sets `Set-Cookie: laravel_session=...`
        which the browser sends back on subsequent requests.

        For **Try it out** with this scheme, log in via `POST /login` first, then
        copy the `laravel_session` cookie value from your browser's DevTools and
        paste it here.

        All web routes (everything outside `/api/*` and `/oauth/*`) use this scheme.
        Unauthenticated access redirects to `/login` (or returns 401 if
        `Accept: application/json` is set).
        DESC,
)]
#[OA\Tag(name: 'Auth', description: 'Breeze-powered session authentication: login, register, logout, password reset, email verification, password confirmation.')]
#[OA\Tag(name: 'Profile', description: 'Authenticated user profile updates and account deletion.')]
#[OA\Tag(name: 'Prompts (web)', description: 'Dashboard CRUD over user-owned generated prompts. Session-auth.')]
#[OA\Tag(name: 'Publish Center', description: 'Manual selective publish of a prompt to one or more connected social accounts. Supports immediate dispatch and delayed (scheduled) dispatch via Laravel\'s queue.')]
#[OA\Tag(name: 'Post Logs', description: 'Per-attempt event log written by PostPromptJob. One row per dispatched (account × prompt × attempt). Filterable by platform and status.')]
#[OA\Tag(name: 'Social Accounts', description: 'CRUD over the user\'s connected platforms. Currently supports Facebook, Instagram, LinkedIn (Twitter dropped in Phase 4).')]
#[OA\Tag(name: 'Schedules', description: 'CRUD over recurring time-of-day posting schedules. The post:social Artisan command (`everyMinute()`) reads active schedules and dispatches PostPromptJob for matching minutes.')]
#[OA\Tag(name: 'API: Prompts', description: 'JSON API for prompt generation. Bearer-token authenticated.')]
#[OA\Tag(name: 'API: OAuth (Passport)', description: 'Passport-managed OAuth2 token endpoints — acquisition, listing, revocation. All bearer-token authenticated except the initial /oauth/token grant.')]
class OpenApiSpec
{
    // Intentionally empty — this class exists only as an attribute holder.
}
