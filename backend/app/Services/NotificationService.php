<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Owns every query against the caller's own `notifications` table rows —
 * see docs/NOTIFICATIONS_DESIGN.md. Every method is scoped through
 * `$user->notifications()` (Laravel's own `Notifiable::notifications()`
 * morphMany relation), never a bare `DatabaseNotification::query()` — this
 * is what guarantees one user can never read or mark another user's
 * notification, structurally, not via an extra ownership check.
 */
class NotificationService
{
    protected const PER_PAGE = 20;

    protected const MAX_PER_PAGE = 100;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listForUser(User $user, array $filters = []): LengthAwarePaginator
    {
        $perPage = $this->clampPerPage($filters['per_page'] ?? null);

        return $user->notifications()->paginate($perPage);
    }

    public function unreadCountForUser(User $user): int
    {
        return $user->unreadNotifications()->count();
    }

    /**
     * A missing/foreign id is null, not an exception — the controller
     * turns that into a 404, same not-found-not-forbidden convention
     * every other owned-resource lookup in this project already uses.
     */
    public function findOwnById(User $user, string $id): ?DatabaseNotification
    {
        return $user->notifications()->find($id);
    }

    /**
     * Idempotent by construction: `markAsRead()` on an already-read
     * notification is a documented Laravel no-op (it only writes
     * `read_at` when it's currently null), so calling this twice never
     * errors or double-writes.
     */
    public function markAsRead(DatabaseNotification $notification): DatabaseNotification
    {
        $notification->markAsRead();

        return $notification->fresh();
    }

    public function markAllAsReadForUser(User $user): void
    {
        $user->unreadNotifications->markAsRead();
    }

    protected function clampPerPage(mixed $value): int
    {
        $perPage = (int) ($value ?: self::PER_PAGE);

        return min(max($perPage, 1), self::MAX_PER_PAGE);
    }
}
