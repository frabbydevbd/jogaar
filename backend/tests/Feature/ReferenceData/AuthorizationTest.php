<?php

namespace Tests\Feature\ReferenceData;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The 401/403/200 gate itself is already covered per-module by
 * Auth/AdminAuthorizationTest-equivalent tests (User System step). This
 * confirms the same "admin" middleware genuinely applies to all three new
 * reference-data admin route groups too.
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected array $endpoints = [
        '/api/v1/admin/categories',
        '/api/v1/admin/industries',
        '/api/v1/admin/locations',
    ];

    public function test_guest_cannot_access_admin_endpoints(): void
    {
        foreach ($this->endpoints as $endpoint) {
            $this->getJson($endpoint)->assertStatus(401);
        }
    }

    public function test_normal_user_cannot_access_admin_endpoints(): void
    {
        $user = User::factory()->create();

        foreach ($this->endpoints as $endpoint) {
            $this->actingAs($user)->getJson($endpoint)->assertStatus(403);
        }
    }

    public function test_admin_can_manage_reference_data(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ($this->endpoints as $endpoint) {
            $this->actingAs($admin)->getJson($endpoint)->assertStatus(200);
        }
    }
}
