<?php

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * The "auth:sanctum" route middleware already guarantees a user; this
     * request only ever touches the caller's own profile.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * role/status are intentionally absent — no rule means no value ever
     * appears in validated(), so a client cannot smuggle either in here
     * regardless of what the request body contains.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($this->user()->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            // image/max:5120 (5MB) — same convention as
            // StoreProblemEvidenceRequest's screenshot upload.
            'avatar' => ['nullable', 'file', 'image', 'max:5120'],
        ];
    }
}
