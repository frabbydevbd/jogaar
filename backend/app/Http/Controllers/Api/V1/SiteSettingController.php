<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\SiteSettingService;
use App\Services\Sms\SmsManager;
use Illuminate\Http\JsonResponse;

/**
 * Public read of the SEO defaults + tracking IDs the Nuxt frontend renders
 * into every page's <head>. Nothing here is secret — see
 * SiteSettingService's doc-comment.
 */
class SiteSettingController extends Controller
{
    public function __construct(
        protected SiteSettingService $siteSettingService,
        protected SmsManager $sms,
    ) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success([
            ...$this->siteSettingService->all(),
            // Derived, not stored: true only once an SMS provider is
            // configured in .env — the frontend shows phone sign-in then.
            'phone_login_enabled' => $this->sms->isConfigured(),
        ], 'OK');
    }
}
