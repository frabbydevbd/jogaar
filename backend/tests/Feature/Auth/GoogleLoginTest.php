<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\SiteSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * POST /api/v1/auth/google — see AuthenticationService::loginWithGoogle()
 * and GoogleIdTokenVerifier. Google's tokeninfo endpoint is faked.
 */
class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected const CLIENT_ID = '1234567890-abc123def456.apps.googleusercontent.com';

    protected function enableGoogle(): void
    {
        app(SiteSettingService::class)->update(['google_client_id' => self::CLIENT_ID], null);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function fakeGoogle(array $overrides = [], int $status = 200): void
    {
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response(array_merge([
                'iss' => 'https://accounts.google.com',
                'aud' => self::CLIENT_ID,
                'sub' => '1098765432109876543',
                'email' => 'ranad@example.com',
                'email_verified' => 'true',
                'name' => 'Ranad Google',
                'exp' => (string) (time() + 3600),
            ], $overrides), $status),
        ]);
    }

    protected function signIn(): TestResponse
    {
        return $this->postJson('/api/v1/auth/google', ['credential' => 'fake.id.token']);
    }

    public function test_a_new_google_user_gets_an_account_and_a_session(): void
    {
        $this->enableGoogle();
        $this->fakeGoogle();

        $this->signIn()
            ->assertStatus(201)
            ->assertJsonPath('data.email', 'ranad@example.com')
            ->assertJsonPath('data.name', 'Ranad Google')
            ->assertJsonPath('meta.created', true)
            ->assertJsonMissingPath('data.google_id');

        $user = User::query()->where('email', 'ranad@example.com')->firstOrFail();
        $this->assertSame('1098765432109876543', $user->google_id);
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertAuthenticatedAs($user);

        Http::assertSent(fn (HttpRequest $request) => str_starts_with($request->url(), 'https://oauth2.googleapis.com/tokeninfo')
            && $request['id_token'] === 'fake.id.token');
    }

    public function test_an_existing_email_account_is_linked_not_duplicated(): void
    {
        $this->enableGoogle();
        $this->fakeGoogle();
        $existing = User::factory()->create(['email' => 'ranad@example.com', 'name' => 'Original Name']);

        $this->signIn()
            ->assertOk()
            ->assertJsonPath('meta.created', false)
            ->assertJsonPath('data.name', 'Original Name');

        $this->assertSame(1, User::query()->count());
        $this->assertSame('1098765432109876543', $existing->fresh()->google_id);
        $this->assertAuthenticatedAs($existing);
    }

    public function test_a_returning_user_is_matched_by_google_id_even_if_their_email_changed(): void
    {
        $this->enableGoogle();
        $this->fakeGoogle(['email' => 'new-address@example.com']);
        $user = User::factory()->create(['email' => 'old-address@example.com']);
        $user->forceFill(['google_id' => '1098765432109876543'])->save();

        $this->signIn()->assertOk()->assertJsonPath('data.id', $user->id);

        $this->assertSame(1, User::query()->count());
    }

    public function test_the_session_works_for_follow_up_requests(): void
    {
        $this->enableGoogle();
        $this->fakeGoogle();

        $this->signIn()->assertStatus(201);

        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.email', 'ranad@example.com');
    }

    public function test_it_is_refused_when_google_sign_in_is_not_configured(): void
    {
        $this->fakeGoogle();

        $this->signIn()->assertStatus(422)->assertJsonValidationErrors('credential');

        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_a_token_issued_for_another_app_is_rejected(): void
    {
        $this->enableGoogle();
        $this->fakeGoogle(['aud' => '999-someone-else.apps.googleusercontent.com']);

        $this->signIn()->assertStatus(422)->assertJsonValidationErrors('credential');

        $this->assertSame(0, User::query()->count());
        $this->assertGuest();
    }

    public function test_an_unverified_google_email_is_rejected(): void
    {
        $this->enableGoogle();
        $this->fakeGoogle(['email_verified' => 'false']);

        $this->signIn()->assertStatus(422)->assertJsonValidationErrors('credential');
        $this->assertGuest();
    }

    public function test_an_expired_token_is_rejected(): void
    {
        $this->enableGoogle();
        $this->fakeGoogle(['exp' => (string) (time() - 10)]);

        $this->signIn()->assertStatus(422)->assertJsonValidationErrors('credential');
        $this->assertGuest();
    }

    public function test_a_wrong_issuer_is_rejected(): void
    {
        $this->enableGoogle();
        $this->fakeGoogle(['iss' => 'https://evil.example.com']);

        $this->signIn()->assertStatus(422)->assertJsonValidationErrors('credential');
        $this->assertGuest();
    }

    public function test_a_token_google_rejects_is_rejected(): void
    {
        $this->enableGoogle();
        $this->fakeGoogle(['error' => 'invalid_token'], 400);

        $this->signIn()->assertStatus(422)->assertJsonValidationErrors('credential');
        $this->assertGuest();
    }

    public function test_an_inactive_account_cannot_sign_in_with_google(): void
    {
        $this->enableGoogle();
        $this->fakeGoogle();
        User::factory()->create(['email' => 'ranad@example.com', 'status' => User::STATUS_INACTIVE]);

        $this->signIn()->assertStatus(422)->assertJsonValidationErrors('credential');
        $this->assertGuest();
    }

    public function test_an_account_linked_to_a_different_google_account_is_not_relinked(): void
    {
        $this->enableGoogle();
        $this->fakeGoogle(['sub' => 'another-google-sub']);
        $user = User::factory()->create(['email' => 'ranad@example.com']);
        $user->forceFill(['google_id' => '1098765432109876543'])->save();

        $this->signIn()->assertStatus(422)->assertJsonValidationErrors('credential');

        $this->assertSame('1098765432109876543', $user->fresh()->google_id);
        $this->assertGuest();
    }

    public function test_credential_is_required(): void
    {
        $this->enableGoogle();

        $this->postJson('/api/v1/auth/google', [])->assertStatus(422)->assertJsonValidationErrors('credential');
    }

    public function test_the_client_id_setting_is_validated_and_public(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->putJson('/api/v1/admin/site-settings', ['google_client_id' => 'not-a-client-id'])
            ->assertStatus(422)->assertJsonValidationErrors('google_client_id');

        $this->actingAs($admin)->putJson('/api/v1/admin/site-settings', ['google_client_id' => ' '.self::CLIENT_ID.' '])
            ->assertOk()->assertJsonPath('data.google_client_id', self::CLIENT_ID);

        $this->getJson('/api/v1/site-settings')->assertJsonPath('data.google_client_id', self::CLIENT_ID);
    }
}
