<?php

namespace Tests\Feature\Location;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_listing(): void
    {
        Location::factory()->create(['name' => 'Test Division']);

        $response = $this->getJson('/api/v1/locations');

        $response->assertOk()->assertJson(['success' => true]);
        $names = collect($response->json('data'))->pluck('name');
        $this->assertTrue($names->contains('Test Division'));
    }

    public function test_admin_crud(): void
    {
        $admin = User::factory()->admin()->create();
        $division = Location::factory()->create(['type' => Location::TYPE_DIVISION]);

        $create = $this->actingAs($admin)->postJson('/api/v1/admin/locations', [
            'name' => 'Test District',
            'name_bn' => 'টেস্ট জেলা',
            'type' => Location::TYPE_DISTRICT,
            'parent_id' => $division->id,
        ]);
        $create->assertStatus(201)->assertJsonPath('data.type', Location::TYPE_DISTRICT);

        $id = $create->json('data.id');

        $this->actingAs($admin)->getJson("/api/v1/admin/locations/{$id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Test District');

        $update = $this->actingAs($admin)->putJson("/api/v1/admin/locations/{$id}", [
            'name' => 'Renamed District',
            'name_bn' => 'টেস্ট জেলা',
            'type' => Location::TYPE_DISTRICT,
            'parent_id' => $division->id,
        ]);
        $update->assertOk()->assertJsonPath('data.name', 'Renamed District');

        $this->assertDatabaseHas('locations', ['id' => $id, 'name' => 'Renamed District']);
    }

    public function test_hierarchy_behavior(): void
    {
        $division = Location::factory()->create(['type' => Location::TYPE_DIVISION]);
        $district = Location::factory()->district($division)->create();
        $upazila = Location::factory()->upazila($district)->create();

        $this->assertSame($division->id, $district->parent_id);
        $this->assertSame($district->id, $upazila->parent_id);

        $response = $this->getJson('/api/v1/locations/'.$upazila->slug);

        $response->assertOk()
            ->assertJsonPath('data.type', Location::TYPE_UPAZILA)
            ->assertJsonPath('data.parent.id', $district->id)
            ->assertJsonPath('data.parent.type', Location::TYPE_DISTRICT);
    }

    public function test_invalid_parent_rejection(): void
    {
        $admin = User::factory()->admin()->create();
        $division = Location::factory()->create(['type' => Location::TYPE_DIVISION]);

        // A division cannot have a parent.
        $badDivision = $this->actingAs($admin)->postJson('/api/v1/admin/locations', [
            'name' => 'Bad Division',
            'name_bn' => 'খারাপ বিভাগ',
            'type' => Location::TYPE_DIVISION,
            'parent_id' => $division->id,
        ]);
        $badDivision->assertStatus(422)->assertJsonValidationErrors('parent_id');

        // An upazila's parent must be a district, not a division.
        $badUpazila = $this->actingAs($admin)->postJson('/api/v1/admin/locations', [
            'name' => 'Bad Upazila',
            'name_bn' => 'খারাপ উপজেলা',
            'type' => Location::TYPE_UPAZILA,
            'parent_id' => $division->id,
        ]);
        $badUpazila->assertStatus(422)->assertJsonValidationErrors('parent_id');
    }
}
