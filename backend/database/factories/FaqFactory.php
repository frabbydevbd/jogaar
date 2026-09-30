<?php

namespace Database\Factories;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Faq>
 */
class FaqFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $question = fake()->unique()->sentence().'?';

        return [
            'question' => $question,
            'question_bn' => $question,
            'answer' => fake()->paragraph(),
            'answer_bn' => fake()->paragraph(),
            'category' => null,
            'sort_order' => 0,
            'status' => Faq::STATUS_ACTIVE,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['status' => Faq::STATUS_INACTIVE]);
    }
}
