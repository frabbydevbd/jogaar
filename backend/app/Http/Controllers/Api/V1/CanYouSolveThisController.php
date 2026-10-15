<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProblemResource;
use App\Http\Responses\ApiResponse;
use App\Models\AnalyticsEvent;
use App\Services\AnalyticsService;
use App\Services\ProblemBuilderService;
use App\Services\ProblemChallengeService;
use App\Services\ProblemValidationService;
use App\Services\SolutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public "Can You Solve This?" — see docs/CAN_YOU_SOLVE_THIS_DESIGN.md.
 * A single curated snapshot (like ProblemPulseController), not a list: no
 * pagination, no filters. `data` is `null` when no challenge is currently
 * active/scheduled/published — a normal empty state, not a 404.
 */
class CanYouSolveThisController extends Controller
{
    public function __construct(
        protected ProblemChallengeService $problemChallengeService,
        protected ProblemValidationService $problemValidationService,
        protected ProblemBuilderService $problemBuilderService,
        protected SolutionService $solutionService,
        protected AnalyticsService $analyticsService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $challenge = $this->problemChallengeService->findPublicCurrent();

        if (! $challenge) {
            return ApiResponse::success(null, 'OK');
        }

        $problem = $challenge->problem;

        // Same dynamic-attribute-attachment pattern
        // ProblemController::show() already uses for its own detail
        // response — validation_summary/builder_count/am_building/
        // solution_count, all detail-only, never on a paginated list.
        $problem->validation_summary = $this->problemValidationService->summary($problem);
        $problem->my_signals = $this->problemValidationService->mySignals($problem, $request->user());

        $builders = $this->problemBuilderService->listPublic($problem);
        $problem->builder_count = count($builders);
        $problem->builders = $builders;
        $problem->am_building = $this->problemBuilderService->isBuilding($problem, $request->user());

        $problem->solution_count = $this->solutionService->publishedCountForProblem($problem);

        $this->analyticsService->record(AnalyticsEvent::CAN_YOU_SOLVE_VIEWED, $request->user(), 'problem', $problem->id);

        return ApiResponse::success([
            // Resolved (effective) values — the admin-set override when
            // present, otherwise the Problem's own content. The frontend
            // never needs to duplicate this fallback logic.
            'title' => $challenge->title ?: $problem->title,
            'title_bn' => $challenge->title_bn ?: $problem->title_bn,
            'intro' => $challenge->intro ?: $problem->description,
            'intro_bn' => $challenge->intro_bn ?: $problem->description_bn,
            'problem' => new ProblemResource($problem),
        ], 'OK');
    }
}
