<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UserService
{
    /**
     * Columns a listing may be sorted by — never trust a raw query param
     * as an ORDER BY column.
     */
    protected const SORTABLE_COLUMNS = ['created_at'];

    public function updateProfile(User $user, array $data): User
    {
        $attributes = [
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            // Only touched when the caller actually sent the key — `??`
            // alone would wipe an existing phone to null on any request
            // that simply omits it (an avatar-only update, a future
            // partial-update caller), since `phone` is a plain nullable
            // rule, not `sometimes`.
            'phone' => array_key_exists('phone', $data) ? $data['phone'] : $user->phone,
        ];

        // Same store('<folder>', 'public') pattern as
        // ProblemEvidenceService::create() — the old file is removed only
        // after a new one is actually uploaded, so a failed/absent upload
        // never orphans the user without an avatar.
        if (isset($data['avatar']) && $data['avatar'] instanceof UploadedFile) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            $attributes['avatar_path'] = $data['avatar']->store('avatars', 'public');
        }

        $user->update($attributes);

        return $user->fresh();
    }

    /**
     * The current_password rule (in ChangePasswordRequest) already verified
     * the caller's existing password, so this only ever needs to persist
     * the new one. Regenerating the session id guards against fixation on
     * this device; Sanctum's already-active AuthenticateSession middleware
     * (config/sanctum.php) transparently logs out any *other* session the
     * next time it's used, since its stored password hash no longer
     * matches — no token store to manage under this architecture.
     */
    public function changePassword(User $user, array $data, Request $request): void
    {
        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        $request->session()->regenerate();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function list(array $filters): LengthAwarePaginator
    {
        $query = User::query();

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (in_array($filters['role'] ?? null, [User::ROLE_USER, User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true)) {
            $query->where('role', $filters['role']);
        }

        if (in_array($filters['status'] ?? null, [User::STATUS_ACTIVE, User::STATUS_INACTIVE], true)) {
            $query->where('status', $filters['status']);
        }

        $sort = in_array($filters['sort'] ?? null, self::SORTABLE_COLUMNS, true)
            ? $filters['sort']
            : 'created_at';

        $direction = ($filters['direction'] ?? null) === 'asc' ? 'asc' : 'desc';

        $perPage = (int) ($filters['per_page'] ?? 20);
        $perPage = min(max($perPage, 1), 100);

        return $query->orderBy($sort, $direction)->paginate($perPage);
    }

    public function updateStatus(User $target, string $status): User
    {
        if ($status === User::STATUS_INACTIVE && $this->isOnlyActiveSuperAdmin($target)) {
            throw ValidationException::withMessages([
                'status' => ['The last active super admin cannot be deactivated.'],
            ]);
        }

        $target->update(['status' => $status]);

        return $target->fresh();
    }

    public function updateRole(User $target, string $role, User $actingAdmin): User
    {
        $touchesSuperAdmin = $role === User::ROLE_SUPER_ADMIN || $target->role === User::ROLE_SUPER_ADMIN;

        if ($touchesSuperAdmin && $actingAdmin->role !== User::ROLE_SUPER_ADMIN) {
            throw new AuthorizationException('Only a super admin can grant or revoke the super admin role.');
        }

        if ($role !== User::ROLE_SUPER_ADMIN && $this->isOnlyActiveSuperAdmin($target)) {
            throw ValidationException::withMessages([
                'role' => ['The last active super admin cannot be demoted.'],
            ]);
        }

        $target->update(['role' => $role]);

        return $target->fresh();
    }

    protected function isOnlyActiveSuperAdmin(User $user): bool
    {
        if ($user->role !== User::ROLE_SUPER_ADMIN || $user->status !== User::STATUS_ACTIVE) {
            return false;
        }

        return User::where('role', User::ROLE_SUPER_ADMIN)
            ->where('status', User::STATUS_ACTIVE)
            ->count() <= 1;
    }
}
