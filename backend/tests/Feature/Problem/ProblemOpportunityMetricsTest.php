<?php

namespace Tests\Feature\Problem;

use App\Models\Problem;
use App\Models\ProblemValidation;
use App\Models\User;
use App\Services\ProblemValidationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5.12 — see docs/PROBLEM_OPPORTUNITY_DESIGN.md §4/§7. Admin-only,
 * dynamically-computed demand metrics: unique validator count and
 * multi-signal depth. Not persisted, never exposed publicly.
 */
class ProblemOpportunityMetricsTest extends TestCase
{
    use RefreshDatabase;

    protected function publishedProblem(array $attributes = []): Problem
    {
        return Problem::factory()->published()->create($attributes);
    }

    // --- uniqueValidatorCount ---

    public function test_unique_validator_count_counts_one_user_with_multiple_signal_types_once(): void
    {
        $problem = $this->publishedProblem();
        $user = User::factory()->create();
        ProblemValidation::factory()->for($problem)->for($user)->create(['signal_type' => 'have_problem']);
        ProblemValidation::factory()->for($problem)->for($user)->create(['signal_type' => 'need_solution']);
        ProblemValidation::factory()->for($problem)->for($user)->create(['signal_type' => 'willing_to_pay']);

        $count = app(ProblemValidationService::class)->uniqueValidatorCount($problem);

        $this->assertSame(1, $count);
    }

    public function test_unique_validator_count_counts_multiple_distinct_users_correctly(): void
    {
        $problem = $this->publishedProblem();
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        ProblemValidation::factory()->for($problem)->for($userA)->create(['signal_type' => 'have_problem']);
        ProblemValidation::factory()->for($problem)->for($userA)->create(['signal_type' => 'need_solution']);
        ProblemValidation::factory()->for($problem)->for($userB)->create(['signal_type' => 'have_problem']);

        $count = app(ProblemValidationService::class)->uniqueValidatorCount($problem);

        $this->assertSame(2, $count);
    }

    public function test_unique_validator_count_is_zero_with_no_validations(): void
    {
        $problem = $this->publishedProblem();

        $this->assertSame(0, app(ProblemValidationService::class)->uniqueValidatorCount($problem));
    }

    // --- multiSignalCount ---

    public function test_multi_signal_count_excludes_a_user_with_exactly_one_signal_type(): void
    {
        $problem = $this->publishedProblem();
        $user = User::factory()->create();
        ProblemValidation::factory()->for($problem)->for($user)->create(['signal_type' => 'have_problem']);

        $count = app(ProblemValidationService::class)->multiSignalCount($problem);

        $this->assertSame(0, $count);
    }

    public function test_multi_signal_count_includes_a_user_with_two_or_more_signal_types(): void
    {
        $problem = $this->publishedProblem();
        $multi = User::factory()->create();
        $single = User::factory()->create();
        ProblemValidation::factory()->for($problem)->for($multi)->create(['signal_type' => 'have_problem']);
        ProblemValidation::factory()->for($problem)->for($multi)->create(['signal_type' => 'need_solution']);
        ProblemValidation::factory()->for($problem)->for($single)->create(['signal_type' => 'have_problem']);

        $count = app(ProblemValidationService::class)->multiSignalCount($problem);

        $this->assertSame(1, $count);
    }

    public function test_multi_signal_count_is_zero_with_no_validations(): void
    {
        $problem = $this->publishedProblem();

        $this->assertSame(0, app(ProblemValidationService::class)->multiSignalCount($problem));
    }

    // --- Admin exposure ---

    public function test_admin_problem_detail_includes_both_new_metrics(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = $this->publishedProblem();
        $multi = User::factory()->create();
        $single = User::factory()->create();
        ProblemValidation::factory()->for($problem)->for($multi)->create(['signal_type' => 'have_problem']);
        ProblemValidation::factory()->for($problem)->for($multi)->create(['signal_type' => 'need_solution']);
        ProblemValidation::factory()->for($problem)->for($single)->create(['signal_type' => 'have_problem']);

        $response = $this->actingAs($admin)->getJson("/api/v1/admin/problems/{$problem->id}");

        $response->assertOk()
            ->assertJsonPath('data.unique_validators', 2)
            ->assertJsonPath('data.multi_signal_count', 1);
    }

    // --- Public non-exposure (most important test in this phase) ---

    public function test_public_problem_detail_never_exposes_the_new_admin_only_metrics(): void
    {
        $problem = $this->publishedProblem();
        $user = User::factory()->create();
        ProblemValidation::factory()->for($problem)->for($user)->create(['signal_type' => 'have_problem']);
        ProblemValidation::factory()->for($problem)->for($user)->create(['signal_type' => 'need_solution']);

        $response = $this->getJson('/api/v1/problems/'.$problem->slug);

        $response->assertOk();
        $this->assertArrayNotHasKey('unique_validators', $response->json('data'));
        $this->assertArrayNotHasKey('multi_signal_count', $response->json('data'));
    }

    // --- Authorization ---

    public function test_non_admin_cannot_reach_admin_problem_detail(): void
    {
        $user = User::factory()->create();
        $problem = $this->publishedProblem();

        $this->getJson("/api/v1/admin/problems/{$problem->id}")->assertStatus(401);
        $this->actingAs($user)->getJson("/api/v1/admin/problems/{$problem->id}")->assertStatus(403);
    }
}
