<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\SitemapService;
use Illuminate\Http\JsonResponse;

class SitemapController extends Controller
{
    public function __construct(
        protected SitemapService $sitemapService,
    ) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success($this->sitemapService->entries(), 'OK');
    }
}
