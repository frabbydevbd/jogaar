<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Problem\IndexProblemRequest;
use App\Http\Requests\Problem\StoreProblemReportRequest;
use App\Http\Requests\Problem\StoreProblemRequest;
use App\Http\Resources\OwnProblemResource;
use App\Http\Resources\ProblemResource;
use App\Http\Responses\ApiResponse;
use App\Models\AnalyticsEvent;
use App\Models\Problem;
use App\Services\AnalyticsService;
use App\Services\ProblemBuilderService;
use App\Services\ProblemReportService;
use App\Services\ProblemService;
use App\Services\ProblemValidationService;
use App\Services\SolutionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProblemController extends Controller
{
    public function __construct(
        protected ProblemService $problemService,
        protected ProblemReportService $problemReportService,
        protected ProblemValidationService $problemValidationService,
        protected ProblemBuilderService $problemBuilderService,
        protected SolutionService $solutionService,
        protected AnalyticsService $analyticsService,
    ) {}

    /**
     * `problem_search` is only recorded when a real `?search=` term is
     * present — a plain browse/filter request (category/industry/location
     * only) isn't a search, same distinction the task's own approved event
     * list draws between the two.
     */
    public function index(IndexProblemRequest $request): JsonResponse
    {
        $paginator = $this->problemService->listPublic($request->validated());

        if (filled($request->validated()['search'] ?? null)) {
            $this->analyticsService->record(AnalyticsEvent::PROBLEM_SEARCH, $request->user());
        }

        return ApiResponse::paginated($paginator, ProblemResource::class);
    }

    /**
     * `validation_summary`/`my_signals` (demand-side) and
     * `builder_count`/`builders`/`am_building` (supply-side) are all
     * attached here, not inside ProblemService::findPublishedBySlug(), and
     * only for this single-item detail lookup — never on the paginated
     * index() above, which would mean extra queries per row. See
     * docs/PROBLEM_VALIDATION_DESIGN.md §13/§15 and
     * docs/BUILDER_DOMAIN_DESIGN.md §9.
     */
    public function show(Request $request, string $slug): JsonResponse
    {
        $problem = $this->problemService->findPublishedBySlug($slug);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $problem->validation_summary = $this->problemValidationService->summary($problem);
        $problem->my_signals = $this->problemValidationService->mySignals($problem, $request->user());

        $builders = $this->problemBuilderService->listPublic($problem);
        $problem->builder_count = count($builders);
        $problem->builders = $builders;
        $problem->am_building = $this->problemBuilderService->isBuilding($problem, $request->user());

        $problem->solution_count = $this->solutionService->publishedCountForProblem($problem);
        $problem->solutions = $this->solutionService->listPublicForProblem($problem);

        $this->analyticsService->record(AnalyticsEvent::PROBLEM_VIEW, $request->user(), 'problem', $problem->id);

        return ApiResponse::success(new ProblemResource($problem), 'OK');
    }

    public function store(StoreProblemRequest $request): JsonResponse
    {
        $problem = $this->problemService->create($request->user(), $request->validated());

        return ApiResponse::success(new OwnProblemResource($problem), 'Problem submitted successfully.', 201);
    }

    public function report(StoreProblemReportRequest $request, int $id): JsonResponse
    {
        $problem = Problem::query()->published()->find($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $report = $this->problemReportService->create($problem, $request->user(), $request->validated());

        return ApiResponse::success(['id' => $report->id, 'status' => $report->status], 'Report submitted successfully.', 201);
    }
}
