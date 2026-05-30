<?php

namespace App\Http\Controllers;

use App\Exceptions\GeminiException;
use App\Http\Requests\GeneratePromptRequest;
use App\Http\Resources\PromptResource;
use App\Services\GeminiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;

class PromptController extends Controller
{
    /**
     * Generate a prompt from a topic and persist it. Does NOT publish
     * to any social account; publishing happens through POST /publish
     * (the Publish Center), which lets the user choose which connected
     * accounts receive the prompt.
     *
     * Returns a structured JSON envelope:
     *   success: { "ok": true,  "data": <PromptResource> }
     *   error:   { "ok": false, "error": { "code": "<slug>", "message": "<human>" } }
     */
    #[OA\Post(
        path: '/api/generate',
        operationId: 'generatePrompt',
        tags: ['Prompts'],
        summary: 'Generate a prompt from a topic',
        description: <<<MARKDOWN
            Calls Google Gemini with the supplied `topic` and persists the
            generated body as a `Prompt` row owned by the authenticated
            caller. Returns the persisted resource as JSON.

            **Does not publish** to any social account — the response is
            201 immediately. To send the generated prompt to social
            accounts, use `POST /publish` from the dashboard's Publish
            Center (web route; not part of this JSON API).

            **Rate limited** to 10 requests/minute per user (Laravel
            `throttle:10,1` middleware).
            MARKDOWN,
        security: [['BearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/GeneratePromptRequest'),
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Prompt generated and persisted.',
                content: new OA\JsonContent(
                    type: 'object',
                    required: ['ok', 'data'],
                    properties: [
                        new OA\Property(property: 'ok', type: 'boolean', example: true),
                        new OA\Property(property: 'data', ref: '#/components/schemas/PromptResource'),
                    ],
                ),
            ),
            new OA\Response(
                response: 401,
                description: 'Missing or invalid bearer token.',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.'),
                    ],
                ),
            ),
            new OA\Response(
                response: 422,
                description: 'Validation failure (e.g. missing `topic`, too short, too long).',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError'),
            ),
            new OA\Response(
                response: 429,
                description: 'Rate limit exceeded (10 requests/minute per user).',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Too Many Attempts.'),
                    ],
                ),
            ),
            new OA\Response(
                response: 502,
                description: <<<MARKDOWN
                    Upstream Gemini failure. Possible `error.code` values:
                    `gemini_missing_key`, `gemini_http_error`, `gemini_malformed_response`.
                    MARKDOWN,
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorEnvelope'),
            ),
        ],
    )]
    public function generate(GeneratePromptRequest $request, GeminiService $ai): JsonResponse
    {
        $topic = (string) $request->validated('topic');

        try {
            $content = $ai->generatePrompt($topic);
        } catch (GeminiException $e) {
            Log::warning('Gemini generation failed', [
                'topic' => $topic,
                'code' => $e->errorCode,
                'message' => $e->getMessage(),
            ]);

            return $this->errorResponse($e->errorCode, $e->getMessage(), 502);
        }

        $prompt = $request->user()->prompts()->create([
            'title' => $topic,
            'content' => $content,
        ]);

        return response()->json([
            'ok' => true,
            'data' => new PromptResource($prompt),
        ], 201);
    }

    private function errorResponse(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $status);
    }
}
