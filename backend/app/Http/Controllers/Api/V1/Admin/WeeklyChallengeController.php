<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\WeeklyChallenge\StoreWeeklyChallengeRequest;
use App\Http\Requests\WeeklyChallenge\UpdateWeeklyChallengeRequest;
use App\Http\Resources\WeeklyChallengeResource;
use App\Http\Responses\ApiResponse;
use App\Models\WeeklyChallenge;
use App\Services\WeeklyChallengeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin curation for Weekly Challenge — mirrors Admin\FaqController's exact
 * shape. See docs/WEEKLY_CHALLENGE_DESIGN.md §4.
 */
class WeeklyChallengeController extends Controller
{
    public function __construct(
        protected WeeklyChallengeService $weeklyChallengeService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->weeklyChallengeService->listAdmin($request->query());

        return ApiResponse::paginated($paginator, WeeklyChallengeResource::class);
    }

    public function store(StoreWeeklyChallengeRequest $request): JsonResponse
    {
        $challenge = $this->weeklyChallengeService->create($request->validated(), $request->user());

        return ApiResponse::success(new WeeklyChallengeResource($challenge->load('problem')), 'Weekly challenge created successfully.', 201);
    }

    public function show(int $id): JsonResponse
    {
        $challenge = $this->weeklyChallengeService->findAdminById($id);

        if (! $challenge) {
            return ApiResponse::error('Weekly challenge not found.', [], 404);
        }

        return ApiResponse::success(new WeeklyChallengeResource($challenge), 'OK');
    }

    public function update(UpdateWeeklyChallengeRequest $request, int $id): JsonResponse
    {
        $challenge = $this->weeklyChallengeService->findAdminById($id);

        if (! $challenge) {
            return ApiResponse::error('Weekly challenge not found.', [], 404);
        }

        $updated = $this->weeklyChallengeService->update($challenge, $request->validated());

        return ApiResponse::success(new WeeklyChallengeResource($updated->load('problem')), 'Weekly challenge updated successfully.');
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $challenge = $this->weeklyChallengeService->findAdminById($id);

        if (! $challenge) {
            return ApiResponse::error('Weekly challenge not found.', [], 404);
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(WeeklyChallenge::STATUSES)],
        ]);

        $updated = $this->weeklyChallengeService->updateStatus($challenge, $data['status']);

        return ApiResponse::success(new WeeklyChallengeResource($updated->load('problem')), 'Weekly challenge status updated successfully.');
    }
}
