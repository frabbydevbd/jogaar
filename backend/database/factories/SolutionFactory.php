<?php

namespace Database\Factories;

use App\Models\Problem;
use App\Models\Solution;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Solution>
 */
class SolutionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = ucfirst(fake()->unique()->sentence(4));

        return [
            'problem_id' => Problem::factory()->published(),
            'user_id' => User::factory(),
            'title' => $title,
            'title_bn' => $title,
            'slug' => Str::slug($title),
            'description' => fake()->paragraph(),
            'description_bn' => fake()->paragraph(),
            'status' => Solution::STATUS_DRAFT,
        ];
    }

    public function pendingReview(): static
    {
        return $this->state(fn (array $attributes) => ['status' => Solution::STATUS_PENDING_REVIEW]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Solution::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => ['status' => Solution::STATUS_REJECTED]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Solution::STATUS_ARCHIVED,
            'published_at' => now(),
        ]);
    }
}
