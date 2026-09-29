<?php

namespace App\Services\Ai;

use Illuminate\Support\Str;

/**
 * Deterministic, zero-dependency placeholder for a real AI provider.
 *
 * No OpenAI/Gemini/Claude package or API key is approved yet (per the
 * standing "no new package without approval" rule and the explicit
 * instruction not to add a new AI provider package in this phase) — this
 * class exists so Problem structuring, ai_jobs/ai_logs recording, and the
 * admin accept-suggestion flow are all real and testable end-to-end today,
 * without pretending to call a real model. Its output is intentionally
 * unambitious: it never guesses category/industry/location (no NLP
 * available), only reshapes the raw text into a title/description. See the
 * Phase 4B final report §H/§M — swapping this for a real provider later
 * only means writing a new class against AiProviderInterface and pointing
 * the default `ai_providers` row (or a new one) at it; nothing else in the
 * Problem module changes.
 */
class StubAiProvider implements AiProviderInterface
{
    public function structureProblem(string $rawSubmission, array $context = []): AiResult
    {
        $text = trim(preg_replace('/\s+/', ' ', $rawSubmission));
        $title = Str::limit($text, 80, '');
        $title = trim($title) !== '' ? Str::ucfirst(trim($title)) : null;

        return new AiResult(
            data: [
                'suggestions' => [
                    'title' => $title,
                    'title_bn' => null,
                    'description' => $text !== '' ? $text : null,
                    'description_bn' => null,
                    'category_id' => null,
                    'industry_id' => null,
                    'location_id' => null,
                    'frequency' => null,
                    'severity' => null,
                    'current_workaround' => null,
                    'current_workaround_bn' => null,
                ],
                'confidence' => null,
            ],
            raw: null,
            tokensUsed: null,
            model: 'heuristic-stub-v1',
        );
    }
}
