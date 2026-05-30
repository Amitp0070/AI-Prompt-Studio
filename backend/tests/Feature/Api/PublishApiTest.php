<?php

namespace Tests\Feature\Api;

use App\Jobs\PostPromptJob;
use App\Models\PostLog;
use App\Models\Prompt;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Contract tests for the Phase 2 /api/v1/publish + /api/v1/post-logs
 * JSON endpoints. Reuses PublishPromptRequest + SocialPostService, so
 * these focus on the JSON envelope, dispatch count, and ownership.
 */
class PublishApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_publish_now_dispatches_one_job_per_account(): void
    {
        Bus::fake();

        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();
        $fb = SocialAccount::factory()->for($user)->create();
        $li = SocialAccount::factory()->for($user)->linkedin()->create();

        Passport::actingAs($user, [], 'api');

        $this->postJson('/api/v1/publish', [
            'prompt_id' => $prompt->id,
            'account_ids' => [$fb->id, $li->id],
            'schedule_mode' => 'now',
        ])
            ->assertStatus(202)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.dispatched', 2)
            ->assertJsonPath('data.scheduled', false);

        Bus::assertDispatchedTimes(PostPromptJob::class, 2);
    }

    public function test_publish_requires_at_least_one_account(): void
    {
        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson('/api/v1/publish', [
            'prompt_id' => $prompt->id,
            'account_ids' => [],
            'schedule_mode' => 'now',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['account_ids']);
    }

    public function test_publish_rejects_other_users_account(): void
    {
        Bus::fake();

        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $prompt = Prompt::factory()->for($alice)->create();
        $bobsAccount = SocialAccount::factory()->for($bob)->create();

        Passport::actingAs($alice, [], 'api');

        $this->postJson('/api/v1/publish', [
            'prompt_id' => $prompt->id,
            'account_ids' => [$bobsAccount->id],
            'schedule_mode' => 'now',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['account_ids.0']);

        Bus::assertNotDispatched(PostPromptJob::class);
    }

    public function test_schedule_later_requires_future_publish_at(): void
    {
        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();
        $account = SocialAccount::factory()->for($user)->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson('/api/v1/publish', [
            'prompt_id' => $prompt->id,
            'account_ids' => [$account->id],
            'schedule_mode' => 'later',
            // missing publish_at
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['publish_at']);
    }

    public function test_post_logs_index_lists_only_callers_logs(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $alicePrompt = Prompt::factory()->for($alice)->create();
        $bobPrompt = Prompt::factory()->for($bob)->create();

        PostLog::factory()->count(2)->create(['prompt_id' => $alicePrompt->id]);
        PostLog::factory()->count(3)->create(['prompt_id' => $bobPrompt->id]);

        Passport::actingAs($alice, [], 'api');

        $this->getJson('/api/v1/post-logs')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_post_logs_filters_by_status(): void
    {
        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();

        PostLog::factory()->create(['prompt_id' => $prompt->id, 'status' => 'success']);
        PostLog::factory()->create(['prompt_id' => $prompt->id, 'status' => 'failed']);

        Passport::actingAs($user, [], 'api');

        $this->getJson('/api/v1/post-logs?status=failed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'failed');
    }
}
