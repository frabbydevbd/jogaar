<?php

namespace Database\Factories;

use App\Models\Problem;
use App\Models\ProblemChallenge;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProblemChallenge>
 */
class ProblemChallengeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'problem_id' => Problem::factory()->published(),
            'title' => null,
            'title_bn' => null,
            'intro' => null,
            'intro_bn' => null,
            'status' => ProblemChallenge::STATUS_INACTIVE,
            'starts_at' => null,
            'ends_at' => null,
            'sort_order' => 0,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ProblemChallenge::STATUS_ACTIVE]);
    }
}
