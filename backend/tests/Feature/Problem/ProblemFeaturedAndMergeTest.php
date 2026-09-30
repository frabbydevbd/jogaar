<?php

namespace Tests\Feature\Problem;

use App\Models\Problem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5.18 — see docs/PROBLEM_DOMAIN_DESIGN.md. Both `is_featured` and
 * `duplicate_of_id` were explicitly omitted from Phase 4B until a real,
 * bounded consumer existed — this phase builds exactly that.
 */
class ProblemFeaturedAndMergeTest extends TestCase
{
    use RefreshDatabase;

    // --- is_featured: auth ---

    public function test_guest_cannot_feature_a_problem(): void
    {
        $problem = Problem::factory()->published()->create();

        $this->putJson("/api/v1/admin/problems/{$problem->id}/featured", ['is_featured' => true])
            ->assertStatus(401);
    }

    public function test_non_admin_cannot_feature_a_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->published()->create();

        $this->actingAs($user)->putJson("/api/v1/admin/problems/{$problem->id}/featured", ['is_featured' => true])
            ->assertStatus(403);
    }

    // --- is_featured: business rule ---

    public function test_admin_can_feature_a_published_problem(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->published()->create();

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/featured", ['is_featured' => true]);

        $response->assertOk()->assertJsonPath('data.is_featured', true);
        $this->assertDatabaseHas('problems', ['id' => $problem->id, 'is_featured' => true]);
    }

    public function test_admin_can_unfeature_a_published_problem(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->published()->create(['is_featured' => true]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/featured", ['is_featured' => false]);

        $response->assertOk()->assertJsonPath('data.is_featured', false);
    }

    public function test_featuring_a_draft_problem_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->create(); // draft

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/featured", ['is_featured' => true]);

        $response->assertStatus(422)->assertJsonValidationErrors('is_featured');
        $this->assertDatabaseHas('problems', ['id' => $problem->id, 'is_featured' => false]);
    }

    public function test_featuring_a_pending_review_problem_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->pendingReview()->create();

        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/featured", ['is_featured' => true])
            ->assertStatus(422);
    }

    // --- is_featured: public consumers ---

    public function test_public_filter_returns_only_featured_published_problems(): void
    {
        $featured = Problem::factory()->published()->create(['is_featured' => true]);
        $notFeatured = Problem::factory()->published()->create(['is_featured' => false]);

        $response = $this->getJson('/api/v1/problems?is_featured=1');

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($featured->id));
        $this->assertFalse($ids->contains($notFeatured->id));
    }

    public function test_is_featured_visible_on_public_resource(): void
    {
        $problem = Problem::factory()->published()->create(['is_featured' => true]);

        $response = $this->getJson('/api/v1/problems/'.$problem->slug);

        $response->assertOk()->assertJsonPath('data.is_featured', true);
    }

    public function test_is_featured_visible_on_admin_resource(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->published()->create(['is_featured' => true]);

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/problems/{$problem->id}");

        $response->assertOk()->assertJsonPath('data.is_featured', true);
    }

    // --- merge: auth ---

    public function test_guest_cannot_merge_a_problem(): void
    {
        $problem = Problem::factory()->pendingReview()->create();
        $canonical = Problem::factory()->published()->create();

        $this->postJson("/api/v1/admin/problems/{$problem->id}/merge", ['duplicate_of_id' => $canonical->id])
            ->assertStatus(401);
    }

    public function test_non_admin_cannot_merge_a_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->pendingReview()->create();
        $canonical = Problem::factory()->published()->create();

        $this->actingAs($user)->postJson("/api/v1/admin/problems/{$problem->id}/merge", ['duplicate_of_id' => $canonical->id])
            ->assertStatus(403);
    }

    // --- merge: business rules ---

    public function test_successful_merge_sets_duplicate_of_id_and_archives(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->pendingReview()->create();
        $canonical = Problem::factory()->published()->create();

        $response = $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/merge", [
            'duplicate_of_id' => $canonical->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'archived')
            ->assertJsonPath('data.duplicate_of_id', $canonical->id);

        $this->assertDatabaseHas('problems', [
            'id' => $problem->id,
            'status' => 'archived',
            'duplicate_of_id' => $canonical->id,
            'reviewed_by' => $admin->id,
        ]);
        $this->assertNotNull($response->json('data.reviewed_at') ?? Problem::find($problem->id)->reviewed_at);
    }

    public function test_merge_only_works_from_pending_review(): void
    {
        $admin = User::factory()->admin()->create();
        $canonical = Problem::factory()->published()->create();

        foreach (['draft', 'published', 'rejected', 'archived'] as $status) {
            $problem = match ($status) {
                'draft' => Problem::factory()->create(),
                'published' => Problem::factory()->published()->create(),
                'rejected' => Problem::factory()->rejected()->create(),
                'archived' => Problem::factory()->archived()->create(),
            };

            $this->actingAs($admin)
                ->postJson("/api/v1/admin/problems/{$problem->id}/merge", ['duplicate_of_id' => $canonical->id])
                ->assertStatus(422);
        }
    }

    public function test_merge_rejects_a_nonexistent_canonical_id(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->pendingReview()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/merge", ['duplicate_of_id' => 999999])
            ->assertStatus(422)->assertJsonValidationErrors('duplicate_of_id');
    }

    public function test_merge_rejects_self_merge(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->pendingReview()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/merge", ['duplicate_of_id' => $problem->id])
            ->assertStatus(422)->assertJsonValidationErrors('duplicate_of_id');
    }

    public function test_merge_rejects_merging_into_an_already_duplicate_problem(): void
    {
        $admin = User::factory()->admin()->create();
        $trueCanonical = Problem::factory()->published()->create();
        $alreadyDuplicate = Problem::factory()->archived()->create(['duplicate_of_id' => $trueCanonical->id]);
        $problem = Problem::factory()->pendingReview()->create();

        $response = $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/merge", [
            'duplicate_of_id' => $alreadyDuplicate->id,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('duplicate_of_id');
        $this->assertDatabaseHas('problems', ['id' => $problem->id, 'status' => 'pending_review']);
    }

    // --- merge: privacy ---

    public function test_duplicate_of_id_never_appears_on_public_resource(): void
    {
        $canonical = Problem::factory()->published()->create();
        $problem = Problem::factory()->pendingReview()->create();
        $problem->update(['status' => 'archived', 'duplicate_of_id' => $canonical->id]);

        // The merged problem is archived, so it's already excluded from
        // published()-scoped listing/detail — confirm that hasn't regressed.
        $this->getJson('/api/v1/problems/'.($problem->slug ?? 'nonexistent'))->assertStatus(404);

        // And even a hypothetical published problem's response never
        // includes the field at all (not just null-when-absent).
        $published = Problem::factory()->published()->create();
        $response = $this->getJson('/api/v1/problems/'.$published->slug);
        $this->assertArrayNotHasKey('duplicate_of_id', $response->json('data'));
    }

    public function test_merged_problem_404s_on_its_old_slug_like_any_archived_problem(): void
    {
        $admin = User::factory()->admin()->create();
        $canonical = Problem::factory()->published()->create();
        $problem = Problem::factory()->pendingReview()->create(['title' => 'Test Merge Slug', 'slug' => 'test-merge-slug']);

        $this->actingAs($admin)->postJson("/api/v1/admin/problems/{$problem->id}/merge", ['duplicate_of_id' => $canonical->id])
            ->assertOk();

        $this->getJson('/api/v1/problems/test-merge-slug')->assertStatus(404);
    }
}
