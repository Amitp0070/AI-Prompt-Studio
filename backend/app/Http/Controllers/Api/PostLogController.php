<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostLogResource;
use App\Models\PostLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON list of the authenticated user's post-attempt logs for the
 * Next.js frontend. Mirrors the filtering/pagination of the web
 * PostLogController and reuses PostLogResource. Powers the Publish
 * Center's "view publish result" / recent-results panel.
 */
class PostLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = PostLog::query()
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

        return response()->json([
            'ok' => true,
            'data' => PostLogResource::collection($logs->items()),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }
}
