<?php

namespace App\Models;

use Database\Factories\AiLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ai_job_id', 'provider', 'model', 'request_type',
    'prompt_tokens', 'completion_tokens', 'total_tokens',
    'status', 'error', 'response_metadata', 'processing_time_ms',
])]
class AiLog extends Model
{
    /** @use HasFactory<AiLogFactory> */
    use HasFactory;

    public const STATUS_SUCCESS = 'success';

    public const STATUS_ERROR = 'error';

    protected function casts(): array
    {
        return [
            'response_metadata' => 'array',
        ];
    }

    public function aiJob(): BelongsTo
    {
        return $this->belongsTo(AiJob::class);
    }
}
