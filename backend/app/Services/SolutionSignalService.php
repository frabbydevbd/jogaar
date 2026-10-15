<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\Solution;
use App\Models\SolutionSignal;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Structured Solution signals — see docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md
 * §5/§16. One row per (solution, user, signal_type); no status column, no
 * history — a retracted signal is deleted outright, same discipline as
 * ProblemValidationService. Method-for-method parity with that service.
 */
class SolutionSignalService
{
    public function __construct(
        protected AnalyticsService $analyticsService,
    ) {}

    /**
     * @param  array{signal_type: string, expected_price?: int|null}  $data
     */
    public function create(Solution $solution, User $user, array $data): SolutionSignal
    {
        if ($solution->user_id === $user->id) {
            throw new AuthorizationException('You cannot signal on your own solution.');
        }

        $signalType = $data['signal_type'];

        if (SolutionSignal::where('solution_id', $solution->id)
            ->where('user_id', $user->id)
            ->where('signal_type', $signalType)
            ->exists()) {
            throw ValidationException::withMessages([
                'signal_type' => ['You have already given this signal on this solution.'],
            ]);
        }

        $signal = SolutionSignal::create([
            'solution_id' => $solution->id,
            'user_id' => $user->id,
            'signal_type' => $signalType,
            // Meaningful only for would_pay — normalized here rather than
            // rejecting a harmless price sent alongside another signal
            // type, mirroring ProblemValidationService::create()'s exact
            // handling of expected_budget (not a request-validation rule).
            'expected_price' => $signalType === SolutionSignal::SIGNAL_WOULD_PAY
                ? ($data['expected_price'] ?? null)
                : null,
        ]);

        $this->analyticsService->record(
            AnalyticsEvent::SOLUTION_SIGNAL_CREATED, $user, 'solution', $solution->id, ['signal_type' => $signalType],
        );

        return $signal;
    }

    /**
     * Only `would_pay` has any mutable data — `signal_type` itself is
     * immutable (changing it is a DELETE + POST, not a PUT).
     */
    public function update(Solution $solution, User $user, string $signalType, ?int $expectedPrice): ?SolutionSignal
    {
        $signal = $this->findOwn($solution, $user, $signalType);

        if (! $signal) {
            return null;
        }

        if ($signalType !== SolutionSignal::SIGNAL_WOULD_PAY) {
            throw ValidationException::withMessages([
                'signal_type' => ['Only a "would_pay" signal has updatable data.'],
            ]);
        }

        $signal->update(['expected_price' => $expectedPrice]);

        return $signal->fresh();
    }

    /**
     * Idempotent — retracting a signal that doesn't exist (or was already
     * removed) is a no-op, not an error, same convention as
     * ProblemValidationService::delete().
     */
    public function delete(Solution $solution, User $user, string $signalType): void
    {
        $signal = $this->findOwn($solution, $user, $signalType);

        if (! $signal) {
            return;
        }

        $signal->delete();

        $this->analyticsService->record(
            AnalyticsEvent::SOLUTION_SIGNAL_RETRACTED, $user, 'solution', $solution->id, ['signal_type' => $signalType],
        );
    }

    /**
     * Aggregate counts only — no individual records. All four signal types
     * are always present in the result, even at zero. Used for the public,
     * owner, and admin views alike — see §10 of the design doc: the count
     * itself carries no per-user identity, so it needs no separate
     * admin-only variant.
     *
     * @return array<string, int>
     */
    public function summary(Solution $solution): array
    {
        $counts = SolutionSignal::query()
            ->where('solution_id', $solution->id)
            ->selectRaw('signal_type, count(*) as aggregate')
            ->groupBy('signal_type')
            ->pluck('aggregate', 'signal_type');

        return collect(SolutionSignal::SIGNAL_TYPES)
            ->mapWithKeys(fn (string $type) => [$type => (int) ($counts[$type] ?? 0)])
            ->all();
    }

    /**
     * Admin-only: the raw expected_price values behind the would_pay count
     * — never attached to a user identity (docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md
     * §10: "per-user signal identity is never exposed to anyone via the
     * API," even to admin). Deliberately not a per-signal admin list —
     * that would leak exactly the identity this document forbids exposing.
     *
     * @return array<int, int>
     */
    public function adminExpectedPrices(Solution $solution): array
    {
        return SolutionSignal::query()
            ->where('solution_id', $solution->id)
            ->where('signal_type', SolutionSignal::SIGNAL_WOULD_PAY)
            ->whereNotNull('expected_price')
            ->pluck('expected_price')
            ->all();
    }

    /**
     * The given user's own signal types on this solution — never another
     * user's. Empty for a guest or a user with no signals.
     *
     * @return array<int, string>
     */
    public function mySignals(Solution $solution, ?User $user): array
    {
        if (! $user) {
            return [];
        }

        return SolutionSignal::query()
            ->where('solution_id', $solution->id)
            ->where('user_id', $user->id)
            ->pluck('signal_type')
            ->all();
    }

    protected function findOwn(Solution $solution, User $user, string $signalType): ?SolutionSignal
    {
        return SolutionSignal::query()
            ->where('solution_id', $solution->id)
            ->where('user_id', $user->id)
            ->where('signal_type', $signalType)
            ->first();
    }
}
