<?php

namespace App\Services;

use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\ProblemValidation;
use App\Models\Solution;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Public "Problem Pulse" — an observational snapshot of recent activity,
 * not a ranking system. See docs/PROBLEM_PULSE_DESIGN.md. Every number here
 * is a live query at request time; there is no persisted snapshot, cache,
 * or analytics table — same "dynamic aggregation, no analytics
 * infrastructure" posture as DashboardService, and this feature doesn't
 * introduce one either.
 *
 * Sections are ordered by recency of activity (most recent first), never by
 * activity volume — deliberately avoids anything that reads as a trending/
 * opportunity/popularity score. The only numbers ever shown are plain
 * counts, always labeled as counts, never as a score.
 */
class ProblemPulseService
{
    /**
     * The one period definition this feature uses — a rolling 7-day window
     * ending now, not a calendar week. Nothing else in this codebase has an
     * existing period/date-range helper to reuse (confirmed by audit), so
     * this is deliberately the smallest implementation necessary rather
     * than a new shared date-helper class.
     */
    protected const PERIOD_DAYS = 7;

    protected const SECTION_LIMIT = 9;

    /**
     * @return array<string, mixed>
     */
    public function getPulse(): array
    {
        $to = Carbon::now();
        $from = $to->copy()->subDays(self::PERIOD_DAYS);

        return [
            'summary' => $this->summary($from),
            'sections' => [
                'new_problems' => $this->newProblems($from),
                'recently_validated' => $this->recentlyValidated($from),
                'builders_working' => $this->buildersWorking($from),
                'recent_solutions' => $this->recentSolutions($from),
            ],
            'period' => [
                'label' => 'This Week',
                'from' => $from->toIso8601String(),
                'to' => $to->toIso8601String(),
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    protected function summary(Carbon $from): array
    {
        return [
            'new_problems' => Problem::query()->published()->where('published_at', '>=', $from)->count(),
            'new_validations' => ProblemValidation::query()
                ->where('created_at', '>=', $from)
                ->whereHas('problem', fn ($query) => $query->published())
                ->count(),
            // Distinct builders, not raw commitment rows — mirrors
            // DashboardService::summary()'s all-time `unique_builders`,
            // just scoped to the period.
            'new_builders' => ProblemBuilder::query()
                ->where('created_at', '>=', $from)
                ->whereHas('problem', fn ($query) => $query->published())
                ->distinct('user_id')
                ->count('user_id'),
            'new_solutions' => Solution::query()->published()->where('published_at', '>=', $from)->count(),
        ];
    }

    /**
     * @return Collection<int, Problem>
     */
    protected function newProblems(Carbon $from): Collection
    {
        return Problem::query()
            ->published()
            ->where('published_at', '>=', $from)
            ->with(['category', 'industry', 'location'])
            ->orderByDesc('published_at')
            ->limit(self::SECTION_LIMIT)
            ->get();
    }

    /**
     * @return Collection<int, Problem>
     */
    protected function recentlyValidated(Carbon $from): Collection
    {
        $activity = ProblemValidation::query()
            ->where('created_at', '>=', $from)
            ->selectRaw('problem_id, count(*) as recent_count, max(created_at) as last_activity')
            ->groupBy('problem_id')
            ->orderByDesc('last_activity')
            ->limit(self::SECTION_LIMIT)
            ->get();

        return $this->hydrateWithRecentCount($activity, 'recent_validation_count');
    }

    /**
     * @return Collection<int, Problem>
     */
    protected function buildersWorking(Carbon $from): Collection
    {
        $activity = ProblemBuilder::query()
            ->where('created_at', '>=', $from)
            ->selectRaw('problem_id, count(*) as recent_count, max(created_at) as last_activity')
            ->groupBy('problem_id')
            ->orderByDesc('last_activity')
            ->limit(self::SECTION_LIMIT)
            ->get();

        return $this->hydrateWithRecentCount($activity, 'recent_builder_count');
    }

    /**
     * Shared by recentlyValidated()/buildersWorking(): both start from a
     * GROUP BY over an activity table (one query, no N+1), then need the
     * actual published-only Problem rows back in that same recency order
     * with one count attached — the same dynamic-attribute-attachment
     * pattern ProblemController::show() already uses for
     * validation_summary/builder_count on a single problem, just applied
     * to a list. A second, single `whereIn` query fetches every needed
     * Problem row at once.
     *
     * @param  Collection<int, object{problem_id: int, recent_count: int}>  $activity
     * @return Collection<int, Problem>
     */
    protected function hydrateWithRecentCount(Collection $activity, string $attribute): Collection
    {
        if ($activity->isEmpty()) {
            return collect();
        }

        $problems = Problem::query()
            ->published()
            ->whereIn('id', $activity->pluck('problem_id'))
            ->with(['category', 'industry', 'location'])
            ->get()
            ->keyBy('id');

        return $activity
            ->map(fn ($row) => $problems->get($row->problem_id))
            // A problem can have activity in the window but no longer be
            // published (e.g. archived mid-window) — drop it rather than
            // leak a non-public problem's existence via this section.
            ->filter()
            ->values()
            ->each(function (Problem $problem) use ($activity, $attribute) {
                $row = $activity->firstWhere('problem_id', $problem->id);
                $problem->setAttribute($attribute, (int) $row->recent_count);
            });
    }

    /**
     * @return Collection<int, Solution>
     */
    protected function recentSolutions(Carbon $from): Collection
    {
        return Solution::query()
            ->published()
            ->where('published_at', '>=', $from)
            ->with(['problem:id,slug,title', 'user:id,name'])
            ->orderByDesc('published_at')
            ->limit(self::SECTION_LIMIT)
            ->get();
    }
}
