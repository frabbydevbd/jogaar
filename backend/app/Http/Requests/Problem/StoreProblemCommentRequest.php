<?php

namespace App\Http\Requests\Problem;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * `parent_id`'s "must be an existing, same-problem, top-level, visible
 * comment" rule needs the specific $problem being commented on, so it's
 * validated in ProblemCommentService::create() (same
 * ValidationException::withMessages() style), not here — this only
 * confirms the id references a real row at all.
 */
class StoreProblemCommentRequest extends FormRequest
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
            // 2000 chars — the same cap this project already uses for
            // every other free-text field of this shape (problem_evidence
            // .description, problem_builders.note, solution_feedback
            // .feedback_text) — no reason for a comment body to be a
            // different size class than its closest siblings.
            'body' => ['required', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'integer', 'exists:problem_comments,id'],
        ];
    }
}
