<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Problem\UpdateProblemCommentStatusRequest;
use App\Http\Resources\ProblemCommentResource;
use App\Http\Responses\ApiResponse;
use App\Models\ProblemComment;
use App\Services\ProblemCommentService;
use App\Services\ProblemService;
use Illuminate\Http\JsonResponse;

class ProblemCommentController extends Controller
{
    public function __construct(
        protected ProblemService $problemService,
        protected ProblemCommentService $problemCommentService,
    ) {}

    public function index(int $problemId): JsonResponse
    {
        $problem = $this->problemService->findAdminById($problemId);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $comments = $this->problemCommentService->listAdmin($problem);

        return ApiResponse::success(ProblemCommentResource::collection($comments), 'OK');
    }

    public function updateStatus(UpdateProblemCommentStatusRequest $request, int $problemId, ProblemComment $comment): JsonResponse
    {
        if ($comment->problem_id !== $problemId) {
            return ApiResponse::error('Comment not found.', [], 404);
        }

        $updated = $this->problemCommentService->updateStatus($comment, $request->validated('status'));
        $updated->load('user:id,name');

        return ApiResponse::success(new ProblemCommentResource($updated), 'Comment status updated successfully.');
    }
}
