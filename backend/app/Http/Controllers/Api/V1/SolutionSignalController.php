<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Solution\StoreSolutionSignalRequest;
use App\Http\Requests\Solution\UpdateSolutionSignalRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Solution;
use App\Services\SolutionSignalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Structured Solution signals on a published Solution — see
 * docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §5/§17. Every mutating action
 * is scoped to `Solution::published()`, same as ProblemValidationController
 * — a non-published (or nonexistent) solution is always a 404 here, never a
 * different error that would confirm it exists in some other state.
 */
class SolutionSignalController extends Controller
{
    public function __construct(
        protected SolutionSignalService $solutionSignalService,
    ) {}

    public function store(StoreSolutionSignalRequest $request, int $id): JsonResponse
    {
        $solution = Solution::query()->published()->find($id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $signal = $this->solutionSignalService->create($solution, $request->user(), $request->validated());

        return ApiResponse::success([
            'signal_type' => $signal->signal_type,
            'expected_price' => $signal->expected_price,
        ], 'Signal recorded.', 201);
    }

    public function update(UpdateSolutionSignalRequest $request, int $id, string $signalType): JsonResponse
    {
        $solution = Solution::query()->published()->find($id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $signal = $this->solutionSignalService->update(
            $solution, $request->user(), $signalType, $request->validated()['expected_price'] ?? null,
        );

        if (! $signal) {
            return ApiResponse::error('Signal not found.', [], 404);
        }

        return ApiResponse::success([
            'signal_type' => $signal->signal_type,
            'expected_price' => $signal->expected_price,
        ], 'Signal updated.');
    }

    public function destroy(Request $request, int $id, string $signalType): JsonResponse
    {
        $solution = Solution::query()->published()->find($id);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $this->solutionSignalService->delete($solution, $request->user(), $signalType);

        return ApiResponse::success(null, 'Signal removed.');
    }
}
