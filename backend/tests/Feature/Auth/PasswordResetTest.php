<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Phase 5.14 — see docs/API_DOCUMENTATION.md §2. Uses Laravel's own
 * Password broker (token generation/hashing/expiry) — nothing here
 * hand-rolls token handling.
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    // --- Enumeration prevention (the one hard requirement) ---

    public function test_forgot_password_with_existing_email_returns_generic_success_and_creates_a_token(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email]);

        $response->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_forgot_password_with_nonexistent_email_returns_the_identical_response(): void
    {
        $existing = User::factory()->create();

        $existingResponse = $this->postJson('/api/v1/auth/forgot-password', ['email' => $existing->email]);
        $nonexistentResponse = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody-here@example.com']);

        $existingResponse->assertOk();
        $nonexistentResponse->assertOk();

        $this->assertSame($existingResponse->getStatusCode(), $nonexistentResponse->getStatusCode());
        $this->assertSame($existingResponse->json('success'), $nonexistentResponse->json('success'));
        $this->assertSame($existingResponse->json('message'), $nonexistentResponse->json('message'));
        $this->assertSame($existingResponse->json('data'), $nonexistentResponse->json('data'));

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'nobody-here@example.com']);
    }

    public function test_reset_email_is_actually_sent_to_an_existing_account(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    /**
     * A down/misconfigured SMTP server must not turn into a 500 — that
     * would only ever happen for a real account, leaking its existence.
     */
    public function test_mail_transport_failure_still_returns_the_generic_success_response(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1, // nothing listens here — connection refused
        ]);
        $user = User::factory()->create();

        $response = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email]);

        $response->assertOk()->assertJson(['success' => true]);
    }

    public function test_forgot_password_validation_rejects_a_malformed_email_but_never_an_unregistered_one(): void
    {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'not-an-email'])
            ->assertStatus(422)->assertJsonValidationErrors('email');

        // A syntactically valid but unregistered email must NOT 422 —
        // that would itself leak enumeration through the request layer.
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody-here@example.com'])
            ->assertOk();
    }

    // --- Throttle ---

    public function test_forgot_password_is_rate_limited_after_six_attempts(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => 'someone@example.com'])->assertOk();
        }

        $response = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'someone@example.com']);

        $response->assertStatus(429)->assertJson(['success' => false]);
    }

    public function test_reset_password_is_rate_limited_after_six_attempts(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/v1/auth/reset-password', [
                'token' => 'bogus', 'email' => 'someone@example.com',
                'password' => 'Password123!', 'password_confirmation' => 'Password123!',
            ])->assertStatus(422);
        }

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'bogus', 'email' => 'someone@example.com',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(429)->assertJson(['success' => false]);
    }

    // --- Reset with a valid token ---

    public function test_reset_with_a_valid_token_changes_the_password_and_old_password_no_longer_works(): void
    {
        $user = User::factory()->create(['password' => Hash::make('OldPassword123!')]);
        $token = Password::createToken($user);

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertOk()->assertJson(['success' => true]);

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'NewPassword123!'])
            ->assertOk();

        // No intermediate logout() needed — Auth::attempt() re-authenticates
        // fresh regardless of the client's current session state, and an
        // authenticated auth:sanctum route in between would corrupt the
        // default guard resolution for this same test process (see
        // AuthenticationTest::test_logout_works()'s own comment on this).
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'OldPassword123!'])
            ->assertStatus(422);
    }

    public function test_reset_with_an_invalid_token_is_rejected_and_password_unchanged(): void
    {
        $user = User::factory()->create(['password' => Hash::make('OldPassword123!')]);
        Password::createToken($user);

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'not-the-real-token',
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertStatus(422)->assertJson(['success' => false]);

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'OldPassword123!'])
            ->assertOk();
    }

    public function test_reset_with_an_expired_token_is_rejected(): void
    {
        $user = User::factory()->create(['password' => Hash::make('OldPassword123!')]);
        $token = Password::createToken($user);

        // config/auth.php's passwords.users.expire is 60 minutes — push the
        // token's created_at back far enough that Password::reset() treats
        // it as expired, without hand-rolling any token comparison logic
        // ourselves (PasswordBroker::tokenExpired() is what actually runs).
        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(120)]);

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertStatus(422)->assertJson(['success' => false]);

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'OldPassword123!'])
            ->assertOk();
    }

    public function test_reset_with_mismatched_password_confirmation_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'SomethingElse123!',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('password');
    }

    // --- Reset-link URL customization ---

    public function test_reset_link_points_at_the_frontend_url_not_the_app_url(): void
    {
        $user = User::factory()->create();

        // AppServiceProvider::boot() registers ResetPassword::createUrlUsing()
        // — build the same notification the broker sends and inspect the
        // URL that closure actually produces, rather than parsing a real
        // email.
        $actionUrl = (new ResetPassword('some-token'))->toMail($user)->actionUrl;

        $this->assertStringStartsWith(rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/').'/reset-password', $actionUrl);
        $this->assertStringNotContainsString(config('app.url'), $actionUrl);
    }
}
