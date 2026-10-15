<?php

namespace Tests\Feature\Analytics;

use App\Models\AiProvider;
use App\Models\AnalyticsEvent;
use App\Models\Problem;
use App\Models\ProblemComment;
use App\Models\Solution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Analytics Foundation & Product Analytics phase — see
 * docs/ANALYTICS_DESIGN.md. Covers event recording from every wired
 * Service, nullable-user/guest-compatible events, and the "analytics
 * failure must never break the main action" isolation guarantee.
 */
class AnalyticsEventTest extends TestCase
{
    use RefreshDatabase;

    // --- Problem lifecycle ---

    public function test_problem_created_event_is_recorded(): void
    {
        AiProvider::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/problems', ['raw_submission' => 'There is a real problem here.'])->assertCreated();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::PROBLEM_CREATED,
            'user_id' => $user->id,
            'entity_type' => 'problem',
        ]);
    }

    public function test_problem_submitted_for_review_event_is_recorded(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create(['status' => Problem::STATUS_DRAFT]);

        $this->actingAs($user)->postJson("/api/v1/my/problems/{$problem->id}/submit")->assertOk();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::PROBLEM_SUBMITTED_FOR_REVIEW,
            'entity_id' => $problem->id,
        ]);
    }

    public function test_problem_published_event_is_recorded(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->for($owner)->pendingReview()->create();

        $this->actingAs($admin)->putJson("/api/v1/admin/problems/{$problem->id}/status", ['status' => 'published'])->assertOk();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::PROBLEM_PUBLISHED,
            'entity_id' => $problem->id,
            'user_id' => $owner->id,
        ]);
    }

    public function test_no_analytics_event_for_rejected_or_archived_problem(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->for($owner)->pendingReview()->create();

        $this->actingAs($admin)
            ->putJson("/api/v1/admin/problems/{$problem->id}/status", ['status' => 'rejected', 'reason' => 'Not specific enough.'])
            ->assertOk();

        $this->assertDatabaseCount('analytics_events', 0);
    }

    // --- Problem validation ---

    public function test_problem_validation_created_event_is_recorded(): void
    {
        $owner = User::factory()->create();
        $validator = User::factory()->create();
        $problem = Problem::factory()->for($owner)->published()->create();

        $this->actingAs($validator)
            ->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem'])
            ->assertCreated();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::PROBLEM_VALIDATION_CREATED,
            'user_id' => $validator->id,
            'entity_id' => $problem->id,
        ]);
    }

    public function test_problem_validation_retracted_event_is_recorded(): void
    {
        $owner = User::factory()->create();
        $validator = User::factory()->create();
        $problem = Problem::factory()->for($owner)->published()->create();
        $this->actingAs($validator)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem']);

        $this->actingAs($validator)->deleteJson("/api/v1/problems/{$problem->id}/validations/have_problem")->assertOk();

        $this->assertDatabaseHas('analytics_events', ['event_name' => AnalyticsEvent::PROBLEM_VALIDATION_RETRACTED]);
    }

    public function test_no_duplicate_retraction_event_for_an_already_retracted_signal(): void
    {
        $owner = User::factory()->create();
        $validator = User::factory()->create();
        $problem = Problem::factory()->for($owner)->published()->create();
        $this->actingAs($validator)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem']);
        $this->actingAs($validator)->deleteJson("/api/v1/problems/{$problem->id}/validations/have_problem");

        // Idempotent delete — calling it again on an already-gone signal
        // must not record a second retraction event.
        $this->actingAs($validator)->deleteJson("/api/v1/problems/{$problem->id}/validations/have_problem")->assertOk();

        $this->assertSame(1, AnalyticsEvent::where('event_name', AnalyticsEvent::PROBLEM_VALIDATION_RETRACTED)->count());
    }

    // --- Builder commitment ---

    public function test_builder_commitment_created_event_is_recorded(): void
    {
        $owner = User::factory()->create();
        $builder = User::factory()->create();
        $problem = Problem::factory()->for($owner)->published()->create();

        $this->actingAs($builder)->postJson("/api/v1/problems/{$problem->id}/builders")->assertCreated();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::BUILDER_COMMITMENT_CREATED,
            'user_id' => $builder->id,
        ]);
    }

    public function test_builder_commitment_retracted_event_is_recorded(): void
    {
        $owner = User::factory()->create();
        $builder = User::factory()->create();
        $problem = Problem::factory()->for($owner)->published()->create();
        $this->actingAs($builder)->postJson("/api/v1/problems/{$problem->id}/builders");

        $this->actingAs($builder)->deleteJson("/api/v1/problems/{$problem->id}/builders")->assertOk();

        $this->assertDatabaseHas('analytics_events', ['event_name' => AnalyticsEvent::BUILDER_COMMITMENT_RETRACTED]);
    }

    // --- Solution lifecycle ---

    public function test_solution_created_event_is_recorded(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->published()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/solutions", [
            'title' => 'A solution', 'title_bn' => 'একটি সমাধান',
            'description' => 'Details', 'description_bn' => 'বিস্তারিত',
        ])->assertCreated();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::SOLUTION_CREATED,
            'user_id' => $user->id,
            'entity_type' => 'solution',
        ]);
    }

    public function test_solution_submitted_for_review_event_is_recorded(): void
    {
        $user = User::factory()->create();
        $solution = Solution::factory()->for($user)->create(['status' => Solution::STATUS_DRAFT]);

        $this->actingAs($user)->postJson("/api/v1/my/solutions/{$solution->id}/submit")->assertOk();

        $this->assertDatabaseHas('analytics_events', ['event_name' => AnalyticsEvent::SOLUTION_SUBMITTED_FOR_REVIEW]);
    }

    public function test_solution_published_event_is_recorded(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $solution = Solution::factory()->for($owner)->pendingReview()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/solutions/{$solution->id}/publish")->assertOk();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::SOLUTION_PUBLISHED,
            'user_id' => $owner->id,
        ]);
    }

    // --- Solution signals ---

    public function test_solution_signal_created_event_is_recorded(): void
    {
        $owner = User::factory()->create();
        $signaler = User::factory()->create();
        $solution = Solution::factory()->for($owner)->published()->create();

        $this->actingAs($signaler)
            ->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => 'interested'])
            ->assertCreated();

        $this->assertDatabaseHas('analytics_events', ['event_name' => AnalyticsEvent::SOLUTION_SIGNAL_CREATED]);
    }

    public function test_solution_signal_retracted_event_is_recorded(): void
    {
        $owner = User::factory()->create();
        $signaler = User::factory()->create();
        $solution = Solution::factory()->for($owner)->published()->create();
        $this->actingAs($signaler)->postJson("/api/v1/solutions/{$solution->id}/signals", ['signal_type' => 'interested']);

        $this->actingAs($signaler)->deleteJson("/api/v1/solutions/{$solution->id}/signals/interested")->assertOk();

        $this->assertDatabaseHas('analytics_events', ['event_name' => AnalyticsEvent::SOLUTION_SIGNAL_RETRACTED]);
    }

    // --- Solution feedback ---

    public function test_solution_feedback_created_event_is_recorded(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $solution = Solution::factory()->for($owner)->published()->create();

        $this->actingAs($author)
            ->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'Works well for me.'])
            ->assertCreated();

        $this->assertDatabaseHas('analytics_events', ['event_name' => AnalyticsEvent::SOLUTION_FEEDBACK_CREATED]);
    }

    public function test_solution_feedback_deleted_event_is_recorded(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $solution = Solution::factory()->for($owner)->published()->create();
        $this->actingAs($author)->postJson("/api/v1/solutions/{$solution->id}/feedback", ['feedback_text' => 'Works well.']);

        $this->actingAs($author)->deleteJson("/api/v1/solutions/{$solution->id}/feedback")->assertOk();

        $this->assertDatabaseHas('analytics_events', ['event_name' => AnalyticsEvent::SOLUTION_FEEDBACK_DELETED]);
    }

    // --- Comments ---

    public function test_comment_created_event_is_recorded(): void
    {
        $owner = User::factory()->create();
        $commenter = User::factory()->create();
        $problem = Problem::factory()->for($owner)->published()->create();

        $this->actingAs($commenter)
            ->postJson("/api/v1/problems/{$problem->id}/comments", ['body' => 'Interesting problem.'])
            ->assertCreated();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::COMMENT_CREATED,
            'entity_type' => 'problem',
            'entity_id' => $problem->id,
        ]);
    }

    public function test_comment_deleted_event_is_recorded(): void
    {
        $owner = User::factory()->create();
        $commenter = User::factory()->create();
        $problem = Problem::factory()->for($owner)->published()->create();
        $comment = ProblemComment::factory()->for($problem)->for($commenter)->create();

        $this->actingAs($commenter)->deleteJson("/api/v1/problems/{$problem->id}/comments/{$comment->id}")->assertOk();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::COMMENT_DELETED,
            'entity_id' => $problem->id,
        ]);
    }

    // --- Discovery: search/view, guest-compatible (nullable user) ---

    public function test_problem_search_event_is_recorded_only_when_a_search_term_is_present(): void
    {
        Problem::factory()->published()->create(['title' => 'Delivery issue']);

        $this->getJson('/api/v1/problems?search=Delivery')->assertOk();
        $this->getJson('/api/v1/problems')->assertOk();

        $this->assertSame(1, AnalyticsEvent::where('event_name', AnalyticsEvent::PROBLEM_SEARCH)->count());
    }

    public function test_problem_view_event_is_recorded_for_a_guest_with_a_null_user_id(): void
    {
        $problem = Problem::factory()->published()->create();

        $this->getJson("/api/v1/problems/{$problem->slug}")->assertOk();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::PROBLEM_VIEW,
            'user_id' => null,
            'entity_id' => $problem->id,
        ]);
    }

    public function test_solution_search_event_is_recorded_only_when_a_search_term_is_present(): void
    {
        Solution::factory()->published()->create(['title' => 'Delivery tracker']);

        $this->getJson('/api/v1/solutions?search=Delivery')->assertOk();
        $this->getJson('/api/v1/solutions')->assertOk();

        $this->assertSame(1, AnalyticsEvent::where('event_name', AnalyticsEvent::SOLUTION_SEARCH)->count());
    }

    public function test_solution_view_event_is_recorded_for_a_guest_with_a_null_user_id(): void
    {
        $solution = Solution::factory()->published()->create();

        $this->getJson("/api/v1/solutions/{$solution->slug}")->assertOk();

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::SOLUTION_VIEW,
            'user_id' => null,
            'entity_id' => $solution->id,
        ]);
    }

    // --- Metadata ---

    public function test_signal_type_metadata_is_stored_as_json(): void
    {
        $owner = User::factory()->create();
        $validator = User::factory()->create();
        $problem = Problem::factory()->for($owner)->published()->create();

        $this->actingAs($validator)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'willing_to_pay', 'expected_budget' => 500]);

        $event = AnalyticsEvent::where('event_name', AnalyticsEvent::PROBLEM_VALIDATION_CREATED)->first();
        $this->assertSame('willing_to_pay', $event->metadata['signal_type']);
    }

    // --- Failure isolation: the main action must never fail because analytics recording failed ---

    public function test_problem_submission_still_succeeds_if_analytics_recording_throws(): void
    {
        AiProvider::factory()->create();
        $user = User::factory()->create();

        // Simulate a broken analytics_events table — the insert itself
        // will throw, but AnalyticsService::record() must swallow it.
        DB::statement('DROP TABLE analytics_events');

        $response = $this->actingAs($user)->postJson('/api/v1/problems', ['raw_submission' => 'Still works even if analytics is down.']);

        $response->assertCreated();
        $this->assertDatabaseHas('problems', ['user_id' => $user->id]);
    }
}
