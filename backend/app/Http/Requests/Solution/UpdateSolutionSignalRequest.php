<?php

namespace App\Http\Requests\Solution;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * `signal_type` is never accepted here — it's immutable once a signal
 * exists (changing it means DELETE + POST, not PUT), mirroring
 * UpdateProblemValidationRequest exactly. This request can only ever
 * change `expected_price`.
 */
class UpdateSolutionSignalRequest extends FormRequest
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
            'expected_price' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
