<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Problem\MergeProblemRequest;
use App\Http\Requests\Problem\UpdateProblemRequest;
use App\Http\Requests\Problem\UpdateProblemStatusRequest;
use App\Http\Resources\AdminProblemResource;
use App\Http\Responses\ApiResponse;
use App\Services\ProblemBuilderService;
use App\Services\ProblemService;
use App\Services\ProblemValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProblemController extends Controller
{
    public function __construct(
        protected ProblemService $problemService,
        protected ProblemValidationService $problemValidationService,
        protected ProblemBuilderService $problemBuilderService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->problemService->listAdmin($request->query());

        return ApiResponse::paginated($paginator, AdminProblemResource::class);
    }

    public function show(int $id): JsonResponse
    {
        $problem = $this->problemService->findAdminById($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $problem->validation_summary = $this->problemValidationService->summary($problem);
        $problem->unique_validators = $this->problemValidationService->uniqueValidatorCount($problem);
        $problem->multi_signal_count = $this->problemValidationService->multiSignalCount($problem);

        $builders = $this->problemBuilderService->listAdmin($problem);
        $problem->builder_count = count($builders);
        $problem->builders = $builders;

        return ApiResponse::success(new AdminProblemResource($problem), 'OK');
    }

    public function update(UpdateProblemRequest $request, int $id): JsonResponse
    {
        $problem = $this->problemService->findAdminById($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $this->problemService->updateAdmin($problem, $request->validated());

        // Re-read with relations — updateAdmin() returns a bare fresh() model,
        // which would drop category/location/evidence/user from the response.
        return ApiResponse::success(new AdminProblemResource($this->problemService->findAdminById($id)), 'Problem updated successfully.');
    }

    public function updateStatus(UpdateProblemStatusRequest $request, int $id): JsonResponse
    {
        $problem = $this->problemService->findAdminById($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $data = $request->validated();

        $updated = $this->problemService->transitionStatus($problem, $data['status'], $data['reason'] ?? null, $request->user());

        return ApiResponse::success(new AdminProblemResource($updated), 'Problem status updated successfully.');
    }

    /**
     * A plain toggle, not a status transition — mirrors Category's own
     * simple-toggle-endpoint convention (inline validate()) rather than a
     * dedicated Form Request, since there's no conditional field here the
     * way UpdateProblemStatusRequest's `reason` needs.
     */
    public function updateFeatured(Request $request, int $id): JsonResponse
    {
        $problem = $this->problemService->findAdminById($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $data = $request->validate([
            'is_featured' => ['required', 'boolean'],
        ]);

        $updated = $this->problemService->updateFeatured($problem, $data['is_featured']);

        return ApiResponse::success(new AdminProblemResource($updated), 'Problem featured status updated successfully.');
    }

    public function merge(MergeProblemRequest $request, int $id): JsonResponse
    {
        $problem = $this->problemService->findAdminById($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $updated = $this->problemService->mergeIntoDuplicate($problem, $request->validated('duplicate_of_id'), $request->user());

        return ApiResponse::success(new AdminProblemResource($updated), 'Problem merged into duplicate successfully.');
    }
}
