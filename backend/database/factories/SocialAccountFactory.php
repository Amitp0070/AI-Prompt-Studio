<?php

namespace Database\Factories;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SocialAccount>
 */
class SocialAccountFactory extends Factory
{
    protected $model = SocialAccount::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'platform' => 'facebook',
            'access_token' => 'test_token_'.Str::random(40),
            'page_id' => fake()->numerify('##########'),
        ];
    }

    public function instagram(): static
    {
        return $this->state(fn () => ['platform' => 'instagram']);
    }

    public function linkedin(): static
    {
        return $this->state(fn () => ['platform' => 'linkedin']);
    }
}
