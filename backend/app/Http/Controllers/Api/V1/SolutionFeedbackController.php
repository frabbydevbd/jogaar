<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Solution\StoreSolutionFeedbackRequest;
use App\Http\Requests\Solution\UpdateSolutionFeedbackRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Solution;
use App\Services\SolutionFeedbackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Qualitative Solution feedback on a published Solution — see
 * docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §6/§17. One record per
 * (solution, user) — no {feedbackId} in these routes, since a caller only
 * ever has (at most) their own single record to act on. Same
 * `Solution::published()` not-found-not-forbidden scoping as
 * SolutionSignalController.
 */
class SolutionFeedbackController extends Controller
{
    public function __construct(
        protected SolutionFeedbackService $solutionFeedbackService,
    ) {}

    public function store(StoreSolutionFeedbackRequest $request, int $id): JsonResponse
    {
        $solution = Solution::query()->published()->find($id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $feedback = $this->solutionFeedbackService->create($solution, $request->user(), $request->validated()['feedback_text']);

        return ApiResponse::success([
            'feedback_text' => $feedback->feedback_text,
            'status' => $feedback->status,
        ], 'Feedback submitted.', 201);
    }

    public function update(UpdateSolutionFeedbackRequest $request, int $id): JsonResponse
    {
        $solution = Solution::query()->published()->find($id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $feedback = $this->solutionFeedbackService->updateOwn($solution, $request->user(), $request->validated()['feedback_text']);

        if (! $feedback) {
            return ApiResponse::error('Feedback not found.', [], 404);
        }

        return ApiResponse::success([
            'feedback_text' => $feedback->feedback_text,
            'status' => $feedback->status,
        ], 'Feedback updated.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $solution = Solution::query()->published()->find($id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $this->solutionFeedbackService->deleteOwn($solution, $request->user());

        return ApiResponse::success(null, 'Feedback removed.');
    }
}
