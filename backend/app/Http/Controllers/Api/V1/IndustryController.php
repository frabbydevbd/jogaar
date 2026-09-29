<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\IndustryResource;
use App\Http\Responses\ApiResponse;
use App\Services\IndustryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IndustryController extends Controller
{
    public function __construct(
        protected IndustryService $industryService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->industryService->listPublic($request->query());

        return ApiResponse::paginated($paginator, IndustryResource::class);
    }

    public function show(string $slug): JsonResponse
    {
        $industry = $this->industryService->findPublicBySlug($slug);

        if (! $industry) {
            return ApiResponse::error('Industry not found.', [], 404);
        }

        return ApiResponse::success(new IndustryResource($industry), 'OK');
    }
}
