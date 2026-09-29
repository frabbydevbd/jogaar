<?php

namespace App\Models;

use Database\Factories\AiJobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'problem_id', 'ai_provider_id', 'request_type', 'status',
    'input_payload', 'output_payload', 'error_message', 'processing_time_ms',
])]
class AiJob extends Model
{
    /** @use HasFactory<AiJobFactory> */
    use HasFactory;

    /**
     * Only "structuring" is produced in this phase. Other request types
     * from docs/AI_ARCHITECTURE.md §2 (category_suggestion,
     * duplicate_detection, ...) are added by convention, one constant at a
     * time, when the phase that actually builds them is implemented — this
     * is a plain string column, not a DB enum, precisely so that's a code
     * change, not a migration.
     */
    public const REQUEST_TYPE_STRUCTURING = 'structuring';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected function casts(): array
    {
        return [
            'input_payload' => 'array',
            'output_payload' => 'array',
        ];
    }

    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'ai_provider_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AiLog::class);
    }
}
