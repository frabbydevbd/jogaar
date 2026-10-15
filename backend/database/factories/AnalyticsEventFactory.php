<?php

namespace Database\Factories;

use App\Models\AnalyticsEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnalyticsEvent>
 */
class AnalyticsEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'event_name' => AnalyticsEvent::PROBLEM_CREATED,
            'entity_type' => 'problem',
            'entity_id' => null,
            'metadata' => null,
            'occurred_at' => now(),
        ];
    }
}
