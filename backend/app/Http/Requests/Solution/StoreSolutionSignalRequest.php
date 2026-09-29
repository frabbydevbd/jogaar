<?php

namespace App\Http\Requests\Solution;

use App\Models\SolutionSignal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `expected_price` is validated the same way regardless of `signal_type`
 * (nullable, positive integer) — the service, not this request, decides it
 * only ever persists for `would_pay` (see SolutionSignalService::create()),
 * mirroring StoreProblemValidationRequest's identical approach for
 * `expected_budget` exactly.
 */
class StoreSolutionSignalRequest extends FormRequest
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
            'signal_type' => ['required', Rule::in(SolutionSignal::SIGNAL_TYPES)],
            'expected_price' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
