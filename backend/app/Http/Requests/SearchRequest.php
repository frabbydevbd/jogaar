<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the public global search query — see
 * docs/API_DOCUMENTATION.md §7. `q` is genuinely optional (an absent/blank
 * query returns the empty-result shape, not a 422 — see
 * SearchController::search()); `per_type` clamps in the controller rather
 * than failing validation, mirroring IndexProblemRequest's own per_page
 * convention.
 */
class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // public — no auth/ownership to gate.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
            'per_type' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }
}
