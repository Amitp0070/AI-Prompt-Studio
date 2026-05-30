<?php

namespace App\Http\Controllers;

use App\Exceptions\GeminiException;
use App\Http\Requests\GeneratePromptRequest;
use App\Models\Prompt;
use App\Services\GeminiService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

/**
 * Manages the authenticated user's own Prompts via the admin UI.
 * Companion to the machine-facing PromptController which returns
 * JSON for /api/generate.
 *
 * Both this controller and the API only GENERATE and PERSIST a
 * prompt; they do not publish to social accounts. Publishing is
 * a separate user action via the Publish Center
 * (POST /publish, PublishController::store).
 */
class PromptManagementController extends Controller
{
    #[OA\Get(
        path: '/prompts',
        operationId: 'webPromptsIndex',
        tags: ['Prompts (web)'],
        summary: 'List the authenticated user\'s prompts',
        description: 'Returns the prompts.index Blade page with the latest 15 prompts paginated. **HTML response**; this is a dashboard route, not a JSON API.',
        security: [['SessionAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Blade view with paginated list.', content: new OA\MediaType(mediaType: 'text/html')),
            new OA\Response(response: 302, description: 'Unauthenticated; redirect to /login.', content: new OA\JsonContent(ref: '#/components/schemas/SessionRedirect')),
            new OA\Response(response: 401, description: 'Unauthenticated (JSON callers).', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
        ],
    )]
    public function index(Request $request): View
    {
        $prompts = $request->user()
            ->prompts()
            ->latest()
            ->paginate(15);

        return view('prompts.index', ['prompts' => $prompts]);
    }

    public function create(): View
    {
        return view('prompts.create');
    }

    #[OA\Post(
        path: '/prompts',
        operationId: 'webPromptsStore',
        tags: ['Prompts (web)'],
        summary: 'Generate + persist a new prompt from the dashboard form',
        description: <<<MARKDOWN
            Dashboard companion to `POST /api/generate`. Accepts a
            form-encoded `topic`, generates the body via Gemini,
            persists a `Prompt` row owned by the caller, and
            **does NOT publish** — publishing is a separate user
            action via the Publish Center (`POST /publish`).

            On Gemini failure (missing key / HTTP error / malformed
            response), redirects back with the validation input
            preserved and `error` flashed.
            MARKDOWN,
        security: [['SessionAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['topic'],
                        properties: [
                            new OA\Property(property: 'topic', type: 'string', minLength: 3, maxLength: 200, example: 'morning motivation'),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(
                response: 302,
                description: 'Either: success → 302 to /prompts/{id} with `status` flashed; OR: Gemini failure → 302 back with `error` flashed + input preserved.',
                headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/prompts/42'))],
            ),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 422, description: 'Topic validation failure (missing, too short, too long).', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function store(GeneratePromptRequest $request, GeminiService $ai): RedirectResponse
    {
        $topic = (string) $request->validated('topic');

        try {
            $content = $ai->generatePrompt($topic);
        } catch (GeminiException $e) {
            Log::warning('UI: Gemini generation failed', [
                'topic' => $topic,
                'code' => $e->errorCode,
            ]);

            return back()
                ->withInput()
                ->with('error', 'Prompt generation failed: '.$e->getMessage());
        }

        $prompt = $request->user()->prompts()->create([
            'title' => $topic,
            'content' => $content,
        ]);

        return redirect()
            ->route('prompts.show', $prompt)
            ->with('status', 'Prompt generated. Visit Publish Center to send it to your connected accounts.');
    }

    #[OA\Get(
        path: '/prompts/{prompt}',
        operationId: 'webPromptsShow',
        tags: ['Prompts (web)'],
        summary: 'Show a single prompt + its PostLog timeline',
        description: 'HTML detail page including all PostLog rows tied to the prompt (per-attempt event log).',
        security: [['SessionAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'prompt', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 42),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Blade detail page.', content: new OA\MediaType(mediaType: 'text/html')),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 403, description: 'Cross-user access.', content: new OA\JsonContent(ref: '#/components/schemas/Forbidden')),
            new OA\Response(response: 404, description: 'Prompt does not exist.', content: new OA\JsonContent(ref: '#/components/schemas/NotFound')),
        ],
    )]
    public function show(Request $request, Prompt $prompt): View
    {
        $this->authorizeOwnership($request, $prompt);

        $logs = $prompt->logs()->latest()->get();

        return view('prompts.show', [
            'prompt' => $prompt,
            'logs' => $logs,
        ]);
    }

    #[OA\Delete(
        path: '/prompts/{prompt}',
        operationId: 'webPromptsDestroy',
        tags: ['Prompts (web)'],
        summary: 'Delete a prompt',
        description: 'Hard-deletes the prompt and (via FK cascade) any associated Schedules + PostLogs. The caller must own the prompt.',
        security: [['SessionAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'prompt', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 42),
        ],
        responses: [
            new OA\Response(
                response: 302,
                description: 'Deleted. Redirects to /prompts with `status` flashed.',
                headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/prompts'))],
            ),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 403, description: 'Cross-user access.', content: new OA\JsonContent(ref: '#/components/schemas/Forbidden')),
            new OA\Response(response: 404, description: 'Prompt does not exist.', content: new OA\JsonContent(ref: '#/components/schemas/NotFound')),
        ],
    )]
    public function destroy(Request $request, Prompt $prompt): RedirectResponse
    {
        $this->authorizeOwnership($request, $prompt);

        $prompt->delete();

        return redirect()->route('prompts.index')->with('status', 'Prompt deleted.');
    }

    private function authorizeOwnership(Request $request, Prompt $prompt): void
    {
        if ($prompt->user_id !== $request->user()->id) {
            throw new AuthorizationException;
        }
    }
}
