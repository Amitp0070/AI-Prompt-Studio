<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

/**
 * Two reusable response envelopes.
 *
 * Every JSON response from this API uses one of these two shapes —
 * documented once here, referenced from each endpoint's responses.
 */
#[OA\Schema(
    schema: 'SuccessEnvelope',
    type: 'object',
    required: ['ok', 'data'],
    description: 'Wrapper for any successful JSON response. `data` is endpoint-specific.',
    properties: [
        new OA\Property(property: 'ok', type: 'boolean', example: true),
        new OA\Property(property: 'data', type: 'object', description: 'Endpoint-specific payload. See per-endpoint response examples.'),
    ],
)]
#[OA\Schema(
    schema: 'ErrorEnvelope',
    type: 'object',
    required: ['ok', 'error'],
    description: 'Wrapper for any error JSON response. The `code` is a stable slug suitable for switching on; the `message` is human-readable English and may be shown to end users.',
    properties: [
        new OA\Property(property: 'ok', type: 'boolean', example: false),
        new OA\Property(
            property: 'error',
            type: 'object',
            required: ['code', 'message'],
            properties: [
                new OA\Property(property: 'code', type: 'string', example: 'gemini_http_error', description: 'Stable error code slug.'),
                new OA\Property(property: 'message', type: 'string', example: 'Gemini returned status 500 on POST .../gemini-flash-latest:generateContent.', description: 'Human-readable English error message.'),
            ],
        ),
    ],
)]
class ApiEnvelope
{
}
