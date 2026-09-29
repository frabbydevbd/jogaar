<?php

namespace App\Http\Requests\Problem;

use App\Models\ProblemEvidence;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProblemEvidenceStatusRequest extends FormRequest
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
            'status' => ['required', Rule::in([ProblemEvidence::STATUS_VISIBLE, ProblemEvidence::STATUS_HIDDEN])],
        ];
    }
}
