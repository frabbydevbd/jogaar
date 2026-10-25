<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Http\Responses\ApiResponse;
use App\Services\SiteSettingService;
use Illuminate\Http\JsonResponse;

/**
 * SEO defaults + GA4/GTM/Meta Pixel IDs — see
 * docs/SEO_AND_TRACKING_DESIGN.md.
 */
class SiteSettingController extends Controller
{
    public function __construct(
        protected SiteSettingService $siteSettingService,
    ) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success($this->siteSettingService->all(), 'OK');
    }

    public function update(UpdateSiteSettingsRequest $request): JsonResponse
    {
        $settings = $this->siteSettingService->update($request->validated(), $request->user());

        return ApiResponse::success($settings, 'Site settings updated successfully.');
    }
}
