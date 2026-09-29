<?php

namespace App\Http\Requests\Location;

use App\Http\Requests\Location\Concerns\ValidatesLocationHierarchy;
use App\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLocationRequest extends FormRequest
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
        $location = $this->route('location');

        return [
            'name' => ['required', 'string', 'max:255'],
            'name_bn' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('locations', 'slug')->ignore($location->id)],
            'type' => ['required', Rule::in(Location::TYPES)],
            'parent_id' => ['nullable', 'integer', 'exists:locations,id'],
            'status' => ['sometimes', Rule::in([Location::STATUS_ACTIVE, Location::STATUS_INACTIVE])],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $location = $this->route('location');
            $type = $this->input('type');
            $parentId = $this->input('parent_id');

            if ($parentId !== null && (int) $parentId === $location->id) {
                $validator->errors()->add('parent_id', 'A location cannot be its own parent.');

                return;
            }

            if ($type !== $location->type && $location->children()->exists()) {
                $validator->errors()->add('type', 'This location has children and cannot change type.');

                return;
            }

            $this->validateParentType($validator, $type, $parentId);
        });
    }
}
