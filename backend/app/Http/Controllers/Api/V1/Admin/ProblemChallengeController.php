<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProblemChallenge\StoreProblemChallengeRequest;
use App\Http\Requests\ProblemChallenge\UpdateProblemChallengeRequest;
use App\Http\Resources\ProblemChallengeResource;
use App\Http\Responses\ApiResponse;
use App\Models\ProblemChallenge;
use App\Services\ProblemChallengeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin curation for "Can You Solve This?" — mirrors Admin\FaqController's
 * exact shape. See docs/CAN_YOU_SOLVE_THIS_DESIGN.md.
 */
class ProblemChallengeController extends Controller
{
    public function __construct(
        protected ProblemChallengeService $problemChallengeService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->problemChallengeService->listAdmin($request->query());

        return ApiResponse::paginated($paginator, ProblemChallengeResource::class);
    }

    public function store(StoreProblemChallengeRequest $request): JsonResponse
    {
        $challenge = $this->problemChallengeService->create($request->validated());

        return ApiResponse::success(new ProblemChallengeResource($challenge), 'Challenge created successfully.', 201);
    }

    public function show(int $id): JsonResponse
    {
        $challenge = $this->problemChallengeService->findAdminById($id);

        if (! $challenge) {
            return ApiResponse::error('Challenge not found.', [], 404);
        }

        return ApiResponse::success(new ProblemChallengeResource($challenge), 'OK');
    }

    public function update(UpdateProblemChallengeRequest $request, int $id): JsonResponse
    {
        $challenge = $this->problemChallengeService->findAdminById($id);

        if (! $challenge) {
            return ApiResponse::error('Challenge not found.', [], 404);
        }

        $updated = $this->problemChallengeService->update($challenge, $request->validated());

        return ApiResponse::success(new ProblemChallengeResource($updated), 'Challenge updated successfully.');
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $challenge = $this->problemChallengeService->findAdminById($id);

        if (! $challenge) {
            return ApiResponse::error('Challenge not found.', [], 404);
        }

        $data = $request->validate([
            'status' => ['required', Rule::in([ProblemChallenge::STATUS_ACTIVE, ProblemChallenge::STATUS_INACTIVE])],
        ]);

        $updated = $this->problemChallengeService->updateStatus($challenge, $data['status']);

        return ApiResponse::success(new ProblemChallengeResource($updated), 'Challenge status updated successfully.');
    }
}
