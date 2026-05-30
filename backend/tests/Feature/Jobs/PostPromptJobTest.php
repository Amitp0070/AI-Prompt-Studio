<?php

namespace Tests\Feature\Jobs;

use App\Enums\PostLogStatus;
use App\Jobs\PostPromptJob;
use App\Models\PostLog;
use App\Models\Prompt;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PostPromptJobTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Prompt $prompt;

    protected function setUp(): void
    {
        parent::setUp();

        // Default to dry-run OFF so the real per-platform branches
        // exercise. Individual tests opt in via Config::set.
        Config::set('services.social.dry_run', false);

        Http::preventStrayRequests();

        $this->user = User::factory()->create();
        $this->prompt = $this->user->prompts()->create([
            'title' => 'morning',
            'content' => 'good morning',
            'image_url' => 'https://example.test/morning.jpg',
        ]);
    }

    public function test_facebook_post_writes_post_log_with_success_status(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['id' => 'fb-123'], 200),
        ]);

        $account = $this->user->socialAccounts()->create([
            'platform' => 'facebook',
            'access_token' => 'fb-token',
            'page_id' => 'fb-page-1',
        ]);

        (new PostPromptJob($account, $this->prompt))->handle();

        $this->assertDatabaseCount('post_logs', 1);
        $log = PostLog::first();
        $this->assertSame(PostLogStatus::Success, $log->status);
        $this->assertSame('facebook', $log->platform);
        $this->assertStringContainsString('fb-123', $log->response);
    }

    public function test_dry_run_mode_skips_http_and_writes_dry_run_post_log(): void
    {
        Config::set('services.social.dry_run', true);

        // No Http::fake() set up -- if the job tried to hit the network,
        // Http::preventStrayRequests() would throw.

        $account = $this->user->socialAccounts()->create([
            'platform' => 'facebook',
            'access_token' => 'fb-token',
            'page_id' => 'fb-page-1',
        ]);

        (new PostPromptJob($account, $this->prompt))->handle();

        $log = PostLog::first();
        $this->assertSame(PostLogStatus::Success, $log->status);
        $this->assertSame('[DRY RUN]', $log->response);
    }

    public function test_http_failure_triggers_failed_hook_writes_failed_post_log(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => 'boom'], 500),
        ]);

        $account = $this->user->socialAccounts()->create([
            'platform' => 'facebook',
            'access_token' => 'fb-token',
            'page_id' => 'fb-page-1',
        ]);

        $job = new PostPromptJob($account, $this->prompt);

        try {
            $job->handle();
            $this->fail('Expected RequestException from Http::throw().');
        } catch (\Throwable $e) {
            $job->failed($e);
        }

        $log = PostLog::first();
        $this->assertSame(PostLogStatus::Failed, $log->status);
        $this->assertStringContainsString('500', $log->response);
    }

    public function test_unsupported_platform_throws(): void
    {
        $account = $this->user->socialAccounts()->create([
            'platform' => 'facebook', // create as valid enum, then mutate
            'access_token' => 'tok',
            'page_id' => 'p',
        ]);
        // Bypass DB enum constraint by mutating in-memory only.
        $account->setRawAttributes([...$account->getAttributes(), 'platform' => 'myspace']);

        $this->expectException(\RuntimeException::class);

        (new PostPromptJob($account, $this->prompt))->handle();
    }

    public function test_linkedin_post_uses_per_account_author_urn(): void
    {
        Http::fake([
            'api.linkedin.com/*' => Http::response(['id' => 'li-post-1'], 201),
        ]);

        $account = $this->user->socialAccounts()->create([
            'platform' => 'linkedin',
            'access_token' => 'li-token',
            'author_urn' => 'urn:li:person:abc-123',
        ]);

        (new PostPromptJob($account, $this->prompt))->handle();

        Http::assertSent(function ($request) {
            $body = $request->data();

            return $request->url() === 'https://api.linkedin.com/v2/ugcPosts'
                && ($body['author'] ?? null) === 'urn:li:person:abc-123';
        });

        $log = PostLog::first();
        $this->assertSame(PostLogStatus::Success, $log->status);
        $this->assertSame('linkedin', $log->platform);
    }

    public function test_linkedin_post_without_author_urn_throws(): void
    {
        // No Http::fake() set up -- if the job tried to hit the network
        // before our null check, Http::preventStrayRequests() would throw
        // instead, and the assertion below would catch the wrong exception.

        $account = $this->user->socialAccounts()->create([
            'platform' => 'linkedin',
            'access_token' => 'li-token',
            'author_urn' => null,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/missing author_urn/');

        (new PostPromptJob($account, $this->prompt))->handle();
    }
}
