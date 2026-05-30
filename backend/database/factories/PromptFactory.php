<?php

namespace Database\Factories;

use App\Enums\PromptStatus;
use App\Models\Prompt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prompt>
 */
class PromptFactory extends Factory
{
    protected $model = Prompt::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'content' => fake()->paragraph(),
            'image_url' => null,
            'status' => PromptStatus::Pending,
        ];
    }

    public function posted(): static
    {
        return $this->state(fn () => ['status' => PromptStatus::Posted]);
    }
}
