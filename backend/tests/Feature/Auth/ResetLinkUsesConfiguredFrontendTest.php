<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The reset link is built from config('app.frontend_url'), not env() —
 * env() returns null outside config files once config is cached in
 * production, which would send every reset link to localhost.
 */
class ResetLinkUsesConfiguredFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_points_at_the_configured_frontend(): void
    {
        Notification::fake();
        config(['app.frontend_url' => 'https://jogaar.example']);
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            return str_starts_with($notification->toMail($user)->actionUrl, 'https://jogaar.example/reset-password?');
        });
    }
}
