<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CmsPageResource;
use App\Http\Responses\ApiResponse;
use App\Services\CmsPageService;
use Illuminate\Http\JsonResponse;

class CmsPageController extends Controller
{
    public function __construct(
        protected CmsPageService $cmsPageService,
    ) {}

    public function index(): JsonResponse
    {
        $pages = $this->cmsPageService->listPublic();

        return ApiResponse::success(CmsPageResource::collection($pages), 'OK');
    }

    public function show(string $slug): JsonResponse
    {
        $page = $this->cmsPageService->findPublicBySlug($slug);

        if (! $page) {
            return ApiResponse::error('Page not found.', [], 404);
        }

        return ApiResponse::success(new CmsPageResource($page), 'OK');
    }
}
