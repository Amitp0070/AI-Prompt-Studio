<?php

namespace Tests\Feature\Publish;

use App\Enums\PostLogStatus;
use App\Models\PostLog;
use App\Models\Prompt;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * End-to-end smoke for the Publish Center.
 *
 * The companion PublishCenterTest covers validation + dispatch counts
 * (Bus::fake'd). This test deliberately does NOT fake the bus — it
 * lets PostPromptJob run inline (queue.sync per phpunit.xml) all the
 * way to the PostLog write, with the dry-run gate flipped on so we
 * skip the real Facebook/Instagram/LinkedIn HTTP calls.
 *
 * Was the missing commit 5 from docs/publishing-flow-plan.md §8;
 * landed in Phase 6 commit 6.
 */
class PublishE2ETest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Belt-and-braces: if anything in the job path tries to hit a
        // real social API, fail loudly rather than silently passing.
        Http::preventStrayRequests();

        // The job's handle() short-circuits to a [DRY RUN] PostLog
        // when this is truthy. Mirrors local dev `.env` SOCIAL_POSTING_DRY_RUN=true.
        Config::set('services.social.dry_run', true);
    }

    public function test_publishing_a_prompt_now_writes_one_dry_run_postlog_per_selected_account(): void
    {
        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();
        $facebook = SocialAccount::factory()->for($user)->create(['platform' => 'facebook']);
        $instagram = SocialAccount::factory()->for($user)->create(['platform' => 'instagram']);

        $response = $this->actingAs($user)->post('/publish', [
            'prompt_id' => $prompt->id,
            'account_ids' => [$facebook->id, $instagram->id],
            'schedule_mode' => 'now',
        ]);

        $response->assertRedirect(route('publish.index'));
        $response->assertSessionHas('status');

        // One PostLog per account, both flagged DRY RUN by the
        // job's short-circuit branch.
        $this->assertSame(2, PostLog::count());

        foreach (['facebook', 'instagram'] as $platform) {
            $log = PostLog::where('prompt_id', $prompt->id)
                ->where('platform', $platform)
                ->sole();

            $this->assertSame(PostLogStatus::Success, $log->status);
            $this->assertSame('[DRY RUN]', $log->response);
        }
    }
}
