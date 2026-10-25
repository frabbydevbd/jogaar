<?php

namespace App\Http\Requests\Problem;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One-step submission: a short title plus the problem in the submitter's
 * own words, with optional category/industry/location. When the submitter
 * picks "Others", the typed text arrives as suggested_category/
 * suggested_location instead of an id (never both). Everything else
 * (bilingual fields, frequency, severity, workaround) is left for the
 * admin to fill during review. See docs/PROBLEM_DOMAIN_DESIGN.md §7.
 */
class StoreProblemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // auth:sanctum already gates this route.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:255'],
            'raw_submission' => ['required', 'string', 'min:10', 'max:10000'],
            'category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id')],
            'industry_id' => ['sometimes', 'nullable', 'integer', Rule::exists('industries', 'id')],
            'location_id' => ['sometimes', 'nullable', 'integer', Rule::exists('locations', 'id')],
            'suggested_category' => ['sometimes', 'nullable', 'string', 'min:2', 'max:100', 'prohibits:category_id'],
            'suggested_location' => ['sometimes', 'nullable', 'string', 'min:2', 'max:100', 'prohibits:location_id'],
        ];
    }
}
