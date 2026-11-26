<?php

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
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
            // Optional only for an account that can sign in with a verified
            // phone — everyone else would lock themselves out without it.
            'email' => [
                Rule::requiredIf(fn () => $this->user()->phone_verified_at === null), 'nullable', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($this->user()->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            // image/max:5120 (5MB) — same convention as
            // StoreProblemEvidenceRequest's screenshot upload.
            'avatar' => ['nullable', 'file', 'image', 'max:5120'],
        ];
    }

    /**
     * A verified (sign-in) phone changes only by verifying the new number
     * by SMS (POST /user/phone/code + /user/phone/verify), never by typing.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $user = $this->user();
            if ($user->phone_verified_at !== null && $this->has('phone') && $this->input('phone') !== $user->phone) {
                $validator->errors()->add('phone', 'Your verified number can only be changed by verifying the new one.');
            }
        });
    }
}
