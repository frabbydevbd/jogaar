<?php

namespace Database\Factories;

use App\Models\Problem;
use App\Models\WeeklyChallenge;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<WeeklyChallenge>
 */
class WeeklyChallengeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = ucfirst(fake()->unique()->sentence(6));
        $weekStart = Carbon::today();

        return [
            'problem_id' => Problem::factory()->published(),
            'title' => $title,
            'title_bn' => $title,
            'description' => fake()->paragraph(),
            'description_bn' => fake()->paragraph(),
            'week_start' => $weekStart->toDateString(),
            'week_end' => $weekStart->copy()->addDays(6)->toDateString(),
            'status' => WeeklyChallenge::STATUS_DRAFT,
            'sort_order' => 0,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => ['status' => WeeklyChallenge::STATUS_ACTIVE]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => ['status' => WeeklyChallenge::STATUS_ARCHIVED]);
    }
}
