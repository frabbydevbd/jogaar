<?php

namespace App\Http\Requests\Problem;

use App\Models\ProblemEvidence;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProblemEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership/admin gating happens in the controller.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(ProblemEvidence::TYPES)],
            'file' => ['required_if:type,'.ProblemEvidence::TYPE_SCREENSHOT, 'nullable', 'file', 'image', 'max:5120'],
            'url' => ['required_if:type,'.ProblemEvidence::TYPE_LINK, 'nullable', 'url', 'max:2048'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
