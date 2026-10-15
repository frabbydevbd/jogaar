<?php

namespace App\Http\Requests\ProblemChallenge;

use App\Models\Problem;
use App\Models\ProblemChallenge;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProblemChallengeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'problem_id' => [
                'sometimes',
                'integer',
                Rule::exists('problems', 'id')->where('status', Problem::STATUS_PUBLISHED),
            ],
            'title' => ['nullable', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'intro' => ['nullable', 'string', 'max:2000'],
            'intro_bn' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in([ProblemChallenge::STATUS_ACTIVE, ProblemChallenge::STATUS_INACTIVE])],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'problem_id.exists' => 'Select a published problem — this one is not published (or does not exist).',
        ];
    }
}
