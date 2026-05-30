<?php

namespace Tests\Feature\Api;

use App\Models\Prompt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Contract tests for the Next.js-facing /api/v1 JSON API. Protected
 * routes are exercised with Passport::actingAs (token minting itself
 * is verified manually via curl, since signed personal-access tokens
 * need OAuth keys + a personal client that the :memory: test DB lacks).
 */
class V1ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_validates_input(): void
    {
        $this->postJson('/api/v1/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_login_rejects_bad_credentials(): void
    {
        User::factory()->create(['email' => 'a@b.com']);

        $this->postJson('/api/v1/login', [
            'email' => 'a@b.com',
            'password' => 'wrong-password',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/user')->assertUnauthorized();
        $this->getJson('/api/v1/dashboard/summary')->assertUnauthorized();
        $this->getJson('/api/v1/prompts')->assertUnauthorized();
    }

    public function test_user_endpoint_returns_authenticated_user(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $this->getJson('/api/v1/user')
            ->assertOk()
            ->assertJson(['ok' => true, 'data' => ['id' => $user->id, 'email' => $user->email]]);
    }

    public function test_dashboard_summary_returns_scoped_counts(): void
    {
        $user = User::factory()->create();
        Prompt::factory()->for($user)->count(3)->create();
        Passport::actingAs($user, [], 'api');

        $this->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.stats.prompts', 3)
            ->assertJsonCount(3, 'data.recent_prompts');
    }

    public function test_prompts_index_lists_only_callers_prompts(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        Prompt::factory()->for($alice)->count(2)->create();
        Prompt::factory()->for($bob)->count(5)->create();

        Passport::actingAs($alice, [], 'api');

        $this->getJson('/api/v1/prompts')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_prompt_store_generates_and_persists(): void
    {
        Config::set('services.gemini.api_key', 'test-key');
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'generated body']]]],
                ],
            ], 200),
        ]);

        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson('/api/v1/prompts', ['topic' => 'morning motivation'])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.content', 'generated body');

        $this->assertSame(1, $user->fresh()->prompts()->count());
    }

    public function test_prompt_show_rejects_other_users_prompt(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $bobsPrompt = Prompt::factory()->for($bob)->create();

        Passport::actingAs($alice, [], 'api');

        $this->getJson("/api/v1/prompts/{$bobsPrompt->id}")->assertForbidden();
    }

    public function test_prompt_destroy_removes_owned_prompt(): void
    {
        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();

        Passport::actingAs($user, [], 'api');

        $this->deleteJson("/api/v1/prompts/{$prompt->id}")
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('prompts', ['id' => $prompt->id]);
    }

    public function test_profile_update_changes_name(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);
        Passport::actingAs($user, [], 'api');

        $this->putJson('/api/v1/profile', ['name' => 'New Name'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name');

        $this->assertSame('New Name', $user->fresh()->name);
    }
}
