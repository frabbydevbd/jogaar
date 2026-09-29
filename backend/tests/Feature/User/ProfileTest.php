<?php

namespace Tests\Feature\User;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/v1/user/profile');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_guest_cannot_view_profile(): void
    {
        $this->getJson('/api/v1/user/profile')->assertStatus(401);
    }

    public function test_user_can_update_own_profile(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);

        $response = $this->actingAs($user)->putJson('/api/v1/user/profile', [
            'name' => 'New Name',
            'email' => 'new-email@example.com',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.email', 'new-email@example.com');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'New Name',
            'email' => 'new-email@example.com',
        ]);
    }

    public function test_duplicate_email_is_rejected_on_profile_update(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->putJson('/api/v1/user/profile', [
            'name' => $user->name,
            'email' => 'taken@example.com',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors('email');
    }

    public function test_user_cannot_change_own_role_through_profile_update(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($user)->putJson('/api/v1/user/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'role' => User::ROLE_ADMIN,
        ])->assertOk();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => User::ROLE_USER]);
    }

    public function test_user_cannot_change_own_status_through_profile_update(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);

        $this->actingAs($user)->putJson('/api/v1/user/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'status' => User::STATUS_INACTIVE,
        ])->assertOk();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => User::STATUS_ACTIVE]);
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('OldPassword123!')]);

        $response = $this->actingAs($user)->putJson('/api/v1/user/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertOk()->assertJson(['success' => true]);
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => Hash::make('OldPassword123!')]);

        $response = $this->actingAs($user)->putJson('/api/v1/user/password', [
            'current_password' => 'WrongPassword!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors('current_password');
    }

    public function test_password_confirmation_validation_works(): void
    {
        $user = User::factory()->create(['password' => Hash::make('OldPassword123!')]);

        $response = $this->actingAs($user)->putJson('/api/v1/user/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'DoesNotMatch123!',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_password_is_actually_changed(): void
    {
        $user = User::factory()->create(['password' => Hash::make('OldPassword123!')]);

        $this->actingAs($user)->putJson('/api/v1/user/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }
}
