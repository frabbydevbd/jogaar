<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Location;
use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\ProblemValidation;
use App\Models\Solution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5.15 — see docs/ADMIN_MODULES.md §2. Every number is a live query
 * (no analytics_daily_stats table, no cache) — see
 * docs/PROBLEM_OPPORTUNITY_DESIGN.md §12.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertStatus(401);
    }

    public function test_non_admin_cannot_access_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/v1/admin/dashboard')->assertStatus(403);
    }

    public function test_total_users_and_total_problems(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        User::factory()->count(2)->create();
        // Pin every problem to the same owner — ProblemFactory otherwise
        // creates its own User per row via 'user_id' => User::factory(),
        // which would inflate total_users unpredictably.
        Problem::factory()->count(4)->for($owner)->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard');

        $response->assertOk();
        $this->assertSame(4, $response->json('data.total_users')); // admin + owner + 2
        $this->assertSame(4, $response->json('data.total_problems'));
    }

    public function test_problems_by_status_includes_all_five_keys_even_at_zero(): void
    {
        $admin = User::factory()->admin()->create();
        Problem::factory()->published()->create();
        Problem::factory()->published()->create();
        Problem::factory()->rejected()->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard');

        $response->assertOk();
        $byStatus = $response->json('data.problems_by_status');
        $this->assertSame(0, $byStatus['draft']);
        $this->assertSame(0, $byStatus['pending_review']);
        $this->assertSame(2, $byStatus['published']);
        $this->assertSame(1, $byStatus['rejected']);
        $this->assertSame(0, $byStatus['archived']);
    }

    public function test_solutions_by_status_includes_all_five_keys_even_at_zero(): void
    {
        $admin = User::factory()->admin()->create();
        Solution::factory()->published()->create();
        Solution::factory()->archived()->create();
        Solution::factory()->archived()->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard');

        $byStatus = $response->json('data.solutions_by_status');
        $this->assertSame(0, $byStatus['draft']);
        $this->assertSame(0, $byStatus['pending_review']);
        $this->assertSame(1, $byStatus['published']);
        $this->assertSame(0, $byStatus['rejected']);
        $this->assertSame(2, $byStatus['archived']);
    }

    public function test_validated_problems_does_not_double_count_a_problem_with_multiple_signal_rows(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->published()->create();
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        ProblemValidation::factory()->for($problem)->for($userA)->create(['signal_type' => 'have_problem']);
        ProblemValidation::factory()->for($problem)->for($userA)->needSolution()->create();
        ProblemValidation::factory()->for($problem)->for($userB)->create(['signal_type' => 'have_problem']);

        $otherProblem = Problem::factory()->published()->create();
        ProblemValidation::factory()->for($otherProblem)->create(['signal_type' => 'have_problem']);

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard');

        // 2 distinct problems have at least one validation — not 4 (the
        // total row count) and not double-counting $problem's 3 rows.
        $this->assertSame(2, $response->json('data.validated_problems'));
    }

    public function test_validation_totals_are_correct_per_signal_type(): void
    {
        $admin = User::factory()->admin()->create();
        $problem = Problem::factory()->published()->create();

        ProblemValidation::factory()->for($problem)->create(['signal_type' => 'have_problem']);
        ProblemValidation::factory()->for($problem)->create(['signal_type' => 'have_problem']);
        ProblemValidation::factory()->needSolution()->for($problem)->create();
        ProblemValidation::factory()->willingToPay(500)->for($problem)->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard');

        $totals = $response->json('data.validation_totals');
        $this->assertSame(2, $totals['have_problem']);
        $this->assertSame(1, $totals['need_solution']);
        $this->assertSame(1, $totals['willing_to_pay']);
    }

    public function test_unique_builders_does_not_double_count_a_user_with_multiple_commitments(): void
    {
        $admin = User::factory()->admin()->create();
        $builder = User::factory()->create();
        ProblemBuilder::factory()->for($builder)->create();
        ProblemBuilder::factory()->for($builder)->create();
        ProblemBuilder::factory()->create(); // a different, unrelated builder

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard');

        $this->assertSame(2, $response->json('data.unique_builders'));
    }

    public function test_top_categories_ordered_and_capped_at_five(): void
    {
        $admin = User::factory()->admin()->create();
        $categories = Category::factory()->count(6)->create();

        // Descending counts: 6,5,4,3,2,1 problems respectively.
        foreach ($categories as $index => $category) {
            Problem::factory()->published()->count(6 - $index)->create(['category_id' => $category->id]);
        }

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard');

        $top = $response->json('data.top_categories');
        $this->assertCount(5, $top);
        $this->assertSame($categories[0]->id, $top[0]['id']);
        $this->assertSame(6, $top[0]['count']);
        $this->assertSame($categories[4]->id, $top[4]['id']);
        $this->assertSame(2, $top[4]['count']);
        // The 6th (lowest-count) category is excluded by the cap.
        $this->assertFalse(collect($top)->pluck('id')->contains($categories[5]->id));
    }

    public function test_top_locations_ordered_and_capped_at_five(): void
    {
        $admin = User::factory()->admin()->create();
        $locations = Location::factory()->count(6)->create();

        foreach ($locations as $index => $location) {
            Problem::factory()->published()->count(6 - $index)->create(['location_id' => $location->id]);
        }

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard');

        $top = $response->json('data.top_locations');
        $this->assertCount(5, $top);
        $this->assertSame($locations[0]->id, $top[0]['id']);
        $this->assertSame(6, $top[0]['count']);
    }

    public function test_unpublished_problems_are_excluded_from_top_categories(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        Problem::factory()->create(['category_id' => $category->id]); // draft, not published

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard');

        $this->assertSame([], $response->json('data.top_categories'));
    }

    public function test_response_shape_has_all_expected_keys(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard');

        $response->assertOk()->assertJsonStructure([
            'data' => [
                'total_users', 'total_problems',
                'problems_by_status' => ['draft', 'pending_review', 'published', 'rejected', 'archived'],
                'validated_problems',
                'validation_totals' => ['have_problem', 'need_solution', 'willing_to_pay'],
                'unique_builders',
                'solutions_by_status' => ['draft', 'pending_review', 'published', 'rejected', 'archived'],
                'top_categories',
                'top_locations',
            ],
        ]);
    }
}
