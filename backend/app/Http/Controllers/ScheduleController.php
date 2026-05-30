<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class ScheduleController extends Controller
{
    #[OA\Get(
        path: '/schedules',
        operationId: 'webSchedulesIndex',
        tags: ['Schedules'],
        summary: 'List the user\'s recurring posting schedules',
        description: 'HTML view of the user\'s `Schedule` rows. Active schedules are picked up by the post:social Artisan command (`everyMinute()`) and dispatch `PostPromptJob` at the matching minute.',
        security: [['SessionAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Blade list view. See `ScheduleResource` schema for the row shape.', content: new OA\MediaType(mediaType: 'text/html')),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
        ],
    )]
    public function index(Request $request): View
    {
        $schedules = $request->user()
            ->schedules()
            ->with('prompt:id,title')
            ->latest()
            ->get();

        return view('schedules.index', ['schedules' => $schedules]);
    }

    public function create(Request $request): View
    {
        return view('schedules.create', [
            'prompts' => $this->userPromptOptions($request),
        ]);
    }

    #[OA\Post(
        path: '/schedules',
        operationId: 'webSchedulesStore',
        tags: ['Schedules'],
        summary: 'Create a recurring posting schedule',
        description: 'Adds a new `Schedule` row. The `prompt_id` is validated via `exists:prompts,id,user_id,X` so users can only schedule their own prompts.',
        security: [['SessionAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['prompt_id', 'post_time'],
                        properties: [
                            new OA\Property(property: 'prompt_id', type: 'integer', example: 42, description: 'Must be owned by the caller.'),
                            new OA\Property(property: 'post_time', type: 'string', example: '09:30', description: 'Time of day in 24-hour HH:MM format (validated as date_format:H:i).'),
                            new OA\Property(property: 'is_active', type: 'boolean', example: true, description: 'Optional. Defaults to true via Request::boolean.'),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(response: 302, description: 'Created. Redirects to /schedules with `status` flashed.', headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/schedules'))]),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 422, description: 'Validation failure (missing field, bad time format, cross-user prompt_id).', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateInput($request);

        $request->user()->schedules()->create($data);

        return redirect()
            ->route('schedules.index')
            ->with('status', 'Schedule created.');
    }

    #[OA\Get(
        path: '/schedules/{schedule}',
        operationId: 'webSchedulesShow',
        tags: ['Schedules'],
        summary: 'View a schedule (redirects to edit)',
        description: 'There is no dedicated detail page for schedules; this route 302-redirects to the edit form. Documented for completeness.',
        security: [['SessionAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'schedule', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 3),
        ],
        responses: [
            new OA\Response(response: 302, description: 'Redirects to /schedules/{id}/edit.', headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/schedules/3/edit'))]),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 404, description: 'Schedule does not exist.', content: new OA\JsonContent(ref: '#/components/schemas/NotFound')),
        ],
    )]
    public function show(Schedule $schedule): RedirectResponse
    {
        return redirect()->route('schedules.edit', $schedule);
    }

    public function edit(Request $request, Schedule $schedule): View
    {
        $this->authorizeOwnership($request, $schedule);

        return view('schedules.edit', [
            'schedule' => $schedule,
            'prompts' => $this->userPromptOptions($request),
        ]);
    }

    #[OA\Put(
        path: '/schedules/{schedule}',
        operationId: 'webSchedulesUpdate',
        tags: ['Schedules'],
        summary: 'Update a recurring schedule',
        description: 'Updates `prompt_id`, `post_time`, or `is_active` on an owned schedule.',
        security: [['SessionAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'schedule', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 3),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['prompt_id', 'post_time'],
                        properties: [
                            new OA\Property(property: 'prompt_id', type: 'integer', example: 42),
                            new OA\Property(property: 'post_time', type: 'string', example: '10:00'),
                            new OA\Property(property: 'is_active', type: 'boolean', example: false),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(response: 302, description: 'Updated. Redirects to /schedules with `status` flashed.', headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/schedules'))]),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 403, description: 'Cross-user access.', content: new OA\JsonContent(ref: '#/components/schemas/Forbidden')),
            new OA\Response(response: 404, description: 'Schedule does not exist.', content: new OA\JsonContent(ref: '#/components/schemas/NotFound')),
            new OA\Response(response: 422, description: 'Validation failure.', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->authorizeOwnership($request, $schedule);

        $data = $this->validateInput($request);

        $schedule->update($data);

        return redirect()
            ->route('schedules.index')
            ->with('status', 'Schedule updated.');
    }

    #[OA\Delete(
        path: '/schedules/{schedule}',
        operationId: 'webSchedulesDestroy',
        tags: ['Schedules'],
        summary: 'Delete a recurring schedule',
        description: 'Hard-deletes the schedule. The post:social cron will no longer dispatch jobs for this row.',
        security: [['SessionAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'schedule', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 3),
        ],
        responses: [
            new OA\Response(response: 302, description: 'Deleted. Redirects to /schedules with `status` flashed.', headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/schedules'))]),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 403, description: 'Cross-user access.', content: new OA\JsonContent(ref: '#/components/schemas/Forbidden')),
            new OA\Response(response: 404, description: 'Schedule does not exist.', content: new OA\JsonContent(ref: '#/components/schemas/NotFound')),
        ],
    )]
    public function destroy(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->authorizeOwnership($request, $schedule);

        $schedule->delete();

        return redirect()
            ->route('schedules.index')
            ->with('status', 'Schedule deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateInput(Request $request): array
    {
        return $request->validate([
            'prompt_id' => [
                'required',
                'integer',
                // Constrain to prompts owned by the caller so a user
                // can't schedule another user's prompt.
                'exists:prompts,id,user_id,'.$request->user()->id,
            ],
            'post_time' => ['required', 'date_format:H:i'],
            'is_active' => ['sometimes', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Prompt>
     */
    private function userPromptOptions(Request $request)
    {
        return $request->user()
            ->prompts()
            ->latest()
            ->limit(200)
            ->get(['id', 'title']);
    }

    private function authorizeOwnership(Request $request, Schedule $schedule): void
    {
        if ($schedule->user_id !== $request->user()->id) {
            throw new AuthorizationException;
        }
    }
}
