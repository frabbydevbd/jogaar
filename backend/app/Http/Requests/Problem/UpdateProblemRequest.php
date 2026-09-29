<?php

namespace App\Http\Requests\Problem;

use App\Models\Problem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Structured-field edits only — raw_submission and status are never
 * accepted here (write-once / lifecycle-gated respectively, see
 * ProblemService). Shared by the owner ("my/problems") and admin edit
 * endpoints; both ultimately write through
 * Problem::STRUCTURED_FIELDS-filtered data either way.
 */
class UpdateProblemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership/admin gating happens in the controller/service.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'title_bn' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'description_bn' => ['sometimes', 'nullable', 'string'],
            'category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id')],
            'industry_id' => ['sometimes', 'nullable', 'integer', Rule::exists('industries', 'id')],
            'location_id' => ['sometimes', 'nullable', 'integer', Rule::exists('locations', 'id')],
            'frequency' => ['sometimes', 'nullable', Rule::in(Problem::FREQUENCIES)],
            'severity' => ['sometimes', 'nullable', Rule::in(Problem::SEVERITIES)],
            'current_workaround' => ['sometimes', 'nullable', 'string'],
            'current_workaround_bn' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
