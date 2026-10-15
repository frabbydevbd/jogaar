<?php

namespace App\Models;

use Database\Factories\ProblemChallengeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * See docs/CAN_YOU_SOLVE_THIS_DESIGN.md. Points at an existing Problem —
 * title/title_bn/intro/intro_bn are optional overrides only, never a
 * duplicate of the Problem's own content.
 */
#[Fillable(['problem_id', 'title', 'title_bn', 'intro', 'intro_bn', 'status', 'starts_at', 'ends_at', 'sort_order'])]
class ProblemChallenge extends Model
{
    /** @use HasFactory<ProblemChallengeFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Within its optional start/end window — a null bound means
     * unbounded on that side.
     */
    public function scopeCurrentlyScheduled(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }
}
