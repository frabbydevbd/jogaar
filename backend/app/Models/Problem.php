<?php

namespace App\Models;

use Database\Factories\ProblemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * See docs/PROBLEM_DOMAIN_DESIGN.md. `raw_submission` is write-once — no
 * code path other than ProblemService::create() may set it.
 */
#[Fillable([
    'user_id', 'raw_submission', 'title', 'title_bn', 'slug',
    'description', 'description_bn', 'category_id', 'industry_id', 'location_id',
    'frequency', 'severity', 'current_workaround', 'current_workaround_bn',
    'affected_people_count', 'status', 'rejection_reason', 'admin_notes',
    'reviewed_by', 'reviewed_at', 'published_at', 'is_featured', 'duplicate_of_id',
])]
class Problem extends Model
{
    /** @use HasFactory<ProblemFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_ARCHIVED = 'archived';

    public const FREQUENCY_RARELY = 'rarely';

    public const FREQUENCY_SOMETIMES = 'sometimes';

    public const FREQUENCY_OFTEN = 'often';

    public const FREQUENCY_DAILY = 'daily';

    public const FREQUENCIES = [
        self::FREQUENCY_RARELY, self::FREQUENCY_SOMETIMES, self::FREQUENCY_OFTEN, self::FREQUENCY_DAILY,
    ];

    public const SEVERITY_LOW = 'low';

    public const SEVERITY_MEDIUM = 'medium';

    public const SEVERITY_HIGH = 'high';

    public const SEVERITY_CRITICAL = 'critical';

    public const SEVERITIES = [
        self::SEVERITY_LOW, self::SEVERITY_MEDIUM, self::SEVERITY_HIGH, self::SEVERITY_CRITICAL,
    ];

    /**
     * Structured fields an admin/AI-accept may write — never includes
     * raw_submission, status, or any moderation-only field. Reused by
     * ProblemService (owner/admin edits) and AiProcessingService::accept().
     */
    public const STRUCTURED_FIELDS = [
        'title', 'title_bn', 'description', 'description_bn',
        'category_id', 'industry_id', 'location_id',
        'frequency', 'severity', 'current_workaround', 'current_workaround_bn',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(ProblemEvidence::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ProblemReport::class);
    }

    public function aiJobs(): HasMany
    {
        return $this->hasMany(AiJob::class);
    }

    public function validations(): HasMany
    {
        return $this->hasMany(ProblemValidation::class);
    }

    public function builders(): HasMany
    {
        return $this->hasMany(ProblemBuilder::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ProblemComment::class);
    }

    public function solutions(): HasMany
    {
        return $this->hasMany(Solution::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}
