<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublishPromptRequest;
use App\Models\Prompt;
use App\Services\SocialPostService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

/**
 * JSON Publish Center for the Next.js frontend. Mirrors the web
 * PublishController: validates with PublishPromptRequest (owner-scoped
 * prompt + accounts) and fans out via SocialPostService::postToAccounts().
 * Publishing is asynchronous (queued PostPromptJob), so this returns 202
 * with the number of jobs dispatched rather than per-account results --
 * those land in PostLog and are read back via GET /post-logs.
 */
class PublishController extends Controller
{
    public function store(PublishPromptRequest $request, SocialPostService $service): JsonResponse
    {
        // Ownership of prompt + accounts is enforced by PublishPromptRequest.
        $prompt = Prompt::query()->findOrFail($request->validated('prompt_id'));

        $publishAt = $request->validated('schedule_mode') === 'later'
            ? Carbon::parse((string) $request->validated('publish_at'))
            : null;

        $dispatched = $service->postToAccounts(
            $prompt,
            (array) $request->validated('account_ids'),
            $publishAt,
        );

        return response()->json([
            'ok' => true,
            'data' => [
                'dispatched' => $dispatched,
                'scheduled' => $publishAt !== null,
                'scheduled_for' => $publishAt?->toIso8601String(),
            ],
        ], 202);
    }
}
