<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PostLog;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Read-only analytics for the Next.js frontend (Phase 4). Every figure is
 * derived from existing records (Prompt, Schedule, PostLog, AiRefinement),
 * scoped to the authenticated user. No new services or business logic —
 * just aggregation over models built in earlier phases.
 */
class AnalyticsController extends Controller
{
    /** Module 2 — unified, newest-first activity feed. */
    public function activity(Request $request): JsonResponse
    {
        $user = $request->user();
        $filter = (string) $request->query('filter', 'all');
        $events = collect();

        foreach ($user->prompts()->latest()->limit(100)->get(['id', 'title', 'created_at', 'updated_at']) as $p) {
            $name = $p->title ?: 'Untitled';
            $events->push($this->event('prompt_created', 'content', "Created “{$name}”", $p->created_at, $p->id));
            if ($p->updated_at && $p->created_at && $p->updated_at->ne($p->created_at)) {
                $events->push($this->event('prompt_edited', 'content', "Edited “{$name}”", $p->updated_at, $p->id));
            }
        }

        foreach ($user->aiRefinements()->with('prompt:id,title')->latest()->limit(100)->get() as $r) {
            $suffix = $r->prompt ? " “{$r->prompt->title}”" : '';
            $events->push($this->event('prompt_refined', 'content', "Refined ({$r->action}){$suffix}", $r->created_at, $r->prompt_id));
        }

        $logs = PostLog::query()
            ->whereIn('prompt_id', $user->prompts()->select('id'))
            ->latest()->limit(100)->get();
        foreach ($logs as $l) {
            $title = $l->status === 'success' ? "Published to {$l->platform}" : "Publish failed on {$l->platform}";
            $events->push($this->event('prompt_published', 'publishing', $title, $l->created_at, $l->prompt_id, ['status' => $l->status]));
        }

        foreach ($user->schedules()->with('prompt:id,title')->latest()->limit(100)->get() as $s) {
            $name = $s->prompt?->title ?? 'content';
            $time = substr((string) $s->post_time, 0, 5);
            $events->push($this->event('schedule_created', 'scheduling', "Scheduled “{$name}” at {$time}", $s->created_at, $s->prompt_id));
            if ($s->updated_at && $s->created_at && $s->updated_at->ne($s->created_at)) {
                $events->push($this->event('schedule_updated', 'scheduling', "Updated schedule for “{$name}”", $s->updated_at, $s->prompt_id));
            }
        }

        if (in_array($filter, ['content', 'publishing', 'scheduling'], true)) {
            $events = $events->where('category', $filter);
        }

        $data = $events
            ->sortByDesc(fn ($e) => $e['_ts'])
            ->take(100)
            ->map(function ($e) {
                unset($e['_ts']);

                return $e;
            })
            ->values();

        return response()->json(['ok' => true, 'data' => $data]);
    }

    /** Module 3 — content insights (status counts + per-day series). */
    public function content(Request $request): JsonResponse
    {
        $user = $request->user();
        $since = Carbon::today()->subDays(29);

        $created = $user->prompts()->where('created_at', '>=', $since)->pluck('created_at');
        $published = PostLog::query()
            ->whereIn('prompt_id', $user->prompts()->select('id'))
            ->where('status', 'success')
            ->where('created_at', '>=', $since)
            ->pluck('created_at');

        return response()->json([
            'ok' => true,
            'data' => [
                'counts' => $this->statusCounts($request),
                'created_per_day' => $this->daySeries($created, $since),
                'published_per_day' => $this->daySeries($published, $since),
            ],
        ]);
    }

    /** Module 4 — AI usage (grouped by action). */
    public function ai(Request $request): JsonResponse
    {
        $byAction = $request->user()->aiRefinements()
            ->selectRaw('action, count(*) as c')
            ->groupBy('action')
            ->pluck('c', 'action')
            ->map(fn ($c) => (int) $c)
            ->toArray();

        $total = array_sum($byAction);
        $mostUsed = null;
        $max = -1;
        foreach ($byAction as $action => $count) {
            if ($count > $max) {
                $max = $count;
                $mostUsed = $action;
            }
        }

        return response()->json([
            'ok' => true,
            'data' => [
                'total' => $total,
                'by_action' => $byAction,
                'most_used' => $mostUsed,
            ],
        ]);
    }

    /** Module 5 — scheduling insights. */
    public function scheduling(Request $request): JsonResponse
    {
        $user = $request->user();

        $active = $user->schedules()->where('is_active', true)->count();
        $paused = $user->schedules()->where('is_active', false)->count();

        $upcoming = $user->schedules()
            ->where('is_active', true)
            ->with('prompt:id,title')
            ->get()
            ->map(function ($s) {
                $next = $this->nextRun((string) $s->post_time);

                return [
                    'id' => $s->id,
                    'prompt_title' => $s->prompt?->title ?? 'Untitled',
                    'post_time' => substr((string) $s->post_time, 0, 5),
                    'next_run' => $next->toIso8601String(),
                    '_ts' => $next->timestamp,
                ];
            })
            ->sortBy('_ts')
            ->values()
            ->map(function ($e) {
                unset($e['_ts']);

                return $e;
            });

        return response()->json([
            'ok' => true,
            'data' => [
                'active' => $active,
                'paused' => $paused,
                'upcoming' => $upcoming,
                'next_execution' => $upcoming->first()['next_run'] ?? null,
            ],
        ]);
    }

    /**
     * Derived, mutually-exclusive status buckets (scheduled > published >
     * draft) — identical rule to the Content Library / PromptResource.
     *
     * @return array{draft:int, scheduled:int, published:int}
     */
    private function statusCounts(Request $request): array
    {
        $user = $request->user();
        $activeSchedule = fn ($q) => $q->where('is_active', true);
        $successLog = fn ($q) => $q->where('status', 'success');

        return [
            'draft' => $user->prompts()
                ->whereDoesntHave('schedules', $activeSchedule)
                ->whereDoesntHave('logs', $successLog)->count(),
            'scheduled' => $user->prompts()->whereHas('schedules', $activeSchedule)->count(),
            'published' => $user->prompts()
                ->whereDoesntHave('schedules', $activeSchedule)
                ->whereHas('logs', $successLog)->count(),
        ];
    }

    /**
     * Build a continuous 30-day series (zero-filled) from a set of dates.
     * Grouped in PHP to stay DB-agnostic.
     *
     * @param  Collection<int, mixed>  $dates
     * @return array<int, array{date:string, count:int}>
     */
    private function daySeries(Collection $dates, Carbon $since): array
    {
        $byDay = [];
        foreach ($dates as $d) {
            $key = Carbon::parse($d)->toDateString();
            $byDay[$key] = ($byDay[$key] ?? 0) + 1;
        }

        $series = [];
        for ($i = 0; $i < 30; $i++) {
            $day = (clone $since)->addDays($i)->toDateString();
            $series[] = ['date' => $day, 'count' => $byDay[$day] ?? 0];
        }

        return $series;
    }

    private function nextRun(string $postTime): Carbon
    {
        [$h, $m] = array_pad(explode(':', $postTime), 2, '0');
        $next = Carbon::today()->setTime((int) $h, (int) $m, 0);
        if ($next->isPast()) {
            $next->addDay();
        }

        return $next;
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function event(string $type, string $category, string $title, ?Carbon $at, ?int $promptId, array $extra = []): array
    {
        return array_merge([
            'type' => $type,
            'category' => $category,
            'title' => $title,
            'prompt_id' => $promptId,
            'at' => $at?->toIso8601String(),
            '_ts' => $at?->timestamp ?? 0,
        ], $extra);
    }
}
