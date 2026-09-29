<?php

namespace App\Models;

use Database\Factories\SolutionFeedbackFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * See docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §6. One qualitative
 * feedback record per (solution, user) — edited in place, not accumulated
 * as history.
 */
#[Fillable(['solution_id', 'user_id', 'feedback_text', 'status'])]
class SolutionFeedback extends Model
{
    /** @use HasFactory<SolutionFeedbackFactory> */
    use HasFactory;

    public const STATUS_VISIBLE = 'visible';

    public const STATUS_HIDDEN = 'hidden';

    public const STATUSES = [self::STATUS_VISIBLE, self::STATUS_HIDDEN];

    public function solution(): BelongsTo
    {
        return $this->belongsTo(Solution::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
