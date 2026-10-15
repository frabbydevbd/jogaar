<?php

namespace App\Models;

use App\Services\CmsHtmlSanitizer;
use Database\Factories\CmsPageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'title', 'title_bn', 'slug', 'body', 'body_bn',
    'meta_title', 'meta_description', 'status', 'published_at',
])]
class CmsPage extends Model
{
    /** @use HasFactory<CmsPageFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $casts = [
        'published_at' => 'datetime',
    ];

    /**
     * Sanitized on every write, whatever the path (API, seeder, tinker) —
     * the public frontend renders this with v-html. See CmsHtmlSanitizer.
     */
    protected function body(): Attribute
    {
        return Attribute::set(fn (?string $value) => app(CmsHtmlSanitizer::class)->sanitize($value));
    }

    protected function bodyBn(): Attribute
    {
        return Attribute::set(fn (?string $value) => app(CmsHtmlSanitizer::class)->sanitize($value));
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }
}
