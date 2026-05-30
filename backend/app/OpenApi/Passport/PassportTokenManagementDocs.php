<?php

namespace App\OpenApi\Passport;

use OpenApi\Attributes as OA;

/**
 * Attribute-only doc class for Passport's token-listing + revoking
 * endpoints. The handlers live in
 * Laravel\Passport\Http\Controllers\AuthorizedAccessTokenController.
 *
 * Both endpoints are session-auth gated (cookie, not bearer). The
 * intent is to let a user manage their own tokens from a browser-
 * authenticated UI; revocation must work even when a token itself
 * is compromised.
 */
class PassportTokenManagementDocs
{
    #[OA\Get(
        path: '/oauth/tokens',
        operationId: 'oauthTokensIndex',
        tags: ['API: OAuth (Passport)'],
        summary: 'List the session-authenticated user\'s tokens',
        description: <<<MARKDOWN
            Returns all OAuth2 access tokens belonging to the
            session-authenticated user. Used by the
            Phase 5b Stage J profile UI (planned) to render a
            token-management table.

            Each returned token includes its id (used by DELETE), its
            human-readable name, scopes (currently always `[]`), revoked
            flag, and timestamps. The raw bearer string is NOT included
            — it was only ever shown at issuance time.
            MARKDOWN,
        security: [['SessionAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Array of the user\'s tokens.',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'id', type: 'string', example: 'abc123def456...'),
                            new OA\Property(property: 'user_id', type: 'integer', example: 1),
                            new OA\Property(property: 'client_id', type: 'integer', example: 1),
                            new OA\Property(property: 'name', type: 'string', example: 'mobile-app-iphone'),
                            new OA\Property(property: 'scopes', type: 'array', items: new OA\Items(type: 'string')),
                            new OA\Property(property: 'revoked', type: 'boolean', example: false),
                            new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
                            new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
                            new OA\Property(property: 'expires_at', type: 'string', format: 'date-time', example: '2027-05-22T08:44:10+00:00'),
                        ],
                    ),
                ),
            ),
            new OA\Response(response: 401, description: 'No session cookie.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
        ],
    )]
    public function index(): void
    {
        // Implemented in Passport's AuthorizedAccessTokenController::forUser.
    }

    #[OA\Delete(
        path: '/oauth/tokens/{token_id}',
        operationId: 'oauthTokensDestroy',
        tags: ['API: OAuth (Passport)'],
        summary: 'Revoke (destroy) a personal access token',
        description: <<<MARKDOWN
            Revokes the specified token. Future requests using this
            token as a Bearer header will be rejected (401).

            The revocation is **immediate** — Passport checks the
            `revoked` column on every authenticated request via the
            api guard, not just at token-validation time.
            MARKDOWN,
        security: [['SessionAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'token_id', in: 'path', required: true, schema: new OA\Schema(type: 'string'), example: 'abc123def456...', description: 'The oauth_access_tokens row id returned by POST /oauth/personal-access-tokens or GET /oauth/tokens.'),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Revoked. Empty body.'),
            new OA\Response(response: 401, description: 'No session cookie.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 404, description: 'Token does not exist or belongs to a different user.', content: new OA\JsonContent(ref: '#/components/schemas/NotFound')),
        ],
    )]
    public function destroy(): void
    {
        // Implemented in Passport's AuthorizedAccessTokenController::destroy.
    }
}
