<?php

namespace App\Http\Requests\Solution;

use App\Models\SolutionFeedback;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSolutionFeedbackStatusRequest extends FormRequest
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
            'status' => ['required', Rule::in(SolutionFeedback::STATUSES)],
        ];
    }
}
