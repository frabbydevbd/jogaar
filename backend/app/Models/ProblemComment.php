<?php

namespace App\Models;

use Database\Factories\ProblemCommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * See docs/COMMENT_DOMAIN_DESIGN.md. One level of replies only (a reply's
 * own `parent_id` must point at a top-level comment — enforced in
 * ProblemCommentService::create(), not the schema). No `deleted_at` — hard
 * delete only (§9); deleting a top-level comment cascades to its replies
 * at the DB level (migration's `cascadeOnDelete()` on `parent_id`).
 */
#[Fillable(['problem_id', 'user_id', 'parent_id', 'body', 'status'])]
class ProblemComment extends Model
{
    /** @use HasFactory<ProblemCommentFactory> */
    use HasFactory;

    public const STATUS_VISIBLE = 'visible';

    public const STATUS_HIDDEN = 'hidden';

    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_VISIBLE);
    }

    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }
}
