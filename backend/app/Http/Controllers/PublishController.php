<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublishPromptRequest;
use App\Models\Prompt;
use App\Services\SocialPostService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

/**
 * The Publish Center: a manual workflow where the user picks a
 * previously-generated prompt + which connected accounts to send
 * it to, then chooses "now" or a future timestamp.
 *
 *   GET  /publish    -> Blade form (prompts list + accounts list)
 *   POST /publish    -> validates + dispatches PostPromptJob via
 *                       SocialPostService::postToAccounts()
 *
 * Scheduling is handled by Laravel's built-in delayed dispatch
 * (no new table, no new scheduler tick).
 */
class PublishController extends Controller
{
    #[OA\Get(
        path: '/publish',
        operationId: 'webPublishIndex',
        tags: ['Publish Center'],
        summary: 'Show the Publish Center form',
        description: 'HTML page listing the user\'s 50 most recent prompts + all connected social accounts + a "publish now / schedule later" picker. Form submits to `POST /publish`.',
        security: [['SessionAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Blade form view.', content: new OA\MediaType(mediaType: 'text/html')),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
        ],
    )]
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('publish.index', [
            // Latest 50 prompts is plenty for a picker; if a user
            // ever has thousands, we'll switch to a search box.
            'prompts'  => $user->prompts()->latest()->limit(50)->get(),
            'accounts' => $user->socialAccounts()->latest()->get(),
        ]);
    }

    #[OA\Post(
        path: '/publish',
        operationId: 'webPublishStore',
        tags: ['Publish Center'],
        summary: 'Publish a prompt to selected social accounts (now or later)',
        description: <<<MARKDOWN
            Dispatches `PostPromptJob` for each selected account.
            `schedule_mode=now` dispatches immediately. `schedule_mode=later`
            with a future `publish_at` schedules via Laravel's delayed
            dispatch — the jobs sit in the `jobs` table until their
            `available_at` timestamp arrives. **No new infrastructure**:
            the existing `queue:work` worker picks them up.

            Ownership of both the prompt and ALL selected accounts is
            enforced by `PublishPromptRequest` via `exists:…,user_id,X`
            validation rules. Cross-user attempts return 422 (not 403)
            because the validator surfaces them as validation errors.
            MARKDOWN,
        security: [['SessionAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['prompt_id', 'account_ids', 'schedule_mode'],
                        properties: [
                            new OA\Property(property: 'prompt_id', type: 'integer', example: 42, description: 'Must be a prompt owned by the caller.'),
                            new OA\Property(
                                property: 'account_ids',
                                type: 'array',
                                minItems: 1,
                                maxItems: 20,
                                items: new OA\Items(type: 'integer'),
                                example: [7, 12],
                                description: 'Social account IDs. All must be owned by the caller.',
                            ),
                            new OA\Property(property: 'schedule_mode', type: 'string', enum: ['now', 'later'], example: 'now'),
                            new OA\Property(property: 'publish_at', type: 'string', format: 'date-time', nullable: true, example: '2026-05-23T09:30:00Z', description: 'Required when schedule_mode=later; must be in the future.'),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(
                response: 302,
                description: 'Dispatched. Redirects to /publish with `status` flashed (e.g. "Queued 2 post(s)." or "Scheduled 2 post(s) for Sat, May 23, 2026 9:30 AM.").',
                headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/publish'))],
            ),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 422, description: 'Validation failure (missing/invalid prompt_id, no account_ids, future date for later mode, cross-user resource).', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function store(PublishPromptRequest $request, SocialPostService $service): RedirectResponse
    {
        $prompt = Prompt::query()->findOrFail($request->validated('prompt_id'));

        $publishAt = $request->validated('schedule_mode') === 'later'
            ? Carbon::parse((string) $request->validated('publish_at'))
            : null;

        $dispatched = $service->postToAccounts(
            $prompt,
            (array) $request->validated('account_ids'),
            $publishAt,
        );

        $msg = $publishAt
            ? "Scheduled {$dispatched} post(s) for {$publishAt->toDayDateTimeString()}."
            : "Published {$dispatched} post(s). Check Post Logs for results.";

        return redirect()->route('publish.index')->with('status', $msg);
    }
}
