<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminSolutionResource;
use App\Http\Responses\ApiResponse;
use App\Services\SolutionFeedbackService;
use App\Services\SolutionService;
use App\Services\SolutionSignalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin review of Solutions — see docs/SOLUTION_DOMAIN_DESIGN.md §10/§16.
 * Deliberately three separate, single-purpose actions (publish/reject/
 * archive) rather than one generic status-update endpoint — this phase's
 * explicit instruction, unlike Admin\ProblemController's single
 * updateStatus() action. Each is a thin controller method over one
 * SolutionService method that is itself the whole whitelist (no separate
 * transition map needed).
 */
class SolutionController extends Controller
{
    public function __construct(
        protected SolutionService $solutionService,
        protected SolutionSignalService $solutionSignalService,
        protected SolutionFeedbackService $solutionFeedbackService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->solutionService->listAdmin($request->query());

        return ApiResponse::paginated($paginator, AdminSolutionResource::class);
    }

    /**
     * `signal_summary`/`would_pay_prices` (aggregate — no per-user identity,
     * even here, per docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §10) and the
     * full feedback list (including hidden, with author identity) are
     * attached here only, never on the paginated index() above.
     */
    public function show(int $id): JsonResponse
    {
        $solution = $this->solutionService->findAdminById($id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $solution->signal_summary = $this->solutionSignalService->summary($solution);
        $solution->would_pay_prices = $this->solutionSignalService->adminExpectedPrices($solution);
        $solution->feedback_count = $this->solutionFeedbackService->feedbackCount($solution);
        $solution->feedback = $this->solutionFeedbackService->listAdmin($solution);

        return ApiResponse::success(new AdminSolutionResource($solution), 'OK');
    }

    public function publish(int $id): JsonResponse
    {
        $solution = $this->solutionService->findAdminById($id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $updated = $this->solutionService->publish($solution);

        return ApiResponse::success(new AdminSolutionResource($updated), 'Solution published successfully.');
    }

    public function reject(int $id): JsonResponse
    {
        $solution = $this->solutionService->findAdminById($id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $updated = $this->solutionService->reject($solution);

        return ApiResponse::success(new AdminSolutionResource($updated), 'Solution rejected.');
    }

    public function archive(int $id): JsonResponse
    {
        $solution = $this->solutionService->findAdminById($id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $updated = $this->solutionService->archive($solution);

        return ApiResponse::success(new AdminSolutionResource($updated), 'Solution archived successfully.');
    }
}
