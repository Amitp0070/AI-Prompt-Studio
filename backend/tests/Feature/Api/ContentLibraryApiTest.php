<?php

namespace Tests\Feature\Api;

use App\Models\PostLog;
use App\Models\Prompt;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Contract tests for the Phase 3 Content Library params on GET /prompts
 * (search / status / sort) and the derived content_status field.
 */
class ContentLibraryApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Prompt $draft;
    private Prompt $scheduled;
    private Prompt $published;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();

        // Draft: no schedule, no success log.
        $this->draft = Prompt::factory()->for($this->user)->create(['title' => 'Draft idea']);

        // Scheduled: has an active schedule.
        $this->scheduled = Prompt::factory()->for($this->user)->create(['title' => 'Scheduled idea']);
        Schedule::factory()->for($this->user)->for($this->scheduled)->create(['is_active' => true]);

        // Published: has a success log, no active schedule.
        $this->published = Prompt::factory()->for($this->user)->create(['title' => 'Published idea']);
        PostLog::factory()->create(['prompt_id' => $this->published->id, 'status' => 'success']);

        Passport::actingAs($this->user, [], 'api');
    }

    public function test_index_default_returns_all_with_content_status(): void
    {
        $res = $this->getJson('/api/v1/prompts')->assertOk();
        $res->assertJsonPath('meta.total', 3);

        $statuses = collect($res->json('data'))->pluck('content_status')->sort()->values()->all();
        $this->assertSame(['draft', 'published', 'scheduled'], $statuses);
    }

    public function test_status_draft_filter(): void
    {
        $this->getJson('/api/v1/prompts?status=draft')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->draft->id)
            ->assertJsonPath('data.0.content_status', 'draft');
    }

    public function test_status_scheduled_filter(): void
    {
        $this->getJson('/api/v1/prompts?status=scheduled')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->scheduled->id)
            ->assertJsonPath('data.0.content_status', 'scheduled');
    }

    public function test_status_published_filter(): void
    {
        $this->getJson('/api/v1/prompts?status=published')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->published->id)
            ->assertJsonPath('data.0.content_status', 'published');
    }

    public function test_search_filters_by_title(): void
    {
        $this->getJson('/api/v1/prompts?search=Scheduled')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->scheduled->id);
    }

    public function test_sort_oldest_returns_oldest_first(): void
    {
        $res = $this->getJson('/api/v1/prompts?sort=oldest')->assertOk();
        $this->assertSame($this->draft->id, $res->json('data.0.id'));
    }
}
