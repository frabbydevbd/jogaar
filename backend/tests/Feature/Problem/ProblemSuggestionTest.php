<?php

namespace Tests\Feature\Problem;

use App\Models\Category;
use App\Models\Location;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProblemSuggestionTest extends TestCase
{
    use RefreshDatabase;

    protected function submit(User $user, array $extra = [])
    {
        return $this->actingAs($user)->postJson('/api/v1/problems', [
            'title' => 'Fish market prices change daily',
            'raw_submission' => 'Nobody knows the fair price of fish at the local bazar on a given day.',
            ...$extra,
        ]);
    }

    public function test_submitter_can_suggest_a_category_and_location_via_others(): void
    {
        $user = User::factory()->create();

        $response = $this->submit($user, [
            'suggested_category' => '  Fisheries   & Aquaculture ',
            'suggested_location' => 'Cox\'s Bazar',
        ]);

        $response->assertCreated();
        $this->assertSame('Fisheries & Aquaculture', $response->json('data.suggested_category'));

        $this->assertDatabaseHas('problems', [
            'user_id' => $user->id,
            'category_id' => null,
            'location_id' => null,
            'suggested_category' => 'Fisheries & Aquaculture',
            'suggested_location' => 'Cox\'s Bazar',
        ]);
    }

    public function test_a_suggestion_cannot_be_sent_together_with_an_id(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $this->submit($user, ['category_id' => $category->id, 'suggested_category' => 'Something else'])
            ->assertStatus(422)->assertJsonValidationErrors('suggested_category');
    }

    public function test_suggestions_never_appear_on_the_public_resource(): void
    {
        $problem = Problem::factory()->published()->create(['suggested_category' => 'Secret text']);

        $response = $this->getJson("/api/v1/problems/{$problem->slug}");

        $response->assertOk();
        $this->assertArrayNotHasKey('suggested_category', $response->json('data'));
        $this->assertArrayNotHasKey('suggested_location', $response->json('data'));
    }

    public function test_non_admin_cannot_approve_or_dismiss(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->pendingReview()->create(['suggested_category' => 'Fisheries']);

        $this->actingAs($user)->postJson("/api/v1/admin/problems/{$problem->id}/suggestions/category/approve", [
            'name' => 'Fisheries', 'name_bn' => 'মৎস্য',
        ])->assertStatus(403);

        $this->actingAs($user)->deleteJson("/api/v1/admin/problems/{$problem->id}/suggestions/category")->assertStatus(403);
    }

    public function test_admin_approving_a_category_creates_it_and_assigns_it(): void
    {
        $admin = User::factory()->admin()->create();
        $parent = Category::factory()->create();
        $problem = Problem::factory()->pendingReview()->create(['suggested_category' => 'fish bazar']);

        $response = $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/suggestions/category/approve", [
            'name' => 'Fish Markets',
            'name_bn' => 'মাছের বাজার',
            'parent_id' => $parent->id,
        ]);

        $response->assertOk();
        $this->assertNull($response->json('data.suggested_category'));
        $this->assertSame('Fish Markets', $response->json('data.category.name'));

        $category = Category::where('slug', 'fish-markets')->firstOrFail();
        $this->assertSame(Category::STATUS_ACTIVE, $category->status);
        $this->assertSame($parent->id, $category->parent_id);
        $this->assertSame($category->id, $problem->fresh()->category_id);

        // It is now an ordinary option on the public list.
        $this->getJson('/api/v1/categories?per_page=100')->assertJsonFragment(['slug' => 'fish-markets']);
    }

    public function test_admin_approving_a_location_respects_the_hierarchy(): void
    {
        $admin = User::factory()->admin()->create();
        $division = Location::factory()->create();
        $problem = Problem::factory()->pendingReview()->create(['suggested_location' => 'Teknaf']);

        // A district must have a division parent.
        $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/suggestions/location/approve", [
            'name' => 'Teknaf', 'name_bn' => 'টেকনাফ', 'type' => Location::TYPE_DISTRICT,
        ])->assertStatus(422)->assertJsonValidationErrors('parent_id');

        $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/suggestions/location/approve", [
            'name' => 'Teknaf', 'name_bn' => 'টেকনাফ', 'type' => Location::TYPE_DISTRICT, 'parent_id' => $division->id,
        ])->assertOk();

        $location = Location::where('slug', 'teknaf')->firstOrFail();
        $problem->refresh();
        $this->assertSame($location->id, $problem->location_id);
        $this->assertNull($problem->suggested_location);
    }

    public function test_approving_with_a_name_that_already_exists_is_rejected_without_side_effects(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['name' => 'Fisheries', 'slug' => 'fisheries']);
        $problem = Problem::factory()->pendingReview()->create(['suggested_category' => 'Fisheries']);

        $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/suggestions/category/approve", [
            'name' => 'Fisheries', 'name_bn' => 'মৎস্য',
        ])->assertStatus(422)->assertJsonValidationErrors('slug');

        $this->assertSame('Fisheries', $problem->fresh()->suggested_category);
        $this->assertSame(1, Category::count());
    }

    public function test_admin_can_dismiss_a_suggestion(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->pendingReview()->create(['suggested_location' => 'Somewhere']);

        $this->actingAs($admin)->deleteJson("/api/v1/admin/problems/{$problem->id}/suggestions/location")->assertOk();

        $this->assertNull($problem->fresh()->suggested_location);
        $this->assertSame(0, Location::count());
    }

    public function test_approve_or_dismiss_without_a_pending_suggestion_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->pendingReview()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/suggestions/category/approve", [
            'name' => 'Anything', 'name_bn' => 'যেকোনো',
        ])->assertStatus(422)->assertJsonValidationErrors('suggestion');

        $this->actingAs($admin)->deleteJson("/api/v1/admin/problems/{$problem->id}/suggestions/category")
            ->assertStatus(422);

        $this->assertSame(0, Category::count());
    }

    public function test_assigning_an_existing_category_resolves_the_suggestion(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $problem = Problem::factory()->pendingReview()->create(['suggested_category' => 'Close enough']);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}", ['category_id' => $category->id]);

        // The response carries relations, so the admin UI doesn't blank
        // the category select (or the evidence list) after a save.
        $response->assertOk();
        $this->assertSame($category->id, $response->json('data.category.id'));
        $this->assertNull($response->json('data.suggested_category'));

        $problem->refresh();
        $this->assertSame($category->id, $problem->category_id);
        $this->assertNull($problem->suggested_category);
    }
}
