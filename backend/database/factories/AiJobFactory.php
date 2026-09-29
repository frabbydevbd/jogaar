<?php

namespace Database\Factories;

use App\Models\AiJob;
use App\Models\AiProvider;
use App\Models\Problem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiJob>
 */
class AiJobFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'problem_id' => Problem::factory(),
            'ai_provider_id' => AiProvider::factory(),
            'request_type' => AiJob::REQUEST_TYPE_STRUCTURING,
            'status' => AiJob::STATUS_QUEUED,
            'input_payload' => ['raw_submission' => fake()->paragraph()],
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AiJob::STATUS_COMPLETED,
            'output_payload' => [
                'suggestions' => [
                    'title' => fake()->sentence(6),
                    'title_bn' => null,
                    'description' => fake()->paragraph(),
                    'description_bn' => null,
                    'category_id' => null,
                    'industry_id' => null,
                    'location_id' => null,
                    'frequency' => null,
                    'severity' => null,
                    'current_workaround' => null,
                    'current_workaround_bn' => null,
                ],
                'confidence' => null,
            ],
            'processing_time_ms' => 10,
        ]);
    }
}
