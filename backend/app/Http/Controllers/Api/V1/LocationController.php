<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\LocationResource;
use App\Http\Responses\ApiResponse;
use App\Services\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(
        protected LocationService $locationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->locationService->listPublic($request->query());

        return ApiResponse::paginated($paginator, LocationResource::class);
    }

    public function show(string $slug): JsonResponse
    {
        $location = $this->locationService->findPublicBySlug($slug);

        if (! $location) {
            return ApiResponse::error('Location not found.', [], 404);
        }

        return ApiResponse::success(new LocationResource($location), 'OK');
    }
}
