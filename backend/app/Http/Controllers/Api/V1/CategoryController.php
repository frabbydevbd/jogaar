<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Responses\ApiResponse;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->categoryService->listPublic($request->query());

        return ApiResponse::paginated($paginator, CategoryResource::class);
    }

    public function show(string $slug): JsonResponse
    {
        $category = $this->categoryService->findPublicBySlug($slug);

        if (! $category) {
            return ApiResponse::error('Category not found.', [], 404);
        }

        return ApiResponse::success(new CategoryResource($category), 'OK');
    }
}
