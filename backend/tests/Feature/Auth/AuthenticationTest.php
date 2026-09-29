<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_succeeds(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Jamal Uddin',
            'email' => 'jamal@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.email', 'jamal@example.com')
            ->assertJsonMissingPath('data.password');

        $this->assertDatabaseHas('users', [
            'email' => 'jamal@example.com',
            'role' => User::ROLE_USER,
        ]);
        $this->assertAuthenticated();
    }

    public function test_registration_validation_fails(): void
    {
        $response = $this->postJson('/api/v1/auth/register', []);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'dupe@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Someone Else',
            'email' => 'dupe@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors('email');
    }

    public function test_login_succeeds(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Password123!')]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonPath('data.id', $user->id);

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_fail(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Password123!')]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_access_me(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/v1/auth/me');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_guest_cannot_access_me(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertStatus(401)->assertJson(['success' => false]);
    }

    public function test_logout_works(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Password123!')]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])->assertOk();

        $this->assertAuthenticatedAs($user);

        $response = $this->postJson('/api/v1/auth/logout');
        $response->assertOk()->assertJson(['success' => true]);

        // Explicit guard name, not assertGuest()/getJson('/me')'s default:
        // Sanctum's "auth:sanctum" middleware calls Auth::shouldUse('sanctum')
        // while authenticating each simulated request in this test process,
        // which makes the *default* guard resolve to a separately-cached
        // RequestGuard afterward — a PHPUnit-only artifact of AuthManager
        // persisting across simulated requests in one process (a real HTTP
        // request gets a fresh container per request under PHP-FPM). The
        // "web" SessionGuard is what AuthenticationService::logout() actually
        // manages and what a real subsequent request re-derives from the
        // session cookie, so that's the one worth asserting against here.
        $this->assertGuest('web');
    }

    /**
     * Phase 5.7 — brute-force protection, docs/API_DOCUMENTATION.md §11.
     * `throttle:6,1` allows 6 attempts per minute per IP before a 429.
     */
    public function test_login_is_rate_limited_after_six_attempts(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Password123!')]);

        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong'])
                ->assertStatus(422);
        }

        $response = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong']);

        $response->assertStatus(429)->assertJson(['success' => false]);
    }

    public function test_register_is_rate_limited_after_six_attempts(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/v1/auth/register', [])->assertStatus(422);
        }

        $response = $this->postJson('/api/v1/auth/register', []);

        $response->assertStatus(429)->assertJson(['success' => false]);
    }
}
