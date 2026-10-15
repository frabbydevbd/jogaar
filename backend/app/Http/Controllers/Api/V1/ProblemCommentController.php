<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Problem\StoreProblemCommentRequest;
use App\Http\Requests\Problem\UpdateProblemCommentRequest;
use App\Http\Resources\ProblemCommentResource;
use App\Http\Responses\ApiResponse;
use App\Models\Problem;
use App\Models\ProblemComment;
use App\Services\ProblemCommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Comments on a published Problem — see docs/COMMENT_DOMAIN_DESIGN.md §11.
 * Same `Problem::published()` not-found-not-forbidden scoping discipline
 * as ProblemValidationController/ProblemBuilderController. Read access is
 * public (no auth required) — identity is public for every viewer per §8's
 * confirmed decision, so there's no viewer-specific shape to gate behind
 * auth the way my_signals/is_own_problem are.
 */
class ProblemCommentController extends Controller
{
    public function __construct(
        protected ProblemCommentService $problemCommentService,
    ) {}

    public function index(int $id): JsonResponse
    {
        $problem = Problem::query()->published()->find($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $comments = $this->problemCommentService->listPublic($problem);

        return ApiResponse::success(ProblemCommentResource::collection($comments), 'OK');
    }

    public function store(StoreProblemCommentRequest $request, int $id): JsonResponse
    {
        $problem = Problem::query()->published()->find($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $comment = $this->problemCommentService->create($problem, $request->user(), $request->validated());
        $comment->load('user:id,name');

        return ApiResponse::success(new ProblemCommentResource($comment), 'Comment posted.', 201);
    }

    public function update(UpdateProblemCommentRequest $request, int $id, int $commentId): JsonResponse
    {
        $problem = Problem::query()->published()->find($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $comment = ProblemComment::query()->find($commentId);

        if (! $comment || $comment->problem_id !== $problem->id) {
            return ApiResponse::error('Comment not found.', [], 404);
        }

        $updated = $this->problemCommentService->update($comment, $request->user(), $request->validated('body'));
        $updated->load('user:id,name');

        return ApiResponse::success(new ProblemCommentResource($updated), 'Comment updated.');
    }

    public function destroy(Request $request, int $id, int $commentId): JsonResponse
    {
        $problem = Problem::query()->published()->find($id);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $comment = ProblemComment::query()->find($commentId);

        if (! $comment || $comment->problem_id !== $problem->id) {
            return ApiResponse::error('Comment not found.', [], 404);
        }

        $this->problemCommentService->delete($comment, $request->user());

        return ApiResponse::success(null, 'Comment deleted.');
    }
}
