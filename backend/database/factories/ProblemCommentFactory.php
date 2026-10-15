<?php

namespace Database\Factories;

use App\Models\Problem;
use App\Models\ProblemComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProblemComment>
 */
class ProblemCommentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'problem_id' => Problem::factory(),
            'user_id' => User::factory(),
            'parent_id' => null,
            'body' => fake()->paragraph(),
            'status' => ProblemComment::STATUS_VISIBLE,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ProblemComment::STATUS_HIDDEN]);
    }

    public function replyTo(ProblemComment $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'problem_id' => $parent->problem_id,
            'parent_id' => $parent->id,
        ]);
    }
}
