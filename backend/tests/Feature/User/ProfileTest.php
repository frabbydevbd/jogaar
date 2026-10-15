<?php

namespace Tests\Feature\User;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

    public function test_user_can_update_phone(): void
    {
        $user = User::factory()->create(['phone' => null]);

        $response = $this->actingAs($user)->putJson('/api/v1/user/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '+8801712345678',
        ]);

        $response->assertOk()->assertJsonPath('data.phone', '+8801712345678');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'phone' => '+8801712345678']);
    }

    public function test_omitting_phone_on_update_does_not_clear_an_existing_value(): void
    {
        $user = User::factory()->create(['phone' => '+8801712345678']);

        $this->actingAs($user)->putJson('/api/v1/user/profile', [
            'name' => $user->name,
            'email' => $user->email,
            // No "phone" key at all.
        ])->assertOk();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'phone' => '+8801712345678']);
    }

    public function test_user_can_upload_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['avatar_path' => null]);

        $response = $this->actingAs($user)->post('/api/v1/user/profile', [
            '_method' => 'PUT',
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ]);

        $response->assertOk();
        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
        $this->assertNotNull($response->json('data.avatar_url'));
    }

    public function test_avatar_must_be_an_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/api/v1/user/profile', [
            '_method' => 'PUT',
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->create('not-an-image.txt', 10),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('avatar');
    }

    public function test_uploading_a_new_avatar_removes_the_old_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/api/v1/user/profile', [
            '_method' => 'PUT',
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('first.jpg'),
        ])->assertOk();

        $firstPath = $user->fresh()->avatar_path;
        Storage::disk('public')->assertExists($firstPath);

        $this->actingAs($user)->post('/api/v1/user/profile', [
            '_method' => 'PUT',
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('second.jpg'),
        ])->assertOk();

        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($user->fresh()->avatar_path);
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
