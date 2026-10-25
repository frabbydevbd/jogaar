<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One row per key — see docs/DATABASE_DESIGN.md §10. Read and written only
 * through SiteSettingService, which owns the allowed keys and the cache.
 */
#[Fillable(['key', 'value', 'group', 'updated_by'])]
class Setting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }
}
