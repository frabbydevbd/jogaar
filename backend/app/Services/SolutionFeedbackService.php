<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\Solution;
use App\Models\SolutionFeedback;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Qualitative Solution feedback — see
 * docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §6/§16. One record per
 * (solution, user), edited in place, never accumulated as history.
 */
class SolutionFeedbackService
{
    public function __construct(
        protected AnalyticsService $analyticsService,
    ) {}

    /**
     * A small, fixed cap — not a paginated list — same convention as
     * SolutionService::PROBLEM_DETAIL_LIMIT (docs/SOLUTION_DOMAIN_DESIGN.md
     * §14): the public Solution detail response shows only the latest few
     * visible feedback records, no browse/search page in this phase.
     */
    protected const PUBLIC_LIMIT = 5;

    public function create(Solution $solution, User $user, string $feedbackText): SolutionFeedback
    {
        if ($solution->user_id === $user->id) {
            throw new AuthorizationException('You cannot give feedback on your own solution.');
        }

        if ($this->findOwn($solution, $user)) {
            throw ValidationException::withMessages([
                'feedback_text' => ['You have already given feedback on this solution.'],
            ]);
        }

        $feedback = SolutionFeedback::create([
            'solution_id' => $solution->id,
            'user_id' => $user->id,
            'feedback_text' => $feedbackText,
            // Set explicitly rather than relying on the DB default —
            // Eloquent doesn't reload a DB-applied default onto the
            // in-memory model after insert, so the immediate response
            // would otherwise show status as null instead of "visible".
            'status' => SolutionFeedback::STATUS_VISIBLE,
        ]);

        $this->analyticsService->record(AnalyticsEvent::SOLUTION_FEEDBACK_CREATED, $user, 'solution', $solution->id);

        return $feedback;
    }

    /**
     * Editable in place regardless of the record's current visibility
     * status — hiding is a temporary admin moderation action, not a lock
     * on the author's own control over their content; letting the author
     * fix (or later delete) hidden feedback is the more useful case to
     * allow, not less. No existing problem_evidence precedent gates owner
     * edits by status (evidence has no owner-edit endpoint at all), so this
     * follows the same "the author's own destructive/corrective action is
     * never blocked by moderation status" pattern already established by
     * problem_validations/problem_builders retraction.
     */
    public function updateOwn(Solution $solution, User $user, string $feedbackText): ?SolutionFeedback
    {
        $feedback = $this->findOwn($solution, $user);

        if (! $feedback) {
            return null;
        }

        $feedback->update(['feedback_text' => $feedbackText]);

        return $feedback->fresh();
    }

    /**
     * Idempotent — deleting feedback that doesn't exist (or was already
     * removed) is a no-op, not an error, same convention as
     * ProblemBuilderService::delete()/ProblemValidationService::delete().
     */
    public function deleteOwn(Solution $solution, User $user): void
    {
        $feedback = $this->findOwn($solution, $user);

        if (! $feedback) {
            return;
        }

        $feedback->delete();

        $this->analyticsService->record(AnalyticsEvent::SOLUTION_FEEDBACK_DELETED, $user, 'solution', $solution->id);
    }

    /**
     * The latest few visible feedback records — public shape, no author
     * identity (docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §10/§11: public
     * feedback is anonymous).
     *
     * @return array<int, array{id: int, feedback_text: string, created_at: mixed}>
     */
    public function listPublic(Solution $solution): array
    {
        return SolutionFeedback::query()
            ->where('solution_id', $solution->id)
            ->where('status', SolutionFeedback::STATUS_VISIBLE)
            ->latest()
            ->limit(self::PUBLIC_LIMIT)
            ->get()
            ->map(fn (SolutionFeedback $feedback) => [
                'id' => $feedback->id,
                'feedback_text' => $feedback->feedback_text,
                'created_at' => $feedback->created_at,
            ])
            ->all();
    }

    /**
     * The same visible-only feedback the public sees, but with author
     * identity attached ({id, name} only, never email) — the Solution
     * owner's own richer view, per
     * docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §10. Still excludes hidden
     * feedback — the owner is not a moderator.
     *
     * @return array<int, array{id: int, feedback_text: string, user: array{id: int, name: string}, created_at: mixed}>
     */
    public function listForOwner(Solution $solution): array
    {
        return SolutionFeedback::query()
            ->where('solution_id', $solution->id)
            ->where('status', SolutionFeedback::STATUS_VISIBLE)
            ->with('user:id,name')
            ->latest()
            ->limit(self::PUBLIC_LIMIT)
            ->get()
            ->map(fn (SolutionFeedback $feedback) => [
                'id' => $feedback->id,
                'feedback_text' => $feedback->feedback_text,
                'user' => ['id' => $feedback->user->id, 'name' => $feedback->user->name],
                'created_at' => $feedback->created_at,
            ])
            ->all();
    }

    /**
     * The true visible total (not capped by PUBLIC_LIMIT) — lets the
     * frontend show "N feedback, showing latest 5" the same way
     * SolutionService::publishedCountForProblem() already does for
     * Solutions on a Problem.
     */
    public function feedbackCount(Solution $solution): int
    {
        return SolutionFeedback::query()
            ->where('solution_id', $solution->id)
            ->where('status', SolutionFeedback::STATUS_VISIBLE)
            ->count();
    }

    /**
     * The given user's own feedback on this solution, regardless of
     * visibility status — they should be able to see their own record was
     * hidden, never another user's. Null for a guest or a user with none.
     *
     * @return array{feedback_text: string, status: string}|null
     */
    public function myFeedback(Solution $solution, ?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        $feedback = $this->findOwn($solution, $user);

        return $feedback ? ['feedback_text' => $feedback->feedback_text, 'status' => $feedback->status] : null;
    }

    /**
     * Every feedback record, including hidden — admin moderation view.
     * Author identity included ({id, name, email}), per
     * docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §10/§16.
     *
     * @return array<int, array{id: int, feedback_text: string, status: string, user: array{id: int, name: string, email: string}, created_at: mixed, updated_at: mixed}>
     */
    public function listAdmin(Solution $solution): array
    {
        return SolutionFeedback::query()
            ->where('solution_id', $solution->id)
            ->with('user:id,name,email,phone')
            ->latest()
            ->get()
            ->map(fn (SolutionFeedback $feedback) => [
                'id' => $feedback->id,
                'feedback_text' => $feedback->feedback_text,
                'status' => $feedback->status,
                'user' => ['id' => $feedback->user->id, 'name' => $feedback->user->name, 'email' => $feedback->user->email, 'phone' => $feedback->user->phone],
                'created_at' => $feedback->created_at,
                'updated_at' => $feedback->updated_at,
            ])
            ->all();
    }

    public function findById(int $id): ?SolutionFeedback
    {
        return SolutionFeedback::find($id);
    }

    /**
     * Mirrors ProblemEvidenceService::updateStatus() exactly.
     */
    public function updateStatus(SolutionFeedback $feedback, string $status): SolutionFeedback
    {
        $feedback->update(['status' => $status]);

        return $feedback->fresh();
    }

    protected function findOwn(Solution $solution, User $user): ?SolutionFeedback
    {
        return SolutionFeedback::query()
            ->where('solution_id', $solution->id)
            ->where('user_id', $user->id)
            ->first();
    }
}
