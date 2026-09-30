<?php

namespace App\Http\Requests\Problem;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the public problem listing/search query — see
 * docs/PROBLEM_DISCOVERY_DESIGN.md §18/§23. `category_id`/`industry_id`/
 * `location_id` must reference a real row (a garbage id would otherwise
 * silently reach ProblemService::resolveCategoryIds()/resolveLocationIds()
 * and just return no results, which is a worse failure mode than a clean
 * 422). `per_page`/`page` keep their existing silent-clamp behavior in
 * ProblemService — not re-validated here, to avoid diverging from every
 * other list endpoint's established convention.
 */
class IndexProblemRequest extends FormRequest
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
            'is_featured' => ['sometimes', 'nullable', 'boolean'],
            'sort' => ['sometimes', 'nullable', Rule::in(['published_at', 'created_at'])],
            'direction' => ['sometimes', 'nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }
}
