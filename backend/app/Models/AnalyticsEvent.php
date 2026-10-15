<?php

namespace App\Models;

use Database\Factories\AnalyticsEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * See docs/ANALYTICS_DESIGN.md. Append-only — never updated, never
 * read individually in any admin UI, only aggregated (`COUNT`/`GROUP BY`).
 * The approved event-name vocabulary is fixed below; `AnalyticsService` is
 * the only place anything is ever written here.
 */
#[Fillable(['user_id', 'event_name', 'entity_type', 'entity_id', 'metadata', 'occurred_at'])]
class AnalyticsEvent extends Model
{
    /** @use HasFactory<AnalyticsEventFactory> */
    use HasFactory;

    public const PROBLEM_CREATED = 'problem_created';

    public const PROBLEM_SUBMITTED_FOR_REVIEW = 'problem_submitted_for_review';

    public const PROBLEM_PUBLISHED = 'problem_published';

    public const PROBLEM_VALIDATION_CREATED = 'problem_validation_created';

    public const PROBLEM_VALIDATION_RETRACTED = 'problem_validation_retracted';

    public const BUILDER_COMMITMENT_CREATED = 'builder_commitment_created';

    public const BUILDER_COMMITMENT_RETRACTED = 'builder_commitment_retracted';

    public const SOLUTION_CREATED = 'solution_created';

    public const SOLUTION_SUBMITTED_FOR_REVIEW = 'solution_submitted_for_review';

    public const SOLUTION_PUBLISHED = 'solution_published';

    public const SOLUTION_SIGNAL_CREATED = 'solution_signal_created';

    public const SOLUTION_SIGNAL_RETRACTED = 'solution_signal_retracted';

    public const SOLUTION_FEEDBACK_CREATED = 'solution_feedback_created';

    public const SOLUTION_FEEDBACK_DELETED = 'solution_feedback_deleted';

    public const PROBLEM_SEARCH = 'problem_search';

    public const SOLUTION_SEARCH = 'solution_search';

    public const PROBLEM_VIEW = 'problem_view';

    public const SOLUTION_VIEW = 'solution_view';

    public const COMMENT_CREATED = 'comment_created';

    public const COMMENT_DELETED = 'comment_deleted';

    /**
     * "Can You Solve This?" — see docs/CAN_YOU_SOLVE_THIS_DESIGN.md. Only
     * recorded when a current challenge actually exists to view; the
     * underlying Problem's own `problem_view` and a resulting
     * `builder_commitment_created` are already covered by the existing
     * events above (reused, not duplicated) once the visitor clicks
     * through to the Problem page or commits to build.
     */
    public const CAN_YOU_SOLVE_VIEWED = 'can_you_solve_viewed';

    /**
     * Weekly Challenge — see docs/WEEKLY_CHALLENGE_DESIGN.md §8. Only
     * recorded when a current challenge actually exists to view; every
     * downstream action (viewing the underlying Problem, validating,
     * committing to build) already fires its own existing event above
     * (reused, not duplicated) once the visitor clicks through.
     */
    public const WEEKLY_CHALLENGE_VIEWED = 'weekly_challenge_viewed';

    /**
     * Shareable Social Cards — see docs/SOCIAL_CARDS_DESIGN.md.
     * `metadata` carries `{card_type, entity_type, entity_id, platform}`
     * for the click event (no `platform` for the download event, since a
     * download isn't tied to one destination). Neither event records
     * raw IP/user-agent — this project's analytics never has, and nothing
     * here requires it.
     */
    public const SOCIAL_SHARE_CLICKED = 'social_share_clicked';

    public const SOCIAL_CARD_DOWNLOADED = 'social_card_downloaded';

    public const EVENT_NAMES = [
        self::PROBLEM_CREATED, self::PROBLEM_SUBMITTED_FOR_REVIEW, self::PROBLEM_PUBLISHED,
        self::PROBLEM_VALIDATION_CREATED, self::PROBLEM_VALIDATION_RETRACTED,
        self::BUILDER_COMMITMENT_CREATED, self::BUILDER_COMMITMENT_RETRACTED,
        self::SOLUTION_CREATED, self::SOLUTION_SUBMITTED_FOR_REVIEW, self::SOLUTION_PUBLISHED,
        self::SOLUTION_SIGNAL_CREATED, self::SOLUTION_SIGNAL_RETRACTED,
        self::SOLUTION_FEEDBACK_CREATED, self::SOLUTION_FEEDBACK_DELETED,
        self::PROBLEM_SEARCH, self::SOLUTION_SEARCH, self::PROBLEM_VIEW, self::SOLUTION_VIEW,
        self::COMMENT_CREATED, self::COMMENT_DELETED, self::CAN_YOU_SOLVE_VIEWED,
        self::WEEKLY_CHALLENGE_VIEWED, self::SOCIAL_SHARE_CLICKED, self::SOCIAL_CARD_DOWNLOADED,
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
