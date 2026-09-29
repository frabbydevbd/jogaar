<?php

namespace App\Http\Requests\Solution;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSolutionFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // auth:sanctum already gates this route; ownership/duplicate checks live in the service.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'feedback_text' => ['required', 'string', 'max:2000'],
        ];
    }
}
