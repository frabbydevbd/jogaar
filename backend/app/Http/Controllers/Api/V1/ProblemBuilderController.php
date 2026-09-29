<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Problem\StoreProblemBuilderRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Problem;
use App\Services\ProblemBuilderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "I'm building this" commitments on a published Problem — see
 * docs/BUILDER_DOMAIN_DESIGN.md §9. Same `Problem::published()` scoping
 * discipline as ProblemValidationController — a non-published (or
 * nonexistent) problem is always a 404 here, never a different error that
 * would confirm it exists in some other state.
 */
class ProblemBuilderController extends Controller
{
    public function __construct(
        protected ProblemBuilderService $problemBuilderService,
    ) {}

    public function store(StoreProblemBuilderRequest $request, int $id): JsonResponse
    {
        $problem = Problem::query()->published()->find($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $commitment = $this->problemBuilderService->create($problem, $request->user(), $request->validated());

        return ApiResponse::success([
            'problem_id' => $commitment->problem_id,
            'note' => $commitment->note,
            'created_at' => $commitment->created_at,
        ], 'Commitment recorded.', 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $problem = Problem::query()->published()->find($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $this->problemBuilderService->delete($problem, $request->user());

        return ApiResponse::success(null, 'Commitment retracted.');
    }
}
