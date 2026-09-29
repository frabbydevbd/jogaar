<?php

namespace Tests\Feature\Industry;

use App\Models\Industry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndustryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_active_listing(): void
    {
        Industry::factory()->create(['name' => 'Active Industry']);
        Industry::factory()->inactive()->create(['name' => 'Inactive Industry']);

        $response = $this->getJson('/api/v1/industries');

        $response->assertOk()->assertJson(['success' => true]);
        $names = collect($response->json('data'))->pluck('name');
        $this->assertTrue($names->contains('Active Industry'));
        $this->assertFalse($names->contains('Inactive Industry'));
    }

    public function test_inactive_exclusion(): void
    {
        $inactive = Industry::factory()->inactive()->create();

        $this->getJson('/api/v1/industries/'.$inactive->slug)->assertStatus(404);
    }

    public function test_admin_crud(): void
    {
        $admin = User::factory()->admin()->create();

        $create = $this->actingAs($admin)->postJson('/api/v1/admin/industries', [
            'name' => 'New Industry',
            'name_bn' => 'নতুন শিল্প',
        ]);
        $create->assertStatus(201)->assertJsonPath('data.slug', 'new-industry');

        $id = $create->json('data.id');

        $this->actingAs($admin)->getJson("/api/v1/admin/industries/{$id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'New Industry');

        $update = $this->actingAs($admin)->putJson("/api/v1/admin/industries/{$id}", [
            'name' => 'Renamed Industry',
            'name_bn' => 'নতুন শিল্প',
        ]);
        $update->assertOk()->assertJsonPath('data.name', 'Renamed Industry');

        $this->assertDatabaseHas('industries', ['id' => $id, 'name' => 'Renamed Industry']);
    }

    public function test_duplicate_slug_rejection(): void
    {
        $admin = User::factory()->admin()->create();
        Industry::factory()->create(['slug' => 'taken-slug']);

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/industries', [
            'name' => 'Another',
            'name_bn' => 'আরেকটি',
            'slug' => 'taken-slug',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('slug');
    }
}
