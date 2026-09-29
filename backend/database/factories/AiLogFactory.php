<?php

namespace Database\Factories;

use App\Models\AiJob;
use App\Models\AiLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiLog>
 */
class AiLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ai_job_id' => AiJob::factory(),
            'provider' => 'stub',
            'model' => 'heuristic-stub-v1',
            'request_type' => AiJob::REQUEST_TYPE_STRUCTURING,
            'status' => AiLog::STATUS_SUCCESS,
            'processing_time_ms' => 10,
        ];
    }
}
