<?php

namespace Tests\Feature\Api;

use App\Models\AiRefinement;
use App\Models\PostLog;
use App\Models\Prompt;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Contract tests for the Phase 4 analytics endpoints + dashboard additions.
 * All figures derive from existing records, scoped to the caller.
 */
class AnalyticsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoints_require_auth(): void
    {
        $this->getJson('/api/v1/analytics/activity')->assertUnauthorized();
        $this->getJson('/api/v1/analytics/content')->assertUnauthorized();
        $this->getJson('/api/v1/analytics/ai')->assertUnauthorized();
        $this->getJson('/api/v1/analytics/scheduling')->assertUnauthorized();
    }

    public function test_dashboard_summary_includes_phase4_stats(): void
    {
        $user = User::factory()->create();
        $published = Prompt::factory()->for($user)->create();
        PostLog::factory()->create(['prompt_id' => $published->id, 'status' => 'success']);
        $scheduledPrompt = Prompt::factory()->for($user)->create();
        Schedule::factory()->for($user)->for($scheduledPrompt)->create(['is_active' => true]);
        Prompt::factory()->for($user)->create(); // draft
        AiRefinement::factory()->for($user)->create(['action' => 'rewrite']);

        Passport::actingAs($user, [], 'api');

        $this->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.stats.published_posts', 1)
            ->assertJsonPath('data.stats.scheduled_posts', 1)
            ->assertJsonPath('data.stats.ai_refinements', 1)
            ->assertJsonPath('data.status_breakdown.draft', 1)
            ->assertJsonPath('data.status_breakdown.scheduled', 1)
            ->assertJsonPath('data.status_breakdown.published', 1);
    }

    public function test_content_insights_counts_and_series(): void
    {
        $user = User::factory()->create();
        Prompt::factory()->for($user)->count(2)->create();

        Passport::actingAs($user, [], 'api');

        $res = $this->getJson('/api/v1/analytics/content')->assertOk();
        $res->assertJsonPath('data.counts.draft', 2);
        $this->assertCount(30, $res->json('data.created_per_day'));
        $this->assertCount(30, $res->json('data.published_per_day'));
        // Today's bucket should reflect the 2 created prompts.
        $today = collect($res->json('data.created_per_day'))->last();
        $this->assertSame(2, $today['count']);
    }

    public function test_ai_usage_aggregates_by_action(): void
    {
        $user = User::factory()->create();
        AiRefinement::factory()->for($user)->count(3)->create(['action' => 'shorter']);
        AiRefinement::factory()->for($user)->create(['action' => 'rewrite']);

        Passport::actingAs($user, [], 'api');

        $this->getJson('/api/v1/analytics/ai')
            ->assertOk()
            ->assertJsonPath('data.total', 4)
            ->assertJsonPath('data.by_action.shorter', 3)
            ->assertJsonPath('data.by_action.rewrite', 1)
            ->assertJsonPath('data.most_used', 'shorter');
    }

    public function test_refine_records_action_and_shows_in_ai_usage(): void
    {
        Config::set('services.gemini.api_key', 'test-key');
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'shorter version']]]]],
            ], 200),
        ]);

        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson("/api/v1/prompts/{$prompt->id}/refine", [
            'instruction' => 'Make it shorter',
            'action' => 'shorter',
        ])->assertOk();

        $this->assertDatabaseHas('ai_refinements', [
            'user_id' => $user->id,
            'prompt_id' => $prompt->id,
            'action' => 'shorter',
        ]);

        $this->getJson('/api/v1/analytics/ai')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.most_used', 'shorter');
    }

    public function test_activity_feed_filters_and_scopes(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $p = Prompt::factory()->for($user)->create();
        PostLog::factory()->create(['prompt_id' => $p->id, 'status' => 'success']);
        Schedule::factory()->for($user)->for($p)->create();
        // Another user's data must not leak.
        Prompt::factory()->for($other)->create();

        Passport::actingAs($user, [], 'api');

        // Unfiltered: at least created + published + scheduled events.
        $all = $this->getJson('/api/v1/analytics/activity')->assertOk()->json('data');
        $categories = collect($all)->pluck('category')->unique()->sort()->values()->all();
        $this->assertEqualsCanonicalizing(['content', 'publishing', 'scheduling'], $categories);

        // Publishing filter narrows to publishing only.
        $pub = $this->getJson('/api/v1/analytics/activity?filter=publishing')->assertOk()->json('data');
        $this->assertNotEmpty($pub);
        $this->assertTrue(collect($pub)->every(fn ($e) => $e['category'] === 'publishing'));
    }

    public function test_scheduling_insights_split_and_next_execution(): void
    {
        $user = User::factory()->create();
        $p = Prompt::factory()->for($user)->create();
        Schedule::factory()->for($user)->for($p)->create(['is_active' => true, 'post_time' => '09:30:00']);
        Schedule::factory()->for($user)->for($p)->create(['is_active' => false]);

        Passport::actingAs($user, [], 'api');

        $res = $this->getJson('/api/v1/analytics/scheduling')->assertOk();
        $res->assertJsonPath('data.active', 1)
            ->assertJsonPath('data.paused', 1)
            ->assertJsonCount(1, 'data.upcoming');
        $this->assertNotNull($res->json('data.next_execution'));
    }
}
