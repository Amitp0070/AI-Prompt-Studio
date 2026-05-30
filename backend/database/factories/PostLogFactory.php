<?php

namespace Database\Factories;

use App\Enums\PostLogStatus;
use App\Models\PostLog;
use App\Models\Prompt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostLog>
 */
class PostLogFactory extends Factory
{
    protected $model = PostLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'prompt_id' => Prompt::factory(),
            'platform' => 'facebook',
            'response' => fake()->sentence(),
            'status' => PostLogStatus::Success,
        ];
    }

    public function failed(): static
    {
        return $this->state(fn () => ['status' => PostLogStatus::Failed]);
    }
}
