<?php

namespace App\Http\Requests\WeeklyChallenge;

use App\Models\WeeklyChallenge;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWeeklyChallengeRequest extends FormRequest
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
            'problem_id' => ['sometimes', 'integer', 'exists:problems,id'],
            'title' => ['required', 'string', 'max:255'],
            'title_bn' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'description_bn' => ['nullable', 'string'],
            'week_start' => ['required', 'date'],
            'week_end' => ['required', 'date', 'after:week_start'],
            'status' => ['sometimes', Rule::in(WeeklyChallenge::STATUSES)],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
