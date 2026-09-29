<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Location\StoreLocationRequest;
use App\Http\Requests\Location\UpdateLocationRequest;
use App\Http\Resources\LocationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Location;
use App\Services\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    public function __construct(
        protected LocationService $locationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->locationService->listAdmin($request->query());

        return ApiResponse::paginated($paginator, LocationResource::class);
    }

    public function store(StoreLocationRequest $request): JsonResponse
    {
        $location = $this->locationService->create($request->validated());

        return ApiResponse::success(new LocationResource($location), 'Location created successfully.', 201);
    }

    public function show(Location $location): JsonResponse
    {
        $location->load('parent:id,name,name_bn,slug,type');

        return ApiResponse::success(new LocationResource($location), 'OK');
    }

    public function update(UpdateLocationRequest $request, Location $location): JsonResponse
    {
        $updated = $this->locationService->update($location, $request->validated());

        return ApiResponse::success(new LocationResource($updated), 'Location updated successfully.');
    }

    public function updateStatus(Request $request, Location $location): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Location::STATUS_ACTIVE, Location::STATUS_INACTIVE])],
        ]);

        $updated = $this->locationService->updateStatus($location, $data['status']);

        return ApiResponse::success(new LocationResource($updated), 'Location status updated successfully.');
    }
}
