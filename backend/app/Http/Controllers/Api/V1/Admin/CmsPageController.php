<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CmsPage\StoreCmsPageRequest;
use App\Http\Requests\CmsPage\UpdateCmsPageRequest;
use App\Http\Resources\CmsPageResource;
use App\Http\Responses\ApiResponse;
use App\Models\CmsPage;
use App\Services\CmsPageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CmsPageController extends Controller
{
    public function __construct(
        protected CmsPageService $cmsPageService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->cmsPageService->listAdmin($request->query());

        return ApiResponse::paginated($paginator, CmsPageResource::class);
    }

    public function store(StoreCmsPageRequest $request): JsonResponse
    {
        $page = $this->cmsPageService->create($request->validated());

        return ApiResponse::success(new CmsPageResource($page), 'Page created successfully.', 201);
    }

    public function show(int $id): JsonResponse
    {
        $page = $this->cmsPageService->findAdminById($id);

        if (! $page) {
            return ApiResponse::error('Page not found.', [], 404);
        }

        return ApiResponse::success(new CmsPageResource($page), 'OK');
    }

    public function update(UpdateCmsPageRequest $request, int $id): JsonResponse
    {
        $page = $this->cmsPageService->findAdminById($id);

        if (! $page) {
            return ApiResponse::error('Page not found.', [], 404);
        }

        $updated = $this->cmsPageService->update($page, $request->validated());

        return ApiResponse::success(new CmsPageResource($updated), 'Page updated successfully.');
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $page = $this->cmsPageService->findAdminById($id);

        if (! $page) {
            return ApiResponse::error('Page not found.', [], 404);
        }

        $data = $request->validate([
            'status' => ['required', Rule::in([CmsPage::STATUS_DRAFT, CmsPage::STATUS_PUBLISHED])],
        ]);

        $updated = $this->cmsPageService->updateStatus($page, $data['status']);

        return ApiResponse::success(new CmsPageResource($updated), 'Page status updated successfully.');
    }
}
