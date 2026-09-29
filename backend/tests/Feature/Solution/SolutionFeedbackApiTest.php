<?php

namespace Tests\Feature\Solution;

use App\Models\Solution;
use App\Models\SolutionFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5.6 — the authenticated Solution feedback API + admin moderation.
 * Model/DB-level behavior is already covered by SolutionFeedbackTest
 * (Phase 5.5) — not duplicated here.
 */
class SolutionFeedbackApiTest extends TestCase
{
    use RefreshDatabase;

    protected function published(array $attributes = []): Solution
    {
        return Solution::factory()->published()->create($attributes);
    }

    public function test_authenticated_user_can_submit_feedback(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $response = $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/feedback", [
            'feedback_text' => 'Great idea, but barcode scanning is missing.',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.feedback_text', 'Great idea, but barcode scanning is missing.')
            ->assertJsonPath('data.status', 'visible');
        $this->assertDatabaseHas('solution_feedback', ['solution_id' => $solution->id, 'user_id' => $user->id, 'status' => 'visible']);
    }

    public function test_guest_cannot_submit_feedback(): void
    {
        $solution = $this->published();

        $this->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'Text.'])->assertStatus(401);
    }

    public function test_cannot_give_feedback_on_an_unpublished_solution(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->pendingReview()->create();

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'Text.'])
            ->assertStatus(404);
    }

    public function test_solution_owner_is_blocked_from_giving_feedback(): void
    {
        $owner = User::factory()->create();
        $solution = $this->published(['user_id' => $owner->id]);

        $this->actingAs($owner)->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'Text.'])
            ->assertStatus(403);
        $this->assertDatabaseCount('solution_feedback', 0);
    }

    public function test_feedback_text_is_required(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('feedback_text');
    }

    public function test_feedback_text_exceeding_max_length_is_rejected(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => str_repeat('a', 2001)])
            ->assertStatus(422)->assertJsonValidationErrors('feedback_text');
    }

    public function test_feedback_text_at_max_length_is_accepted(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => str_repeat('a', 2000)])
            ->assertStatus(201);
    }

    public function test_a_second_feedback_submission_returns_a_domain_level_422(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();
        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'First.']);

        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'Second.'])
            ->assertStatus(422)->assertJsonValidationErrors('feedback_text');
    }

    public function test_owner_can_edit_their_own_feedback(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();
        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'Original.']);

        $response = $this->actingAs($user)->putJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'Revised.']);

        $response->assertOk()->assertJsonPath('data.feedback_text', 'Revised.');
        $this->assertSame(1, SolutionFeedback::count());
    }

    public function test_editing_nonexistent_feedback_is_404(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $this->actingAs($user)->putJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'Text.'])
            ->assertStatus(404);
    }

    public function test_another_user_cannot_edit_someone_elses_feedback(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $solution = $this->published();
        $this->actingAs($author)->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'Original.']);

        // The "other" user has no feedback record of their own to edit —
        // this is a 404 (their own missing record), never a takeover of
        // the author's, exactly the isolation cross-user tests everywhere
        // else in this app confirm.
        $this->actingAs($other)->putJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'Hijacked.'])
            ->assertStatus(404);
        $this->assertDatabaseHas('solution_feedback', ['user_id' => $author->id, 'feedback_text' => 'Original.']);
    }

    public function test_owner_can_delete_their_own_feedback(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();
        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'Text.']);

        $this->actingAs($user)->deleteJson("/api/v1/solutions/{$solution->id}/feedback")->assertOk();

        $this->assertDatabaseMissing('solution_feedback', ['solution_id' => $solution->id, 'user_id' => $user->id]);
    }

    public function test_deleting_nonexistent_feedback_is_idempotent(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();

        $this->actingAs($user)->deleteJson("/api/v1/solutions/{$solution->id}/feedback")->assertOk();
    }

    public function test_hidden_feedback_is_excluded_from_the_public_response(): void
    {
        $solution = $this->published();
        SolutionFeedback::factory()->hidden()->create(['solution_id' => $solution->id]);

        $response = $this->getJson("/api/v1/solutions/{$solution->slug}");

        $response->assertOk()->assertJsonPath('data.feedback_count', 0)->assertJsonPath('data.feedback', []);
    }

    public function test_visible_feedback_appears_in_the_public_response_without_author_identity(): void
    {
        $solution = $this->published();
        SolutionFeedback::factory()->create(['solution_id' => $solution->id, 'feedback_text' => 'Visible text.']);

        $response = $this->getJson("/api/v1/solutions/{$solution->slug}");

        $response->assertOk()->assertJsonPath('data.feedback_count', 1)->assertJsonPath('data.feedback.0.feedback_text', 'Visible text.');
        $this->assertArrayNotHasKey('user', $response->json('data.feedback.0'));
    }

    public function test_solution_owner_sees_feedback_author_name(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create(['name' => 'Jane Author']);
        $solution = $this->published(['user_id' => $owner->id]);
        SolutionFeedback::factory()->create(['solution_id' => $solution->id, 'user_id' => $author->id, 'feedback_text' => 'Text.']);

        $response = $this->actingAs($owner)->getJson("/api/v1/solutions/{$solution->slug}");

        $response->assertOk()->assertJsonPath('data.feedback.0.user.name', 'Jane Author');
        $this->assertArrayNotHasKey('email', $response->json('data.feedback.0.user'));
    }

    public function test_solution_owner_does_not_see_hidden_feedback(): void
    {
        $owner = User::factory()->create();
        $solution = $this->published(['user_id' => $owner->id]);
        SolutionFeedback::factory()->hidden()->create(['solution_id' => $solution->id]);

        $response = $this->actingAs($owner)->getJson("/api/v1/solutions/{$solution->slug}");

        $response->assertOk()->assertJsonPath('data.feedback', []);
    }

    public function test_my_feedback_appears_for_the_authenticated_author(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();
        $this->actingAs($user)->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'My own feedback.']);

        $response = $this->actingAs($user)->getJson("/api/v1/solutions/{$solution->slug}");

        $response->assertOk()
            ->assertJsonPath('data.my_feedback.feedback_text', 'My own feedback.')
            ->assertJsonPath('data.my_feedback.status', 'visible');
    }

    public function test_guest_solution_detail_has_no_my_feedback_key(): void
    {
        $solution = $this->published();

        $response = $this->getJson("/api/v1/solutions/{$solution->slug}");

        $this->assertArrayNotHasKey('my_feedback', $response->json('data'));
    }

    // --------------------------------------------------------------
    // Admin
    // --------------------------------------------------------------

    public function test_non_admin_cannot_access_the_feedback_status_endpoint(): void
    {
        $user = User::factory()->create();
        $solution = $this->published();
        $feedback = SolutionFeedback::factory()->create(['solution_id' => $solution->id]);

        $this->actingAs($user)->putJson("/api/v1/admin/solutions/{$solution->id}/feedback/{$feedback->id}/status", ['status' => 'hidden'])
            ->assertStatus(403);
    }

    public function test_admin_can_hide_feedback(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = $this->published();
        $feedback = SolutionFeedback::factory()->create(['solution_id' => $solution->id]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/solutions/{$solution->id}/feedback/{$feedback->id}/status", ['status' => 'hidden']);

        $response->assertOk()->assertJsonPath('data.status', 'hidden');
        $this->assertDatabaseHas('solution_feedback', ['id' => $feedback->id, 'status' => 'hidden']);
    }

    public function test_admin_can_unhide_feedback(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = $this->published();
        $feedback = SolutionFeedback::factory()->hidden()->create(['solution_id' => $solution->id]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/solutions/{$solution->id}/feedback/{$feedback->id}/status", ['status' => 'visible']);

        $response->assertOk()->assertJsonPath('data.status', 'visible');
    }

    public function test_invalid_status_value_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = $this->published();
        $feedback = SolutionFeedback::factory()->create(['solution_id' => $solution->id]);

        $this->actingAs($admin)->putJson("/api/v1/admin/solutions/{$solution->id}/feedback/{$feedback->id}/status", ['status' => 'not_a_status'])
            ->assertStatus(422);
    }

    public function test_admin_sees_hidden_feedback_with_author_email(): void
    {
        $admin = User::factory()->admin()->create();
        $author = User::factory()->create(['email' => 'author@example.com']);
        $solution = $this->published();
        SolutionFeedback::factory()->hidden()->create(['solution_id' => $solution->id, 'user_id' => $author->id]);

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/solutions/{$solution->id}");

        $response->assertOk()
            ->assertJsonPath('data.feedback.0.status', 'hidden')
            ->assertJsonPath('data.feedback.0.user.email', 'author@example.com');
    }

    public function test_admin_feedback_count_reflects_only_visible(): void
    {
        $admin = User::factory()->admin()->create();
        $solution = $this->published();
        SolutionFeedback::factory()->create(['solution_id' => $solution->id]);
        SolutionFeedback::factory()->hidden()->create(['solution_id' => $solution->id]);

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/solutions/{$solution->id}");

        $response->assertOk()->assertJsonPath('data.feedback_count', 1);
        $this->assertCount(2, $response->json('data.feedback'));
    }
}
