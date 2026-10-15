<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Solution\IndexSolutionRequest;
use App\Http\Requests\Solution\StoreSolutionRequest;
use App\Http\Resources\OwnSolutionResource;
use App\Http\Resources\SolutionResource;
use App\Http\Responses\ApiResponse;
use App\Models\AnalyticsEvent;
use App\Models\Problem;
use App\Services\AnalyticsService;
use App\Services\SolutionFeedbackService;
use App\Services\SolutionService;
use App\Services\SolutionSignalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public Solution surface — see docs/SOLUTION_DOMAIN_DESIGN.md §15/§17.
 * A Solution is created against a specific, published Problem (Problem is
 * resolved and gated the same way ProblemBuilderController/
 * ProblemValidationController already do: a non-published or nonexistent
 * problem is always a 404, never a different error that would confirm it
 * exists in some other state).
 */
class SolutionController extends Controller
{
    public function __construct(
        protected SolutionService $solutionService,
        protected SolutionSignalService $solutionSignalService,
        protected SolutionFeedbackService $solutionFeedbackService,
        protected AnalyticsService $analyticsService,
    ) {}

    /**
     * Published Solutions, newest-first — see
     * SolutionService::listPublic()'s own doc-comment for why this exists
     * now despite docs/SOLUTION_DOMAIN_DESIGN.md's original "no browse
     * page" scope. No per-item signal_summary/feedback here — same
     * N+1-avoidance discipline as ProblemController::index() vs. show().
     * `solution_search` is only recorded when a real `?search=` term is
     * present, same distinction as ProblemController::index().
     */
    public function index(IndexSolutionRequest $request): JsonResponse
    {
        $paginator = $this->solutionService->listPublic($request->validated());

        if (filled($request->validated()['search'] ?? null)) {
            $this->analyticsService->record(AnalyticsEvent::SOLUTION_SEARCH, $request->user());
        }

        return ApiResponse::paginated($paginator, SolutionResource::class);
    }

    /**
     * `signal_summary`/`feedback_count`/`feedback` (aggregate + capped,
     * anonymous) and, if authenticated, `my_signals`/`my_feedback` are all
     * attached here, not inside SolutionService::findPublishedBySlug(), and
     * only for this single-item detail lookup — never on a paginated list,
     * same discipline as ProblemController::show(). See
     * docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §14/§17.
     */
    public function show(Request $request, string $slug): JsonResponse
    {
        $solution = $this->solutionService->findPublishedBySlug($slug);

        if (! $solution) {
            return ApiResponse::error('Solution not found.', [], 404);
        }

        $solution->signal_summary = $this->solutionSignalService->summary($solution);
        $solution->feedback_count = $this->solutionFeedbackService->feedbackCount($solution);

        // The solution's own owner sees visible feedback with author
        // {id, name} attached (never email, never hidden feedback — the
        // owner is not a moderator); everyone else sees the same visible
        // feedback fully anonymized. See
        // docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §10.
        $isOwner = $request->user() && $request->user()->id === $solution->user_id;
        $solution->feedback = $isOwner
            ? $this->solutionFeedbackService->listForOwner($solution)
            : $this->solutionFeedbackService->listPublic($solution);

        if ($request->user()) {
            $solution->my_signals = $this->solutionSignalService->mySignals($solution, $request->user());
            $solution->my_feedback = $this->solutionFeedbackService->myFeedback($solution, $request->user());
        }

        $this->analyticsService->record(AnalyticsEvent::SOLUTION_VIEW, $request->user(), 'solution', $solution->id);

        return ApiResponse::success(new SolutionResource($solution), 'OK');
    }

    public function store(StoreSolutionRequest $request, int $id): JsonResponse
    {
        $problem = Problem::query()->published()->find($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $solution = $this->solutionService->create($problem, $request->user(), $request->validated());

        return ApiResponse::success(new OwnSolutionResource($solution), 'Solution created successfully.', 201);
    }
}
