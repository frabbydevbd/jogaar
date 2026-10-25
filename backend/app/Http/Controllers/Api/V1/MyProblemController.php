<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Problem\StoreProblemEvidenceRequest;
use App\Http\Requests\Problem\UpdateProblemRequest;
use App\Http\Resources\OwnProblemResource;
use App\Http\Resources\ProblemEvidenceResource;
use App\Http\Responses\ApiResponse;
use App\Services\ProblemEvidenceService;
use App\Services\ProblemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The authenticated caller's own problems, any status — see
 * docs/PROBLEM_DOMAIN_DESIGN.md §21. Every method resolves the Problem
 * scoped to the caller (ProblemService::findOwnById()/myList()) — a
 * mismatch (wrong id or someone else's problem) is a 404, not a 403,
 * consistent with not confirming another user's problem exists.
 */
class MyProblemController extends Controller
{
    public function __construct(
        protected ProblemService $problemService,
        protected ProblemEvidenceService $problemEvidenceService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->problemService->myList($request->user(), $request->query());

        return ApiResponse::paginated($paginator, OwnProblemResource::class);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $problem = $this->problemService->findOwnById($request->user(), $id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        return ApiResponse::success(new OwnProblemResource($problem), 'OK');
    }

    public function update(UpdateProblemRequest $request, int $id): JsonResponse
    {
        $problem = $this->problemService->findOwnById($request->user(), $id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $this->problemService->updateOwn($problem, $request->validated());

        // Re-read with relations — updateOwn() returns a bare fresh() model,
        // which would drop category/location/evidence from the response.
        return ApiResponse::success(new OwnProblemResource($this->problemService->findOwnById($request->user(), $id)), 'Problem updated successfully.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $problem = $this->problemService->findOwnById($request->user(), $id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $this->problemService->deleteOwn($problem);

        return ApiResponse::success(null, 'Problem deleted successfully.');
    }

    public function submit(Request $request, int $id): JsonResponse
    {
        $problem = $this->problemService->findOwnById($request->user(), $id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $updated = $this->problemService->submitForReview($problem);

        return ApiResponse::success(new OwnProblemResource($updated), 'Problem submitted for review.');
    }

    public function storeEvidence(StoreProblemEvidenceRequest $request, int $id): JsonResponse
    {
        $problem = $this->problemService->findOwnById($request->user(), $id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $evidence = $this->problemEvidenceService->create($problem, $request->user(), $request->validated());

        return ApiResponse::success(new ProblemEvidenceResource($evidence), 'Evidence added successfully.', 201);
    }
}
