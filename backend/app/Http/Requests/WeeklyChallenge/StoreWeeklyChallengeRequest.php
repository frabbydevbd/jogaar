<?php

namespace App\Http\Requests\WeeklyChallenge;

use App\Models\WeeklyChallenge;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shape-only validation here — the "problem must be published" and "no
 * overlapping active challenge" business rules live in
 * WeeklyChallengeService (they need DB lookups beyond a simple column
 * check), not here. See docs/WEEKLY_CHALLENGE_DESIGN.md §4.
 */
class StoreWeeklyChallengeRequest extends FormRequest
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
            'problem_id' => ['required', 'integer', 'exists:problems,id'],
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
