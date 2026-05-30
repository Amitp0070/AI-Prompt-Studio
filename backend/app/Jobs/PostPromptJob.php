<?php

namespace App\Jobs;

use App\Enums\PostLogStatus;
use App\Models\PostLog;
use App\Models\Prompt;
use App\Models\SocialAccount;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Posts a single Prompt to a single SocialAccount.
 *
 * Replaces the synchronous fan-out previously performed by
 * SocialPostService::post(). One job is dispatched per
 * (account, prompt) pair so failures are isolated per platform.
 *
 * The job is queued (via ShouldQueue) so /api/generate returns
 * immediately and the HTTP-to-the-social-network call happens
 * on a worker behind `php artisan queue:work`.
 */
class PostPromptJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public SocialAccount $account,
        public Prompt $prompt,
    ) {}

    public function handle(): void
    {
        if (config('services.social.dry_run')) {
            PostLog::create([
                'prompt_id' => $this->prompt->id,
                'platform' => $this->account->platform,
                'response' => '[DRY RUN]',
                'status' => PostLogStatus::Success,
            ]);

            return;
        }

        $response = match ($this->account->platform) {
            'facebook' => $this->postToFacebook(),
            'instagram' => $this->postToInstagram(),
            'linkedin' => $this->postToLinkedIn(),
            default => throw new RuntimeException("Unsupported platform: {$this->account->platform}"),
        };

        PostLog::create([
            'prompt_id' => $this->prompt->id,
            'platform' => $this->account->platform,
            'response' => is_string($response) ? $response : json_encode($response),
            'status' => PostLogStatus::Success,
        ]);
    }

    private function postToFacebook(): array
    {
        return Http::post("https://graph.facebook.com/{$this->account->page_id}/feed", [
            'message' => $this->prompt->content,
            'access_token' => $this->account->access_token,
        ])->throw()->json();
    }

    private function postToInstagram(): array
    {
        // Two-step IG flow: create media container, then publish.
        $media = Http::post("https://graph.facebook.com/v19.0/{$this->account->page_id}/media", [
            'image_url' => $this->prompt->image_url,
            'caption' => $this->prompt->content,
            'access_token' => $this->account->access_token,
        ])->throw()->json();

        return Http::post("https://graph.facebook.com/v19.0/{$this->account->page_id}/media_publish", [
            'creation_id' => $media['id'] ?? null,
            'access_token' => $this->account->access_token,
        ])->throw()->json();
    }

    private function postToLinkedIn(): array
    {
        $authorUrn = $this->account->author_urn;

        if (empty($authorUrn)) {
            throw new RuntimeException(
                "SocialAccount #{$this->account->id} (platform=linkedin) is missing author_urn; cannot post."
            );
        }

        return Http::withHeaders([
            'Authorization' => 'Bearer '.$this->account->access_token,
            'Content-Type' => 'application/json',
        ])->post('https://api.linkedin.com/v2/ugcPosts', [
            'author' => $authorUrn,
            'lifecycleState' => 'PUBLISHED',
            'specificContent' => [
                'com.linkedin.ugc.ShareContent' => [
                    'shareCommentary' => [
                        'text' => $this->prompt->content,
                    ],
                    'shareMediaCategory' => 'NONE',
                ],
            ],
            'visibility' => [
                'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC',
            ],
        ])->throw()->json();
    }

    /**
     * Called by the queue worker after $tries exhausts. Records the
     * final failure as a PostLog row so it's visible to the user in
     * the (Phase 5) post-logs UI without them having to grep the
     * Laravel log file.
     */
    public function failed(Throwable $e): void
    {
        Log::warning('PostPromptJob failed after retries', [
            'account_id' => $this->account->id,
            'prompt_id' => $this->prompt->id,
            'platform' => $this->account->platform,
            'exception' => $e->getMessage(),
        ]);

        PostLog::create([
            'prompt_id' => $this->prompt->id,
            'platform' => $this->account->platform,
            'response' => $e->getMessage(),
            'status' => PostLogStatus::Failed,
        ]);
    }
}
