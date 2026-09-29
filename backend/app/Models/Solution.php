<?php

namespace App\Models;

use Database\Factories\SolutionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * See docs/SOLUTION_DOMAIN_DESIGN.md. Ownership is via user_id directly —
 * deliberately not coupled to problem_builders (§6/§8 of that document).
 * Lifecycle transitions (create/submit/publish/reject/archive) live in
 * SolutionService, not on this model — same split as Problem/ProblemService.
 */
#[Fillable([
    'problem_id', 'user_id', 'title', 'title_bn', 'slug',
    'description', 'description_bn', 'website_url', 'demo_url',
    'status', 'published_at',
])]
class Solution extends Model
{
    /** @use HasFactory<SolutionFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT, self::STATUS_PENDING_REVIEW, self::STATUS_PUBLISHED,
        self::STATUS_REJECTED, self::STATUS_ARCHIVED,
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function signals(): HasMany
    {
        return $this->hasMany(SolutionSignal::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(SolutionFeedback::class);
    }
}
