<?php

namespace App\Http\Requests\Problem;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates only the raw submission — nothing structured is accepted here,
 * since structuring is AI/admin's job afterward. See
 * docs/PROBLEM_DOMAIN_DESIGN.md §3.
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
            'raw_submission' => ['required', 'string', 'min:10', 'max:10000'],
        ];
    }
}
