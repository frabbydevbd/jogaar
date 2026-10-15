<?php

namespace App\Http\Requests\ProblemChallenge;

use App\Models\Problem;
use App\Models\ProblemChallenge;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `problem_id` must reference a *published* Problem — "Only published
 * problems can be selected," enforced here via `Rule::exists(...)->where()`
 * so an admin gets a clean 422 rather than silently creating a challenge
 * for a draft/pending/rejected/archived problem.
 */
class StoreProblemChallengeRequest extends FormRequest
{
    /**
     * The "admin" route middleware already gates access to this endpoint.
     */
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
                'required',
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
