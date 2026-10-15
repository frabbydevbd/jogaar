<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Http\Responses\ApiResponse;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The authenticated caller's own notifications — see
 * docs/NOTIFICATIONS_DESIGN.md. Every method goes through
 * NotificationService, which scopes every query through
 * `$user->notifications()` — there is no code path here that can read or
 * mutate another user's row. A missing/foreign id is a 404, same
 * not-found-not-forbidden convention as MyProblemController/
 * MySolutionController.
 */
class MyNotificationController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->notificationService->listForUser($request->user(), $request->query());

        return ApiResponse::paginated($paginator, NotificationResource::class);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'unread_count' => $this->notificationService->unreadCountForUser($request->user()),
        ], 'OK');
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $notification = $this->notificationService->findOwnById($request->user(), $id);

        if (! $notification) {
            return ApiResponse::error('Notification not found.', [], 404);
        }

        $updated = $this->notificationService->markAsRead($notification);

        return ApiResponse::success(new NotificationResource($updated), 'Notification marked as read.');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $this->notificationService->markAllAsReadForUser($request->user());

        return ApiResponse::success(null, 'All notifications marked as read.');
    }
}
