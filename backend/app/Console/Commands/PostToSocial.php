<?php

namespace App\Console\Commands;

use App\Jobs\PostPromptJob;
use App\Models\Schedule;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class PostToSocial extends Command
{
    protected $signature = 'post:social {--now= : Override "current time" as HH:MM, useful for testing}';

    protected $description = 'Dispatch PostPromptJob for every active Schedule whose post_time matches the current minute';

    public function handle(): int
    {
        $now = $this->option('now')
            ? Carbon::createFromFormat('H:i', (string) $this->option('now'))
            : Carbon::now();

        // Schedule.post_time is stored as TIME (HH:MM:SS). We match
        // truncated to the minute so we don't depend on the scheduler
        // firing exactly on the second.
        $currentTime = $now->format('H:i:00');

        $schedules = Schedule::query()
            ->active()
            ->whereTime('post_time', $currentTime)
            ->with(['prompt.user.socialAccounts'])
            ->get();

        if ($schedules->isEmpty()) {
            $this->line("[{$currentTime}] No schedules due.");

            return self::SUCCESS;
        }

        $dispatched = 0;

        foreach ($schedules as $schedule) {
            $prompt = $schedule->prompt;
            if (! $prompt) {
                $this->warn("Schedule #{$schedule->id} has no prompt; skipping.");

                continue;
            }

            $accounts = $prompt->user
                ->socialAccounts()
                ->whereNotNull('access_token')
                ->get();

            foreach ($accounts as $account) {
                PostPromptJob::dispatch($account, $prompt);
                $dispatched++;
            }
        }

        $this->info("[{$currentTime}] Dispatched {$dispatched} job(s) across {$schedules->count()} schedule(s).");

        return self::SUCCESS;
    }
}
