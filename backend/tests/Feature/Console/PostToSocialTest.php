<?php

namespace Tests\Feature\Console;

use App\Jobs\PostPromptJob;
use App\Models\Prompt;
use App\Models\Schedule;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class PostToSocialTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatches_one_job_per_active_social_account_when_schedule_matches(): void
    {
        Bus::fake();

        $user = User::factory()->create();
        $prompt = $user->prompts()->create(['title' => 't', 'content' => 'x']);
        $user->socialAccounts()->create(['platform' => 'facebook', 'access_token' => 'a', 'page_id' => '1']);
        $user->socialAccounts()->create(['platform' => 'linkedin', 'access_token' => 'b']);
        $user->schedules()->create([
            'prompt_id' => $prompt->id,
            'post_time' => '09:30:00',
            'is_active' => true,
        ]);

        $this->artisan('post:social', ['--now' => '09:30'])
            ->expectsOutputToContain('Dispatched 2 job(s)')
            ->assertSuccessful();

        Bus::assertDispatchedTimes(PostPromptJob::class, 2);
    }

    public function test_does_not_dispatch_for_inactive_schedules(): void
    {
        Bus::fake();

        $user = User::factory()->create();
        $prompt = $user->prompts()->create(['title' => 't', 'content' => 'x']);
        $user->socialAccounts()->create(['platform' => 'facebook', 'access_token' => 'a', 'page_id' => '1']);
        $user->schedules()->create([
            'prompt_id' => $prompt->id,
            'post_time' => '09:30:00',
            'is_active' => false,
        ]);

        $this->artisan('post:social', ['--now' => '09:30'])->assertSuccessful();

        Bus::assertNotDispatched(PostPromptJob::class);
    }

    public function test_does_not_dispatch_for_non_matching_minute(): void
    {
        Bus::fake();

        $user = User::factory()->create();
        $prompt = $user->prompts()->create(['title' => 't', 'content' => 'x']);
        $user->socialAccounts()->create(['platform' => 'facebook', 'access_token' => 'a', 'page_id' => '1']);
        $user->schedules()->create([
            'prompt_id' => $prompt->id,
            'post_time' => '09:30:00',
            'is_active' => true,
        ]);

        $this->artisan('post:social', ['--now' => '09:31'])
            ->expectsOutputToContain('No schedules due')
            ->assertSuccessful();

        Bus::assertNotDispatched(PostPromptJob::class);
    }

    public function test_only_dispatches_to_schedule_owners_accounts_not_other_users(): void
    {
        Bus::fake();

        // Alice has a schedule for 09:30 and one social account.
        $alice = User::factory()->create();
        $alicePrompt = $alice->prompts()->create(['title' => 'a', 'content' => 'a']);
        $alice->socialAccounts()->create(['platform' => 'facebook', 'access_token' => 'a', 'page_id' => '1']);
        $alice->schedules()->create([
            'prompt_id' => $alicePrompt->id,
            'post_time' => '09:30:00',
            'is_active' => true,
        ]);

        // Bob has accounts too but no schedule firing now.
        $bob = User::factory()->create();
        $bob->socialAccounts()->create(['platform' => 'facebook', 'access_token' => 'b', 'page_id' => '2']);
        $bob->socialAccounts()->create(['platform' => 'linkedin', 'access_token' => 'b2']);

        $this->artisan('post:social', ['--now' => '09:30'])->assertSuccessful();

        // Exactly one job (Alice's facebook account); Bob's two are untouched.
        Bus::assertDispatchedTimes(PostPromptJob::class, 1);
    }
}
