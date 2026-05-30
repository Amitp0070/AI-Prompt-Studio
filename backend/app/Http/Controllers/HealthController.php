<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Public health/monitoring endpoint (Phase 5). Reports liveness of the
 * application, database, and queue without exposing any secrets — only
 * boolean status, the queue driver name, and pending/failed job counts.
 *
 * Returns 200 when all checks pass, 503 otherwise (so uptime monitors and
 * load balancers can act on it).
 */
class HealthController extends Controller
{
    public function check(): JsonResponse
    {
        $checks = [
            'application' => ['ok' => true],
            'database' => $this->database(),
            'queue' => $this->queue(),
        ];

        $ok = collect($checks)->every(fn ($c) => $c['ok'] === true);

        return response()->json([
            'ok' => $ok,
            'status' => $ok ? 'healthy' : 'degraded',
            'checks' => $checks,
            'timestamp' => now()->toIso8601String(),
        ], $ok ? 200 : 503);
    }

    /** @return array<string, mixed> */
    private function database(): array
    {
        try {
            DB::select('select 1');

            return ['ok' => true];
        } catch (Throwable $e) {
            Log::error('Health check: database unavailable', ['error' => $e->getMessage()]);

            return ['ok' => false, 'error' => 'unavailable'];
        }
    }

    /** @return array<string, mixed> */
    private function queue(): array
    {
        try {
            $connection = (string) config('queue.default');
            $result = ['ok' => true, 'connection' => $connection];

            // For the database queue driver, surface backlog/failure depth.
            if ($connection === 'database') {
                $result['pending'] = DB::table('jobs')->count();
                $result['failed'] = DB::table('failed_jobs')->count();
            }

            return $result;
        } catch (Throwable $e) {
            Log::error('Health check: queue unavailable', ['error' => $e->getMessage()]);

            return ['ok' => false, 'error' => 'unavailable'];
        }
    }
}
