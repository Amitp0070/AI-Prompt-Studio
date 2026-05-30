<?php

namespace App\Http\Controllers;

use App\Models\PostLog;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class PostLogController extends Controller
{
    #[OA\Get(
        path: '/post-logs',
        operationId: 'webPostLogsIndex',
        tags: ['Post Logs'],
        summary: 'List the user\'s post-attempt logs',
        description: <<<MARKDOWN
            HTML view of the user\'s `PostLog` rows — one row per
            dispatched (account × prompt × attempt). Multiple rows
            per publication when PostPromptJob retries fire.

            Supports filtering via query params. Filters are applied
            cumulatively. Pagination is 25 per page; `?page=N` follows
            the Laravel paginator convention.
            MARKDOWN,
        security: [['SessionAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'platform', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['facebook', 'instagram', 'linkedin']), description: 'Filter by social platform.'),
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['success', 'failed']), description: 'Filter by attempt outcome.'),
            new OA\Parameter(name: 'from', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date'), description: 'Created-at lower bound (inclusive). YYYY-MM-DD.'),
            new OA\Parameter(name: 'to', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date'), description: 'Created-at upper bound (inclusive). YYYY-MM-DD.'),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Blade list view with filtered + paginated PostLog rows. See `PostLogResource` schema for the persisted row shape.', content: new OA\MediaType(mediaType: 'text/html')),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
        ],
    )]
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = PostLog::query()
            ->with('prompt:id,title')
            ->whereIn('prompt_id', $user->prompts()->select('id'))
            ->latest();

        if ($platform = $request->query('platform')) {
            if (in_array($platform, ['facebook', 'instagram', 'linkedin'], true)) {
                $query->where('platform', $platform);
            }
        }

        if ($status = $request->query('status')) {
            if (in_array($status, ['success', 'failed'], true)) {
                $query->where('status', $status);
            }
        }

        if ($from = $request->query('from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->query('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $logs = $query->paginate(25)->withQueryString();

        return view('post-logs.index', [
            'logs' => $logs,
            'filters' => [
                'platform' => $platform,
                'status' => $status,
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }
}
