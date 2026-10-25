<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\User;
use App\Notifications\BuilderJoinedProblem;
use App\Support\SafeNotifier;
use Illuminate\Validation\ValidationException;

/**
 * Supply-side "I'm building this" commitments — see
 * docs/BUILDER_DOMAIN_DESIGN.md. One row per (problem, user); no status
 * column, no history — a retracted commitment is deleted outright, same
 * discipline already established by ProblemValidationService.
 *
 * Deliberately does NOT block self-building — unlike
 * ProblemValidationService::create(), a problem's own owner may commit to
 * build it (§6 of the design doc: building doesn't inflate any demand
 * metric the way self-validation would).
 */
class ProblemBuilderService
{
    public function __construct(
        protected AnalyticsService $analyticsService,
    ) {}

    /**
     * @param  array{note?: string|null}  $data
     */
    public function create(Problem $problem, User $user, array $data): ProblemBuilder
    {
        if ($this->findOwn($problem, $user)) {
            throw ValidationException::withMessages([
                'problem_id' => ['You are already building this problem.'],
            ]);
        }

        $builder = ProblemBuilder::create([
            'problem_id' => $problem->id,
            'user_id' => $user->id,
            'note' => $data['note'] ?? null,
        ]);

        $this->analyticsService->record(AnalyticsEvent::BUILDER_COMMITMENT_CREATED, $user, 'problem', $problem->id);

        // Tell the problem's owner someone is building for them — the
        // reason a submitter comes back. Not when they commit themselves.
        if ($problem->user_id !== $user->id && $problem->user) {
            SafeNotifier::send($problem->user, new BuilderJoinedProblem($problem));
        }

        return $builder;
    }

    /**
     * Idempotent — retracting a commitment that doesn't exist (or was
     * already retracted) is a no-op, not an error, same convention as
     * ProblemValidationService::delete().
     */
    public function delete(Problem $problem, User $user): void
    {
        $builder = $this->findOwn($problem, $user);

        if (! $builder) {
            return;
        }

        $builder->delete();

        $this->analyticsService->record(AnalyticsEvent::BUILDER_COMMITMENT_RETRACTED, $user, 'problem', $problem->id);
    }

    protected function findOwn(Problem $problem, User $user): ?ProblemBuilder
    {
        return ProblemBuilder::query()
            ->where('problem_id', $problem->id)
            ->where('user_id', $user->id)
            ->first();
    }

    /**
     * The minimal public representation — see docs/BUILDER_DOMAIN_DESIGN.md
     * §7 and the Phase 4F.3 task's explicit tightening of it: `{id, name}`
     * only, never `note` or timestamps. Builder identity is intentionally
     * public (unlike validators'), but only this much of it.
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function listPublic(Problem $problem): array
    {
        return ProblemBuilder::query()
            ->where('problem_id', $problem->id)
            ->with('user:id,name')
            ->get()
            ->map(fn (ProblemBuilder $commitment) => [
                'id' => $commitment->user->id,
                'name' => $commitment->user->name,
            ])
            ->all();
    }

    /**
     * The admin/moderation representation — `{id, name, note}`, richer than
     * `listPublic()` by exactly one field. `note` is included here, never
     * publicly, following the same precedent already established for
     * `ProblemReportResource.note` (an admin-only, moderation-relevant
     * piece of free text) — see the Phase 4F.4 final report for why this
     * was judged consistent rather than assumed.
     *
     * @return array<int, array{id: int, name: string, note: string|null}>
     */
    public function listAdmin(Problem $problem): array
    {
        return ProblemBuilder::query()
            ->where('problem_id', $problem->id)
            ->with('user:id,name')
            ->get()
            ->map(fn (ProblemBuilder $commitment) => [
                'id' => $commitment->user->id,
                'name' => $commitment->user->name,
                'note' => $commitment->note,
            ])
            ->all();
    }

    /**
     * Whether the given viewer currently has a commitment on this problem
     * — false for a guest, never another user's state.
     */
    public function isBuilding(Problem $problem, ?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return ProblemBuilder::query()
            ->where('problem_id', $problem->id)
            ->where('user_id', $user->id)
            ->exists();
    }
}
