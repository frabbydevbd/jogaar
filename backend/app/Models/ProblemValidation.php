<?php

namespace App\Models;

use Database\Factories\ProblemValidationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['problem_id', 'user_id', 'signal_type', 'expected_budget'])]
class ProblemValidation extends Model
{
    /** @use HasFactory<ProblemValidationFactory> */
    use HasFactory;

    public const SIGNAL_HAVE_PROBLEM = 'have_problem';

    public const SIGNAL_NEED_SOLUTION = 'need_solution';

    public const SIGNAL_WILLING_TO_PAY = 'willing_to_pay';

    public const SIGNAL_TYPES = [
        self::SIGNAL_HAVE_PROBLEM, self::SIGNAL_NEED_SOLUTION, self::SIGNAL_WILLING_TO_PAY,
    ];

    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
