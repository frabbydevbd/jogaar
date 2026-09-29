<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Problem\StoreProblemValidationRequest;
use App\Http\Requests\Problem\UpdateProblemValidationRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Problem;
use App\Services\ProblemValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Community demand signals on a published Problem — see
 * docs/PROBLEM_VALIDATION_DESIGN.md. Every mutating action is scoped to
 * `Problem::published()`, same as ProblemController::report() — a
 * non-published (or nonexistent) problem is always a 404 here, never a
 * different error that would confirm it exists in some other state.
 */
class ProblemValidationController extends Controller
{
    public function __construct(
        protected ProblemValidationService $problemValidationService,
    ) {}

    public function store(StoreProblemValidationRequest $request, int $id): JsonResponse
    {
        $problem = Problem::query()->published()->find($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $validation = $this->problemValidationService->create($problem, $request->user(), $request->validated());

        return ApiResponse::success([
            'signal_type' => $validation->signal_type,
            'expected_budget' => $validation->expected_budget,
        ], 'Signal recorded.', 201);
    }

    public function update(UpdateProblemValidationRequest $request, int $id, string $signalType): JsonResponse
    {
        $problem = Problem::query()->published()->find($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $validation = $this->problemValidationService->update(
            $problem, $request->user(), $signalType, $request->validated()['expected_budget'] ?? null,
        );

        if (! $validation) {
            return ApiResponse::error('Signal not found.', [], 404);
        }

        return ApiResponse::success([
            'signal_type' => $validation->signal_type,
            'expected_budget' => $validation->expected_budget,
        ], 'Signal updated.');
    }

    public function destroy(Request $request, int $id, string $signalType): JsonResponse
    {
        $problem = Problem::query()->published()->find($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $this->problemValidationService->delete($problem, $request->user(), $signalType);

        return ApiResponse::success(null, 'Signal removed.');
    }

    public function summary(int $id): JsonResponse
    {
        $problem = Problem::query()->published()->find($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        return ApiResponse::success($this->problemValidationService->summary($problem), 'OK');
    }
}
