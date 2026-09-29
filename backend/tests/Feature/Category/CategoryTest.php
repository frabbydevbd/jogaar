<?php

namespace Tests\Feature\Category;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_active_category_listing(): void
    {
        Category::factory()->create(['name' => 'Active One']);
        Category::factory()->inactive()->create(['name' => 'Inactive One']);

        $response = $this->getJson('/api/v1/categories');

        $response->assertOk()->assertJson(['success' => true]);
        $names = collect($response->json('data'))->pluck('name');
        $this->assertTrue($names->contains('Active One'));
        $this->assertFalse($names->contains('Inactive One'));
    }

    public function test_inactive_categories_excluded_publicly(): void
    {
        $inactive = Category::factory()->inactive()->create();

        $this->getJson('/api/v1/categories/'.$inactive->slug)->assertStatus(404);
    }

    public function test_category_detail(): void
    {
        $parent = Category::factory()->create(['name' => 'Parent Cat']);
        $child = Category::factory()->childOf($parent)->create(['name' => 'Child Cat']);

        $response = $this->getJson('/api/v1/categories/'.$parent->slug);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Parent Cat')
            ->assertJsonPath('data.children.0.name', $child->name);
    }

    public function test_admin_listing(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->count(3)->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/categories');

        $response->assertOk()->assertJsonStructure([
            'data',
            'meta' => ['current_page', 'per_page', 'total', 'last_page'],
        ]);
    }

    public function test_admin_create(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/categories', [
            'name' => 'New Category',
            'name_bn' => 'নতুন ক্যাটাগরি',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.slug', 'new-category');

        $this->assertDatabaseHas('categories', ['name' => 'New Category', 'slug' => 'new-category']);
    }

    public function test_admin_update(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create(['name' => 'Old Name']);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/categories/{$category->id}", [
            'name' => 'Updated Name',
            'name_bn' => $category->name_bn,
        ]);

        $response->assertOk()->assertJsonPath('data.name', 'Updated Name');
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Updated Name']);
    }

    public function test_admin_status_update(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create(['status' => Category::STATUS_ACTIVE]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/categories/{$category->id}/status", [
            'status' => Category::STATUS_INACTIVE,
        ]);

        $response->assertOk()->assertJsonPath('data.status', Category::STATUS_INACTIVE);
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'status' => Category::STATUS_INACTIVE]);
    }

    public function test_duplicate_slug_rejection(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['slug' => 'taken-slug']);

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/categories', [
            'name' => 'Another',
            'name_bn' => 'আরেকটি',
            'slug' => 'taken-slug',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('slug');
    }

    public function test_invalid_parent_rejection(): void
    {
        $admin = User::factory()->admin()->create();

        // A subcategory cannot itself be used as a parent (two-level cap).
        $root = Category::factory()->create();
        $nonRoot = Category::factory()->childOf($root)->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/categories', [
            'name' => 'Invalid Child',
            'name_bn' => 'অবৈধ',
            'parent_id' => $nonRoot->id,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors('parent_id');

        // A category cannot be its own parent.
        $self = Category::factory()->create();
        $selfResponse = $this->actingAs($admin)->putJson("/api/v1/admin/categories/{$self->id}", [
            'name' => $self->name,
            'name_bn' => $self->name_bn,
            'parent_id' => $self->id,
        ]);
        $selfResponse->assertStatus(422)->assertJsonValidationErrors('parent_id');
    }
}
