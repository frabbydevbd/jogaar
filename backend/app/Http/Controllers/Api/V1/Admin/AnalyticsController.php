<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Admin-only aggregate product analytics — see docs/ANALYTICS_DESIGN.md.
 * No public analytics endpoint exists anywhere in this API; this is the
 * only route that ever reads `analytics_events`.
 */
class AnalyticsController extends Controller
{
    protected const ALLOWED_DAYS = [7, 30, 90];

    protected const DEFAULT_DAYS = 30;

    public function __construct(
        protected AnalyticsService $analyticsService,
    ) {}

    /**
     * `?days=7|30|90` — any other/missing value silently falls back to the
     * default, same "loosely-validated query filter" convention every
     * other admin list endpoint already uses (e.g.
     * Admin\ProblemController::index()'s own `status` filter), not a
     * Form Request 422 for a single display-range toggle.
     */
    public function index(Request $request): JsonResponse
    {
        $days = (int) $request->query('days', self::DEFAULT_DAYS);
        $days = in_array($days, self::ALLOWED_DAYS, true) ? $days : self::DEFAULT_DAYS;

        $to = Carbon::now();
        $from = $to->copy()->subDays($days - 1)->startOfDay();

        return ApiResponse::success([
            'days' => $days,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            ...$this->analyticsService->summary($from, $to),
        ], 'OK');
    }
}
