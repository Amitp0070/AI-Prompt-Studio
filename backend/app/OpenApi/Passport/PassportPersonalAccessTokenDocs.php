<?php

namespace App\OpenApi\Passport;

use OpenApi\Attributes as OA;

/**
 * Attribute-only doc class for Passport's personal-access-token
 * issuance endpoint. The handler lives in
 * Laravel\Passport\Http\Controllers\PersonalAccessTokenController.
 *
 * **Workflow for issuing a personal access token:**
 *   1. The caller must already be session-authenticated (web guard) —
 *      this endpoint sits behind both `web` and `auth` middleware,
 *      not `auth:api`. You can't bootstrap a PAT with a PAT.
 *   2. Submit a JSON body with `name` (a human-readable label) and
 *      optionally `scopes` (string array; currently unused).
 *   3. Response includes both the token model and the raw bearer
 *      string (`accessToken`). The raw string is shown ONCE and
 *      cannot be retrieved again; the consumer must persist it.
 */
class PassportPersonalAccessTokenDocs
{
    #[OA\Post(
        path: '/oauth/personal-access-tokens',
        operationId: 'oauthPersonalAccessTokenStore',
        tags: ['API: OAuth (Passport)'],
        summary: 'Issue a personal access token (PAT)',
        description: <<<MARKDOWN
            Issues a new personal access token for the **session-authenticated**
            user. Note: this endpoint sits behind the `web` guard (cookie),
            NOT `auth:api` — you bootstrap a PAT from a logged-in browser
            session, not from another token.

            For local dev, the same effect is achieved via tinker:
            `User::find(?)->createToken('name')->accessToken`. This
            endpoint is the HTTP-callable equivalent and the path the
            Phase 5b Stage J profile UI will use.
            MARKDOWN,
        security: [['SessionAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'mobile-app-iphone', description: 'Human-readable label for the token. Surfaced in the GET /oauth/tokens listing.'),
                    new OA\Property(property: 'scopes', type: 'array', items: new OA\Items(type: 'string'), example: [], description: 'Optional list of OAuth scopes. The platform does not currently define scopes; pass [] or omit.'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Token issued. The `accessToken` is the raw JWT — shown ONCE; consumer must persist immediately.',
                content: new OA\JsonContent(
                    type: 'object',
                    required: ['accessToken', 'token'],
                    properties: [
                        new OA\Property(property: 'accessToken', type: 'string', example: 'eyJ0eXAiOiJKV1Q...', description: 'Raw JWT bearer string. Shown ONCE.'),
                        new OA\Property(
                            property: 'token',
                            type: 'object',
                            description: 'The persisted PersonalAccessTokenResult model.',
                            properties: [
                                new OA\Property(property: 'id', type: 'string', example: 'abc123def456...', description: 'oauth_access_tokens row id (used by DELETE /oauth/tokens/{id}).'),
                                new OA\Property(property: 'user_id', type: 'integer', example: 1),
                                new OA\Property(property: 'client_id', type: 'integer', example: 1),
                                new OA\Property(property: 'name', type: 'string', example: 'mobile-app-iphone'),
                                new OA\Property(property: 'scopes', type: 'array', items: new OA\Items(type: 'string'), example: []),
                                new OA\Property(property: 'revoked', type: 'boolean', example: false),
                                new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
                                new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
                                new OA\Property(property: 'expires_at', type: 'string', format: 'date-time', example: '2027-05-22T08:44:10+00:00'),
                            ],
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'No session cookie.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 422, description: 'Validation failure (missing name).', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function store(): void
    {
        // Implemented in Passport's PersonalAccessTokenController.
    }
}
