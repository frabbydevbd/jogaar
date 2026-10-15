<?php

namespace App\Models;

use Database\Factories\WeeklyChallengeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * See docs/WEEKLY_CHALLENGE_DESIGN.md. Always points at an existing
 * published Problem — never a copy of its title/description/etc.
 */
#[Fillable([
    'problem_id', 'title', 'title_bn', 'description', 'description_bn',
    'week_start', 'week_end', 'status', 'sort_order', 'created_by',
])]
class WeeklyChallenge extends Model
{
    /** @use HasFactory<WeeklyChallengeFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_ACTIVE, self::STATUS_ARCHIVED];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'week_end' => 'date',
        ];
    }

    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * The one active challenge whose [week_start, week_end] range covers
     * today — see §3 of the design doc. `WeeklyChallengeService` enforces
     * no two active challenges ever have overlapping ranges, so this is
     * expected to match at most one row; `orderByDesc('week_start')` is
     * only a defensive tie-breaker, not a real ranking.
     */
    public function scopeCurrent(Builder $query): Builder
    {
        $today = Carbon::today()->toDateString();

        return $query->active()
            ->where('week_start', '<=', $today)
            ->where('week_end', '>=', $today);
    }
}
