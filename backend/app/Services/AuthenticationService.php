<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthenticationService
{
    /**
     * Create a new user and start an authenticated session for them.
     */
    public function register(array $data, Request $request): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => User::ROLE_USER,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return $user;
    }

    /**
     * Attempt to authenticate and start a session. Throws on failure so the
     * controller can let it flow into the standard validation-error envelope.
     */
    public function login(array $credentials, Request $request): User
    {
        $remember = $credentials['remember'] ?? false;

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            // Extra (non-password) credential keys become WHERE constraints
            // in EloquentUserProvider::retrieveByCredentials() — an inactive
            // user simply won't be found, matching the auth-status behavior
            // introduced in the User System step without adding a manual
            // status check here.
            'status' => User::STATUS_ACTIVE,
        ], $remember)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $request->session()->regenerate();

        return Auth::user();
    }

    /**
     * Invalidate the current session and rotate the CSRF token.
     */
    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
