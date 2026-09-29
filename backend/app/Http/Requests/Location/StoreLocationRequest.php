<?php

namespace App\Http\Requests\Location;

use App\Http\Requests\Location\Concerns\ValidatesLocationHierarchy;
use App\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLocationRequest extends FormRequest
{
    use ValidatesLocationHierarchy;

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
            'name' => ['required', 'string', 'max:255'],
            'name_bn' => ['required', 'string', 'max:255'],
            // Omit slug to auto-generate it from "name" — see LocationService.
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:locations,slug'],
            'type' => ['required', Rule::in(Location::TYPES)],
            'parent_id' => ['nullable', 'integer', 'exists:locations,id'],
            'status' => ['sometimes', Rule::in([Location::STATUS_ACTIVE, Location::STATUS_INACTIVE])],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(fn (Validator $validator) => $this->validateParentType(
            $validator, $this->input('type'), $this->input('parent_id')
        ));
    }
}
