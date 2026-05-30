<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GeminiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\GeneratePromptRequest;
use App\Http\Requests\RefineContentRequest;
use App\Http\Requests\UpdatePromptRequest;
use App\Http\Resources\PostLogResource;
use App\Http\Resources\PromptResource;
use App\Http\Resources\ScheduleResource;
use App\Models\Prompt;
use App\Services\GeminiService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * JSON CRUD over the authenticated user's prompts for the Next.js
 * frontend. Mirrors the logic in the web PromptManagementController
 * (same ownership rules, same Gemini generation flow) but returns
 * the `{ ok, data }` envelope instead of Blade views / redirects.
 */
class PromptController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        // Optional Library params. Defaults reproduce the original behaviour
        // (latest, paginate 15) so Phase 1/2 consumers are unaffected.
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');
        $sort = (string) $request->query('sort', 'newest');

        $query = $request->user()->prompts()
            // Counts power the derived content_status in PromptResource.
            ->withCount([
                'schedules as active_schedules_count' => fn ($q) => $q->where('is_active', true),
                'logs as success_logs_count' => fn ($q) => $q->where('status', 'success'),
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        // Derived, mutually-exclusive status buckets (priority:
        // scheduled > published > draft) — matches PromptResource.
        $activeSchedule = fn ($q) => $q->where('is_active', true);
        $successLog = fn ($q) => $q->where('status', 'success');
        if ($status === 'scheduled') {
            $query->whereHas('schedules', $activeSchedule);
        } elseif ($status === 'published') {
            $query->whereDoesntHave('schedules', $activeSchedule)->whereHas('logs', $successLog);
        } elseif ($status === 'draft') {
            $query->whereDoesntHave('schedules', $activeSchedule)->whereDoesntHave('logs', $successLog);
        }

        $query->orderBy('created_at', $sort === 'oldest' ? 'asc' : 'desc');

        $prompts = $query->paginate(15)->withQueryString();

        return response()->json([
            'ok' => true,
            'data' => PromptResource::collection($prompts->items()),
            'meta' => [
                'current_page' => $prompts->currentPage(),
                'last_page' => $prompts->lastPage(),
                'per_page' => $prompts->perPage(),
                'total' => $prompts->total(),
            ],
        ]);
    }

    public function store(GeneratePromptRequest $request, GeminiService $ai): JsonResponse
    {
        $topic = (string) $request->validated('topic');

        try {
            $content = $ai->generatePrompt($topic);
        } catch (GeminiException $e) {
            Log::warning('API: Gemini generation failed', [
                'topic' => $topic,
                'code' => $e->errorCode,
            ]);

            return response()->json([
                'ok' => false,
                'error' => ['code' => $e->errorCode, 'message' => $e->getMessage()],
            ], 502);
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

    public function show(Request $request, Prompt $prompt): JsonResponse
    {
        $this->authorizeOwnership($request, $prompt);

        // Counts make content_status accurate on the detail page too.
        $prompt->loadCount([
            'schedules as active_schedules_count' => fn ($q) => $q->where('is_active', true),
            'logs as success_logs_count' => fn ($q) => $q->where('status', 'success'),
        ]);

        return response()->json([
            'ok' => true,
            'data' => new PromptResource($prompt),
            'logs' => PostLogResource::collection($prompt->logs()->latest()->get()),
            'schedules' => ScheduleResource::collection(
                $prompt->schedules()->with('prompt:id,title')->latest()->get()
            ),
        ]);
    }

    public function destroy(Request $request, Prompt $prompt): JsonResponse
    {
        $this->authorizeOwnership($request, $prompt);

        $prompt->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Edit an owned prompt's content fields. Status is managed by the
     * publish/schedule flows, not here.
     */
    public function update(UpdatePromptRequest $request, Prompt $prompt): JsonResponse
    {
        $this->authorizeOwnership($request, $prompt);

        $prompt->update($request->validated());

        return response()->json([
            'ok' => true,
            'data' => new PromptResource($prompt),
        ]);
    }

    /**
     * AI editing: return a revised version of the prompt's content for the
     * given instruction. Does NOT persist — the client previews the result
     * and chooses to apply (update) or save as a copy (duplicate). Mirrors
     * store()'s Gemini failure handling.
     */
    public function refine(RefineContentRequest $request, Prompt $prompt, GeminiService $ai): JsonResponse
    {
        $this->authorizeOwnership($request, $prompt);

        $instruction = (string) $request->validated('instruction');
        // Prefer the client's current editor text (unsaved edits) when sent.
        $source = (string) ($request->validated('content') ?? $prompt->content);

        try {
            $content = $ai->refine($source, $instruction);
        } catch (GeminiException $e) {
            Log::warning('API: Gemini refine failed', [
                'prompt_id' => $prompt->id,
                'code' => $e->errorCode,
            ]);

            return response()->json([
                'ok' => false,
                'error' => ['code' => $e->errorCode, 'message' => $e->getMessage()],
            ], 502);
        }

        // Lightweight AI-usage tracking (Phase 4). Best-effort: never let a
        // logging failure break the edit itself.
        try {
            $request->user()->aiRefinements()->create([
                'prompt_id' => $prompt->id,
                'action' => (string) ($request->validated('action') ?? 'custom'),
            ]);
        } catch (\Throwable $e) {
            Log::warning('API: failed to record ai_refinement', ['error' => $e->getMessage()]);
        }

        return response()->json([
            'ok' => true,
            'data' => ['content' => $content],
        ]);
    }

    /**
     * Duplicate an owned prompt as a fresh draft (status reset to pending).
     */
    public function duplicate(Request $request, Prompt $prompt): JsonResponse
    {
        $this->authorizeOwnership($request, $prompt);

        $copy = $request->user()->prompts()->create([
            'title' => trim(($prompt->title ?? 'Untitled').' (copy)'),
            'content' => $prompt->content,
            'image_url' => $prompt->image_url,
        ]);

        return response()->json([
            'ok' => true,
            'data' => new PromptResource($copy),
        ], 201);
    }

    private function authorizeOwnership(Request $request, Prompt $prompt): void
    {
        if ($prompt->user_id !== $request->user()->id) {
            throw new AuthorizationException;
        }
    }
}
