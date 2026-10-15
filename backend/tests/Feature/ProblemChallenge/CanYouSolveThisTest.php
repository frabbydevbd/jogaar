<?php

namespace Tests\Feature\ProblemChallenge;

use App\Models\AnalyticsEvent;
use App\Models\Problem;
use App\Models\ProblemChallenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/v1/can-you-solve-this — see docs/CAN_YOU_SOLVE_THIS_DESIGN.md.
 * A single curated snapshot, not a list — covers visibility rules
 * (active/scheduled/published-problem gating), metric correctness, the
 * reused builder-commitment flow, and the new analytics event.
 */
class CanYouSolveThisTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_null_data_when_no_challenge_exists(): void
    {
        $response = $this->getJson('/api/v1/can-you-solve-this');

        $response->assertOk()->assertJsonPath('data', null);
    }

    public function test_inactive_challenge_is_not_public(): void
    {
        $problem = Problem::factory()->published()->create();
        ProblemChallenge::factory()->for($problem)->create(['status' => ProblemChallenge::STATUS_INACTIVE]);

        $response = $this->getJson('/api/v1/can-you-solve-this');

        $response->assertOk()->assertJsonPath('data', null);
    }

    public function test_active_challenge_is_public(): void
    {
        $problem = Problem::factory()->published()->create(['title' => 'A real problem']);
        ProblemChallenge::factory()->for($problem)->active()->create();

        $response = $this->getJson('/api/v1/can-you-solve-this');

        $response->assertOk();
        $this->assertSame($problem->id, $response->json('data.problem.id'));
    }

    public function test_challenge_scheduled_in_the_future_is_not_yet_public(): void
    {
        $problem = Problem::factory()->published()->create();
        ProblemChallenge::factory()->for($problem)->active()->create(['starts_at' => now()->addDay()]);

        $response = $this->getJson('/api/v1/can-you-solve-this');

        $response->assertOk()->assertJsonPath('data', null);
    }

    public function test_challenge_past_its_end_date_is_no_longer_public(): void
    {
        $problem = Problem::factory()->published()->create();
        ProblemChallenge::factory()->for($problem)->active()->create([
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDay(),
        ]);

        $response = $this->getJson('/api/v1/can-you-solve-this');

        $response->assertOk()->assertJsonPath('data', null);
    }

    public function test_challenge_within_its_schedule_window_is_public(): void
    {
        $problem = Problem::factory()->published()->create();
        ProblemChallenge::factory()->for($problem)->active()->create([
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
        ]);

        $response = $this->getJson('/api/v1/can-you-solve-this');

        $response->assertOk();
        $this->assertSame($problem->id, $response->json('data.problem.id'));
    }

    public function test_challenge_is_not_public_once_its_problem_is_archived(): void
    {
        $problem = Problem::factory()->published()->create();
        ProblemChallenge::factory()->for($problem)->active()->create();

        // The problem changes status AFTER the challenge was created — the
        // public endpoint must re-check at read time, not trust the
        // creation-time validation alone.
        $problem->update(['status' => Problem::STATUS_ARCHIVED]);

        $response = $this->getJson('/api/v1/can-you-solve-this');

        $response->assertOk()->assertJsonPath('data', null);
    }

    public function test_custom_title_and_intro_override_the_problems_own(): void
    {
        $problem = Problem::factory()->published()->create(['title' => 'Original title', 'description' => 'Original description']);
        ProblemChallenge::factory()->for($problem)->active()->create([
            'title' => 'Custom challenge title',
            'intro' => 'Custom challenge intro',
        ]);

        $response = $this->getJson('/api/v1/can-you-solve-this');

        $response->assertOk();
        $this->assertSame('Custom challenge title', $response->json('data.title'));
        $this->assertSame('Custom challenge intro', $response->json('data.intro'));
    }

    public function test_falls_back_to_the_problems_own_title_and_description_when_not_overridden(): void
    {
        $problem = Problem::factory()->published()->create(['title' => 'Original title', 'description' => 'Original description']);
        ProblemChallenge::factory()->for($problem)->active()->create();

        $response = $this->getJson('/api/v1/can-you-solve-this');

        $response->assertOk();
        $this->assertSame('Original title', $response->json('data.title'));
        $this->assertSame('Original description', $response->json('data.intro'));
    }

    public function test_response_includes_real_problem_metrics(): void
    {
        $problem = Problem::factory()->published()->create();
        ProblemChallenge::factory()->for($problem)->active()->create();
        $validator = User::factory()->create();
        $this->actingAs($validator)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem']);

        $response = $this->getJson('/api/v1/can-you-solve-this');

        $response->assertOk();
        $this->assertSame(1, $response->json('data.problem.validation_summary.have_problem'));
        $this->assertSame(0, $response->json('data.problem.builder_count'));
        $this->assertSame(0, $response->json('data.problem.solution_count'));
        $this->assertArrayHasKey('category', $response->json('data.problem'));
    }

    public function test_response_never_exposes_private_problem_fields(): void
    {
        $problem = Problem::factory()->published()->create();
        ProblemChallenge::factory()->for($problem)->active()->create();

        $response = $this->getJson('/api/v1/can-you-solve-this');

        $item = $response->json('data.problem');
        $this->assertArrayNotHasKey('raw_submission', $item);
        $this->assertArrayNotHasKey('status', $item);
        $this->assertArrayNotHasKey('user', $item);
        $this->assertArrayNotHasKey('user_id', $item);
    }

    public function test_builder_action_reuses_the_existing_builder_commitment_flow(): void
    {
        $problem = Problem::factory()->published()->create();
        ProblemChallenge::factory()->for($problem)->active()->create();
        $builder = User::factory()->create();

        $this->actingAs($builder)->postJson("/api/v1/problems/{$problem->id}/builders")->assertCreated();

        $response = $this->getJson('/api/v1/can-you-solve-this');
        $this->assertSame(1, $response->json('data.problem.builder_count'));

        $asBuilder = $this->actingAs($builder)->getJson('/api/v1/can-you-solve-this');
        $this->assertTrue($asBuilder->json('data.problem.am_building'));
    }

    public function test_can_you_solve_viewed_event_is_recorded_when_a_challenge_exists(): void
    {
        $problem = Problem::factory()->published()->create();
        ProblemChallenge::factory()->for($problem)->active()->create();

        $this->getJson('/api/v1/can-you-solve-this');

        $this->assertDatabaseHas('analytics_events', [
            'event_name' => AnalyticsEvent::CAN_YOU_SOLVE_VIEWED,
            'entity_id' => $problem->id,
        ]);
    }

    public function test_no_event_is_recorded_when_there_is_no_current_challenge(): void
    {
        $this->getJson('/api/v1/can-you-solve-this');

        $this->assertDatabaseCount('analytics_events', 0);
    }
}
