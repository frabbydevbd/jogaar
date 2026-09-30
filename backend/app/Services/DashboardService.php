<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Location;
use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\ProblemValidation;
use App\Models\Solution;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Admin dashboard KPIs — see docs/ADMIN_MODULES.md §2. Every number here is
 * a live query at request time; there is no persisted snapshot, cache, or
 * analytics table (no `analytics_daily_stats`, no Redis) — consistent with
 * this project's repeated "dynamic aggregation, revisit only if a real
 * load problem is observed" posture (docs/PROBLEM_OPPORTUNITY_DESIGN.md
 * §12). Deliberately excludes page views, submission/validation velocity,
 * and a "trending problems" list — that all needs infrastructure this
 * project doesn't have and PROBLEM_OPPORTUNITY_DESIGN.md §6 explicitly
 * defers pending real evidence a metric like that is needed.
 */
class DashboardService
{
    protected const PROBLEM_STATUSES = [
        Problem::STATUS_DRAFT, Problem::STATUS_PENDING_REVIEW, Problem::STATUS_PUBLISHED,
        Problem::STATUS_REJECTED, Problem::STATUS_ARCHIVED,
    ];

    protected const TOP_LIMIT = 5;

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return [
            'total_users' => User::query()->count(),
            'total_problems' => Problem::query()->count(),
            'problems_by_status' => $this->countByStatus(Problem::query(), self::PROBLEM_STATUSES),
            'validated_problems' => ProblemValidation::query()->distinct('problem_id')->count('problem_id'),
            'validation_totals' => $this->validationTotals(),
            'unique_builders' => ProblemBuilder::query()->distinct('user_id')->count('user_id'),
            'solutions_by_status' => $this->countByStatus(Solution::query(), Solution::STATUSES),
            'top_categories' => $this->topByPublishedProblemCount(Category::class, 'category_id'),
            'top_locations' => $this->topByPublishedProblemCount(Location::class, 'location_id'),
        ];
    }

    /**
     * One GROUP BY query per call — all given status keys are always
     * present in the result, even at zero, so the frontend never has to
     * guard against a missing key.
     *
     * @param  array<int, string>  $statuses
     * @return array<string, int>
     */
    protected function countByStatus(Builder $query, array $statuses): array
    {
        $counts = $query
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return collect($statuses)
            ->mapWithKeys(fn (string $status) => [$status => (int) ($counts[$status] ?? 0)])
            ->all();
    }

    /**
     * Same GROUP BY pattern as ProblemValidationService::summary(), just
     * unscoped to a single problem — every signal type is always present.
     *
     * @return array<string, int>
     */
    protected function validationTotals(): array
    {
        $counts = ProblemValidation::query()
            ->selectRaw('signal_type, count(*) as aggregate')
            ->groupBy('signal_type')
            ->pluck('aggregate', 'signal_type');

        return collect(ProblemValidation::SIGNAL_TYPES)
            ->mapWithKeys(fn (string $type) => [$type => (int) ($counts[$type] ?? 0)])
            ->all();
    }

    /**
     * Top N categories/locations by published-problem count — a plain
     * GROUP BY/ORDER BY/LIMIT on `problems`' own indexed category_id/
     * location_id column (see the migration's `$table->index(...)` calls),
     * joined back to the small reference table for name/slug. Noted as a
     * query worth watching at real scale, but not preemptively optimized
     * (indexed already; no measured cost yet to justify more).
     *
     * @return array<int, array{id: int, name: string, name_bn: ?string, slug: ?string, count: int}>
     */
    protected function topByPublishedProblemCount(string $modelClass, string $foreignKey): array
    {
        $counts = Problem::query()
            ->published()
            ->whereNotNull($foreignKey)
            ->selectRaw("{$foreignKey}, count(*) as aggregate")
            ->groupBy($foreignKey)
            ->orderByDesc('aggregate')
            ->limit(self::TOP_LIMIT)
            ->pluck('aggregate', $foreignKey);

        if ($counts->isEmpty()) {
            return [];
        }

        $records = $modelClass::query()->whereIn('id', $counts->keys())->get(['id', 'name', 'name_bn', 'slug']);

        return $counts->map(fn ($count, $id) => [
            'id' => (int) $id,
            'name' => $records->firstWhere('id', $id)?->name,
            'name_bn' => $records->firstWhere('id', $id)?->name_bn,
            'slug' => $records->firstWhere('id', $id)?->slug,
            'count' => (int) $count,
        ])->values()->all();
    }
}
