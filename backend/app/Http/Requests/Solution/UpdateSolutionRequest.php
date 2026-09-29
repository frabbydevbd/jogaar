<?php

namespace App\Http\Requests\Solution;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Partial update of the owner-authored content fields only —
 * problem_id/user_id/status/published_at/deleted_at/slug are never
 * accepted here (server-controlled / lifecycle-gated). Unlike
 * UpdateProblemRequest, title/title_bn/description/description_bn are not
 * "nullable" — those columns are NOT NULL on solutions (docs/SOLUTION_DOMAIN_DESIGN.md
 * §11), so an update may omit them but must never null them out.
 */
class UpdateSolutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership/lifecycle gating happens in the controller/service.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'title_bn' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'description_bn' => ['sometimes', 'string'],
            'website_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'demo_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
        ];
    }
}
