<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BuilderResource;
use App\Http\Responses\ApiResponse;
use App\Services\BuilderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Minimal, no-new-table public builder directory — see
 * docs/BUILDER_DOMAIN_DESIGN.md §3/§7 and the Phase 5.16 status note.
 * Public, no auth — same as every other public reference/discovery
 * endpoint (Problems/Categories/etc.).
 */
class BuilderController extends Controller
{
    public function __construct(
        protected BuilderService $builderService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->builderService->listPublic($request->query());

        return ApiResponse::paginated($paginator, BuilderResource::class);
    }

    public function show(int $id): JsonResponse
    {
        $builder = $this->builderService->findPublicById($id);

        if (! $builder) {
            return ApiResponse::error('Builder not found.', [], 404);
        }

        return ApiResponse::success(new BuilderResource((object) $builder), 'OK');
    }
}
