<?php

namespace App\Services;

use App\Jobs\PostPromptJob;
use App\Models\Prompt;
use Carbon\Carbon;

/**
 * Fans out a generated Prompt to the owning user's social accounts
 * via the queue (PostPromptJob).
 *
 * Two callable methods:
 *   - post($prompt)                                   -- "broadcast to all"
 *   - postToAccounts($prompt, $accountIds, $publishAt) -- "publish to selected"
 *
 * The broadcast variant exists for the legacy "fan-out to everything"
 * code path (kept available for the recurring Schedule cron). The
 * selective variant is the Publish Center's path; it lets callers
 * pass only the accounts the user picked, plus an optional future
 * timestamp to schedule via Laravel's delayed dispatch.
 */
class SocialPostService
{
    /**
     * Dispatch one PostPromptJob per active social account owned
     * by the prompt's user. No selection -- broadcast.
     *
     * Returns the number of jobs dispatched.
     */
    public function post(Prompt $prompt): int
    {
        $accounts = $prompt->user
            ->socialAccounts()
            ->whereNotNull('access_token')
            ->get();

        foreach ($accounts as $account) {
            PostPromptJob::dispatch($account, $prompt);
        }

        return $accounts->count();
    }

    /**
     * Dispatch one PostPromptJob per selected social account.
     *
     * Account IDs MUST already have been validated as belonging to
     * the prompt's owner by the caller (PublishPromptRequest does this
     * via the exists:social_accounts,id,user_id,X rule). This method
     * still scopes the query to $prompt->user->socialAccounts() as a
     * defence-in-depth -- a stray id from another user is silently
     * skipped rather than secretly published.
     *
     * If $publishAt is in the future, each job is queued with that
     * delay via Laravel's built-in delayed dispatch -- no new table,
     * no new scheduler tick. The existing queue worker picks it up
     * at the right moment.
     *
     * @param  array<int, int>  $accountIds
     * @return int  Number of jobs dispatched.
     */
    public function postToAccounts(Prompt $prompt, array $accountIds, ?Carbon $publishAt = null): int
    {
        if (empty($accountIds)) {
            return 0;
        }

        $accounts = $prompt->user
            ->socialAccounts()
            ->whereIn('id', $accountIds)
            ->whereNotNull('access_token')
            ->get();

        $delay = $publishAt && $publishAt->isFuture() ? $publishAt : null;

        foreach ($accounts as $account) {
            $pending = PostPromptJob::dispatch($account, $prompt);

            if ($delay) {
                $pending->delay($delay);
            }
        }

        return $accounts->count();
    }
}
