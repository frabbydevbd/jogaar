<?php

namespace Database\Factories;

use App\Models\Problem;
use App\Models\ProblemReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProblemReport>
 */
class ProblemReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'problem_id' => Problem::factory(),
            'user_id' => User::factory(),
            'reason' => ProblemReport::REASON_SPAM,
            'status' => ProblemReport::STATUS_OPEN,
        ];
    }
}
