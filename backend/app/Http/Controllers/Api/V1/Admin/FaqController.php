<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Faq\StoreFaqRequest;
use App\Http\Requests\Faq\UpdateFaqRequest;
use App\Http\Resources\FaqResource;
use App\Http\Responses\ApiResponse;
use App\Models\Faq;
use App\Services\FaqService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FaqController extends Controller
{
    public function __construct(
        protected FaqService $faqService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->faqService->listAdmin($request->query());

        return ApiResponse::paginated($paginator, FaqResource::class);
    }

    public function store(StoreFaqRequest $request): JsonResponse
    {
        $faq = $this->faqService->create($request->validated());

        return ApiResponse::success(new FaqResource($faq), 'FAQ created successfully.', 201);
    }

    public function show(int $id): JsonResponse
    {
        $faq = $this->faqService->findAdminById($id);

        if (! $faq) {
            return ApiResponse::error('FAQ not found.', [], 404);
        }

        return ApiResponse::success(new FaqResource($faq), 'OK');
    }

    public function update(UpdateFaqRequest $request, int $id): JsonResponse
    {
        $faq = $this->faqService->findAdminById($id);

        if (! $faq) {
            return ApiResponse::error('FAQ not found.', [], 404);
        }

        $updated = $this->faqService->update($faq, $request->validated());

        return ApiResponse::success(new FaqResource($updated), 'FAQ updated successfully.');
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $faq = $this->faqService->findAdminById($id);

        if (! $faq) {
            return ApiResponse::error('FAQ not found.', [], 404);
        }

        $data = $request->validate([
            'status' => ['required', Rule::in([Faq::STATUS_ACTIVE, Faq::STATUS_INACTIVE])],
        ]);

        $updated = $this->faqService->updateStatus($faq, $data['status']);

        return ApiResponse::success(new FaqResource($updated), 'FAQ status updated successfully.');
    }
}
