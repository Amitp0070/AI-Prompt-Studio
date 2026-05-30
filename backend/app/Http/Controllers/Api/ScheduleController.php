<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ScheduleResource;
use App\Models\Schedule;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON CRUD over the authenticated user's recurring posting schedules
 * for the Next.js frontend. Mirrors the web ScheduleController exactly
 * (same validation, same ownership rules, same recurring-daily model:
 * prompt_id + post_time HH:MM + is_active) but returns the `{ ok, data }`
 * envelope instead of Blade views / redirects.
 *
 * Active schedules are picked up by the existing `post:social` Artisan
 * command (everyMinute) and dispatch PostPromptJob at the matching minute.
 */
class ScheduleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $schedules = $request->user()
            ->schedules()
            ->with('prompt:id,title')
            ->latest()
            ->get();

        return response()->json([
            'ok' => true,
            'data' => ScheduleResource::collection($schedules),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateInput($request);

        $schedule = $request->user()->schedules()->create($data);
        $schedule->load('prompt:id,title');

        return response()->json([
            'ok' => true,
            'data' => new ScheduleResource($schedule),
        ], 201);
    }

    public function show(Request $request, Schedule $schedule): JsonResponse
    {
        $this->authorizeOwnership($request, $schedule);
        $schedule->load('prompt:id,title');

        return response()->json([
            'ok' => true,
            'data' => new ScheduleResource($schedule),
        ]);
    }

    public function update(Request $request, Schedule $schedule): JsonResponse
    {
        $this->authorizeOwnership($request, $schedule);

        $data = $this->validateInput($request);
        $schedule->update($data);
        $schedule->load('prompt:id,title');

        return response()->json([
            'ok' => true,
            'data' => new ScheduleResource($schedule),
        ]);
    }

    public function destroy(Request $request, Schedule $schedule): JsonResponse
    {
        $this->authorizeOwnership($request, $schedule);

        $schedule->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Same rules as the web ScheduleController::validateInput() so the two
     * surfaces stay in lockstep: prompt_id must be owned by the caller,
     * post_time is 24-hour HH:MM, is_active defaults to false when omitted.
     *
     * @return array<string, mixed>
     */
    private function validateInput(Request $request): array
    {
        return $request->validate([
            'prompt_id' => [
                'required',
                'integer',
                'exists:prompts,id,user_id,'.$request->user()->id,
            ],
            'post_time' => ['required', 'date_format:H:i'],
            'is_active' => ['sometimes', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    private function authorizeOwnership(Request $request, Schedule $schedule): void
    {
        if ($schedule->user_id !== $request->user()->id) {
            throw new AuthorizationException;
        }
    }
}
