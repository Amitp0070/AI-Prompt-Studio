<?php

namespace App\OpenApi\Passport;

use OpenApi\Attributes as OA;

/**
 * Attribute-only doc class for Passport's `POST /oauth/token` endpoint.
 *
 * Passport's own controllers live under vendor/laravel/passport/src/
 * and we don't edit vendor code. This class exists only as a scan
 * target for swagger-php — its method body is never executed; the
 * actual handler is in Passport's vendor namespace.
 *
 * Same pattern as App\OpenApi\OpenApiSpec and the schema files.
 */
class PassportOAuthTokenDocs
{
    #[OA\Post(
        path: '/oauth/token',
        operationId: 'oauthToken',
        tags: ['API: OAuth (Passport)'],
        summary: 'OAuth2 token grant endpoint',
        description: <<<MARKDOWN
            The standard OAuth2 token grant endpoint. Supports multiple
            grant types via the `grant_type` body field:

            - `password` — direct username/password exchange (deprecated
              in OAuth2 but supported by Passport for first-party
              integrations).
            - `refresh_token` — exchange a refresh token for a new
              access token.
            - `client_credentials` — machine-to-machine, server-side
              only.
            - `authorization_code` — full OAuth2 web flow.

            **For the current AI Prompt System SaaS:** the dominant
            workflow is **personal access tokens** (see
            `POST /oauth/personal-access-tokens`), NOT this endpoint.
            This endpoint is documented for completeness — Passport
            auto-registers it and consumers may need it later when
            third-party app integrations land.

            Successful response is an OAuth2 token envelope with
            `access_token`, `token_type=Bearer`, `expires_in` (seconds),
            and (for password/auth_code grants) a `refresh_token`.
            MARKDOWN,
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['grant_type', 'client_id'],
                        properties: [
                            new OA\Property(property: 'grant_type', type: 'string', enum: ['password', 'refresh_token', 'client_credentials', 'authorization_code'], example: 'password'),
                            new OA\Property(property: 'client_id', type: 'integer', example: 1),
                            new OA\Property(property: 'client_secret', type: 'string', example: 'aBcD...'),
                            new OA\Property(property: 'username', type: 'string', format: 'email', example: 'ada@example.com', description: 'Required for grant_type=password.'),
                            new OA\Property(property: 'password', type: 'string', format: 'password', example: 'super-secret', description: 'Required for grant_type=password.'),
                            new OA\Property(property: 'scope', type: 'string', example: '', description: 'Space-separated scope list. The platform does not currently define any scopes (Phase 8 may).'),
                            new OA\Property(property: 'refresh_token', type: 'string', description: 'Required for grant_type=refresh_token.'),
                            new OA\Property(property: 'code', type: 'string', description: 'Required for grant_type=authorization_code.'),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'OAuth2 token envelope.',
                content: new OA\JsonContent(
                    type: 'object',
                    required: ['access_token', 'token_type', 'expires_in'],
                    properties: [
                        new OA\Property(property: 'access_token', type: 'string', example: 'eyJ0eXAiOiJKV1Q...', description: 'JWT bearer token; use as `Authorization: Bearer <token>`.'),
                        new OA\Property(property: 'token_type', type: 'string', example: 'Bearer'),
                        new OA\Property(property: 'expires_in', type: 'integer', example: 31536000, description: 'Seconds until the token expires. Default 1 year for personal access; configurable in config/passport.php.'),
                        new OA\Property(property: 'refresh_token', type: 'string', nullable: true, example: 'def50200...'),
                    ],
                ),
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid grant: bad credentials, expired refresh token, unknown client, missing required body fields.',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'error', type: 'string', example: 'invalid_grant'),
                        new OA\Property(property: 'error_description', type: 'string', example: 'The provided authorization grant is invalid, expired, revoked, does not match the redirection URI used in the authorization request, or was issued to another client.'),
                        new OA\Property(property: 'hint', type: 'string', nullable: true, example: 'Credentials are incorrect'),
                        new OA\Property(property: 'message', type: 'string', example: 'The user credentials were incorrect.'),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthorized client.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
        ],
    )]
    public function token(): void
    {
        // Implemented in Passport's AccessTokenController; this method
        // is never called. Scan target only.
    }
}
