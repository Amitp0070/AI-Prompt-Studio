<?php

namespace Tests\Feature\Publish;

use App\Jobs\PostPromptJob;
use App\Models\Prompt;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

/**
 * Covers POST /publish — the Publish Center's submission path.
 *
 * The companion GET /publish render is exercised by AdminRoutesSmokeTest.
 */
class PublishCenterTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Prompt $prompt;

    private SocialAccount $facebookAccount;

    private SocialAccount $linkedinAccount;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();

        $this->user = User::factory()->create();
        $this->prompt = Prompt::factory()->for($this->user)->create();
        $this->facebookAccount = SocialAccount::factory()->for($this->user)->create();
        $this->linkedinAccount = SocialAccount::factory()->for($this->user)->linkedin()->create();
    }

    public function test_dispatches_one_job_per_selected_account_when_publishing_now(): void
    {
        $response = $this->actingAs($this->user)->post('/publish', [
            'prompt_id' => $this->prompt->id,
            'account_ids' => [$this->facebookAccount->id, $this->linkedinAccount->id],
            'schedule_mode' => 'now',
        ]);

        $response->assertRedirect(route('publish.index'));
        $response->assertSessionHas('status');

        Bus::assertDispatchedTimes(PostPromptJob::class, 2);
    }

    public function test_only_dispatches_for_explicitly_selected_accounts(): void
    {
        // User has 2 accounts; submit selecting only one.
        $this->actingAs($this->user)->post('/publish', [
            'prompt_id' => $this->prompt->id,
            'account_ids' => [$this->facebookAccount->id],
            'schedule_mode' => 'now',
        ])->assertRedirect();

        Bus::assertDispatchedTimes(PostPromptJob::class, 1);
        Bus::assertDispatched(function (PostPromptJob $job) {
            return $job->account->id === $this->facebookAccount->id;
        });
    }

    public function test_rejects_a_prompt_belonging_to_another_user(): void
    {
        $alice = User::factory()->create();
        $alicesPrompt = Prompt::factory()->for($alice)->create();

        $this->actingAs($this->user)
            ->post('/publish', [
                'prompt_id' => $alicesPrompt->id,
                'account_ids' => [$this->facebookAccount->id],
                'schedule_mode' => 'now',
            ])
            ->assertSessionHasErrors('prompt_id');

        Bus::assertNothingDispatched();
    }

    public function test_rejects_account_ids_belonging_to_another_user(): void
    {
        $alice = User::factory()->create();
        $alicesAccount = SocialAccount::factory()->for($alice)->create();

        $this->actingAs($this->user)
            ->post('/publish', [
                'prompt_id' => $this->prompt->id,
                'account_ids' => [$alicesAccount->id],
                'schedule_mode' => 'now',
            ])
            ->assertSessionHasErrors('account_ids.0');

        Bus::assertNothingDispatched();
    }

    public function test_rejects_empty_account_selection(): void
    {
        $this->actingAs($this->user)
            ->post('/publish', [
                'prompt_id' => $this->prompt->id,
                'account_ids' => [],
                'schedule_mode' => 'now',
            ])
            ->assertSessionHasErrors('account_ids');

        Bus::assertNothingDispatched();
    }

    public function test_later_mode_requires_a_publish_at_in_the_future(): void
    {
        $this->actingAs($this->user)
            ->post('/publish', [
                'prompt_id' => $this->prompt->id,
                'account_ids' => [$this->facebookAccount->id],
                'schedule_mode' => 'later',
                // missing publish_at
            ])
            ->assertSessionHasErrors('publish_at');

        Bus::assertNothingDispatched();
    }

    public function test_later_mode_dispatches_with_a_delay(): void
    {
        $when = Carbon::now()->addHour();

        $this->actingAs($this->user)->post('/publish', [
            'prompt_id' => $this->prompt->id,
            'account_ids' => [$this->facebookAccount->id],
            'schedule_mode' => 'later',
            'publish_at' => $when->toDateTimeString(),
        ])->assertRedirect();

        Bus::assertDispatched(PostPromptJob::class, function (PostPromptJob $job) use ($when) {
            $delay = $job->delay;
            if ($delay instanceof \DateTimeInterface) {
                return abs($delay->getTimestamp() - $when->getTimestamp()) <= 1;
            }

            return false;
        });
    }

    public function test_unauthenticated_publish_is_rejected(): void
    {
        $this->post('/publish', [
            'prompt_id' => $this->prompt->id,
            'account_ids' => [$this->facebookAccount->id],
            'schedule_mode' => 'now',
        ])->assertRedirect(route('login'));

        Bus::assertNothingDispatched();
    }
}
