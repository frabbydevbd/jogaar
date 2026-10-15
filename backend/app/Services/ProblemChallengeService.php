<?php

namespace App\Services;

use App\Models\ProblemChallenge;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Mirrors FaqService's exact shape/conventions — the closest existing
 * precedent for a small, admin-curated, sort_order'd content list with an
 * active/inactive toggle. See docs/CAN_YOU_SOLVE_THIS_DESIGN.md.
 */
class ProblemChallengeService
{
    protected const ADMIN_PER_PAGE = 20;

    protected const ADMIN_MAX_PER_PAGE = 100;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listAdmin(array $filters): LengthAwarePaginator
    {
        $query = ProblemChallenge::query()->with('problem:id,title,slug,status');

        if (in_array($filters['status'] ?? null, [ProblemChallenge::STATUS_ACTIVE, ProblemChallenge::STATUS_INACTIVE], true)) {
            $query->where('status', $filters['status']);
        }

        $perPage = $this->clampPerPage($filters['per_page'] ?? null);

        return $query->orderBy('sort_order')->orderByDesc('id')->paginate($perPage);
    }

    public function findAdminById(int $id): ?ProblemChallenge
    {
        return ProblemChallenge::query()->with('problem:id,title,slug,status')->find($id);
    }

    /**
     * The single current public challenge — active, within its optional
     * schedule window, AND its Problem is still published (re-checked at
     * read time, not just at creation: a Problem can be archived/
     * unpublished after being selected, and this must stop exposing it the
     * moment that happens, not just block new selections — see
     * docs/CAN_YOU_SOLVE_THIS_DESIGN.md). Ties broken by `sort_order` then
     * most recently created — never by any activity/popularity metric.
     */
    public function findPublicCurrent(): ?ProblemChallenge
    {
        return ProblemChallenge::query()
            ->active()
            ->currentlyScheduled()
            ->whereHas('problem', fn ($q) => $q->published())
            ->with(['problem.category', 'problem.industry', 'problem.location'])
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->first();
    }

    public function create(array $data): ProblemChallenge
    {
        $data['status'] = $data['status'] ?? ProblemChallenge::STATUS_INACTIVE;
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return ProblemChallenge::create($data)->load('problem:id,title,slug,status');
    }

    public function update(ProblemChallenge $challenge, array $data): ProblemChallenge
    {
        $challenge->update($data);

        return $challenge->fresh()->load('problem:id,title,slug,status');
    }

    public function updateStatus(ProblemChallenge $challenge, string $status): ProblemChallenge
    {
        $challenge->update(['status' => $status]);

        return $challenge->fresh()->load('problem:id,title,slug,status');
    }

    protected function clampPerPage(mixed $value): int
    {
        $perPage = (int) ($value ?: self::ADMIN_PER_PAGE);

        return min(max($perPage, 1), self::ADMIN_MAX_PER_PAGE);
    }
}
