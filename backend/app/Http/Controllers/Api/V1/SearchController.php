<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Search\SearchServiceInterface;
use Illuminate\Http\JsonResponse;

/**
 * Global search across published Problems and active Categories/
 * Industries/Locations — see docs/API_DOCUMENTATION.md §7. Depends only
 * on SearchServiceInterface, never the concrete MysqlSearchService, so a
 * dedicated search engine can be swapped in later (see the interface's
 * own binding in AppServiceProvider::register()) without touching this
 * controller or the response contract.
 */
class SearchController extends Controller
{
    protected const DEFAULT_PER_TYPE = 10;

    protected const MAX_PER_TYPE = 50;

    public function __construct(
        protected SearchServiceInterface $searchService,
    ) {}

    public function search(SearchRequest $request): JsonResponse
    {
        $perType = (int) ($request->validated('per_type') ?: self::DEFAULT_PER_TYPE);
        $perType = min(max($perType, 1), self::MAX_PER_TYPE);

        $results = $this->searchService->search($request->validated('q'), $perType);

        return ApiResponse::success($results, 'OK');
    }
}
