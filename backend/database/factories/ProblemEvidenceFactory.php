<?php

namespace Database\Factories;

use App\Models\Problem;
use App\Models\ProblemEvidence;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProblemEvidence>
 */
class ProblemEvidenceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'problem_id' => Problem::factory(),
            'user_id' => User::factory(),
            'type' => ProblemEvidence::TYPE_EXPERIENCE,
            'description' => fake()->paragraph(),
            'status' => ProblemEvidence::STATUS_VISIBLE,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ProblemEvidence::STATUS_HIDDEN]);
    }
}
