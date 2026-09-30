<?php

namespace App\Http\Requests\CmsPage;

use App\Models\CmsPage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCmsPageRequest extends FormRequest
{
    /**
     * The "admin" route middleware already gates access to this endpoint.
     */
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
            'title' => ['required', 'string', 'max:255'],
            'title_bn' => ['required', 'string', 'max:255'],
            // Omit slug to auto-generate it from "title" — see CmsPageService.
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:cms_pages,slug'],
            'body' => ['required', 'string'],
            'body_bn' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in([CmsPage::STATUS_DRAFT, CmsPage::STATUS_PUBLISHED])],
        ];
    }
}
