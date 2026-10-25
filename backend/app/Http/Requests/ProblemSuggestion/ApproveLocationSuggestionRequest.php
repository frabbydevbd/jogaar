<?php

namespace App\Http\Requests\ProblemSuggestion;

use App\Http\Requests\Location\Concerns\ValidatesLocationHierarchy;
use App\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The admin-edited version of a submitter's "Others" location — same
 * rules as StoreLocationRequest, including the fixed division -> district
 * -> upazila hierarchy check.
 */
class ApproveLocationSuggestionRequest extends FormRequest
{
    use ValidatesLocationHierarchy;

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
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:locations,slug'],
            'type' => ['required', Rule::in(Location::TYPES)],
            'parent_id' => ['nullable', 'integer', 'exists:locations,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(fn (Validator $validator) => $this->validateParentType(
            $validator, $this->input('type'), $this->input('parent_id')
        ));
    }
}
