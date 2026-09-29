<?php

namespace App\Http\Requests\Category;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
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
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:255'],
            'name_bn' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($category->id)],
            'description' => ['nullable', 'string'],
            'description_bn' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:255'],
            'parent_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')->whereNull('parent_id'),
            ],
            'status' => ['sometimes', Rule::in([Category::STATUS_ACTIVE, Category::STATUS_INACTIVE])],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    /**
     * A category cannot be its own parent, and a category that already has
     * subcategories cannot itself be given a parent — both would break the
     * two-level cap enforced by the "parent must be root" rule above.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $category = $this->route('category');
            $parentId = $this->input('parent_id');

            if ($parentId === null) {
                return;
            }

            if ((int) $parentId === $category->id) {
                $validator->errors()->add('parent_id', 'A category cannot be its own parent.');
            } elseif ($category->children()->exists()) {
                $validator->errors()->add('parent_id', 'A category with subcategories cannot itself have a parent.');
            }
        });
    }
}
