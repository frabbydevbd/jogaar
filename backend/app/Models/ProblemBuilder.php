<?php

namespace App\Models;

use Database\Factories\ProblemBuilderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['problem_id', 'user_id', 'note'])]
class ProblemBuilder extends Model
{
    /** @use HasFactory<ProblemBuilderFactory> */
    use HasFactory;

    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
