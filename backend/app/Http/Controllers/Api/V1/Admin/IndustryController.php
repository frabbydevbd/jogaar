<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Industry\StoreIndustryRequest;
use App\Http\Requests\Industry\UpdateIndustryRequest;
use App\Http\Resources\IndustryResource;
use App\Http\Responses\ApiResponse;
use App\Models\Industry;
use App\Services\IndustryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IndustryController extends Controller
{
    public function __construct(
        protected IndustryService $industryService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->industryService->listAdmin($request->query());

        return ApiResponse::paginated($paginator, IndustryResource::class);
    }

    public function store(StoreIndustryRequest $request): JsonResponse
    {
        $industry = $this->industryService->create($request->validated());

        return ApiResponse::success(new IndustryResource($industry), 'Industry created successfully.', 201);
    }

    public function show(Industry $industry): JsonResponse
    {
        return ApiResponse::success(new IndustryResource($industry), 'OK');
    }

    public function update(UpdateIndustryRequest $request, Industry $industry): JsonResponse
    {
        $updated = $this->industryService->update($industry, $request->validated());

        return ApiResponse::success(new IndustryResource($updated), 'Industry updated successfully.');
    }

    public function updateStatus(Request $request, Industry $industry): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Industry::STATUS_ACTIVE, Industry::STATUS_INACTIVE])],
        ]);

        $updated = $this->industryService->updateStatus($industry, $data['status']);

        return ApiResponse::success(new IndustryResource($updated), 'Industry status updated successfully.');
    }
}
