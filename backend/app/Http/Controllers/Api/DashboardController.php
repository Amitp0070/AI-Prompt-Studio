<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostLogResource;
use App\Http\Resources\PromptResource;
use App\Models\PostLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dashboard summary for the Next.js frontend. Mirrors the web
 * DashboardController: stat counters + recent prompts + recent
 * post logs, scoped to the authenticated user.
 */
class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();

        $recentLogs = PostLog::query()
            ->whereIn('prompt_id', $user->prompts()->select('id'))
            ->latest()
            ->limit(5)
            ->get();

        // Phase 4 — derived analytics (additive; existing keys unchanged).
        $activeSchedule = fn ($q) => $q->where('is_active', true);
        $successLog = fn ($q) => $q->where('status', 'success');
        $statusBreakdown = [
            'draft' => $user->prompts()
                ->whereDoesntHave('schedules', $activeSchedule)
                ->whereDoesntHave('logs', $successLog)->count(),
            'scheduled' => $user->prompts()->whereHas('schedules', $activeSchedule)->count(),
            'published' => $user->prompts()
                ->whereDoesntHave('schedules', $activeSchedule)
                ->whereHas('logs', $successLog)->count(),
        ];

        return response()->json([
            'ok' => true,
            'data' => [
                'stats' => [
                    'prompts' => $user->prompts()->count(),
                    'social_accounts' => $user->socialAccounts()->count(),
                    'schedules' => $user->schedules()->where('is_active', true)->count(),
                    // Phase 4 additions
                    'published_posts' => PostLog::query()
                        ->whereIn('prompt_id', $user->prompts()->select('id'))
                        ->where('status', 'success')->count(),
                    'scheduled_posts' => $user->schedules()->where('is_active', true)->count(),
                    'ai_refinements' => $user->aiRefinements()->count(),
                ],
                'status_breakdown' => $statusBreakdown,
                'recent_prompts' => PromptResource::collection(
                    $user->prompts()->latest()->limit(5)->get()
                ),
                'recent_logs' => PostLogResource::collection($recentLogs),
            ],
        ]);
    }
}
