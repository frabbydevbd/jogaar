<?php

namespace Tests\Feature\WeeklyChallenge;

use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\ProblemValidation;
use App\Models\User;
use App\Models\WeeklyChallenge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeeklyChallengeTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_active_challenge_is_returned_publicly(): void
    {
        $problem = Problem::factory()->published()->create();
        $challenge = WeeklyChallenge::factory()->active()->for($problem)->create([
            'week_start' => now()->subDay(),
            'week_end' => now()->addDay(),
        ]);

        $response = $this->getJson('/api/v1/weekly-challenge');

        $response->assertOk()->assertJsonPath('data.id', $challenge->id);
        $this->assertSame($problem->id, $response->json('data.problem.id'));
    }

    public function test_no_active_challenge_returns_null_data_not_an_error(): void
    {
        $response = $this->getJson('/api/v1/weekly-challenge');

        $response->assertOk()->assertJsonPath('success', true);
        $this->assertNull($response->json('data'));
    }

    public function test_draft_and_archived_challenges_are_excluded(): void
    {
        $problem = Problem::factory()->published()->create();
        WeeklyChallenge::factory()->for($problem)->create([
            'status' => WeeklyChallenge::STATUS_DRAFT,
            'week_start' => now()->subDay(),
            'week_end' => now()->addDay(),
        ]);
        WeeklyChallenge::factory()->archived()->for($problem)->create([
            'week_start' => now()->subDay(),
            'week_end' => now()->addDay(),
        ]);

        $response = $this->getJson('/api/v1/weekly-challenge');

        $this->assertNull($response->json('data'));
    }

    public function test_active_challenge_outside_its_week_range_is_excluded(): void
    {
        $problem = Problem::factory()->published()->create();
        WeeklyChallenge::factory()->active()->for($problem)->create([
            'week_start' => now()->subDays(20),
            'week_end' => now()->subDays(13),
        ]);

        $response = $this->getJson('/api/v1/weekly-challenge');

        $this->assertNull($response->json('data'));
    }

    public function test_challenge_whose_problem_is_no_longer_published_is_excluded(): void
    {
        $problem = Problem::factory()->published()->create();
        WeeklyChallenge::factory()->active()->for($problem)->create([
            'week_start' => now()->subDay(),
            'week_end' => now()->addDay(),
        ]);

        $problem->update(['status' => Problem::STATUS_ARCHIVED]);

        $response = $this->getJson('/api/v1/weekly-challenge');

        $this->assertNull($response->json('data'));
    }

    public function test_unpublished_problem_cannot_be_selected_when_creating_a_challenge(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->pendingReview()->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/weekly-challenges', [
            'problem_id' => $problem->id,
            'title' => 'Title',
            'title_bn' => 'Title BN',
            'week_start' => now()->toDateString(),
            'week_end' => now()->addDays(6)->toDateString(),
            'status' => WeeklyChallenge::STATUS_ACTIVE,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('problem_id');
    }

    public function test_week_end_before_week_start_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->published()->create();

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/weekly-challenges', [
            'problem_id' => $problem->id,
            'title' => 'Title',
            'title_bn' => 'Title BN',
            'week_start' => now()->toDateString(),
            'week_end' => now()->subDay()->toDateString(),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('week_end');
    }

    public function test_overlapping_active_challenges_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $problemA = Problem::factory()->published()->create();
        $problemB = Problem::factory()->published()->create();

        WeeklyChallenge::factory()->active()->for($problemA)->create([
            'week_start' => now()->toDateString(),
            'week_end' => now()->addDays(6)->toDateString(),
        ]);

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/weekly-challenges', [
            'problem_id' => $problemB->id,
            'title' => 'Title',
            'title_bn' => 'Title BN',
            'week_start' => now()->addDays(3)->toDateString(),
            'week_end' => now()->addDays(9)->toDateString(),
            'status' => WeeklyChallenge::STATUS_ACTIVE,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('week_start');
    }

    public function test_non_overlapping_active_challenges_are_allowed(): void
    {
        $admin = User::factory()->admin()->create();
        $problemA = Problem::factory()->published()->create();
        $problemB = Problem::factory()->published()->create();

        WeeklyChallenge::factory()->active()->for($problemA)->create([
            'week_start' => now()->toDateString(),
            'week_end' => now()->addDays(6)->toDateString(),
        ]);

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/weekly-challenges', [
            'problem_id' => $problemB->id,
            'title' => 'Title',
            'title_bn' => 'Title BN',
            'week_start' => now()->addDays(7)->toDateString(),
            'week_end' => now()->addDays(13)->toDateString(),
            'status' => WeeklyChallenge::STATUS_ACTIVE,
        ]);

        $response->assertStatus(201);
    }

    public function test_draft_challenges_do_not_count_toward_overlap(): void
    {
        $admin = User::factory()->admin()->create();
        $problemA = Problem::factory()->published()->create();
        $problemB = Problem::factory()->published()->create();

        WeeklyChallenge::factory()->for($problemA)->create([
            'status' => WeeklyChallenge::STATUS_DRAFT,
            'week_start' => now()->toDateString(),
            'week_end' => now()->addDays(6)->toDateString(),
        ]);

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/weekly-challenges', [
            'problem_id' => $problemB->id,
            'title' => 'Title',
            'title_bn' => 'Title BN',
            'week_start' => now()->toDateString(),
            'week_end' => now()->addDays(6)->toDateString(),
            'status' => WeeklyChallenge::STATUS_ACTIVE,
        ]);

        $response->assertStatus(201);
    }

    public function test_activating_via_status_endpoint_is_also_checked_for_overlap(): void
    {
        $admin = User::factory()->admin()->create();
        $problemA = Problem::factory()->published()->create();
        $problemB = Problem::factory()->published()->create();

        WeeklyChallenge::factory()->active()->for($problemA)->create([
            'week_start' => now()->toDateString(),
            'week_end' => now()->addDays(6)->toDateString(),
        ]);

        $draft = WeeklyChallenge::factory()->for($problemB)->create([
            'status' => WeeklyChallenge::STATUS_DRAFT,
            'week_start' => now()->toDateString(),
            'week_end' => now()->addDays(6)->toDateString(),
        ]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/weekly-challenges/{$draft->id}/status", [
            'status' => WeeklyChallenge::STATUS_ACTIVE,
        ]);

        $response->assertStatus(422);
    }

    public function test_non_admin_cannot_manage_weekly_challenges(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->published()->create();

        $this->actingAs($user)->getJson('/api/v1/admin/weekly-challenges')->assertStatus(403);
        $this->actingAs($user)->postJson('/api/v1/admin/weekly-challenges', [
            'problem_id' => $problem->id,
            'title' => 'x',
            'title_bn' => 'x',
            'week_start' => now()->toDateString(),
            'week_end' => now()->addDays(6)->toDateString(),
        ])->assertStatus(403);
    }

    public function test_guest_cannot_manage_weekly_challenges(): void
    {
        $this->getJson('/api/v1/admin/weekly-challenges')->assertStatus(401);
    }

    public function test_admin_can_create_edit_and_change_status(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->published()->create();

        $create = $this->actingAs($admin)->postJson('/api/v1/admin/weekly-challenges', [
            'problem_id' => $problem->id,
            'title' => 'Original title',
            'title_bn' => 'Original title bn',
            'week_start' => now()->toDateString(),
            'week_end' => now()->addDays(6)->toDateString(),
        ]);
        $create->assertStatus(201);
        $id = $create->json('data.id');
        $this->assertSame(WeeklyChallenge::STATUS_DRAFT, $create->json('data.status'));

        $update = $this->actingAs($admin)->putJson("/api/v1/admin/weekly-challenges/{$id}", [
            'title' => 'Updated title',
            'title_bn' => 'Updated title bn',
            'week_start' => now()->toDateString(),
            'week_end' => now()->addDays(6)->toDateString(),
        ]);
        $update->assertOk()->assertJsonPath('data.title', 'Updated title');

        $activate = $this->actingAs($admin)->putJson("/api/v1/admin/weekly-challenges/{$id}/status", [
            'status' => WeeklyChallenge::STATUS_ACTIVE,
        ]);
        $activate->assertOk()->assertJsonPath('data.status', WeeklyChallenge::STATUS_ACTIVE);
    }

    public function test_metrics_are_correct_on_the_public_endpoint(): void
    {
        $problem = Problem::factory()->published()->create();
        WeeklyChallenge::factory()->active()->for($problem)->create([
            'week_start' => now()->subDay(),
            'week_end' => now()->addDay(),
        ]);

        ProblemValidation::factory()->needSolution()->for($problem)->create();
        ProblemValidation::factory()->willingToPay()->for($problem)->create();
        ProblemBuilder::factory()->for($problem)->count(3)->create();

        $response = $this->getJson('/api/v1/weekly-challenge');

        $response->assertOk();
        $this->assertSame(1, $response->json('data.validation_summary.need_solution'));
        $this->assertSame(1, $response->json('data.validation_summary.willing_to_pay'));
        $this->assertSame(3, $response->json('data.builder_count'));
        $this->assertSame(0, $response->json('data.solution_count'));
    }

    public function test_no_private_data_leaks_on_the_public_endpoint(): void
    {
        $problem = Problem::factory()->published()->create();
        $admin = User::factory()->admin()->create();
        WeeklyChallenge::factory()->active()->for($problem)->create([
            'created_by' => $admin->id,
            'week_start' => now()->subDay(),
            'week_end' => now()->addDay(),
        ]);
        ProblemBuilder::factory()->for($problem)->create(['note' => 'a private note']);

        $response = $this->getJson('/api/v1/weekly-challenge');

        $response->assertOk();
        $body = $response->json('data');

        $this->assertArrayNotHasKey('created_by', $body);
        $this->assertArrayNotHasKey('raw_submission', $body['problem']);
        $this->assertArrayNotHasKey('status', $body['problem']);
        $this->assertArrayNotHasKey('builders', $body);
    }
}
