<?php

namespace App\Http\Requests\Problem;

use App\Models\ProblemReport;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProblemReportRequest extends FormRequest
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
            'reason' => ['required', Rule::in(ProblemReport::REASONS)],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
