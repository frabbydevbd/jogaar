<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * The single place anything is ever written to `analytics_events` — see
 * docs/ANALYTICS_DESIGN.md. Every existing lifecycle Service calls
 * `record()` directly at the relevant point (no Event/Listener layer
 * introduced for this — `app/Events`/`app/Listeners` don't exist anywhere
 * in this codebase, and this project's own convention is "integrate in
 * the existing Service," exactly as NotificationService/
 * ProblemStatusChanged did for the Notifications phase).
 */
class AnalyticsService
{
    /**
     * Never allowed to break the caller's own action — a write failure
     * here (e.g. a transient DB issue) is swallowed and reported, not
     * thrown, so a Problem submission/validation/comment/etc. can never
     * fail because analytics recording failed.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(string $eventName, ?User $user, ?string $entityType = null, ?int $entityId = null, ?array $metadata = null): void
    {
        try {
            AnalyticsEvent::create([
                'user_id' => $user?->id,
                'event_name' => $eventName,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'metadata' => $metadata,
                'occurred_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Per-event-name counts within [from, to] — the admin analytics
     * dashboard's one query shape, reused for every metric. All event
     * names requested are always present in the result, even at zero, so
     * the frontend never has to guard against a missing key — same
     * convention as DashboardService::countByStatus().
     *
     * @param  array<int, string>  $eventNames
     * @return array<string, int>
     */
    public function countsByEvent(array $eventNames, Carbon $from, Carbon $to): array
    {
        $counts = AnalyticsEvent::query()
            ->whereIn('event_name', $eventNames)
            ->whereBetween('occurred_at', [$from, $to])
            ->selectRaw('event_name, count(*) as aggregate')
            ->groupBy('event_name')
            ->pluck('aggregate', 'event_name');

        return collect($eventNames)
            ->mapWithKeys(fn (string $name) => [$name => (int) ($counts[$name] ?? 0)])
            ->all();
    }

    /**
     * Distinct users who triggered any of the given events in range — the
     * "active users" metric. `DISTINCT user_id`, never a raw event count
     * (one user firing ten events must count once, not ten times) —
     * same double-counting caution as DashboardService's
     * `validated_problems`/`unique_builders`.
     *
     * @param  array<int, string>  $eventNames
     */
    public function activeUserCount(array $eventNames, Carbon $from, Carbon $to): int
    {
        return AnalyticsEvent::query()
            ->whereIn('event_name', $eventNames)
            ->whereBetween('occurred_at', [$from, $to])
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->count('user_id');
    }

    /**
     * The admin `/admin/analytics` dashboard's one summary payload — see
     * docs/ANALYTICS_DESIGN.md. `total_users` is the only all-time
     * snapshot field (mirrors DashboardService::summary()'s own
     * `total_users`); every other field is scoped to [from, to]. No
     * `analytics_daily_stats` table — this runs live `COUNT`/`GROUP BY`
     * queries against `analytics_events` on every request, same "dynamic
     * aggregation, revisit only if a real load problem is observed"
     * posture as DashboardService itself.
     *
     * @return array<string, mixed>
     */
    public function summary(Carbon $from, Carbon $to): array
    {
        $counts = $this->countsByEvent(AnalyticsEvent::EVENT_NAMES, $from, $to);

        return [
            'total_users' => User::query()->count(),
            'new_users' => User::query()->whereBetween('created_at', [$from, $to])->count(),
            'active_users' => $this->activeUserCount(AnalyticsEvent::EVENT_NAMES, $from, $to),
            'new_problems' => $counts[AnalyticsEvent::PROBLEM_CREATED],
            'problems_submitted_for_review' => $counts[AnalyticsEvent::PROBLEM_SUBMITTED_FOR_REVIEW],
            'published_problems' => $counts[AnalyticsEvent::PROBLEM_PUBLISHED],
            'validations' => [
                'created' => $counts[AnalyticsEvent::PROBLEM_VALIDATION_CREATED],
                'retracted' => $counts[AnalyticsEvent::PROBLEM_VALIDATION_RETRACTED],
            ],
            'builder_commitments' => [
                'created' => $counts[AnalyticsEvent::BUILDER_COMMITMENT_CREATED],
                'retracted' => $counts[AnalyticsEvent::BUILDER_COMMITMENT_RETRACTED],
            ],
            'new_solutions' => $counts[AnalyticsEvent::SOLUTION_CREATED],
            'solutions_submitted_for_review' => $counts[AnalyticsEvent::SOLUTION_SUBMITTED_FOR_REVIEW],
            'published_solutions' => $counts[AnalyticsEvent::SOLUTION_PUBLISHED],
            'solution_signals' => [
                'created' => $counts[AnalyticsEvent::SOLUTION_SIGNAL_CREATED],
                'retracted' => $counts[AnalyticsEvent::SOLUTION_SIGNAL_RETRACTED],
            ],
            'solution_feedback' => [
                'created' => $counts[AnalyticsEvent::SOLUTION_FEEDBACK_CREATED],
                'deleted' => $counts[AnalyticsEvent::SOLUTION_FEEDBACK_DELETED],
            ],
            'comments' => [
                'created' => $counts[AnalyticsEvent::COMMENT_CREATED],
                'deleted' => $counts[AnalyticsEvent::COMMENT_DELETED],
            ],
            'problem_views' => $counts[AnalyticsEvent::PROBLEM_VIEW],
            'solution_views' => $counts[AnalyticsEvent::SOLUTION_VIEW],
            'problem_searches' => $counts[AnalyticsEvent::PROBLEM_SEARCH],
            'solution_searches' => $counts[AnalyticsEvent::SOLUTION_SEARCH],
        ];
    }
}
