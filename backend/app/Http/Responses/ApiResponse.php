<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Builds the project's standard API envelope — see docs/API_DOCUMENTATION.md §1.
 */
class ApiResponse
{
    /**
     * @param  array<string, mixed>|null  $meta  Pagination meta (§ API_DOCUMENTATION.md §1) — omitted entirely for non-list responses.
     */
    public static function success(mixed $data = null, string $message = 'OK', int $status = 200, ?array $meta = null): JsonResponse
    {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    /**
     * Wraps a paginator's items through the given Resource class and
     * derives `meta` from it — the one place pagination meta is built, so
     * every list endpoint's shape stays identical.
     */
    public static function paginated(LengthAwarePaginator $paginator, string $resourceClass, string $message = 'OK'): JsonResponse
    {
        return self::success(
            $resourceClass::collection($paginator->items()),
            $message,
            200,
            [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        );
    }

    public static function error(string $message, array $errors = [], int $status = 422): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            // Cast so an empty array still serializes as {} per
            // docs/API_DOCUMENTATION.md §1, not [].
            'errors' => (object) $errors,
        ], $status);
    }
}
