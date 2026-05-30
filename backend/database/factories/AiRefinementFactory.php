<?php

namespace Database\Factories;

use App\Models\AiRefinement;
use App\Models\Prompt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiRefinement>
 */
class AiRefinementFactory extends Factory
{
    protected $model = AiRefinement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'prompt_id' => Prompt::factory(),
            'action' => fake()->randomElement([
                'rewrite', 'professional', 'casual', 'shorter', 'longer', 'improve', 'grammar', 'custom',
            ]),
        ];
    }
}
