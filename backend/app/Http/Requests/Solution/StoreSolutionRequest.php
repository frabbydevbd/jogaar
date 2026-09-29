<?php

namespace App\Http\Requests\Solution;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * user_id/status/published_at/slug/deleted_at are never accepted from the
 * client — user_id comes from the authenticated caller, everything else is
 * server-controlled — see docs/SOLUTION_DOMAIN_DESIGN.md §11/§17.
 */
class StoreSolutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // auth:sanctum already gates this route; the Problem's published-only gate is checked in the controller.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'title_bn' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'description_bn' => ['required', 'string'],
            'website_url' => ['nullable', 'url', 'max:2048'],
            'demo_url' => ['nullable', 'url', 'max:2048'],
        ];
    }
}
