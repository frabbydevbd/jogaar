<?php

namespace Tests\Feature\Solution;

use App\Models\Problem;
use App\Models\Solution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5.3 — the smallest backend addition needed for the Problem detail
 * page's new "Solutions" section: SolutionService::listPublicForProblem()/
 * publishedCountForProblem(), attached in ProblemController::show() and
 * exposed by ProblemResource. See docs/SOLUTION_DOMAIN_DESIGN.md §15.
 */
class ProblemSolutionIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_solutions_are_included_on_problem_detail(): void
    {
        $problem = Problem::factory()->published()->create();
        $solution = Solution::factory()->published()->create(['problem_id' => $problem->id]);

        $response = $this->getJson("/api/v1/problems/{$problem->slug}");

        $response->assertOk()
            ->assertJsonPath('data.solution_count', 1)
            ->assertJsonPath('data.solutions.0.id', $solution->id)
            ->assertJsonPath('data.solutions.0.slug', $solution->slug);
    }

    public function test_draft_solutions_are_excluded(): void
    {
        $problem = Problem::factory()->published()->create();
        Solution::factory()->create(['problem_id' => $problem->id]);

        $response = $this->getJson("/api/v1/problems/{$problem->slug}");

        $response->assertOk()->assertJsonPath('data.solution_count', 0)->assertJsonPath('data.solutions', []);
    }

    public function test_pending_review_solutions_are_excluded(): void
    {
        $problem = Problem::factory()->published()->create();
        Solution::factory()->pendingReview()->create(['problem_id' => $problem->id]);

        $response = $this->getJson("/api/v1/problems/{$problem->slug}");

        $response->assertOk()->assertJsonPath('data.solution_count', 0)->assertJsonPath('data.solutions', []);
    }

    public function test_rejected_solutions_are_excluded(): void
    {
        $problem = Problem::factory()->published()->create();
        Solution::factory()->rejected()->create(['problem_id' => $problem->id]);

        $response = $this->getJson("/api/v1/problems/{$problem->slug}");

        $response->assertOk()->assertJsonPath('data.solution_count', 0)->assertJsonPath('data.solutions', []);
    }

    public function test_archived_solutions_are_excluded(): void
    {
        $problem = Problem::factory()->published()->create();
        Solution::factory()->archived()->create(['problem_id' => $problem->id]);

        $response = $this->getJson("/api/v1/problems/{$problem->slug}");

        $response->assertOk()->assertJsonPath('data.solution_count', 0)->assertJsonPath('data.solutions', []);
    }

    public function test_soft_deleted_solutions_are_excluded(): void
    {
        $problem = Problem::factory()->published()->create();
        $solution = Solution::factory()->published()->create(['problem_id' => $problem->id]);
        $solution->delete();

        $response = $this->getJson("/api/v1/problems/{$problem->slug}");

        $response->assertOk()->assertJsonPath('data.solution_count', 0)->assertJsonPath('data.solutions', []);
    }

    public function test_the_list_is_capped_at_a_small_fixed_size(): void
    {
        $problem = Problem::factory()->published()->create();
        Solution::factory()->published()->count(7)->create(['problem_id' => $problem->id]);

        $response = $this->getJson("/api/v1/problems/{$problem->slug}");

        $response->assertOk()->assertJsonPath('data.solution_count', 7);
        $this->assertCount(5, $response->json('data.solutions'));
    }

    public function test_solution_summary_does_not_expose_internal_fields(): void
    {
        $problem = Problem::factory()->published()->create();
        Solution::factory()->published()->create(['problem_id' => $problem->id]);

        $response = $this->getJson("/api/v1/problems/{$problem->slug}");

        $item = $response->json('data.solutions.0');
        $this->assertArrayNotHasKey('status', $item);
        $this->assertArrayNotHasKey('deleted_at', $item);
        $this->assertArrayNotHasKey('description', $item);
        $this->assertArrayNotHasKey('email', $item['user'] ?? []);
    }

    public function test_problem_detail_response_remains_otherwise_compatible(): void
    {
        $problem = Problem::factory()->published()->create();

        $response = $this->getJson("/api/v1/problems/{$problem->slug}");

        $response->assertOk()->assertJsonStructure([
            'data' => [
                'id', 'title', 'title_bn', 'slug', 'description', 'description_bn',
                'validation_summary', 'builder_count', 'builders', 'am_building',
                'solution_count', 'solutions',
            ],
        ]);
    }

    public function test_solutions_from_other_problems_are_not_included(): void
    {
        $problemA = Problem::factory()->published()->create();
        $problemB = Problem::factory()->published()->create();
        Solution::factory()->published()->create(['problem_id' => $problemB->id]);

        $response = $this->getJson("/api/v1/problems/{$problemA->slug}");

        $response->assertOk()->assertJsonPath('data.solution_count', 0)->assertJsonPath('data.solutions', []);
    }
}
