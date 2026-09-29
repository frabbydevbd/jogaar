<?php

namespace App\Models;

use Database\Factories\ProblemReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['problem_id', 'user_id', 'reason', 'note', 'status', 'resolved_by', 'resolved_at'])]
class ProblemReport extends Model
{
    /** @use HasFactory<ProblemReportFactory> */
    use HasFactory;

    public const REASON_SPAM = 'spam';

    public const REASON_DUPLICATE = 'duplicate';

    public const REASON_OFFENSIVE = 'offensive';

    public const REASON_MISLEADING = 'misleading';

    public const REASON_OTHER = 'other';

    public const REASONS = [
        self::REASON_SPAM, self::REASON_DUPLICATE, self::REASON_OFFENSIVE, self::REASON_MISLEADING, self::REASON_OTHER,
    ];

    public const STATUS_OPEN = 'open';

    public const STATUS_REVIEWED = 'reviewed';

    public const STATUS_DISMISSED = 'dismissed';

    public const STATUSES = [self::STATUS_OPEN, self::STATUS_REVIEWED, self::STATUS_DISMISSED];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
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

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
