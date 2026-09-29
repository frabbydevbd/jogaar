<?php

namespace Database\Factories;

use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProblemBuilder>
 */
class ProblemBuilderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'problem_id' => Problem::factory(),
            'user_id' => User::factory(),
        ];
    }
}
