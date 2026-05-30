<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

/**
 * Laravel's default 422 Unprocessable Entity response shape.
 *
 * Not wrapped in the ErrorEnvelope on purpose — Laravel's form-request
 * validator produces this shape directly and consumers expect it.
 * Documented separately so the docs are honest about the inconsistency.
 */
#[OA\Schema(
    schema: 'ValidationError',
    type: 'object',
    required: ['message', 'errors'],
    description: 'Laravel form-request validation failure. The `errors` object maps field names to arrays of human-readable rule violations.',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The topic field is required.'),
        new OA\Property(
            property: 'errors',
            type: 'object',
            additionalProperties: new OA\AdditionalProperties(
                type: 'array',
                items: new OA\Items(type: 'string'),
            ),
            example: ['topic' => ['The topic field is required.']],
        ),
    ],
)]
class ValidationError
{
}
