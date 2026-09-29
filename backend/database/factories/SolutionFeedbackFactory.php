<?php

namespace Database\Factories;

use App\Models\Solution;
use App\Models\SolutionFeedback;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SolutionFeedback>
 */
class SolutionFeedbackFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'solution_id' => Solution::factory()->published(),
            'user_id' => User::factory(),
            'feedback_text' => fake()->paragraph(),
            'status' => SolutionFeedback::STATUS_VISIBLE,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => ['status' => SolutionFeedback::STATUS_HIDDEN]);
    }
}
