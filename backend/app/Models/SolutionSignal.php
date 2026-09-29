<?php

namespace App\Models;

use Database\Factories\SolutionSignalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * See docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §5. Independent structured
 * signals about a specific Solution — not a progressive lifecycle.
 */
#[Fillable(['solution_id', 'user_id', 'signal_type', 'expected_price'])]
class SolutionSignal extends Model
{
    /** @use HasFactory<SolutionSignalFactory> */
    use HasFactory;

    public const SIGNAL_INTERESTED = 'interested';

    public const SIGNAL_WOULD_USE = 'would_use';

    public const SIGNAL_USED = 'used';

    public const SIGNAL_WOULD_PAY = 'would_pay';

    public const SIGNAL_TYPES = [
        self::SIGNAL_INTERESTED, self::SIGNAL_WOULD_USE, self::SIGNAL_USED, self::SIGNAL_WOULD_PAY,
    ];

    public function solution(): BelongsTo
    {
        return $this->belongsTo(Solution::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
