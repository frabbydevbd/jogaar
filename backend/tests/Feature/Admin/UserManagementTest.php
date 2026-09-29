<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_admin_users(): void
    {
        $this->getJson('/api/v1/admin/users')->assertStatus(401);
    }

    public function test_normal_user_receives_403_from_admin_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/admin/users')->assertStatus(403);
    }

    public function test_admin_can_list_users(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(3)->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/users');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
            ]);
    }

    public function test_admin_can_search_users(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Rabby Islam', 'email' => 'rabby@example.com']);
        User::factory()->create(['name' => 'Someone Else', 'email' => 'else@example.com']);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/users?search=rabby');

        $response->assertOk();
        $emails = collect($response->json('data'))->pluck('email');
        $this->assertTrue($emails->contains('rabby@example.com'));
        $this->assertFalse($emails->contains('else@example.com'));
    }

    public function test_admin_can_filter_users(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['status' => User::STATUS_INACTIVE]);
        User::factory()->create(['status' => User::STATUS_ACTIVE]);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/users?status=inactive');

        $response->assertOk();
        $statuses = collect($response->json('data'))->pluck('status');
        $this->assertTrue($statuses->isNotEmpty());
        $this->assertTrue($statuses->every(fn ($status) => $status === User::STATUS_INACTIVE));
    }

    public function test_admin_can_view_user(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/users/{$target->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $target->id)
            ->assertJsonPath('data.email', $target->email)
            ->assertJsonMissingPath('data.password');
    }

    public function test_admin_can_activate_deactivate_user(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create(['status' => User::STATUS_ACTIVE]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/users/{$target->id}/status", [
            'status' => User::STATUS_INACTIVE,
        ]);

        $response->assertOk()->assertJsonPath('data.status', User::STATUS_INACTIVE);
        $this->assertDatabaseHas('users', ['id' => $target->id, 'status' => User::STATUS_INACTIVE]);
    }

    public function test_admin_can_change_user_role(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create(['role' => User::ROLE_USER]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/users/{$target->id}/role", [
            'role' => User::ROLE_ADMIN,
        ]);

        $response->assertOk()->assertJsonPath('data.role', User::ROLE_ADMIN);
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => User::ROLE_ADMIN]);
    }

    public function test_normal_admin_cannot_promote_itself_to_super_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/users/{$admin->id}/role", [
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $response->assertStatus(403)->assertJson(['success' => false]);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => User::ROLE_ADMIN]);
    }

    public function test_last_super_admin_cannot_be_removed(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $roleResponse = $this->actingAs($superAdmin)->putJson("/api/v1/admin/users/{$superAdmin->id}/role", [
            'role' => User::ROLE_ADMIN,
        ]);
        $roleResponse->assertStatus(422)->assertJsonValidationErrors('role');
        $this->assertDatabaseHas('users', ['id' => $superAdmin->id, 'role' => User::ROLE_SUPER_ADMIN]);

        $statusResponse = $this->actingAs($superAdmin)->putJson("/api/v1/admin/users/{$superAdmin->id}/status", [
            'status' => User::STATUS_INACTIVE,
        ]);
        $statusResponse->assertStatus(422)->assertJsonValidationErrors('status');
        $this->assertDatabaseHas('users', ['id' => $superAdmin->id, 'status' => User::STATUS_ACTIVE]);
    }
}
