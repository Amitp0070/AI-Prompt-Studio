<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

/**
 * Request body for POST /api/generate.
 *
 * Mirrors App\Http\Requests\GeneratePromptRequest validation rules:
 *   topic: required|string|min:3|max:200
 */
#[OA\Schema(
    schema: 'GeneratePromptRequest',
    type: 'object',
    required: ['topic'],
    properties: [
        new OA\Property(
            property: 'topic',
            type: 'string',
            minLength: 3,
            maxLength: 200,
            description: 'Topic phrase used to seed the Gemini prompt. Free-form natural language; the controller passes it to GeminiService::generatePrompt() which expands it into a social-media-friendly post body.',
            example: 'productivity tips',
        ),
    ],
)]
class GeneratePromptRequest
{
}
