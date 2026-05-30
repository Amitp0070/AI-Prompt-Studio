<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5 — the public /health monitoring endpoint.
 */
class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_is_public_and_reports_healthy(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'healthy')
            ->assertJsonPath('checks.database.ok', true)
            ->assertJsonPath('checks.queue.ok', true)
            ->assertJsonStructure([
                'ok',
                'status',
                'checks' => [
                    'application' => ['ok'],
                    'database' => ['ok'],
                    'queue' => ['ok'],
                ],
                'timestamp',
            ]);
    }

    public function test_health_endpoint_exposes_no_secrets(): void
    {
        $body = $this->getJson('/health')->getContent();

        $this->assertStringNotContainsStringIgnoringCase('password', $body);
        $this->assertStringNotContainsStringIgnoringCase('api_key', $body);
        $this->assertStringNotContainsStringIgnoringCase('access_token', $body);
    }
}
