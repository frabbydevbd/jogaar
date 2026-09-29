<?php

namespace Tests\Feature\Problem;

use App\Models\Problem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProblemLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_submit_a_draft_for_review(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();

        $response = $this->actingAs($user)->postJson("/api/v1/my/problems/{$problem->id}/submit");

        $response->assertOk()->assertJsonPath('data.status', Problem::STATUS_PENDING_REVIEW);
        $this->assertDatabaseHas('problems', ['id' => $problem->id, 'status' => Problem::STATUS_PENDING_REVIEW]);
    }

    public function test_cannot_submit_a_non_draft_problem_for_review(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->pendingReview()->create();

        $this->actingAs($user)->postJson("/api/v1/my/problems/{$problem->id}/submit")
            ->assertStatus(422)->assertJsonValidationErrors('status');
    }

    public function test_admin_can_publish_a_pending_review_problem(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->pendingReview()->create(['title' => 'Stock tracking pain']);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/status", [
            'status' => Problem::STATUS_PUBLISHED,
        ]);

        $response->assertOk()->assertJsonPath('data.status', Problem::STATUS_PUBLISHED);
        $problem->refresh();
        $this->assertSame(Problem::STATUS_PUBLISHED, $problem->status);
        $this->assertNotNull($problem->published_at);
        $this->assertNotNull($problem->slug);
        $this->assertSame($admin->id, $problem->reviewed_by);
    }

    public function test_admin_can_reject_a_pending_review_problem_with_a_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->pendingReview()->create();

        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/status", [
            'status' => Problem::STATUS_REJECTED,
        ])->assertStatus(422)->assertJsonValidationErrors('reason');

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/status", [
            'status' => Problem::STATUS_REJECTED,
            'reason' => 'Not enough detail to act on.',
        ]);

        $response->assertOk()->assertJsonPath('data.status', Problem::STATUS_REJECTED);
        $this->assertDatabaseHas('problems', [
            'id' => $problem->id,
            'status' => Problem::STATUS_REJECTED,
            'rejection_reason' => 'Not enough detail to act on.',
        ]);
    }

    public function test_admin_can_archive_a_published_problem(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->published()->create();

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/status", [
            'status' => Problem::STATUS_ARCHIVED,
        ]);

        $response->assertOk()->assertJsonPath('data.status', Problem::STATUS_ARCHIVED);
    }

    public function test_invalid_status_transitions_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $draft = Problem::factory()->create();
        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$draft->id}/status", ['status' => Problem::STATUS_PUBLISHED])
            ->assertStatus(422)->assertJsonValidationErrors('status');

        $published = Problem::factory()->published()->create();
        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$published->id}/status", ['status' => Problem::STATUS_REJECTED, 'reason' => 'x'])
            ->assertStatus(422)->assertJsonValidationErrors('status');

        $archived = Problem::factory()->archived()->create();
        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$archived->id}/status", ['status' => Problem::STATUS_ARCHIVED])
            ->assertStatus(422)->assertJsonValidationErrors('status');
    }

    public function test_status_cannot_be_changed_through_the_generic_update_endpoint(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->pendingReview()->create();

        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}", [
            'title' => 'New title',
            'status' => Problem::STATUS_PUBLISHED,
        ])->assertOk();

        // "status" is simply not a field UpdateProblemRequest accepts.
        $this->assertDatabaseHas('problems', ['id' => $problem->id, 'status' => Problem::STATUS_PENDING_REVIEW]);
    }
}
