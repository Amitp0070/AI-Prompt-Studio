<?php

namespace Tests\Feature\Validation;

use App\Http\Requests\StoreSocialAccountRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Exercises the StoreSocialAccountRequest rules directly via the
 * Validator facade. No HTTP layer is involved here -- this is a
 * pure rule-level test. Once the Phase 5 SocialAccountController
 * exists, controller-level tests will cover the request lifecycle.
 */
class SocialAccountValidationTest extends TestCase
{
    private function rules(): array
    {
        return (new StoreSocialAccountRequest)->rules();
    }

    public function test_linkedin_account_requires_author_urn(): void
    {
        $v = Validator::make([
            'platform' => 'linkedin',
            'access_token' => 'long-enough-token-12345',
        ], $this->rules());

        $this->assertTrue($v->fails());
        $this->assertArrayHasKey('author_urn', $v->errors()->toArray());
    }

    public function test_linkedin_account_passes_with_author_urn(): void
    {
        $v = Validator::make([
            'platform' => 'linkedin',
            'access_token' => 'long-enough-token-12345',
            'author_urn' => 'urn:li:person:abc-123',
        ], $this->rules());

        $this->assertFalse($v->fails(), $v->errors()->first());
    }

    public function test_facebook_account_does_not_require_author_urn(): void
    {
        $v = Validator::make([
            'platform' => 'facebook',
            'access_token' => 'long-enough-token-12345',
            'page_id' => '1234567890',
        ], $this->rules());

        $this->assertFalse($v->fails(), $v->errors()->first());
    }

    public function test_unknown_platform_is_rejected(): void
    {
        $v = Validator::make([
            'platform' => 'twitter',
            'access_token' => 'long-enough-token-12345',
        ], $this->rules());

        $this->assertTrue($v->fails());
        $this->assertArrayHasKey('platform', $v->errors()->toArray());
    }

    public function test_short_access_token_rejected(): void
    {
        $v = Validator::make([
            'platform' => 'facebook',
            'access_token' => 'short',
        ], $this->rules());

        $this->assertTrue($v->fails());
        $this->assertArrayHasKey('access_token', $v->errors()->toArray());
    }
}
