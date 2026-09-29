<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Solution\UpdateSolutionFeedbackStatusRequest;
use App\Http\Responses\ApiResponse;
use App\Services\SolutionFeedbackService;
use Illuminate\Http\JsonResponse;

/**
 * Admin moderation of Solution feedback — hide/unhide only, mirrors
 * Admin\ProblemEvidenceController::updateStatus() exactly. See
 * docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §11/§16.
 */
class SolutionFeedbackController extends Controller
{
    public function __construct(
        protected SolutionFeedbackService $solutionFeedbackService,
    ) {}

    public function updateStatus(UpdateSolutionFeedbackStatusRequest $request, int $solutionId, int $feedbackId): JsonResponse
    {
        $feedback = $this->solutionFeedbackService->findById($feedbackId);

        if (! $feedback || $feedback->solution_id !== $solutionId) {
            return ApiResponse::error('Feedback not found.', [], 404);
        }

        $updated = $this->solutionFeedbackService->updateStatus($feedback, $request->validated()['status']);

        return ApiResponse::success([
            'id' => $updated->id,
            'status' => $updated->status,
        ], 'Feedback status updated successfully.');
    }
}
