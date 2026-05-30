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
 * Contract tests for the Phase 3 content-editing endpoints:
 * PUT /prompts/{id}, POST /prompts/{id}/duplicate, POST /prompts/{id}/refine.
 * Gemini is faked (no real network), mirroring V1ApiTest.
 */
class ContentEditingApiTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGemini(string $text = 'revised content'): void
    {
        Config::set('services.gemini.api_key', 'test-key');
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => $text]]]],
                ],
            ], 200),
        ]);
    }

    public function test_update_edits_owned_prompt(): void
    {
        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create(['title' => 'Old', 'content' => 'Old body']);
        Passport::actingAs($user, [], 'api');

        $this->putJson("/api/v1/prompts/{$prompt->id}", [
            'title' => 'New title',
            'content' => 'New body',
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'New title')
            ->assertJsonPath('data.content', 'New body');

        $this->assertSame('New body', $prompt->fresh()->content);
    }

    public function test_update_rejects_other_users_prompt(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $bobsPrompt = Prompt::factory()->for($bob)->create();

        Passport::actingAs($alice, [], 'api');

        $this->putJson("/api/v1/prompts/{$bobsPrompt->id}", ['content' => 'hijack'])
            ->assertForbidden();
    }

    public function test_duplicate_creates_a_new_draft_copy(): void
    {
        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create([
            'title' => 'Launch',
            'content' => 'Body to copy',
            'status' => 'posted',
        ]);
        Passport::actingAs($user, [], 'api');

        $this->postJson("/api/v1/prompts/{$prompt->id}/duplicate")
            ->assertCreated()
            ->assertJsonPath('data.title', 'Launch (copy)')
            ->assertJsonPath('data.content', 'Body to copy')
            ->assertJsonPath('data.status', 'pending');

        $this->assertSame(2, $user->fresh()->prompts()->count());
    }

    public function test_refine_returns_revised_content_without_persisting(): void
    {
        $this->fakeGemini('A shorter, punchier version.');

        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create(['content' => 'A long original body.']);
        Passport::actingAs($user, [], 'api');

        $this->postJson("/api/v1/prompts/{$prompt->id}/refine", [
            'instruction' => 'Make it shorter',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.content', 'A shorter, punchier version.');

        // refine is preview-only: the stored content is unchanged.
        $this->assertSame('A long original body.', $prompt->fresh()->content);
    }

    public function test_refine_validates_instruction(): void
    {
        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson("/api/v1/prompts/{$prompt->id}/refine", ['instruction' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['instruction']);
    }

    public function test_refine_rejects_other_users_prompt(): void
    {
        $this->fakeGemini();

        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $bobsPrompt = Prompt::factory()->for($bob)->create();

        Passport::actingAs($alice, [], 'api');

        $this->postJson("/api/v1/prompts/{$bobsPrompt->id}/refine", [
            'instruction' => 'Make it shorter',
        ])->assertForbidden();
    }

    public function test_refine_surfaces_gemini_failure_as_502(): void
    {
        Config::set('services.gemini.api_key', 'test-key');
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response('upstream error', 500),
        ]);

        $user = User::factory()->create();
        $prompt = Prompt::factory()->for($user)->create();
        Passport::actingAs($user, [], 'api');

        $this->postJson("/api/v1/prompts/{$prompt->id}/refine", [
            'instruction' => 'Improve this',
        ])
            ->assertStatus(502)
            ->assertJsonPath('ok', false);
    }
}
