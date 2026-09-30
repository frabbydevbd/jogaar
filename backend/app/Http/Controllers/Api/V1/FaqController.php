<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FaqResource;
use App\Http\Responses\ApiResponse;
use App\Services\FaqService;
use Illuminate\Http\JsonResponse;

class FaqController extends Controller
{
    public function __construct(
        protected FaqService $faqService,
    ) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success(FaqResource::collection($this->faqService->listPublic()), 'OK');
    }
}
