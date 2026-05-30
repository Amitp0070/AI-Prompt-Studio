<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

/**
 * Shared response schemas referenced from many endpoints across the
 * platform. Each schema represents a real Laravel runtime behaviour:
 *
 *   - SessionRedirect — the 302 Location response after a successful
 *     POST/PUT/PATCH/DELETE on a web (session-auth) route. The body
 *     is a small HTML stub Laravel renders; the meaningful content
 *     is in the Location header and the flashed session data.
 *
 *   - Unauthenticated — Laravel's response when auth middleware
 *     rejects a request. Web routes get a 302 to /login; JSON
 *     callers (Accept: application/json) get 401 with {message}.
 *
 *   - Forbidden — what authorizeOwnership() in the controllers
 *     produces when user A tries to touch user B's resource.
 *     Returns 403 with {message: "This action is unauthorized."}.
 *
 *   - NotFound — Laravel's default 404 for missing route-model
 *     bindings. JSON callers get {message: "..."}.
 *
 *   - RateLimit — Laravel's throttle middleware 429 response.
 *     Headers include Retry-After + X-RateLimit-* family.
 *
 *   - FormErrors — alias of ValidationError for forms that POST
 *     application/x-www-form-urlencoded data. Same 422 JSON shape
 *     when Accept: application/json; otherwise 302 back with session
 *     errors.
 *
 * These are attribute-only doc classes; no runtime code.
 */
#[OA\Schema(
    schema: 'SessionRedirect',
    type: 'object',
    description: <<<DESC
        302 Found response after a successful web (session-auth)
        POST/PUT/PATCH/DELETE. The browser follows the Location
        header automatically. The body is a Laravel-rendered HTML
        stub; the meaningful state change is communicated via:
          - The `Location` response header (next page URL).
          - The flashed `status` or `error` session key (rendered
            by the destination page's flash component).

        Try-It-Out under Swagger will show the 302 directly; it
        won't follow the redirect.
        DESC,
)]
#[OA\Schema(
    schema: 'Unauthenticated',
    type: 'object',
    required: ['message'],
    description: <<<DESC
        Laravel auth-middleware rejection. For web routes with no
        session cookie, the actual response is a 302 to `/login`.
        For requests with `Accept: application/json`, Laravel
        substitutes a 401 JSON envelope.
        DESC,
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.'),
    ],
)]
#[OA\Schema(
    schema: 'Forbidden',
    type: 'object',
    required: ['message'],
    description: 'Authorization failure — typically a cross-user ownership violation enforced by `authorizeOwnership()` in the controllers.',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'This action is unauthorized.'),
    ],
)]
#[OA\Schema(
    schema: 'NotFound',
    type: 'object',
    required: ['message'],
    description: 'Route-model binding failed (resource does not exist or belongs to another user). For web routes returning HTML, Laravel renders a 404 page; JSON callers get this envelope.',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [App\\Models\\Prompt] 42.'),
    ],
)]
#[OA\Schema(
    schema: 'RateLimit',
    type: 'object',
    required: ['message'],
    description: <<<DESC
        Laravel throttle middleware rejection. Returned when the
        per-user rate limit is exceeded (e.g. /api/generate is
        capped at 10/min via `throttle:10,1`).

        Response headers include:
        - `Retry-After: <seconds>` — when to retry.
        - `X-RateLimit-Limit: <max>` — the configured limit.
        - `X-RateLimit-Remaining: 0` — always 0 in a 429 response.
        DESC,
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Too Many Attempts.'),
    ],
)]
#[OA\Schema(
    schema: 'FormErrors',
    type: 'object',
    required: ['message', 'errors'],
    description: <<<DESC
        Same shape as `ValidationError` — Laravel form-request
        validation failure surfaced as JSON when the client sends
        `Accept: application/json`. Without that header on a web
        route, the failure becomes a 302 redirect back to the
        previous URL with errors flashed into the session.
        DESC,
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
        new OA\Property(
            property: 'errors',
            type: 'object',
            additionalProperties: new OA\AdditionalProperties(
                type: 'array',
                items: new OA\Items(type: 'string'),
            ),
            example: ['email' => ['The email field is required.']],
        ),
    ],
)]
class CommonResponses
{
}
