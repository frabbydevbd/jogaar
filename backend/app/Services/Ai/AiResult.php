<?php

namespace App\Services\Ai;

/**
 * Normalized return shape every AiProviderInterface method resolves to —
 * see docs/AI_ARCHITECTURE.md §2. Providers translate their own API's
 * response shape into this before returning, so business logic never
 * branches on which provider answered.
 */
final class AiResult
{
    /**
     * @param  array<string, mixed>  $data  provider-neutral structured output
     * @param  array<string, int>|null  $tokensUsed  ['prompt' => int, 'completion' => int, 'total' => int]
     */
    public function __construct(
        public readonly array $data,
        public readonly mixed $raw = null,
        public readonly ?array $tokensUsed = null,
        public readonly ?string $model = null,
    ) {}
}
