<?php

namespace App\Http\Requests\Faq;

use App\Models\Faq;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFaqRequest extends FormRequest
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
        return [
            'question' => ['required', 'string', 'max:255'],
            'question_bn' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
            'answer_bn' => ['required', 'string'],
            'category' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'status' => ['sometimes', Rule::in([Faq::STATUS_ACTIVE, Faq::STATUS_INACTIVE])],
        ];
    }
}
