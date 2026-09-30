<?php

namespace App\Http\Requests\Problem;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Only validates that `duplicate_of_id` references a real row — self-merge,
 * duplicate-chain, and current-status checks all need the specific
 * $problem being merged, so those live in
 * ProblemService::mergeIntoDuplicate() (same
 * ValidationException::withMessages() style transitionStatus() uses),
 * not here.
 */
class MergeProblemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // "admin" middleware already gates this route.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'duplicate_of_id' => ['required', 'integer', 'exists:problems,id'],
        ];
    }
}
