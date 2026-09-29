<?php

namespace Database\Factories;

use App\Models\Solution;
use App\Models\SolutionSignal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SolutionSignal>
 */
class SolutionSignalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'solution_id' => Solution::factory()->published(),
            'user_id' => User::factory(),
            'signal_type' => SolutionSignal::SIGNAL_INTERESTED,
        ];
    }

    public function interested(): static
    {
        return $this->state(fn (array $attributes) => ['signal_type' => SolutionSignal::SIGNAL_INTERESTED]);
    }

    public function wouldUse(): static
    {
        return $this->state(fn (array $attributes) => ['signal_type' => SolutionSignal::SIGNAL_WOULD_USE]);
    }

    public function used(): static
    {
        return $this->state(fn (array $attributes) => ['signal_type' => SolutionSignal::SIGNAL_USED]);
    }

    public function wouldPay(): static
    {
        return $this->state(fn (array $attributes) => [
            'signal_type' => SolutionSignal::SIGNAL_WOULD_PAY,
            'expected_price' => fake()->numberBetween(100, 5000),
        ]);
    }
}
