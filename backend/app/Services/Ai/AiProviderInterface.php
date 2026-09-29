<?php

namespace App\Services\Ai;

/**
 * Provider abstraction — see docs/AI_ARCHITECTURE.md §2. Business logic
 * (AiProcessingService, Jobs) depends only on this interface, never on a
 * concrete provider class.
 *
 * Deliberately narrower than AI_ARCHITECTURE.md §2's full sketch (which
 * also lists suggestCategory/suggestIndustry/suggestLocation/suggestTags/
 * detectDuplicates/summarize/generateTitle/generateDescription/findRelated/
 * analyzeOpportunity): this phase (Problem Core) only builds and calls
 * structureProblem(). Adding a method here with no caller and no real
 * implementation would be exactly the "half-finished implementation" the
 * project avoids — see the Phase 4B final report §L. The other methods are
 * added one at a time, together with the phase that actually needs them
 * (category suggestion, duplicate detection, ...), the same way
 * `ai_jobs.request_type` grows by convention rather than a fixed enum.
 */
interface AiProviderInterface
{
    /**
     * @param  array<string, mixed>  $context  e.g. active categories/industries/locations, for suggestion matching
     */
    public function structureProblem(string $rawSubmission, array $context = []): AiResult;
}
