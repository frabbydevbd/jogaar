<?php

namespace Database\Factories;

use App\Models\Problem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Problem>
 */
class ProblemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'raw_submission' => fake()->paragraph(),
            'status' => Problem::STATUS_DRAFT,
        ];
    }

    public function pendingReview(): static
    {
        return $this->state(fn (array $attributes) => ['status' => Problem::STATUS_PENDING_REVIEW]);
    }

    public function published(): static
    {
        return $this->state(function (array $attributes) {
            $title = ucfirst(fake()->unique()->sentence(4));

            return [
                'status' => Problem::STATUS_PUBLISHED,
                'title' => $title,
                'title_bn' => $title,
                'slug' => Str::slug($title),
                'description' => fake()->paragraph(),
                'description_bn' => fake()->paragraph(),
                'published_at' => now(),
            ];
        });
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Problem::STATUS_REJECTED,
            'rejection_reason' => 'Not enough detail.',
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => ['status' => Problem::STATUS_ARCHIVED]);
    }
}
