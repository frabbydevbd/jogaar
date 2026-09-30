<?php

namespace App\Services;

use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Minimal, no-new-table builder directory — see
 * docs/BUILDER_DOMAIN_DESIGN.md §3/§7 and the Phase 5.16 status note. A
 * "builder" is not a distinct entity; it's any User with at least one
 * problem_builders row. Same {id, name} privacy ceiling
 * ProblemBuilderService::listPublic() already established — never email,
 * never any other User field. Deliberately no profile/bio/skills, no
 * "become a builder" flow, no ranking beyond a plain commitment count.
 */
class BuilderService
{
    protected const PUBLIC_PER_PAGE = 20;

    protected const PUBLIC_MAX_PER_PAGE = 100;

    /**
     * Distinct users with >=1 commitment, paginated, each with a plain
     * COUNT(*) of their own problem_builders rows — never a weighted or
     * "reputation" figure. Optional simple name search, mirroring the
     * single-word LIKE precedent already used elsewhere for admin listing
     * search (e.g. CategoryService::listAdmin()) — nothing more elaborate.
     */
    public function listPublic(array $filters = []): LengthAwarePaginator
    {
        $perPage = $this->clampPerPage($filters['per_page'] ?? null);

        $query = User::query()
            ->select(['users.id', 'users.name'])
            ->selectRaw('count(problem_builders.id) as commitment_count')
            ->join('problem_builders', 'problem_builders.user_id', '=', 'users.id')
            ->groupBy('users.id', 'users.name');

        if (filled($filters['search'] ?? null)) {
            $query->where('users.name', 'like', '%'.$filters['search'].'%');
        }

        // Deliberately NOT ordered by commitment_count — sorting "most
        // commitments first" would turn a plain, honest count into a
        // de facto leaderboard/ranking, exactly the inflation-prone
        // framing docs/BUILDER_DOMAIN_DESIGN.md's "Phase 5.16 status"
        // section rules out (same discipline already applied to
        // rejecting a persisted opportunity_score). Ordered by name
        // instead — a neutral, non-comparative default.
        return $query->orderBy('users.name')->paginate($perPage);
    }

    /**
     * A builder's public detail — {id, name} plus only their PUBLISHED
     * commitments. A commitment on a draft/pending/rejected/archived
     * problem must never leak that problem's existence here — those
     * problems are never public anywhere else either, so this stays
     * consistent rather than creating a new leak surface.
     *
     * Null (never a "builder" with zero commitments — not every User row
     * is a directory entry) when the user has no commitments at all.
     */
    public function findPublicById(int $userId): ?array
    {
        $user = User::query()->find($userId);

        if (! $user) {
            return null;
        }

        $commitmentCount = ProblemBuilder::query()->where('user_id', $userId)->count();

        if ($commitmentCount === 0) {
            return null;
        }

        $problems = Problem::query()
            ->published()
            ->whereIn('id', ProblemBuilder::query()->where('user_id', $userId)->pluck('problem_id'))
            ->with('category:id,name,name_bn,slug')
            ->orderByDesc('published_at')
            ->get()
            ->map(fn (Problem $problem) => [
                'id' => $problem->id,
                'title' => $problem->title,
                'slug' => $problem->slug,
                'category' => $problem->category ? [
                    'id' => $problem->category->id,
                    'name' => $problem->category->name,
                    'name_bn' => $problem->category->name_bn,
                    'slug' => $problem->category->slug,
                ] : null,
                'published_at' => $problem->published_at,
            ])
            ->all();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'commitment_count' => $commitmentCount,
            'problems' => $problems,
        ];
    }

    protected function clampPerPage(mixed $value): int
    {
        $perPage = (int) ($value ?: self::PUBLIC_PER_PAGE);

        return min(max($perPage, 1), self::PUBLIC_MAX_PER_PAGE);
    }
}
