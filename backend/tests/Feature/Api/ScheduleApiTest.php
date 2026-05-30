<?php

namespace Tests\Feature\Api;

use App\Models\Prompt;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Contract tests for the Phase 2 /api/v1/schedules JSON API. Same
 * recurring-daily model + validation as the web ScheduleController.
 */
class ScheduleApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_callers_schedules_with_prompt(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $alicePrompt = Prompt::factory()->for($alice)->create(['title' => 'Alice post']);
        Schedule::factory()->for($alice)->for($alicePrompt)->count(2)->create();
        Schedule::factory()->for($bob)->for(Prompt::factory()->for($bob))->count(3)->create();

        Passport::actingAs($alice, [], 'api');

        $this->getJson('/api/v1/schedules')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.prompt.title', 'Alice post');
    }

    public function test_store_creates_schedule_and_normalises_time(): void
    {
        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson('/api/v1/schedules', [
            'prompt_id' => $prompt->id,
            'post_time' => '09:30',
            'is_active' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.post_time', '09:30')
            ->assertJsonPath('data.is_active', true);

        $this->assertSame(1, $user->fresh()->schedules()->count());
    }

    public function test_store_rejects_bad_time_format(): void
    {
        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson('/api/v1/schedules', [
            'prompt_id' => $prompt->id,
            'post_time' => '9am',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['post_time']);
    }

    public function test_store_rejects_other_users_prompt(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $bobsPrompt = Prompt::factory()->for($bob)->create();

        Passport::actingAs($alice, [], 'api');

        $this->postJson('/api/v1/schedules', [
            'prompt_id' => $bobsPrompt->id,
            'post_time' => '09:30',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['prompt_id']);
    }

    public function test_update_toggles_active_state(): void
    {
        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();
        $schedule = Schedule::factory()->for($user)->for($prompt)->create(['is_active' => true]);

        Passport::actingAs($user, [], 'api');

        $this->putJson("/api/v1/schedules/{$schedule->id}", [
            'prompt_id' => $prompt->id,
            'post_time' => '14:00',
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.post_time', '14:00');

        $this->assertFalse($schedule->fresh()->is_active);
    }

    public function test_update_rejects_other_users_schedule(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $bobsPrompt = Prompt::factory()->for($bob)->create();
        $bobsSchedule = Schedule::factory()->for($bob)->for($bobsPrompt)->create();

        Passport::actingAs($alice, [], 'api');

        $this->putJson("/api/v1/schedules/{$bobsSchedule->id}", [
            'prompt_id' => $bobsPrompt->id,
            'post_time' => '14:00',
        ])->assertForbidden();
    }

    public function test_destroy_removes_owned_schedule(): void
    {
        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();
        $schedule = Schedule::factory()->for($user)->for($prompt)->create();

        Passport::actingAs($user, [], 'api');

        $this->deleteJson("/api/v1/schedules/{$schedule->id}")
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('schedules', ['id' => $schedule->id]);
    }
}
