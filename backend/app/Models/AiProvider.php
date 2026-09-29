<?php

namespace App\Models;

use Database\Factories\AiProviderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'driver', 'model', 'api_key_encrypted', 'is_active', 'is_default'])]
class AiProvider extends Model
{
    /** @use HasFactory<AiProviderFactory> */
    use HasFactory;

    public const DRIVER_OPENAI = 'openai';

    public const DRIVER_GEMINI = 'gemini';

    public const DRIVER_CLAUDE = 'claude';

    /**
     * No real provider package/API key is approved yet (see
     * docs/AI_ARCHITECTURE.md and the Phase 4B final report §H/§M) — this
     * driver resolves to StubAiProvider, a deterministic heuristic
     * implementation, so Problem structuring works end-to-end without
     * calling out to a paid external API.
     */
    public const DRIVER_STUB = 'stub';

    protected function casts(): array
    {
        return [
            'api_key_encrypted' => 'encrypted',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(AiJob::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }
}
