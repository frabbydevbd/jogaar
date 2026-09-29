<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Problem\UpdateProblemReportStatusRequest;
use App\Http\Resources\ProblemReportResource;
use App\Http\Responses\ApiResponse;
use App\Models\ProblemReport;
use App\Services\ProblemReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProblemReportController extends Controller
{
    public function __construct(
        protected ProblemReportService $problemReportService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->problemReportService->listAdmin($request->query());

        return ApiResponse::paginated($paginator, ProblemReportResource::class);
    }

    public function show(int $id): JsonResponse
    {
        $report = $this->problemReportService->findAdminById($id);

        if (! $report) {
            return ApiResponse::error('Report not found.', [], 404);
        }

        return ApiResponse::success(new ProblemReportResource($report), 'OK');
    }

    public function updateStatus(UpdateProblemReportStatusRequest $request, ProblemReport $report): JsonResponse
    {
        $updated = $this->problemReportService->updateStatus($report, $request->validated()['status'], $request->user());

        return ApiResponse::success(new ProblemReportResource($updated), 'Report status updated successfully.');
    }
}
