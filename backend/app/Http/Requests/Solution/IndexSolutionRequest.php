<?php

namespace App\Http\Requests\Solution;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the public Solution listing/search query — see
 * docs/SOLUTION_DOMAIN_DESIGN.md §22's updated status note (Solution
 * Global Browse & Search phase). `category_id`/`industry_id`/
 * `location_id` filter via the Solution's related Problem (a Solution has
 * no taxonomy of its own, see SolutionService::applyPublicFilters()) —
 * validated the same way IndexProblemRequest validates its own identical
 * params, so a garbage id gets a clean 422 instead of silently returning
 * no results. `sort` is deliberately restricted to `published_at` only —
 * unlike Problem, Solution has no second sortable column and must never
 * grow a popularity/traction/score sort (see SolutionService). `per_page`/
 * `page` keep the same silent-clamp-in-service convention every other
 * list endpoint already established, not re-validated here.
 */
class IndexSolutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // public listing — no auth/ownership to gate.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id')],
            'industry_id' => ['sometimes', 'nullable', 'integer', Rule::exists('industries', 'id')],
            'location_id' => ['sometimes', 'nullable', 'integer', Rule::exists('locations', 'id')],
            'sort' => ['sometimes', 'nullable', Rule::in(['published_at'])],
            'direction' => ['sometimes', 'nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }
}
