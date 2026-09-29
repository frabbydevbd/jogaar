<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Problem\StoreProblemEvidenceRequest;
use App\Http\Requests\Problem\UpdateProblemEvidenceRequest;
use App\Http\Requests\Problem\UpdateProblemEvidenceStatusRequest;
use App\Http\Resources\ProblemEvidenceResource;
use App\Http\Responses\ApiResponse;
use App\Models\ProblemEvidence;
use App\Services\ProblemEvidenceService;
use App\Services\ProblemService;
use Illuminate\Http\JsonResponse;

class ProblemEvidenceController extends Controller
{
    public function __construct(
        protected ProblemService $problemService,
        protected ProblemEvidenceService $problemEvidenceService,
    ) {}

    public function index(int $problemId): JsonResponse
    {
        $problem = $this->problemService->findAdminById($problemId);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $evidence = $this->problemEvidenceService->listForProblem($problem);

        return ApiResponse::success(ProblemEvidenceResource::collection($evidence), 'OK');
    }

    public function store(StoreProblemEvidenceRequest $request, int $problemId): JsonResponse
    {
        $problem = $this->problemService->findAdminById($problemId);

        if (! $problem) {
            return ApiResponse::error('Problem not found.', [], 404);
        }

        $evidence = $this->problemEvidenceService->create($problem, $request->user(), $request->validated());

        return ApiResponse::success(new ProblemEvidenceResource($evidence), 'Evidence added successfully.', 201);
    }

    public function update(UpdateProblemEvidenceRequest $request, int $problemId, ProblemEvidence $evidence): JsonResponse
    {
        if ($evidence->problem_id !== $problemId) {
            return ApiResponse::error('Evidence not found.', [], 404);
        }

        $updated = $this->problemEvidenceService->update($evidence, $request->validated());

        return ApiResponse::success(new ProblemEvidenceResource($updated), 'Evidence updated successfully.');
    }

    public function updateStatus(UpdateProblemEvidenceStatusRequest $request, int $problemId, ProblemEvidence $evidence): JsonResponse
    {
        if ($evidence->problem_id !== $problemId) {
            return ApiResponse::error('Evidence not found.', [], 404);
        }

        $updated = $this->problemEvidenceService->updateStatus($evidence, $request->validated()['status']);

        return ApiResponse::success(new ProblemEvidenceResource($updated), 'Evidence status updated successfully.');
    }
}
