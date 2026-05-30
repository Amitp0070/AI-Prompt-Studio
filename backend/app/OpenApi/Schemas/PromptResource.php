<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

/**
 * Shape of the `data` field in a successful prompt envelope.
 *
 * Mirrors the runtime shape produced by App\Http\Resources\PromptResource.
 * Any time that resource changes, this attribute schema must be updated.
 * Until Phase 9 adds CI doc-drift detection, this is enforced by review.
 */
#[OA\Schema(
    schema: 'PromptResource',
    type: 'object',
    required: ['id', 'title', 'content', 'status', 'created_at'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 42),
        new OA\Property(property: 'title', type: 'string', example: 'morning motivation'),
        new OA\Property(property: 'content', type: 'string', example: 'Your morning motivation: progress over perfection. Start small, finish what you start.'),
        new OA\Property(property: 'image_url', type: 'string', nullable: true, example: null),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'posted'], example: 'pending'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-05-22T08:44:10+00:00'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-05-22T08:44:10+00:00'),
    ],
)]
class PromptResource
{
}
