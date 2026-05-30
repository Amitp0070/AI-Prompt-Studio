<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Thrown when a call to the Gemini API cannot produce a usable
 * generated prompt -- e.g. missing API key, HTTP error, or a
 * response that doesn't contain the expected text field.
 *
 * The controller maps this to a 502 Bad Gateway in the JSON
 * envelope so callers can distinguish "we failed to talk to the
 * upstream AI" from a normal validation error.
 */
class GeminiException extends RuntimeException
{
    public function __construct(string $message, public readonly string $errorCode = 'gemini_error', ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public static function missingApiKey(): self
    {
        return new self(
            'GEMINI_API_KEY is not configured.',
            'gemini_missing_key',
        );
    }

    public static function httpFailure(int $status, string $body): self
    {
        $snippet = mb_strimwidth($body, 0, 200, '...');

        return new self(
            "Gemini API returned HTTP {$status}: {$snippet}",
            'gemini_http_error',
        );
    }

    public static function malformedResponse(string $detail = 'expected candidates[0].content.parts[0].text'): self
    {
        return new self(
            "Gemini response did not contain generated text ({$detail}).",
            'gemini_malformed_response',
        );
    }
}
