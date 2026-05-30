<?php

namespace Tests\Feature\Api;

use App\Jobs\PostPromptJob;
use App\Models\Prompt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeneratePromptTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/generate';

    private const GEMINI_HOST = 'generativelanguage.googleapis.com';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Force a non-empty API key so GeminiService doesn't short-circuit
        // on the missing-key branch. The real network call is faked below.
        Config::set('services.gemini.api_key', 'test-key');

        // Catch outbound HTTP that isn't explicitly faked so tests fail
        // loudly rather than hitting the real Gemini endpoint.
        Http::preventStrayRequests();

        // Generation no longer auto-publishes (Publish Center handles
        // publishing as a separate step). Bus::fake() lets us assert
        // that nothing is dispatched on generation.
        Bus::fake();

        // Each test acts as a freshly created user; auth-required cases
        // override this by NOT calling actingAs() before posting.
        $this->user = User::factory()->create();
    }

    public function test_unauthenticated_request_returns_401_for_json_callers(): void
    {
        $response = $this->postJson(self::ENDPOINT, ['topic' => 'morning motivation']);

        $response->assertUnauthorized();
        $this->assertDatabaseCount('prompts', 0);
    }

    public function test_generates_prompt_and_returns_201_envelope_for_authenticated_user(): void
    {
        Http::fake([
            self::GEMINI_HOST.'/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Generated body about morning motivation.']]]],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->user, 'api')
            ->postJson(self::ENDPOINT, ['topic' => 'morning motivation']);

        $response->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.title', 'morning motivation')
            ->assertJsonPath('data.content', 'Generated body about morning motivation.')
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseCount('prompts', 1);
        $prompt = Prompt::first();
        $this->assertSame('Generated body about morning motivation.', $prompt->content);
        $this->assertSame($this->user->id, $prompt->user_id);

        // Locks in the new behaviour: /api/generate persists only.
        // Publishing is handled separately via POST /publish.
        Bus::assertNotDispatched(PostPromptJob::class);
    }

    public function test_missing_topic_returns_422(): void
    {
        $response = $this->actingAs($this->user, 'api')
            ->postJson(self::ENDPOINT, []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['topic']);

        $this->assertDatabaseCount('prompts', 0);
    }

    public function test_short_topic_returns_422(): void
    {
        $response = $this->actingAs($this->user, 'api')
            ->postJson(self::ENDPOINT, ['topic' => 'ai']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['topic']);

        $this->assertDatabaseCount('prompts', 0);
    }

    public function test_too_long_topic_returns_422(): void
    {
        $response = $this->actingAs($this->user, 'api')
            ->postJson(self::ENDPOINT, ['topic' => str_repeat('a', 201)]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['topic']);

        $this->assertDatabaseCount('prompts', 0);
    }

    public function test_gemini_http_failure_returns_502_envelope_and_no_prompt_persisted(): void
    {
        Http::fake([
            self::GEMINI_HOST.'/*' => Http::response(['error' => 'upstream meltdown'], 500),
        ]);

        $response = $this->actingAs($this->user, 'api')
            ->postJson(self::ENDPOINT, ['topic' => 'morning motivation']);

        $response->assertStatus(502)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.code', 'gemini_http_error');

        $this->assertDatabaseCount('prompts', 0);
    }

    public function test_gemini_malformed_response_returns_502(): void
    {
        Http::fake([
            self::GEMINI_HOST.'/*' => Http::response(['candidates' => []], 200),
        ]);

        $response = $this->actingAs($this->user, 'api')
            ->postJson(self::ENDPOINT, ['topic' => 'morning motivation']);

        $response->assertStatus(502)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.code', 'gemini_malformed_response');

        $this->assertDatabaseCount('prompts', 0);
    }

    public function test_missing_api_key_returns_502(): void
    {
        Config::set('services.gemini.api_key', '');

        $response = $this->actingAs($this->user, 'api')
            ->postJson(self::ENDPOINT, ['topic' => 'morning motivation']);

        $response->assertStatus(502)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.code', 'gemini_missing_key');

        $this->assertDatabaseCount('prompts', 0);
    }

    public function test_accepts_personal_access_bearer_token(): void
    {
        // Seed a personal access client so $user->createToken(...) can mint
        // a token without "Personal access client not found" blowing up
        // under RefreshDatabase. Equivalent to running `php artisan
        // passport:client --personal` once per test run.
        \Artisan::call('passport:client', [
            '--personal' => true,
            '--name' => 'Test Personal Access Client',
            '--no-interaction' => true,
        ]);

        Http::fake([
            self::GEMINI_HOST.'/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Bearer-flow generated body.']]]],
                ],
            ], 200),
        ]);

        $token = $this->user->createToken('phase-6-bearer-test')->accessToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ])->postJson(self::ENDPOINT, ['topic' => 'morning motivation']);

        $response->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.content', 'Bearer-flow generated body.');

        $this->assertDatabaseCount('prompts', 1);
        $this->assertSame($this->user->id, Prompt::first()->user_id);
    }
}
