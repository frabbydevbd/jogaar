<?php

namespace App\Http\Requests\Problem;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * `signal_type` is never accepted here — it's immutable once a signal
 * exists (docs/PROBLEM_VALIDATION_DESIGN.md §5/§12 of the implementation
 * task): changing it means DELETE + POST, not PUT. This request can only
 * ever change `expected_budget`.
 */
class UpdateProblemValidationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership + signal-type-eligibility checks live in the service.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'expected_budget' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
