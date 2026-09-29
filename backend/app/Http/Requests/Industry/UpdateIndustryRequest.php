<?php

namespace App\Http\Requests\Industry;

use App\Models\Industry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIndustryRequest extends FormRequest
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
        $industry = $this->route('industry');

        return [
            'name' => ['required', 'string', 'max:255'],
            'name_bn' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('industries', 'slug')->ignore($industry->id)],
            'description' => ['nullable', 'string'],
            'description_bn' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::in([Industry::STATUS_ACTIVE, Industry::STATUS_INACTIVE])],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
