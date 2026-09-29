<?php

namespace App\Http\Requests\Problem;

use App\Models\ProblemValidation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `expected_budget` is validated the same way regardless of `signal_type`
 * (nullable, positive integer) — the service, not this request, is what
 * decides it only ever persists for `willing_to_pay` (see
 * ProblemValidationService::create()). Keeping that decision out of the
 * validation rules avoids a conditional (`required_if`/`prohibited_unless`)
 * rule for a case that's simpler to just normalize once, in one place —
 * see docs/PROBLEM_VALIDATION_DESIGN.md §6 and the Phase 4C final report §N.
 */
class StoreProblemValidationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // auth:sanctum already gates this route; ownership/publish checks live in the service.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'signal_type' => ['required', Rule::in(ProblemValidation::SIGNAL_TYPES)],
            'expected_budget' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
