<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\Problem;
use App\Models\ProblemValidation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Community demand signals — see docs/PROBLEM_VALIDATION_DESIGN.md. One row
 * per (problem, user, signal_type); no status column, no history — a
 * retracted signal is deleted outright (§5).
 */
class ProblemValidationService
{
    public function __construct(
        protected AnalyticsService $analyticsService,
    ) {}

    /**
     * @param  array{signal_type: string, expected_budget?: int|null}  $data
     */
    public function create(Problem $problem, User $user, array $data): ProblemValidation
    {
        if ($problem->user_id === $user->id) {
            throw new AuthorizationException('You cannot validate your own problem.');
        }

        $signalType = $data['signal_type'];

        if (ProblemValidation::where('problem_id', $problem->id)
            ->where('user_id', $user->id)
            ->where('signal_type', $signalType)
            ->exists()) {
            throw ValidationException::withMessages([
                'signal_type' => ['You have already given this signal on this problem.'],
            ]);
        }

        $validation = ProblemValidation::create([
            'problem_id' => $problem->id,
            'user_id' => $user->id,
            'signal_type' => $signalType,
            // Meaningful only for willing_to_pay — normalized here rather
            // than rejecting a harmless budget sent alongside another
            // signal type; see docs/PROBLEM_VALIDATION_DESIGN.md §6.
            'expected_budget' => $signalType === ProblemValidation::SIGNAL_WILLING_TO_PAY
                ? ($data['expected_budget'] ?? null)
                : null,
        ]);

        $this->analyticsService->record(
            AnalyticsEvent::PROBLEM_VALIDATION_CREATED, $user, 'problem', $problem->id, ['signal_type' => $signalType],
        );

        return $validation;
    }

    /**
     * Only `willing_to_pay` has any mutable data — `signal_type` itself is
     * immutable (changing it is a DELETE + POST, not a PUT).
     */
    public function update(Problem $problem, User $user, string $signalType, ?int $expectedBudget): ?ProblemValidation
    {
        $validation = $this->findOwn($problem, $user, $signalType);

        if (! $validation) {
            return null;
        }

        if ($signalType !== ProblemValidation::SIGNAL_WILLING_TO_PAY) {
            throw ValidationException::withMessages([
                'signal_type' => ['Only a "willing_to_pay" signal has updatable data.'],
            ]);
        }

        $validation->update(['expected_budget' => $expectedBudget]);

        return $validation->fresh();
    }

    /**
     * Idempotent — deleting a signal that doesn't exist (or already was
     * removed) is a no-op, not an error; see
     * docs/PROBLEM_VALIDATION_DESIGN.md's implementation task §13.
     */
    public function delete(Problem $problem, User $user, string $signalType): void
    {
        $validation = $this->findOwn($problem, $user, $signalType);

        if (! $validation) {
            return;
        }

        $validation->delete();

        $this->analyticsService->record(
            AnalyticsEvent::PROBLEM_VALIDATION_RETRACTED, $user, 'problem', $problem->id, ['signal_type' => $signalType],
        );
    }

    /**
     * Aggregate counts only — no individual records, no budget aggregation
     * in this phase. All three signal types are always present in the
     * result, even at zero.
     *
     * @return array<string, int>
     */
    public function summary(Problem $problem): array
    {
        $counts = ProblemValidation::query()
            ->where('problem_id', $problem->id)
            ->selectRaw('signal_type, count(*) as aggregate')
            ->groupBy('signal_type')
            ->pluck('aggregate', 'signal_type');

        return collect(ProblemValidation::SIGNAL_TYPES)
            ->mapWithKeys(fn (string $type) => [$type => (int) ($counts[$type] ?? 0)])
            ->all();
    }

    /**
     * Distinct humans who gave at least one signal on this problem — the
     * correct number for "N people are engaged," never the raw row count
     * (which would double-count a multi-signal user). Admin-only, computed
     * dynamically on the single-item detail response — see
     * docs/PROBLEM_OPPORTUNITY_DESIGN.md §4/§7.
     */
    public function uniqueValidatorCount(Problem $problem): int
    {
        return ProblemValidation::query()
            ->where('problem_id', $problem->id)
            ->distinct('user_id')
            ->count('user_id');
    }

    /**
     * Distinct users who hold 2+ signal types on this problem — breadth of
     * conviction, not raw reach. Admin-only, see
     * docs/PROBLEM_OPPORTUNITY_DESIGN.md §4/§7.
     */
    public function multiSignalCount(Problem $problem): int
    {
        return ProblemValidation::query()
            ->where('problem_id', $problem->id)
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('count(*) > 1')
            ->get()
            ->count();
    }

    /**
     * The given user's own signal types on this problem — never another
     * user's. Empty for a guest or a user with no signals.
     *
     * @return array<int, string>
     */
    public function mySignals(Problem $problem, ?User $user): array
    {
        if (! $user) {
            return [];
        }

        return ProblemValidation::query()
            ->where('problem_id', $problem->id)
            ->where('user_id', $user->id)
            ->pluck('signal_type')
            ->all();
    }

    protected function findOwn(Problem $problem, User $user, string $signalType): ?ProblemValidation
    {
        return ProblemValidation::query()
            ->where('problem_id', $problem->id)
            ->where('user_id', $user->id)
            ->where('signal_type', $signalType)
            ->first();
    }
}
