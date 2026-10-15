<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\Problem;
use App\Models\ProblemComment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * See docs/COMMENT_DOMAIN_DESIGN.md §13. Self-commenting is deliberately
 * allowed (§3 of that doc) — unlike ProblemValidationService::create(),
 * there is no self-comment block here. One level of replies only (§4) —
 * enforced here, not in the schema. Hard delete only (§9); a top-level
 * comment's replies are removed by the migration's `cascadeOnDelete()` on
 * `parent_id`, never an application-level delete loop.
 */
class ProblemCommentService
{
    public function __construct(
        protected AnalyticsService $analyticsService,
    ) {}

    /**
     * @param  array{body: string, parent_id?: int|null}  $data
     */
    public function create(Problem $problem, User $user, array $data): ProblemComment
    {
        $parentId = $data['parent_id'] ?? null;

        if ($parentId !== null) {
            $parent = ProblemComment::query()->find($parentId);

            if (! $parent || $parent->problem_id !== $problem->id) {
                throw ValidationException::withMessages([
                    'parent_id' => ['The comment being replied to does not exist on this problem.'],
                ]);
            }

            if ($parent->parent_id !== null) {
                throw ValidationException::withMessages([
                    'parent_id' => ['A reply can only be made to a top-level comment, not another reply.'],
                ]);
            }

            if ($parent->status !== ProblemComment::STATUS_VISIBLE) {
                throw ValidationException::withMessages([
                    'parent_id' => ['Cannot reply to a hidden comment.'],
                ]);
            }
        }

        $comment = ProblemComment::create([
            'problem_id' => $problem->id,
            'user_id' => $user->id,
            'parent_id' => $parentId,
            'body' => $data['body'],
            'status' => ProblemComment::STATUS_VISIBLE,
        ]);

        $this->analyticsService->record(AnalyticsEvent::COMMENT_CREATED, $user, 'problem', $problem->id);

        return $comment;
    }

    public function update(ProblemComment $comment, User $user, string $body): ProblemComment
    {
        if ($comment->user_id !== $user->id) {
            throw new AuthorizationException('You can only edit your own comment.');
        }

        $comment->update(['body' => $body]);

        return $comment->fresh();
    }

    /**
     * Hard delete — relies entirely on the FK's `cascadeOnDelete()` for
     * reply cleanup when the deleted comment is a top-level one; never an
     * application-level loop over replies (docs/COMMENT_DOMAIN_DESIGN.md §9).
     */
    public function delete(ProblemComment $comment, User $user): void
    {
        if ($comment->user_id !== $user->id) {
            throw new AuthorizationException('You can only delete your own comment.');
        }

        $problemId = $comment->problem_id;

        $comment->delete();

        $this->analyticsService->record(AnalyticsEvent::COMMENT_DELETED, $user, 'problem', $problemId);
    }

    public function updateStatus(ProblemComment $comment, string $status): ProblemComment
    {
        $comment->update(['status' => $status]);

        return $comment->fresh();
    }

    /**
     * Visible-only, top-level comments with their visible replies nested —
     * newest-first at both levels, matching this project's existing
     * Problem-child list convention (ProblemEvidenceService::
     * listForProblem(), ProblemReportService::listAdmin()).
     *
     * @return Collection<int, ProblemComment>
     */
    public function listPublic(Problem $problem): Collection
    {
        return $problem->comments()
            ->visible()
            ->topLevel()
            ->with(['user:id,name', 'replies' => fn ($query) => $query->visible()->with('user:id,name')->latest()])
            ->latest()
            ->get();
    }

    /**
     * All statuses, for the admin visibility panel — top-level with their
     * replies nested, same shape as listPublic() minus the visibility filter.
     *
     * @return Collection<int, ProblemComment>
     */
    public function listAdmin(Problem $problem): Collection
    {
        return $problem->comments()
            ->topLevel()
            ->with(['user:id,name', 'replies' => fn ($query) => $query->with('user:id,name')->latest()])
            ->latest()
            ->get();
    }
}
