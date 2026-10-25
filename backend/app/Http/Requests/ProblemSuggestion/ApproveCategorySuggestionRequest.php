<?php

namespace App\Http\Requests\ProblemSuggestion;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The admin-edited version of a submitter's "Others" category — same
 * name/slug/parent rules as StoreCategoryRequest (two levels max), minus
 * the fields a quick approval doesn't need (description, icon, status,
 * sort order — editable later from the Categories screen).
 */
class ApproveCategorySuggestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the "admin" route middleware gates this endpoint.
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'name_bn' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:categories,slug'],
            'parent_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')->whereNull('parent_id'),
            ],
        ];
    }
}
