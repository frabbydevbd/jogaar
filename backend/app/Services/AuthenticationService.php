<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

use function Illuminate\Support\defer;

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

    /**
     * Always resolves silently, whatever Password::sendResetLink() actually
     * did (RESET_LINK_SENT or INVALID_USER) — the controller returns the
     * exact same generic success response either way, so a caller can never
     * learn from this call whether a given email has an account. See
     * docs/API_DOCUMENTATION.md §2.
     *
     * Deferred until after the response is sent: a real SMTP round-trip
     * takes seconds, and only happens for an existing account — sending
     * inline would leak the same fact through response timing. Laravel
     * runs deferred callbacks through rescue(), so a mail transport
     * failure is logged, never surfaced as a 500, for the same reason.
     */
    public function forgotPassword(string $email): void
    {
        defer(fn () => Password::sendResetLink(['email' => $email]));
    }

    /**
     * @param  array{token: string, email: string, password: string}  $data
     */
    public function resetPassword(array $data): void
    {
        $status = Password::reset(
            $data,
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
            },
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'token' => ['This password reset link is invalid or has expired.'],
            ]);
        }
    }
}
