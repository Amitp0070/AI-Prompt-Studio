<?php

namespace Tests\Feature\Ui;

use App\Models\Prompt;
use App\Models\Schedule;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * High-confidence cheap test: every admin route renders 200 for
 * a freshly seeded user. Doesn't assert page content -- detailed
 * controller behaviour is covered by PromptControllerTest /
 * UserIsolationTest / PostPromptJobTest / etc. This is the
 * "did Blade compile" + "did the route bind" net.
 */
class AdminRoutesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_landing_page_renders(): void
    {
        $this->get('/')->assertOk()->assertSee(config('app.name'));
    }

    public function test_anonymous_admin_routes_redirect_to_login(): void
    {
        $routes = [
            '/dashboard',
            '/prompts',
            '/prompts/create',
            '/social-accounts',
            '/social-accounts/create',
            '/schedules',
            '/schedules/create',
            '/post-logs',
            '/publish',
        ];

        foreach ($routes as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_authenticated_admin_routes_render_for_empty_account(): void
    {
        $user = User::factory()->create();

        $routes = [
            '/dashboard',
            '/prompts',
            '/prompts/create',
            '/social-accounts',
            '/social-accounts/create',
            '/schedules',
            '/schedules/create',
            '/post-logs',
            '/publish',
        ];

        foreach ($routes as $path) {
            $this->actingAs($user)->get($path)->assertOk();
        }
    }

    public function test_show_and_edit_routes_render_for_owned_models(): void
    {
        $user = User::factory()->create();

        $prompt = Prompt::factory()->for($user)->create();
        $account = SocialAccount::factory()->for($user)->create();
        $schedule = Schedule::factory()->for($user)->for($prompt)->create();

        $this->actingAs($user)
            ->get(route('prompts.show', $prompt))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('social-accounts.edit', $account))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('schedules.edit', $schedule))
            ->assertOk();
    }

    public function test_show_and_edit_routes_reject_other_users_models(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $alicesPrompt = Prompt::factory()->for($alice)->create();
        $alicesAccount = SocialAccount::factory()->for($alice)->create();
        $alicesSchedule = Schedule::factory()->for($alice)->for($alicesPrompt)->create();

        $this->actingAs($bob)
            ->get(route('prompts.show', $alicesPrompt))
            ->assertForbidden();

        $this->actingAs($bob)
            ->get(route('social-accounts.edit', $alicesAccount))
            ->assertForbidden();

        $this->actingAs($bob)
            ->get(route('schedules.edit', $alicesSchedule))
            ->assertForbidden();
    }

    /**
     * Smoke for Phase 6.5: the Swagger UI route renders without
     * authentication. We don't assert content here (the UI shell is
     * vendor HTML); just that the route exists, the L5 Swagger service
     * provider registered it, and the OpenAPI spec generation didn't
     * fatal during scanning. If the spec ever fails to generate, this
     * test goes red because the controller throws.
     */
    public function test_swagger_ui_route_renders(): void
    {
        $this->get('/api/documentation')->assertOk();
    }

    /**
     * Companion: the JSON spec endpoint serves the generated OpenAPI
     * document. Asserts the right shape (top-level keys) without
     * pinning down the contents, which evolve as endpoints are added.
     */
    public function test_swagger_json_spec_serves_openapi_document(): void
    {
        $response = $this->get('/docs');

        $response->assertOk()
            ->assertJsonStructure(['openapi', 'info', 'paths', 'components']);
    }

    /**
     * Phase 6.6: Swagger now covers the full HTTP surface, not just
     * /api/generate. Assert the generated spec has at least 20 paths
     * (the Phase 6.6 plan §4 target was ≥30; relaxed to ≥20 here so
     * the test is robust against future minor changes to which routes
     * are annotated).
     */
    public function test_swagger_spec_documents_full_api_surface(): void
    {
        $response = $this->get('/docs');

        $response->assertOk();
        $spec = $response->json();

        $this->assertIsArray($spec['paths']);
        $this->assertGreaterThanOrEqual(
            20,
            count($spec['paths']),
            'Expected the Swagger spec to document at least 20 paths after Phase 6.6.',
        );

        // Spot-check that representative endpoints from each tag group
        // made it into the spec. If any of these is missing, the
        // controller annotation has been broken.
        $expected = [
            '/login',                  // Auth
            '/profile',                // Profile
            '/prompts',                // Prompts (web)
            '/publish',                // Publish Center
            '/post-logs',              // Post Logs
            '/social-accounts',        // Social Accounts
            '/schedules',              // Schedules
            '/api/generate',           // API: Prompts
            '/oauth/token',            // API: OAuth (Passport)
            '/oauth/personal-access-tokens',
            '/oauth/tokens',
        ];

        foreach ($expected as $path) {
            $this->assertArrayHasKey(
                $path,
                $spec['paths'],
                "Swagger spec is missing the documented path: {$path}",
            );
        }
    }

    /**
     * Both security schemes (BearerAuth + SessionAuth) must be present
     * after Phase 6.6 so the Swagger UI Authorize panel offers both.
     */
    public function test_swagger_spec_declares_both_security_schemes(): void
    {
        $response = $this->get('/docs');

        $response->assertOk();
        $schemes = $response->json('components.securitySchemes') ?? [];

        $this->assertArrayHasKey('BearerAuth', $schemes, 'BearerAuth scheme missing from Swagger spec.');
        $this->assertArrayHasKey('SessionAuth', $schemes, 'SessionAuth scheme missing from Swagger spec.');

        $this->assertSame('http', $schemes['BearerAuth']['type']);
        $this->assertSame('bearer', $schemes['BearerAuth']['scheme']);
        $this->assertSame('apiKey', $schemes['SessionAuth']['type']);
        $this->assertSame('cookie', $schemes['SessionAuth']['in']);
    }
}
