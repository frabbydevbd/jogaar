<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminProblemResource;
use App\Http\Resources\AiJobResource;
use App\Http\Responses\ApiResponse;
use App\Services\AiProcessingService;
use App\Services\ProblemService;
use Illuminate\Http\JsonResponse;

/**
 * The admin review screen's AI panel — see docs/ADMIN_MODULES.md §3 and
 * docs/AI_ARCHITECTURE.md §5. Never writes into `problems` except through
 * accept(), which copies exactly one whitelisted field.
 */
class ProblemAiController extends Controller
{
    public function __construct(
        protected ProblemService $problemService,
        protected AiProcessingService $aiProcessingService,
    ) {}

    public function index(int $problemId): JsonResponse
    {
        $problem = $this->problemService->findAdminById($problemId);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $jobs = array_filter($this->aiProcessingService->latestSuggestions($problem));

        return ApiResponse::success(AiJobResource::collection(array_values($jobs)), 'OK');
    }

    /**
     * Re-runs structuring against the same problem — a new ai_jobs row,
     * never an update to a prior one (docs/AI_ARCHITECTURE.md §9's
     * "output_payload is immutable once written").
     */
    public function store(int $problemId): JsonResponse
    {
        $problem = $this->problemService->findAdminById($problemId);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $job = $this->aiProcessingService->runStructuring($problem);

        return ApiResponse::success(new AiJobResource($job), 'AI processing started.', 201);
    }

    public function accept(int $problemId, string $field): JsonResponse
    {
        $problem = $this->problemService->findAdminById($problemId);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $updated = $this->aiProcessingService->acceptSuggestion($problem, $field);

        return ApiResponse::success(new AdminProblemResource($updated), 'Suggestion accepted.');
    }
}
