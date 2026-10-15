<?php

namespace Tests\Feature\Comment;

use App\Models\Problem;
use App\Models\ProblemComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5.20 — see docs/COMMENT_DOMAIN_DESIGN.md §13. Self-commenting is
 * allowed (§3), identity is public (§8), nesting is capped at one level
 * (§4), deletion is hard + DB-cascaded for replies (§9).
 */
class ProblemCommentTest extends TestCase
{
    use RefreshDatabase;

    protected function publishedProblem(array $attributes = []): Problem
    {
        return Problem::factory()->published()->create($attributes);
    }

    // --- Read access ---

    public function test_guest_can_read_comments(): void
    {
        $problem = $this->publishedProblem();
        ProblemComment::factory()->for($problem)->create(['body' => 'A visible comment']);

        $response = $this->getJson("/api/v1/problems/{$problem->id}/comments");

        $response->assertOk();
        $this->assertSame('A visible comment', $response->json('data.0.body'));
    }

    public function test_unpublished_problem_404s_on_read(): void
    {
        $problem = Problem::factory()->create(); // draft

        $this->getJson("/api/v1/problems/{$problem->id}/comments")->assertStatus(404);
    }

    // --- Write access ---

    public function test_guest_cannot_post_a_comment(): void
    {
        $problem = $this->publishedProblem();

        $this->postJson("/api/v1/problems/{$problem->id}/comments", ['body' => 'Hello'])
            ->assertStatus(401);
    }

    public function test_unpublished_problem_404s_on_write(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->create(); // draft

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/comments", ['body' => 'Hello'])
            ->assertStatus(404);
    }

    public function test_authenticated_user_can_post_a_top_level_comment(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/comments", ['body' => 'My comment']);

        $response->assertStatus(201)
            ->assertJsonPath('data.body', 'My comment')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.name', $user->name);
        $this->assertDatabaseHas('problem_comments', ['problem_id' => $problem->id, 'user_id' => $user->id, 'body' => 'My comment']);
    }

    public function test_self_commenting_is_allowed(): void
    {
        $owner = User::factory()->create();
        $problem = $this->publishedProblem(['user_id' => $owner->id]);

        $response = $this->actingAs($owner)->postJson("/api/v1/problems/{$problem->id}/comments", ['body' => 'My own problem, my own comment']);

        $response->assertStatus(201);
        $this->assertDatabaseHas('problem_comments', ['problem_id' => $problem->id, 'user_id' => $owner->id]);
    }

    public function test_body_max_length_is_enforced(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/comments", ['body' => str_repeat('a', 2001)])
            ->assertStatus(422)->assertJsonValidationErrors('body');
    }

    // --- Replies / nesting ---

    public function test_a_reply_can_be_posted_to_a_top_level_comment(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();
        $parent = ProblemComment::factory()->for($problem)->create();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/comments", [
            'body' => 'A reply', 'parent_id' => $parent->id,
        ]);

        $response->assertStatus(201)->assertJsonPath('data.parent_id', $parent->id);
    }

    public function test_reply_to_a_reply_is_rejected(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();
        $parent = ProblemComment::factory()->for($problem)->create();
        $reply = ProblemComment::factory()->replyTo($parent)->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/comments", [
            'body' => 'A reply to a reply', 'parent_id' => $reply->id,
        ])->assertStatus(422)->assertJsonValidationErrors('parent_id');
    }

    public function test_parent_id_from_a_different_problem_is_rejected(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();
        $otherProblem = $this->publishedProblem();
        $parentOnOtherProblem = ProblemComment::factory()->for($otherProblem)->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/comments", [
            'body' => 'Cross-problem reply attempt', 'parent_id' => $parentOnOtherProblem->id,
        ])->assertStatus(422)->assertJsonValidationErrors('parent_id');
    }

    public function test_parent_id_pointing_at_a_hidden_comment_is_rejected(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();
        $hiddenParent = ProblemComment::factory()->hidden()->for($problem)->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/comments", [
            'body' => 'Reply to hidden', 'parent_id' => $hiddenParent->id,
        ])->assertStatus(422)->assertJsonValidationErrors('parent_id');
    }

    public function test_public_list_nests_replies_under_their_top_level_comment(): void
    {
        $problem = $this->publishedProblem();
        $parent = ProblemComment::factory()->for($problem)->create(['body' => 'Top level']);
        ProblemComment::factory()->replyTo($parent)->create(['body' => 'A reply']);

        $response = $this->getJson("/api/v1/problems/{$problem->id}/comments");

        $response->assertOk();
        $this->assertSame('Top level', $response->json('data.0.body'));
        $this->assertSame('A reply', $response->json('data.0.replies.0.body'));
    }

    // --- Edit / delete ownership ---

    public function test_author_can_edit_their_own_comment(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();
        $comment = ProblemComment::factory()->for($problem)->for($user)->create();

        $response = $this->actingAs($user)->putJson("/api/v1/problems/{$problem->id}/comments/{$comment->id}", [
            'body' => 'Edited text',
        ]);

        $response->assertOk()->assertJsonPath('data.body', 'Edited text');
    }

    public function test_non_author_cannot_edit_a_comment(): void
    {
        $author = User::factory()->create();
        $stranger = User::factory()->create();
        $problem = $this->publishedProblem();
        $comment = ProblemComment::factory()->for($problem)->for($author)->create();

        $this->actingAs($stranger)->putJson("/api/v1/problems/{$problem->id}/comments/{$comment->id}", [
            'body' => 'Hijacked edit',
        ])->assertStatus(403);
    }

    public function test_author_can_delete_their_own_comment(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();
        $comment = ProblemComment::factory()->for($problem)->for($user)->create();

        $this->actingAs($user)->deleteJson("/api/v1/problems/{$problem->id}/comments/{$comment->id}")->assertOk();

        $this->assertDatabaseMissing('problem_comments', ['id' => $comment->id]);
    }

    public function test_non_author_cannot_delete_a_comment(): void
    {
        $author = User::factory()->create();
        $stranger = User::factory()->create();
        $problem = $this->publishedProblem();
        $comment = ProblemComment::factory()->for($problem)->for($author)->create();

        $this->actingAs($stranger)->deleteJson("/api/v1/problems/{$problem->id}/comments/{$comment->id}")->assertStatus(403);
        $this->assertDatabaseHas('problem_comments', ['id' => $comment->id]);
    }

    // --- Cascade delete (explicit, DB-level) ---

    public function test_deleting_a_top_level_comment_cascades_to_its_replies(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();
        $parent = ProblemComment::factory()->for($problem)->for($user)->create();
        $reply1 = ProblemComment::factory()->replyTo($parent)->create();
        $reply2 = ProblemComment::factory()->replyTo($parent)->create();

        $this->actingAs($user)->deleteJson("/api/v1/problems/{$problem->id}/comments/{$parent->id}")->assertOk();

        $this->assertDatabaseMissing('problem_comments', ['id' => $parent->id]);
        $this->assertDatabaseMissing('problem_comments', ['id' => $reply1->id]);
        $this->assertDatabaseMissing('problem_comments', ['id' => $reply2->id]);
    }

    // --- Admin ---

    public function test_guest_cannot_access_admin_comment_routes(): void
    {
        $problem = $this->publishedProblem();

        $this->getJson("/api/v1/admin/problems/{$problem->id}/comments")->assertStatus(401);
    }

    public function test_non_admin_cannot_access_admin_comment_routes(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->getJson("/api/v1/admin/problems/{$problem->id}/comments")->assertStatus(403);
    }

    public function test_admin_can_list_all_statuses_including_hidden(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = $this->publishedProblem();
        ProblemComment::factory()->hidden()->for($problem)->create(['body' => 'Hidden one']);

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/problems/{$problem->id}/comments");

        $response->assertOk();
        $this->assertSame('Hidden one', $response->json('data.0.body'));
        $this->assertSame('hidden', $response->json('data.0.status'));
    }

    public function test_admin_can_hide_and_unhide_a_comment(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = $this->publishedProblem();
        $comment = ProblemComment::factory()->for($problem)->create();

        $hideResponse = $this->actingAs($admin)->putJson(
            "/api/v1/admin/problems/{$problem->id}/comments/{$comment->id}/status",
            ['status' => 'hidden'],
        );
        $hideResponse->assertOk()->assertJsonPath('data.status', 'hidden');

        // Hidden comments no longer appear in the public list.
        $publicResponse = $this->getJson("/api/v1/problems/{$problem->id}/comments");
        $this->assertFalse(collect($publicResponse->json('data'))->pluck('id')->contains($comment->id));

        $unhideResponse = $this->actingAs($admin)->putJson(
            "/api/v1/admin/problems/{$problem->id}/comments/{$comment->id}/status",
            ['status' => 'visible'],
        );
        $unhideResponse->assertOk()->assertJsonPath('data.status', 'visible');
    }

    public function test_invalid_status_value_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = $this->publishedProblem();
        $comment = ProblemComment::factory()->for($problem)->create();

        $this->actingAs($admin)->putJson(
            "/api/v1/admin/problems/{$problem->id}/comments/{$comment->id}/status",
            ['status' => 'flagged'],
        )->assertStatus(422);
    }

    // --- Response shape ---

    public function test_response_shape_is_stable(): void
    {
        $problem = $this->publishedProblem();
        ProblemComment::factory()->for($problem)->create();

        $response = $this->getJson("/api/v1/problems/{$problem->id}/comments");

        $response->assertOk()->assertJsonStructure([
            'data' => [
                '*' => ['id', 'body', 'user' => ['id', 'name'], 'parent_id', 'status', 'replies', 'created_at', 'updated_at'],
            ],
        ]);
    }
}
