<?php

namespace Database\Factories;

use App\Models\Problem;
use App\Models\ProblemValidation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProblemValidation>
 */
class ProblemValidationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'problem_id' => Problem::factory(),
            'user_id' => User::factory(),
            'signal_type' => ProblemValidation::SIGNAL_HAVE_PROBLEM,
        ];
    }

    public function needSolution(): static
    {
        return $this->state(fn (array $attributes) => ['signal_type' => ProblemValidation::SIGNAL_NEED_SOLUTION]);
    }

    public function willingToPay(?int $expectedBudget = null): static
    {
        return $this->state(fn (array $attributes) => [
            'signal_type' => ProblemValidation::SIGNAL_WILLING_TO_PAY,
            'expected_budget' => $expectedBudget,
        ]);
    }
}
