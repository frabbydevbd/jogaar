<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\WeeklyChallengeResource;
use App\Http\Responses\ApiResponse;
use App\Models\AnalyticsEvent;
use App\Services\AnalyticsService;
use App\Services\ProblemBuilderService;
use App\Services\ProblemValidationService;
use App\Services\SolutionService;
use App\Services\WeeklyChallengeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public Weekly Challenge — see docs/WEEKLY_CHALLENGE_DESIGN.md. A single
 * curated snapshot (like ProblemPulseController/CanYouSolveThisController),
 * not a list: no pagination, no filters. `data` is `null` when no challenge
 * is currently active — a normal empty state, not a 404.
 */
class WeeklyChallengeController extends Controller
{
    public function __construct(
        protected WeeklyChallengeService $weeklyChallengeService,
        protected ProblemValidationService $problemValidationService,
        protected ProblemBuilderService $problemBuilderService,
        protected SolutionService $solutionService,
        protected AnalyticsService $analyticsService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $challenge = $this->weeklyChallengeService->findCurrentPublic();

        if (! $challenge) {
            return ApiResponse::success(null, 'OK');
        }

        $problem = $challenge->problem;

        // Same dynamic-attribute-attachment pattern ProblemController::show()
        // and ProblemPulseService already use — detail-only, never queried
        // on a list response (there is no list response here anyway).
        // `builders`/`am_building` are attached on $problem (not $challenge)
        // because the frontend's WeeklyChallengeCard reuses the existing
        // BuilderCommitment.vue component as-is — the same component
        // Problem detail/Can You Solve This already use — and that
        // component reads them straight off its `problem` prop.
        $challenge->validation_summary = $this->problemValidationService->summary($problem);
        $builders = $this->problemBuilderService->listPublic($problem);
        $problem->builder_count = count($builders);
        $problem->builders = $builders;
        $problem->am_building = $this->problemBuilderService->isBuilding($problem, $request->user());
        $challenge->builder_count = $problem->builder_count;
        $challenge->solution_count = $this->solutionService->publishedCountForProblem($problem);

        $this->analyticsService->record(AnalyticsEvent::WEEKLY_CHALLENGE_VIEWED, $request->user(), 'weekly_challenge', $challenge->id);

        return ApiResponse::success(new WeeklyChallengeResource($challenge), 'OK');
    }
}
