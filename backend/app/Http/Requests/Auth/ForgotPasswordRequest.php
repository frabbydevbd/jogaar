<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    /**
     * Anyone may request a reset link.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Deliberately no `exists:users,email` rule — that alone would leak
     * account enumeration through a 422 vs 200 response pattern. Only
     * well-formed-email validation happens here; whether the address has
     * an account is decided inside AuthenticationService::forgotPassword(),
     * which always resolves the same way either way.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
        ];
    }
}
