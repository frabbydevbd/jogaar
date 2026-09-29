<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Solution\UpdateSolutionRequest;
use App\Http\Resources\OwnSolutionResource;
use App\Http\Responses\ApiResponse;
use App\Services\SolutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The authenticated caller's own solutions, any status — mirrors
 * MyProblemController exactly. Every method resolves the Solution scoped
 * to the caller (SolutionService::findOwnById()/myList()) — a mismatch
 * (wrong id or someone else's solution) is a 404, not a 403, consistent
 * with not confirming another user's solution exists.
 */
class MySolutionController extends Controller
{
    public function __construct(
        protected SolutionService $solutionService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->solutionService->myList($request->user(), $request->query());

        return ApiResponse::paginated($paginator, OwnSolutionResource::class);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $solution = $this->solutionService->findOwnById($request->user(), $id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        return ApiResponse::success(new OwnSolutionResource($solution), 'OK');
    }

    public function update(UpdateSolutionRequest $request, int $id): JsonResponse
    {
        $solution = $this->solutionService->findOwnById($request->user(), $id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $updated = $this->solutionService->updateOwn($solution, $request->validated());

        return ApiResponse::success(new OwnSolutionResource($updated), 'Solution updated successfully.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $solution = $this->solutionService->findOwnById($request->user(), $id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $this->solutionService->deleteOwn($solution);

        return ApiResponse::success(null, 'Solution deleted successfully.');
    }

    public function submit(Request $request, int $id): JsonResponse
    {
        $solution = $this->solutionService->findOwnById($request->user(), $id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $updated = $this->solutionService->submitForReview($solution);

        return ApiResponse::success(new OwnSolutionResource($updated), 'Solution submitted for review.');
    }
}
