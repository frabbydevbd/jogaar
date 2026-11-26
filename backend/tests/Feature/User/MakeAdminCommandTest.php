<?php

namespace Tests\Feature\User;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MakeAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_promotes_an_existing_user_to_admin_or_super_admin_and_back(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.test']);

        $this->artisan('user:make-admin', ['email' => 'owner@example.test'])->assertSuccessful();
        $this->assertSame(User::ROLE_ADMIN, $user->fresh()->role);

        $this->artisan('user:make-admin', ['email' => 'owner@example.test', '--super' => true])->assertSuccessful();
        $this->assertSame(User::ROLE_SUPER_ADMIN, $user->fresh()->role);

        $this->artisan('user:make-admin', ['email' => 'owner@example.test', '--revoke' => true])->assertSuccessful();
        $this->assertSame(User::ROLE_USER, $user->fresh()->role);
    }

    public function test_fails_clearly_for_an_unknown_email(): void
    {
        $this->artisan('user:make-admin', ['email' => 'nobody@example.test'])
            ->expectsOutputToContain('No account with that e-mail')
            ->assertFailed();
    }

    public function test_the_known_test_login_is_never_seeded_outside_local_and_testing(): void
    {
        $this->app['env'] = 'production';
        // Called directly: `db:seed` itself would stop to ask for production confirmation.
        $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->__invoke();

        $this->assertNull(User::where('email', 'test@example.com')->first());
    }
}
