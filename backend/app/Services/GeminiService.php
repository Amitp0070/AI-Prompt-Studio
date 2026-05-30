<?php

namespace App\Services;

use App\Exceptions\GeminiException;
use Illuminate\Support\Facades\Http;

class GeminiService
{
    /**
     * Generate a short social-media post about the given topic.
     *
     * @throws GeminiException when the API key is missing, the HTTP
     *                         call fails, or the response shape is
     *                         not what we expect.
     */
    public function generatePrompt(string $topic): string
    {
        return $this->callModel("Generate social media post about {$topic} with caption");
    }

    /**
     * Revise existing content according to a free-form instruction
     * (e.g. "make it shorter", "more professional", "fix grammar").
     *
     * Reuses the same Gemini call path as generatePrompt — only the
     * prompt text differs. The model is asked to return ONLY the revised
     * post so the result can be dropped straight back into the editor.
     *
     * @throws GeminiException
     */
    public function refine(string $content, string $instruction): string
    {
        $prompt = <<<PROMPT
            Revise the following social media post according to the instruction.
            Return ONLY the revised post text — no preamble, no explanation, no quotes.

            Instruction: {$instruction}

            Post:
            {$content}
            PROMPT;

        return $this->callModel($prompt);
    }

    /**
     * Single point of contact with the Gemini generateContent endpoint.
     * Centralises config lookup, the HTTP call, and response validation
     * so the various prompt flows (generate, refine) don't duplicate it.
     *
     * @throws GeminiException when the API key is missing, the HTTP
     *                         call fails, or the response shape is
     *                         not what we expect.
     */
    private function callModel(string $text): string
    {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model');
        $endpoint = rtrim((string) config('services.gemini.endpoint'), '/');
        $timeout = (int) config('services.gemini.timeout');

        if (empty($apiKey)) {
            throw GeminiException::missingApiKey();
        }

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'X-goog-api-key' => $apiKey,
        ])->timeout($timeout)->post(
            "{$endpoint}/{$model}:generateContent",
            [
                'contents' => [
                    [
                        'parts' => [
                            [
                                'text' => $text,
                            ],
                        ],
                    ],
                ],
            ]
        );

        if ($response->failed()) {
            throw GeminiException::httpFailure($response->status(), $response->body());
        }

        $result = data_get($response->json(), 'candidates.0.content.parts.0.text');

        if (! is_string($result) || $result === '') {
            throw GeminiException::malformedResponse();
        }

        return $result;
    }
}
