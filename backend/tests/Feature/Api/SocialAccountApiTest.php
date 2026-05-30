<?php

namespace Tests\Feature\Api;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Contract tests for the Phase 2 /api/v1/social-accounts JSON API.
 * Mirrors V1ApiTest conventions (Passport::actingAs, { ok, data } envelope,
 * cross-user ownership rejection).
 */
class SocialAccountApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/social-accounts')->assertUnauthorized();
    }

    public function test_index_lists_only_callers_accounts_without_token(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        SocialAccount::factory()->for($alice)->count(2)->create();
        SocialAccount::factory()->for($bob)->count(3)->create();

        Passport::actingAs($alice, [], 'api');

        $response = $this->getJson('/api/v1/social-accounts')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.has_token', true);

        // The secret token must never be serialised back to the client.
        $this->assertStringNotContainsString('access_token', $response->getContent());
    }

    public function test_store_creates_account_for_caller(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson('/api/v1/social-accounts', [
            'platform' => 'facebook',
            'access_token' => 'a-valid-token-value',
            'page_id' => '1234567890',
        ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.platform', 'facebook')
            ->assertJsonPath('data.has_token', true);

        $this->assertSame(1, $user->fresh()->socialAccounts()->count());
    }

    public function test_store_requires_author_urn_for_linkedin(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson('/api/v1/social-accounts', [
            'platform' => 'linkedin',
            'access_token' => 'a-valid-token-value',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['author_urn']);
    }

    public function test_store_rejects_unsupported_platform(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson('/api/v1/social-accounts', [
            'platform' => 'twitter',
            'access_token' => 'a-valid-token-value',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['platform']);
    }

    public function test_update_changes_owned_account(): void
    {
        $user = User::factory()->create();
        $account = SocialAccount::factory()->for($user)->create(['page_id' => 'old']);
        Passport::actingAs($user, [], 'api');

        $this->putJson("/api/v1/social-accounts/{$account->id}", ['page_id' => 'new'])
            ->assertOk()
            ->assertJsonPath('data.page_id', 'new');

        $this->assertSame('new', $account->fresh()->page_id);
    }

    public function test_update_rejects_other_users_account(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $bobsAccount = SocialAccount::factory()->for($bob)->create();

        Passport::actingAs($alice, [], 'api');

        $this->putJson("/api/v1/social-accounts/{$bobsAccount->id}", ['page_id' => 'hijack'])
            ->assertForbidden();
    }

    public function test_destroy_removes_owned_account(): void
    {
        $user = User::factory()->create();
        $account = SocialAccount::factory()->for($user)->create();
        Passport::actingAs($user, [], 'api');

        $this->deleteJson("/api/v1/social-accounts/{$account->id}")
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('social_accounts', ['id' => $account->id]);
    }

    public function test_destroy_rejects_other_users_account(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $bobsAccount = SocialAccount::factory()->for($bob)->create();

        Passport::actingAs($alice, [], 'api');

        $this->deleteJson("/api/v1/social-accounts/{$bobsAccount->id}")->assertForbidden();
        $this->assertDatabaseHas('social_accounts', ['id' => $bobsAccount->id]);
    }
}
