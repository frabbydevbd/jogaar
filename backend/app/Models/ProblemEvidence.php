<?php

namespace App\Models;

use Database\Factories\ProblemEvidenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['problem_id', 'user_id', 'type', 'file_path', 'url', 'description', 'status'])]
class ProblemEvidence extends Model
{
    /** @use HasFactory<ProblemEvidenceFactory> */
    use HasFactory;

    public const TYPE_EXPERIENCE = 'experience';

    public const TYPE_SCREENSHOT = 'screenshot';

    public const TYPE_DOCUMENT = 'document';

    public const TYPE_LINK = 'link';

    public const TYPE_SURVEY = 'survey';

    public const TYPES = [
        self::TYPE_EXPERIENCE, self::TYPE_SCREENSHOT, self::TYPE_DOCUMENT, self::TYPE_LINK, self::TYPE_SURVEY,
    ];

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

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_VISIBLE);
    }
}
