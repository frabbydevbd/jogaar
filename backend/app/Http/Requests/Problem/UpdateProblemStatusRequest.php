<?php

namespace App\Http\Requests\Problem;

use App\Models\Problem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * "draft"/"pending_review" are never valid targets here — draft is the
 * creation state, pending_review is only reached via the owner's own
 * submitForReview() action. ProblemService::transitionStatus() further
 * validates the *current* status allows this target (see
 * docs/PROBLEM_DOMAIN_DESIGN.md §5).
 */
class UpdateProblemStatusRequest extends FormRequest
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
            'status' => ['required', Rule::in([
                Problem::STATUS_PUBLISHED, Problem::STATUS_REJECTED, Problem::STATUS_ARCHIVED,
            ])],
            'reason' => ['required_if:status,'.Problem::STATUS_REJECTED, 'nullable', 'string', 'max:1000'],
        ];
    }
}
