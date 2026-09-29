<?php

namespace Tests\Feature\Solution;

use App\Models\Problem;
use App\Models\Solution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5.2 — the Solution CRUD & workflow API. Model/DB-level foundation
 * (relations, FK integrity, no builder coupling) is already covered by
 * SolutionTest (Phase 5.1) — not duplicated here.
 */
class SolutionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function publishedProblem(array $attributes = []): Problem
    {
        return Problem::factory()->published()->create($attributes);
    }

    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'A WhatsApp bot for order management',
            'title_bn' => 'অর্ডার ব্যবস্থাপনার জন্য একটি হোয়াটসঅ্যাপ বট',
            'description' => 'A bot that lets shop owners manage orders directly in WhatsApp.',
            'description_bn' => 'একটি বট যা দোকান মালিকদের হোয়াটসঅ্যাপে সরাসরি অর্ডার পরিচালনা করতে দেয়।',
        ], $overrides);
    }

    // --------------------------------------------------------------
    // Creation
    // --------------------------------------------------------------

    public function test_authenticated_user_can_create_a_solution_for_a_published_problem(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload());

        $response->assertStatus(201)->assertJsonPath('data.title', 'A WhatsApp bot for order management');
        $this->assertDatabaseHas('solutions', ['problem_id' => $problem->id, 'user_id' => $user->id]);
    }

    public function test_guest_cannot_create_a_solution(): void
    {
        $problem = $this->publishedProblem();

        $this->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload())->assertStatus(401);
    }

    public function test_cannot_create_for_an_unpublished_draft_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload())->assertStatus(404);
    }

    public function test_cannot_create_for_an_archived_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->archived()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload())->assertStatus(404);
    }

    public function test_cannot_create_for_a_rejected_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->rejected()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload())->assertStatus(404);
    }

    public function test_cannot_create_for_a_soft_deleted_problem(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();
        $problem->delete();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload())->assertStatus(404);
    }

    public function test_user_id_comes_from_the_authenticated_caller_not_the_request(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload(['user_id' => $other->id]));

        $this->assertDatabaseHas('solutions', ['problem_id' => $problem->id, 'user_id' => $user->id]);
        $this->assertDatabaseMissing('solutions', ['user_id' => $other->id]);
    }

    public function test_client_cannot_set_status_on_create(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload(['status' => Solution::STATUS_PUBLISHED]));

        $response->assertJsonPath('data.status', Solution::STATUS_DRAFT);
    }

    public function test_created_status_is_draft(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload());

        $response->assertJsonPath('data.status', Solution::STATUS_DRAFT);
    }

    public function test_published_at_is_null_on_create(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload());

        $response->assertJsonPath('data.published_at', null);
    }

    public function test_slug_is_generated_server_side(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload(['slug' => 'client-supplied-slug']));

        $response->assertJsonPath('data.slug', 'a-whatsapp-bot-for-order-management');
    }

    public function test_slug_collision_is_suffixed(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload())->assertStatus(201);
        $second = $this->actingAs(User::factory()->create())->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload());

        $second->assertJsonPath('data.slug', 'a-whatsapp-bot-for-order-management-2');
    }

    public function test_title_is_required(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload(['title' => '']))
            ->assertStatus(422)->assertJsonValidationErrors('title');
    }

    public function test_website_url_must_be_a_valid_url(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", $this->payload(['website_url' => 'not-a-url']))
            ->assertStatus(422)->assertJsonValidationErrors('website_url');
    }

    // --------------------------------------------------------------
    // Ownership
    // --------------------------------------------------------------

    public function test_owner_can_view_own_draft(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->getJson("/api/v1/my/solutions/{$solution->id}")
            ->assertOk()->assertJsonPath('data.id', $solution->id);
    }

    public function test_another_user_cannot_access_owners_private_draft(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)->getJson("/api/v1/my/solutions/{$solution->id}")->assertStatus(404);
    }

    public function test_owner_can_edit_a_draft(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->putJson("/api/v1/my/solutions/{$solution->id}", ['title' => 'Updated title'])
            ->assertOk()->assertJsonPath('data.title', 'Updated title');
    }

    public function test_owner_can_edit_a_rejected_solution(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->rejected()->create(['user_id' => $user->id]);

        $this->actingAs($user)->putJson("/api/v1/my/solutions/{$solution->id}", ['title' => 'Revised after rejection'])
            ->assertOk()->assertJsonPath('data.title', 'Revised after rejection');
    }

    public function test_owner_cannot_edit_a_pending_review_solution(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->pendingReview()->create(['user_id' => $user->id]);

        $this->actingAs($user)->putJson("/api/v1/my/solutions/{$solution->id}", ['title' => 'Nope'])->assertStatus(422);
    }

    public function test_owner_cannot_edit_a_published_solution(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->published()->create(['user_id' => $user->id]);

        $this->actingAs($user)->putJson("/api/v1/my/solutions/{$solution->id}", ['title' => 'Nope'])->assertStatus(422);
    }

    public function test_owner_cannot_edit_an_archived_solution(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->archived()->create(['user_id' => $user->id]);

        $this->actingAs($user)->putJson("/api/v1/my/solutions/{$solution->id}", ['title' => 'Nope'])->assertStatus(422);
    }

    public function test_cross_user_update_is_blocked(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)->putJson("/api/v1/my/solutions/{$solution->id}", ['title' => 'Hijacked'])->assertStatus(404);
        $this->assertDatabaseHas('solutions', ['id' => $solution->id, 'title' => $solution->title]);
    }

    public function test_owner_can_delete_a_draft(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->deleteJson("/api/v1/my/solutions/{$solution->id}")->assertOk();
        $this->assertSoftDeleted('solutions', ['id' => $solution->id]);
    }

    public function test_owner_cannot_delete_a_published_solution(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->published()->create(['user_id' => $user->id]);

        $this->actingAs($user)->deleteJson("/api/v1/my/solutions/{$solution->id}")->assertStatus(422);
    }

    public function test_cross_user_delete_is_blocked(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)->deleteJson("/api/v1/my/solutions/{$solution->id}")->assertStatus(404);
        $this->assertDatabaseHas('solutions', ['id' => $solution->id]);
    }

    // --------------------------------------------------------------
    // Update rules — client-controlled fields
    // --------------------------------------------------------------

    public function test_cannot_change_problem_id_via_update(): void
    {
        $user = User::factory()->create();
        $originalProblem = $this->publishedProblem();
        $otherProblem = $this->publishedProblem();
        $solution = Solution::factory()->create(['user_id' => $user->id, 'problem_id' => $originalProblem->id]);

        $this->actingAs($user)->putJson("/api/v1/my/solutions/{$solution->id}", ['problem_id' => $otherProblem->id]);

        $this->assertDatabaseHas('solutions', ['id' => $solution->id, 'problem_id' => $originalProblem->id]);
    }

    public function test_cannot_change_user_id_via_update(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->putJson("/api/v1/my/solutions/{$solution->id}", ['user_id' => $other->id]);

        $this->assertDatabaseHas('solutions', ['id' => $solution->id, 'user_id' => $user->id]);
    }

    public function test_cannot_directly_change_status_via_update(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->putJson("/api/v1/my/solutions/{$solution->id}", ['status' => Solution::STATUS_PUBLISHED]);

        $this->assertDatabaseHas('solutions', ['id' => $solution->id, 'status' => Solution::STATUS_DRAFT]);
    }

    public function test_cannot_directly_change_published_at_via_update(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->putJson("/api/v1/my/solutions/{$solution->id}", ['published_at' => now()->toDateTimeString()]);

        $this->assertDatabaseHas('solutions', ['id' => $solution->id, 'published_at' => null]);
    }

    public function test_cannot_directly_change_deleted_at_via_update(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->putJson("/api/v1/my/solutions/{$solution->id}", ['deleted_at' => now()->toDateTimeString()]);

        $this->assertDatabaseHas('solutions', ['id' => $solution->id, 'deleted_at' => null]);
    }

    public function test_cannot_change_slug_directly_via_update(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $user->id]);
        $originalSlug = $solution->slug;

        $this->actingAs($user)->putJson("/api/v1/my/solutions/{$solution->id}", ['slug' => 'hijacked-slug']);

        $this->assertDatabaseHas('solutions', ['id' => $solution->id, 'slug' => $originalSlug]);
    }

    public function test_slug_does_not_regenerate_when_title_changes(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $user->id]);
        $originalSlug = $solution->slug;

        $this->actingAs($user)->putJson("/api/v1/my/solutions/{$solution->id}", ['title' => 'A completely different title']);

        $this->assertDatabaseHas('solutions', ['id' => $solution->id, 'slug' => $originalSlug]);
    }

    // --------------------------------------------------------------
    // Submission
    // --------------------------------------------------------------

    public function test_draft_can_be_submitted_for_review(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->postJson("/api/v1/my/solutions/{$solution->id}/submit")
            ->assertOk()->assertJsonPath('data.status', Solution::STATUS_PENDING_REVIEW);
    }

    public function test_rejected_can_be_resubmitted_for_review(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->rejected()->create(['user_id' => $user->id]);

        $this->actingAs($user)->postJson("/api/v1/my/solutions/{$solution->id}/submit")
            ->assertOk()->assertJsonPath('data.status', Solution::STATUS_PENDING_REVIEW);
    }

    public function test_another_user_cannot_submit_someone_elses_solution(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)->postJson("/api/v1/my/solutions/{$solution->id}/submit")->assertStatus(404);
    }

    public function test_a_pending_review_solution_cannot_be_submitted_again(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->pendingReview()->create(['user_id' => $user->id]);

        $this->actingAs($user)->postJson("/api/v1/my/solutions/{$solution->id}/submit")->assertStatus(422);
    }

    public function test_submitting_leaves_published_at_null(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->postJson("/api/v1/my/solutions/{$solution->id}/submit")
            ->assertJsonPath('data.published_at', null);
    }

    // --------------------------------------------------------------
    // Public
    // --------------------------------------------------------------

    public function test_published_solution_is_publicly_accessible(): void
    {
        $solution = Solution::factory()->published()->create();

        $this->getJson("/api/v1/solutions/{$solution->slug}")
            ->assertOk()->assertJsonPath('data.slug', $solution->slug);
    }

    public function test_draft_solution_is_not_public(): void
    {
        $solution = Solution::factory()->create();

        $this->getJson("/api/v1/solutions/{$solution->slug}")->assertStatus(404);
    }

    public function test_pending_review_solution_is_not_public(): void
    {
        $solution = Solution::factory()->pendingReview()->create();

        $this->getJson("/api/v1/solutions/{$solution->slug}")->assertStatus(404);
    }

    public function test_rejected_solution_is_not_public(): void
    {
        $solution = Solution::factory()->rejected()->create();

        $this->getJson("/api/v1/solutions/{$solution->slug}")->assertStatus(404);
    }

    public function test_archived_solution_is_not_public(): void
    {
        $solution = Solution::factory()->archived()->create();

        $this->getJson("/api/v1/solutions/{$solution->slug}")->assertStatus(404);
    }

    public function test_soft_deleted_solution_is_not_public(): void
    {
        $solution = Solution::factory()->published()->create();
        $solution->delete();

        $this->getJson("/api/v1/solutions/{$solution->slug}")->assertStatus(404);
    }

    public function test_public_resource_does_not_expose_user_email(): void
    {
        $solution = Solution::factory()->published()->create();

        $response = $this->getJson("/api/v1/solutions/{$solution->slug}");

        $response->assertOk();
        $this->assertArrayNotHasKey('email', $response->json('data.user') ?? []);
        $this->assertArrayNotHasKey('status', $response->json('data'));
        $this->assertArrayNotHasKey('deleted_at', $response->json('data'));
    }

    // --------------------------------------------------------------
    // Admin
    // --------------------------------------------------------------

    public function test_guest_cannot_access_admin_solution_endpoints(): void
    {
        $solution = Solution::factory()->create();

        $this->getJson('/api/v1/admin/solutions')->assertStatus(401);
        $this->getJson("/api/v1/admin/solutions/{$solution->id}")->assertStatus(401);
    }

    public function test_non_admin_cannot_access_admin_solution_endpoints(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/admin/solutions')->assertStatus(403);
        $this->actingAs($user)->getJson("/api/v1/admin/solutions/{$solution->id}")->assertStatus(403);
        $this->actingAs($user)->postJson("/api/v1/admin/solutions/{$solution->id}/publish")->assertStatus(403);
    }

    public function test_admin_can_view_a_pending_review_solution(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->pendingReview()->create();

        $this->actingAs($admin)->getJson("/api/v1/admin/solutions/{$solution->id}")
            ->assertOk()->assertJsonPath('data.status', Solution::STATUS_PENDING_REVIEW);
    }

    public function test_admin_can_publish_a_pending_review_solution(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->pendingReview()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/publish")
            ->assertOk()->assertJsonPath('data.status', Solution::STATUS_PUBLISHED);
    }

    public function test_publish_sets_published_at(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->pendingReview()->create();

        $response = $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/publish");

        $this->assertNotNull($response->json('data.published_at'));
    }

    public function test_admin_cannot_publish_a_draft_directly(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/publish")->assertStatus(422);
    }

    public function test_admin_cannot_publish_a_rejected_solution_directly(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->rejected()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/publish")->assertStatus(422);
    }

    public function test_admin_cannot_publish_an_archived_solution(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->archived()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/publish")->assertStatus(422);
    }

    public function test_admin_can_reject_a_pending_review_solution(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->pendingReview()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/reject")
            ->assertOk()->assertJsonPath('data.status', Solution::STATUS_REJECTED);
    }

    public function test_rejected_solution_has_null_published_at(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->pendingReview()->create();

        $response = $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/reject");

        $this->assertNull($response->json('data.published_at'));
    }

    public function test_admin_can_archive_a_published_solution(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->published()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/archive")
            ->assertOk()->assertJsonPath('data.status', Solution::STATUS_ARCHIVED);
    }

    public function test_admin_cannot_archive_a_draft(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/archive")->assertStatus(422);
    }

    public function test_admin_cannot_archive_a_pending_review_solution(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->pendingReview()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/archive")->assertStatus(422);
    }

    public function test_admin_list_can_filter_by_status(): void
    {
        $admin = User::factory()->admin()->create();
        Solution::factory()->create();
        Solution::factory()->pendingReview()->count(2)->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/solutions?status=pending_review');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_admin_resource_includes_submitter_identity(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create(['email' => 'owner@example.com']);
        $solution = Solution::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($admin)->getJson("/api/v1/admin/solutions/{$solution->id}")
            ->assertOk()->assertJsonPath('data.user.email', 'owner@example.com');
    }

    public function test_admin_resource_never_exposes_deleted_at(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->create();

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/solutions/{$solution->id}");

        $this->assertArrayNotHasKey('deleted_at', $response->json('data'));
    }

    // --------------------------------------------------------------
    // Response format
    // --------------------------------------------------------------

    public function test_response_uses_the_standard_api_envelope(): void
    {
        $solution = Solution::factory()->published()->create();

        $response = $this->getJson("/api/v1/solutions/{$solution->slug}");

        $response->assertJsonStructure(['success', 'message', 'data']);
    }

    public function test_my_solutions_list_is_paginated(): void
    {
        $user = User::factory()->create();
        Solution::factory()->count(3)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->getJson('/api/v1/my/solutions');

        $response->assertOk()->assertJsonStructure(['data', 'meta' => ['current_page', 'per_page', 'total', 'last_page']]);
    }
}
