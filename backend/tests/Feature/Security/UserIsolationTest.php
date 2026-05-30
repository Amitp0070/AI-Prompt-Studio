<?php

namespace Tests\Feature\Security;

use App\Models\Prompt;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Asserts that owned data (Prompts, SocialAccounts, Schedules) is
 * not visible across users. Phase 2 only enforces this at the
 * Eloquent-relationship level; the future admin UI in Phase 5
 * will inherit this guarantee by querying via $request->user()->
 * <relation>().
 */
class UserIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_prompts_are_not_visible_across_users(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        Prompt::factory()->for($alice)->count(3)->create();
        Prompt::factory()->for($bob)->count(2)->create();

        $this->assertSame(3, $alice->fresh()->prompts()->count());
        $this->assertSame(2, $bob->fresh()->prompts()->count());

        $bobsPromptIds = $bob->prompts()->pluck('id')->all();
        $alicesPromptIds = $alice->prompts()->pluck('id')->all();
        $this->assertEmpty(
            array_intersect($alicesPromptIds, $bobsPromptIds),
            'Alice and Bob share no prompt IDs.'
        );
    }

    public function test_social_accounts_are_not_visible_across_users(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        SocialAccount::factory()->for($alice)->create();
        SocialAccount::factory()->for($bob)->create();
        SocialAccount::factory()->for($bob)->instagram()->create();

        $this->assertSame(1, $alice->fresh()->socialAccounts()->count());
        $this->assertSame(2, $bob->fresh()->socialAccounts()->count());
    }

    public function test_api_generate_persists_prompt_under_caller_only(): void
    {
        Config::set('services.gemini.api_key', 'test-key');
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Alice-only content']]]],
                ],
            ], 200),
        ]);

        $alice = User::factory()->create();
        $bob = User::factory()->create();

        // Phase 6: /api/generate now uses the 'api' (Passport) guard.
        // actingAs() under the default web guard would return 401.
        $this->actingAs($alice, 'api')
            ->postJson('/api/generate', ['topic' => 'alice topic'])
            ->assertCreated();

        $this->assertSame(1, $alice->fresh()->prompts()->count());
        $this->assertSame(0, $bob->fresh()->prompts()->count());
    }

}
