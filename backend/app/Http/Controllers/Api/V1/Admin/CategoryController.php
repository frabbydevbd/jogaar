<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Responses\ApiResponse;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->categoryService->listAdmin($request->query());

        return ApiResponse::paginated($paginator, CategoryResource::class);
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->categoryService->create($request->validated());

        return ApiResponse::success(new CategoryResource($category), 'Category created successfully.', 201);
    }

    public function show(Category $category): JsonResponse
    {
        $category->load(['parent:id,name,name_bn,slug', 'children']);

        return ApiResponse::success(new CategoryResource($category), 'OK');
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $updated = $this->categoryService->update($category, $request->validated());

        return ApiResponse::success(new CategoryResource($updated), 'Category updated successfully.');
    }

    public function updateStatus(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Category::STATUS_ACTIVE, Category::STATUS_INACTIVE])],
        ]);

        $updated = $this->categoryService->updateStatus($category, $data['status']);

        return ApiResponse::success(new CategoryResource($updated), 'Category status updated successfully.');
    }
}
