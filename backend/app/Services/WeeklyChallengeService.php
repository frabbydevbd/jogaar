<?php

namespace App\Services;

use App\Models\Problem;
use App\Models\User;
use App\Models\WeeklyChallenge;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * See docs/WEEKLY_CHALLENGE_DESIGN.md. Mirrors FaqService/CmsPageService's
 * exact admin-CRUD + status-toggle shape — no delete route, `archived` is
 * the "removed" state, same as every other admin content model in this
 * project.
 */
class WeeklyChallengeService
{
    protected const ADMIN_PER_PAGE = 20;

    protected const ADMIN_MAX_PER_PAGE = 100;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listAdmin(array $filters): LengthAwarePaginator
    {
        $query = WeeklyChallenge::query()->with('problem:id,slug,title,title_bn');

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('title_bn', 'like', "%{$search}%");
            });
        }

        if (in_array($filters['status'] ?? null, WeeklyChallenge::STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        $perPage = $this->clampPerPage($filters['per_page'] ?? null);

        return $query->orderByDesc('week_start')->orderBy('id')->paginate($perPage);
    }

    public function findAdminById(int $id): ?WeeklyChallenge
    {
        return WeeklyChallenge::query()->with('problem:id,slug,title,title_bn')->find($id);
    }

    /**
     * The one challenge the public endpoint ever returns — see §3/§5 of
     * the design doc. `null` means "nothing active right now," a normal,
     * expected state, not an error.
     */
    public function findCurrentPublic(): ?WeeklyChallenge
    {
        return WeeklyChallenge::query()
            ->current()
            ->whereHas('problem', fn ($q) => $q->published())
            ->with(['problem' => fn ($q) => $q->with(['category', 'industry', 'location'])])
            ->orderByDesc('week_start')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $creator): WeeklyChallenge
    {
        $this->assertProblemIsPublished((int) $data['problem_id']);

        $data['status'] = $data['status'] ?? WeeklyChallenge::STATUS_DRAFT;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['created_by'] = $creator?->id;

        if ($data['status'] === WeeklyChallenge::STATUS_ACTIVE) {
            $this->assertNoOverlap($data['week_start'], $data['week_end']);
        }

        return WeeklyChallenge::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(WeeklyChallenge $challenge, array $data): WeeklyChallenge
    {
        if (isset($data['problem_id'])) {
            $this->assertProblemIsPublished((int) $data['problem_id']);
        }

        $weekStart = $data['week_start'] ?? $challenge->week_start->toDateString();
        $weekEnd = $data['week_end'] ?? $challenge->week_end->toDateString();
        $status = $data['status'] ?? $challenge->status;

        if ($status === WeeklyChallenge::STATUS_ACTIVE) {
            $this->assertNoOverlap($weekStart, $weekEnd, excludeId: $challenge->id);
        }

        $challenge->update($data);

        return $challenge->fresh();
    }

    public function updateStatus(WeeklyChallenge $challenge, string $status): WeeklyChallenge
    {
        if ($status === WeeklyChallenge::STATUS_ACTIVE) {
            $this->assertNoOverlap($challenge->week_start->toDateString(), $challenge->week_end->toDateString(), excludeId: $challenge->id);
        }

        $challenge->update(['status' => $status]);

        return $challenge->fresh();
    }

    protected function assertProblemIsPublished(int $problemId): void
    {
        $isPublished = Problem::query()->published()->whereKey($problemId)->exists();

        if (! $isPublished) {
            throw ValidationException::withMessages([
                'problem_id' => 'The selected problem must be published.',
            ]);
        }
    }

    /**
     * No two *active* challenges may ever cover the same day — see §3 of
     * the design doc. Draft/archived challenges are never checked; only
     * `active` rows need a unique, unambiguous "the current one" answer.
     */
    protected function assertNoOverlap(string $weekStart, string $weekEnd, ?int $excludeId = null): void
    {
        $overlaps = WeeklyChallenge::query()
            ->active()
            ->when($excludeId, fn ($q) => $q->whereKeyNot($excludeId))
            ->where('week_start', '<=', $weekEnd)
            ->where('week_end', '>=', $weekStart)
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([
                'week_start' => 'This week range overlaps an existing active weekly challenge.',
            ]);
        }
    }

    protected function clampPerPage(mixed $value): int
    {
        $perPage = (int) ($value ?: self::ADMIN_PER_PAGE);

        return min(max($perPage, 1), self::ADMIN_MAX_PER_PAGE);
    }
}
