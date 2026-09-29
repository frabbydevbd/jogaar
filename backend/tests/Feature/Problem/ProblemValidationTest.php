<?php

namespace Tests\Feature\Problem;

use App\Models\Problem;
use App\Models\ProblemValidation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * See docs/PROBLEM_VALIDATION_DESIGN.md. Covers the Phase 4C
 * implementation task's 28-point test list.
 */
class ProblemValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function publishedProblem(array $attributes = []): Problem
    {
        return Problem::factory()->published()->create($attributes);
    }

    // 1-3: each signal type can be added independently.
    public function test_authenticated_user_can_add_have_problem_signal(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", [
            'signal_type' => 'have_problem',
        ]);

        $response->assertStatus(201)->assertJsonPath('data.signal_type', 'have_problem');
        $this->assertDatabaseHas('problem_validations', [
            'problem_id' => $problem->id, 'user_id' => $user->id, 'signal_type' => 'have_problem',
        ]);
    }

    public function test_authenticated_user_can_add_need_solution_signal(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", [
            'signal_type' => 'need_solution',
        ]);

        $response->assertStatus(201)->assertJsonPath('data.signal_type', 'need_solution');
    }

    public function test_authenticated_user_can_add_willing_to_pay_signal(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $response = $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", [
            'signal_type' => 'willing_to_pay',
            'expected_budget' => 5000,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.signal_type', 'willing_to_pay')
            ->assertJsonPath('data.expected_budget', 5000);
    }

    // 4: multiple signal types coexist.
    public function test_user_can_have_multiple_signal_types_on_the_same_problem(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem'])
            ->assertStatus(201);
        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'willing_to_pay'])
            ->assertStatus(201);

        $this->assertSame(2, ProblemValidation::where('problem_id', $problem->id)->where('user_id', $user->id)->count());
    }

    // 5: duplicate same signal blocked.
    public function test_duplicate_same_signal_cannot_be_created(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem'])
            ->assertStatus(201);

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem'])
            ->assertStatus(422)->assertJsonValidationErrors('signal_type');
    }

    // 6: signal can be deleted.
    public function test_signal_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();
        ProblemValidation::factory()->for($problem)->for($user)->create(['signal_type' => 'have_problem']);

        $response = $this->actingAs($user)->deleteJson("/api/v1/problems/{$problem->id}/validations/have_problem");

        $response->assertOk();
        $this->assertDatabaseMissing('problem_validations', ['problem_id' => $problem->id, 'user_id' => $user->id]);
    }

    // 7: signal can be updated.
    public function test_willing_to_pay_signal_budget_can_be_updated(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();
        ProblemValidation::factory()->for($problem)->for($user)->willingToPay(1000)->create();

        $response = $this->actingAs($user)->putJson("/api/v1/problems/{$problem->id}/validations/willing_to_pay", [
            'expected_budget' => 7000,
        ]);

        $response->assertOk()->assertJsonPath('data.expected_budget', 7000);
        $this->assertDatabaseHas('problem_validations', [
            'problem_id' => $problem->id, 'user_id' => $user->id, 'signal_type' => 'willing_to_pay', 'expected_budget' => 7000,
        ]);
    }

    public function test_only_willing_to_pay_signal_has_updatable_data(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();
        ProblemValidation::factory()->for($problem)->for($user)->create(['signal_type' => 'have_problem']);

        $this->actingAs($user)->putJson("/api/v1/problems/{$problem->id}/validations/have_problem", ['expected_budget' => 100])
            ->assertStatus(422)->assertJsonValidationErrors('signal_type');
    }

    // 8-11: expected_budget validation.
    public function test_expected_budget_accepts_null(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", [
            'signal_type' => 'willing_to_pay',
            'expected_budget' => null,
        ])->assertStatus(201)->assertJsonPath('data.expected_budget', null);
    }

    public function test_expected_budget_accepts_valid_positive_integer(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", [
            'signal_type' => 'willing_to_pay',
            'expected_budget' => 2500,
        ])->assertStatus(201)->assertJsonPath('data.expected_budget', 2500);
    }

    public function test_expected_budget_rejects_zero(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", [
            'signal_type' => 'willing_to_pay',
            'expected_budget' => 0,
        ])->assertStatus(422)->assertJsonValidationErrors('expected_budget');
    }

    public function test_expected_budget_rejects_negative_value(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", [
            'signal_type' => 'willing_to_pay',
            'expected_budget' => -50,
        ])->assertStatus(422)->assertJsonValidationErrors('expected_budget');
    }

    /**
     * expected_budget sent alongside a non-willing_to_pay signal is
     * silently normalized to null by the service, not rejected — see
     * docs/PROBLEM_VALIDATION_DESIGN.md §6 and the Phase 4C final report §N.
     */
    public function test_expected_budget_is_ignored_for_non_willing_to_pay_signals(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", [
            'signal_type' => 'have_problem',
            'expected_budget' => 500,
        ])->assertStatus(201)->assertJsonPath('data.expected_budget', null);
    }

    // 12: guest cannot validate.
    public function test_unauthenticated_user_cannot_validate(): void
    {
        $problem = $this->publishedProblem();

        $this->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem'])
            ->assertStatus(401);
    }

    /**
     * 13: inactive-user protection already exists entirely at the login
     * boundary (AuthenticationService::login(), User System step) — there
     * is no per-request "is this session's user still active" middleware
     * in this app (session-based Sanctum auth re-validates at login time,
     * not per request). The correct regression test is therefore that an
     * inactive user can never obtain a session to begin with, not that an
     * already-`actingAs()`-authenticated request gets rejected — the
     * latter would test a boundary this app doesn't have and never claims
     * to have.
     */
    public function test_inactive_user_cannot_log_in_and_therefore_cannot_validate(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_INACTIVE, 'email' => 'inactive@example.com']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@example.com',
            'password' => 'password',
        ])->assertStatus(422);

        $this->assertGuest();
    }

    // 14-17: only a published problem can be validated.
    public function test_draft_problem_cannot_be_validated(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem'])
            ->assertStatus(404);
    }

    public function test_pending_review_problem_cannot_be_validated(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->pendingReview()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem'])
            ->assertStatus(404);
    }

    public function test_rejected_problem_cannot_be_validated(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->rejected()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem'])
            ->assertStatus(404);
    }

    public function test_archived_problem_cannot_be_validated(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->archived()->create();

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem'])
            ->assertStatus(404);
    }

    // 18: owner cannot validate own problem.
    public function test_problem_owner_cannot_validate_own_problem(): void
    {
        $owner = User::factory()->create();
        $problem = $this->publishedProblem(['user_id' => $owner->id]);

        $this->actingAs($owner)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'have_problem'])
            ->assertStatus(403);
    }

    // 19: cannot delete another user's validation.
    public function test_user_cannot_delete_another_users_validation(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $problem = $this->publishedProblem();
        ProblemValidation::factory()->for($problem)->for($owner)->create(['signal_type' => 'have_problem']);

        $this->actingAs($intruder)->deleteJson("/api/v1/problems/{$problem->id}/validations/have_problem")
            ->assertOk(); // idempotent no-op for the intruder, see §13 of the design doc

        $this->assertDatabaseHas('problem_validations', [
            'problem_id' => $problem->id, 'user_id' => $owner->id, 'signal_type' => 'have_problem',
        ]);
    }

    // 20: cannot update another user's validation.
    public function test_user_cannot_update_another_users_validation(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $problem = $this->publishedProblem();
        ProblemValidation::factory()->for($problem)->for($owner)->willingToPay(1000)->create();

        $this->actingAs($intruder)->putJson("/api/v1/problems/{$problem->id}/validations/willing_to_pay", ['expected_budget' => 9999])
            ->assertStatus(404);

        $this->assertDatabaseHas('problem_validations', [
            'problem_id' => $problem->id, 'user_id' => $owner->id, 'expected_budget' => 1000,
        ]);
    }

    // 21-22: summary correctness and privacy.
    public function test_summary_returns_correct_counts(): void
    {
        $problem = $this->publishedProblem();
        ProblemValidation::factory()->for($problem)->create(['signal_type' => 'have_problem']);
        ProblemValidation::factory()->for($problem)->create(['signal_type' => 'have_problem']);
        ProblemValidation::factory()->for($problem)->create(['signal_type' => 'need_solution']);

        $response = $this->getJson("/api/v1/problems/{$problem->id}/validation-summary");

        $response->assertOk()->assertExactJson([
            'success' => true,
            'message' => 'OK',
            'data' => ['have_problem' => 2, 'need_solution' => 1, 'willing_to_pay' => 0],
        ]);
    }

    public function test_summary_does_not_expose_individual_users(): void
    {
        $problem = $this->publishedProblem();
        ProblemValidation::factory()->for($problem)->create(['signal_type' => 'have_problem']);

        $response = $this->getJson("/api/v1/problems/{$problem->id}/validation-summary");

        $response->assertOk();
        $keys = array_keys($response->json('data'));
        sort($keys);
        $this->assertSame(['have_problem', 'need_solution', 'willing_to_pay'], $keys);
    }

    // 23-24: problem detail contains my_signals, scoped to the caller.
    public function test_problem_detail_contains_my_signals_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $problem = $this->publishedProblem();
        ProblemValidation::factory()->for($problem)->for($user)->create(['signal_type' => 'have_problem']);
        ProblemValidation::factory()->for($problem)->for($other)->create(['signal_type' => 'need_solution']);

        $response = $this->actingAs($user)->getJson('/api/v1/problems/'.$problem->slug);

        $response->assertOk()->assertJsonPath('data.my_signals', ['have_problem']);
    }

    // 25: guest sees no signals (never another user's).
    public function test_guest_sees_empty_my_signals_on_problem_detail(): void
    {
        $other = User::factory()->create();
        $problem = $this->publishedProblem();
        ProblemValidation::factory()->for($problem)->for($other)->create(['signal_type' => 'have_problem']);

        $response = $this->getJson('/api/v1/problems/'.$problem->slug);

        $response->assertOk()->assertJsonPath('data.my_signals', []);
    }

    public function test_problem_detail_includes_validation_summary(): void
    {
        $problem = $this->publishedProblem();
        ProblemValidation::factory()->for($problem)->create(['signal_type' => 'willing_to_pay']);

        $response = $this->getJson('/api/v1/problems/'.$problem->slug);

        $response->assertOk()->assertJsonPath('data.validation_summary.willing_to_pay', 1);
    }

    // 26: removing a signal updates the summary.
    public function test_removing_a_signal_updates_the_summary(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();
        ProblemValidation::factory()->for($problem)->for($user)->create(['signal_type' => 'have_problem']);

        $this->getJson("/api/v1/problems/{$problem->id}/validation-summary")
            ->assertJsonPath('data.have_problem', 1);

        $this->actingAs($user)->deleteJson("/api/v1/problems/{$problem->id}/validations/have_problem")->assertOk();

        $this->getJson("/api/v1/problems/{$problem->id}/validation-summary")
            ->assertJsonPath('data.have_problem', 0);
    }

    // 27: multiple users, correct aggregate.
    public function test_multiple_users_produce_correct_aggregate_counts(): void
    {
        $problem = $this->publishedProblem();
        $users = User::factory()->count(3)->create();

        foreach ($users as $user) {
            $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'willing_to_pay'])
                ->assertStatus(201);
        }

        $this->getJson("/api/v1/problems/{$problem->id}/validation-summary")
            ->assertJsonPath('data.willing_to_pay', 3);
    }

    // 28: raw_submission is never touched by validation activity.
    public function test_raw_submission_remains_unchanged_after_validation_activity(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem(['raw_submission' => 'the original raw text']);

        $this->actingAs($user)->postJson("/api/v1/problems/{$problem->id}/validations", ['signal_type' => 'willing_to_pay', 'expected_budget' => 500])
            ->assertStatus(201);
        $this->actingAs($user)->putJson("/api/v1/problems/{$problem->id}/validations/willing_to_pay", ['expected_budget' => 900])
            ->assertOk();
        $this->actingAs($user)->deleteJson("/api/v1/problems/{$problem->id}/validations/willing_to_pay")
            ->assertOk();

        $this->assertDatabaseHas('problems', ['id' => $problem->id, 'raw_submission' => 'the original raw text']);
    }

    public function test_deleting_a_nonexistent_signal_is_idempotent(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->actingAs($user)->deleteJson("/api/v1/problems/{$problem->id}/validations/have_problem")
            ->assertOk();
    }

    public function test_public_problem_detail_flags_is_own_problem_without_exposing_submitter_identity(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $problem = $this->publishedProblem(['user_id' => $owner->id]);

        $ownerView = $this->actingAs($owner)->getJson('/api/v1/problems/'.$problem->slug);
        $ownerView->assertOk()->assertJsonPath('data.is_own_problem', true);
        $this->assertArrayNotHasKey('user', $ownerView->json('data'));
        $this->assertArrayNotHasKey('user_id', $ownerView->json('data'));

        $strangerView = $this->actingAs($stranger)->getJson('/api/v1/problems/'.$problem->slug);
        $strangerView->assertOk()->assertJsonPath('data.is_own_problem', false);

        $guestView = $this->getJson('/api/v1/problems/'.$problem->slug);
        $guestView->assertOk()->assertJsonPath('data.is_own_problem', false);
    }

    public function test_admin_problem_detail_includes_validation_summary(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = $this->publishedProblem();
        ProblemValidation::factory()->for($problem)->create(['signal_type' => 'need_solution']);

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/problems/{$problem->id}");

        $response->assertOk()->assertJsonPath('data.validation_summary.need_solution', 1);
    }
}
