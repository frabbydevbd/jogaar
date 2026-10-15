<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProblemResource;
use App\Http\Resources\SolutionResource;
use App\Http\Responses\ApiResponse;
use App\Services\ProblemPulseService;
use Illuminate\Http\JsonResponse;

/**
 * Public "what's happening on Jogaar right now" snapshot — see
 * docs/PROBLEM_PULSE_DESIGN.md. Observational only, not a ranking system:
 * every section is ordered by recency, never by a score/popularity metric.
 */
class ProblemPulseController extends Controller
{
    public function __construct(protected ProblemPulseService $problemPulseService) {}

    public function index(): JsonResponse
    {
        $pulse = $this->problemPulseService->getPulse();

        return ApiResponse::success([
            'summary' => $pulse['summary'],
            'sections' => [
                'new_problems' => ProblemResource::collection($pulse['sections']['new_problems']),
                'recently_validated' => ProblemResource::collection($pulse['sections']['recently_validated']),
                'builders_working' => ProblemResource::collection($pulse['sections']['builders_working']),
                'recent_solutions' => SolutionResource::collection($pulse['sections']['recent_solutions']),
            ],
            'period' => $pulse['period'],
        ]);
    }
}
