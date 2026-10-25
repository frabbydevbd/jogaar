<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProblemSuggestion\ApproveCategorySuggestionRequest;
use App\Http\Requests\ProblemSuggestion\ApproveLocationSuggestionRequest;
use App\Http\Resources\AdminProblemResource;
use App\Http\Responses\ApiResponse;
use App\Services\ProblemService;
use App\Services\ProblemSuggestionService;
use Illuminate\Http\JsonResponse;

/**
 * Approve/dismiss a submitter's "Others" category/location suggestion —
 * see ProblemSuggestionService.
 */
class ProblemSuggestionController extends Controller
{
    public function __construct(
        protected ProblemService $problemService,
        protected ProblemSuggestionService $suggestionService,
    ) {}

    public function approveCategory(ApproveCategorySuggestionRequest $request, int $id): JsonResponse
    {
        $problem = $this->problemService->findAdminById($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $this->suggestionService->approveCategory($problem, $request->validated());

        return ApiResponse::success(new AdminProblemResource($this->problemService->findAdminById($id)), 'Category created and assigned.');
    }

    public function approveLocation(ApproveLocationSuggestionRequest $request, int $id): JsonResponse
    {
        $problem = $this->problemService->findAdminById($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $this->suggestionService->approveLocation($problem, $request->validated());

        return ApiResponse::success(new AdminProblemResource($this->problemService->findAdminById($id)), 'Location created and assigned.');
    }

    public function dismiss(int $id, string $kind): JsonResponse
    {
        $problem = $this->problemService->findAdminById($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $this->suggestionService->dismiss($problem, $kind);

        return ApiResponse::success(new AdminProblemResource($this->problemService->findAdminById($id)), 'Suggestion dismissed.');
    }
}
