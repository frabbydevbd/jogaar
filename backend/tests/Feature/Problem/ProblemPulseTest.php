<?php

namespace Tests\Feature\Problem;

use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\ProblemValidation;
use App\Models\Solution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProblemPulseTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_returns_successful_response_with_expected_shape(): void
    {
        $response = $this->getJson('/api/v1/problem-pulse');

        $response->assertOk()->assertJsonStructure([
            'data' => [
                'summary' => ['new_problems', 'new_validations', 'new_builders', 'new_solutions'],
                'sections' => ['new_problems', 'recently_validated', 'builders_working', 'recent_solutions'],
                'period' => ['label', 'from', 'to'],
            ],
        ]);
    }

    public function test_only_published_problems_appear_in_new_problems(): void
    {
        $published = Problem::factory()->published()->create(['published_at' => now()->subDay()]);
        Problem::factory()->create(); // draft
        Problem::factory()->pendingReview()->create();
        Problem::factory()->rejected()->create();
        Problem::factory()->archived()->create(['published_at' => now()->subDay()]);

        $response = $this->getJson('/api/v1/problem-pulse');

        $ids = collect($response->json('data.sections.new_problems'))->pluck('id');
        $this->assertCount(1, $ids);
        $this->assertTrue($ids->contains($published->id));
    }

    public function test_only_published_solutions_appear_in_recent_solutions(): void
    {
        $published = Solution::factory()->published()->create(['published_at' => now()->subDay()]);
        Solution::factory()->create(); // draft
        Solution::factory()->pendingReview()->create();
        Solution::factory()->rejected()->create();
        Solution::factory()->archived()->create(['published_at' => now()->subDay()]);

        $response = $this->getJson('/api/v1/problem-pulse');

        $ids = collect($response->json('data.sections.recent_solutions'))->pluck('id');
        $this->assertCount(1, $ids);
        $this->assertTrue($ids->contains($published->id));
    }

    public function test_date_window_excludes_activity_outside_the_period(): void
    {
        $recent = Problem::factory()->published()->create(['published_at' => now()->subDays(2)]);
        $old = Problem::factory()->published()->create(['published_at' => now()->subDays(30)]);

        $response = $this->getJson('/api/v1/problem-pulse');

        $ids = collect($response->json('data.sections.new_problems'))->pluck('id');
        $this->assertTrue($ids->contains($recent->id));
        $this->assertFalse($ids->contains($old->id));
        $this->assertSame(1, $response->json('data.summary.new_problems'));
    }

    public function test_summary_counts_are_correct(): void
    {
        Problem::factory()->published()->count(2)->create(['published_at' => now()->subDay()]);
        Problem::factory()->published()->create(['published_at' => now()->subDays(20)]); // outside window

        $problem = Problem::factory()->published()->create(['published_at' => now()->subDays(3)]);
        ProblemValidation::factory()->for($problem)->create(['created_at' => now()->subHours(2)]);
        ProblemValidation::factory()->needSolution()->for($problem)->create(['created_at' => now()->subHours(1)]);

        $builderOne = User::factory()->create();
        $builderTwo = User::factory()->create();
        ProblemBuilder::factory()->for($problem)->for($builderOne)->create(['created_at' => now()->subHours(3)]);
        ProblemBuilder::factory()->for($problem)->for($builderTwo)->create(['created_at' => now()->subHours(3)]);

        // Each Solution factory default creates its own backing published
        // Problem — pin it to outside the window so it doesn't also count
        // toward new_problems, keeping this test isolated to one summary
        // field per fact asserted.
        $solutionProblem = Problem::factory()->published()->create(['published_at' => now()->subDays(30)]);
        Solution::factory()->published()->for($solutionProblem)->count(3)->create(['published_at' => now()->subHours(5)]);

        $response = $this->getJson('/api/v1/problem-pulse');

        $response->assertOk();
        $this->assertSame(3, $response->json('data.summary.new_problems'));
        $this->assertSame(2, $response->json('data.summary.new_validations'));
        $this->assertSame(2, $response->json('data.summary.new_builders'));
        $this->assertSame(3, $response->json('data.summary.new_solutions'));
    }

    public function test_recently_validated_section_includes_recent_validation_count_and_excludes_unpublished(): void
    {
        $problem = Problem::factory()->published()->create(['published_at' => now()->subDays(10)]);
        ProblemValidation::factory()->count(3)->for($problem)->create(['created_at' => now()->subHours(2)]);

        $unpublished = Problem::factory()->pendingReview()->create();
        ProblemValidation::factory()->for($unpublished)->create(['created_at' => now()->subHours(1)]);

        $response = $this->getJson('/api/v1/problem-pulse');

        $section = collect($response->json('data.sections.recently_validated'));
        $this->assertCount(1, $section);
        $this->assertSame($problem->id, $section->first()['id']);
        $this->assertSame(3, $section->first()['recent_validation_count']);
    }

    public function test_builders_working_section_includes_recent_builder_count_and_excludes_unpublished(): void
    {
        $problem = Problem::factory()->published()->create(['published_at' => now()->subDays(10)]);
        ProblemBuilder::factory()->count(2)->for($problem)->create(['created_at' => now()->subHours(2)]);

        $unpublished = Problem::factory()->pendingReview()->create();
        ProblemBuilder::factory()->for($unpublished)->create(['created_at' => now()->subHours(1)]);

        $response = $this->getJson('/api/v1/problem-pulse');

        $section = collect($response->json('data.sections.builders_working'));
        $this->assertCount(1, $section);
        $this->assertSame($problem->id, $section->first()['id']);
        $this->assertSame(2, $section->first()['recent_builder_count']);
    }

    public function test_recent_solutions_include_related_problem_information(): void
    {
        $problem = Problem::factory()->published()->create();
        $solution = Solution::factory()->published()->for($problem)->create(['published_at' => now()->subHours(1)]);

        $response = $this->getJson('/api/v1/problem-pulse');

        $section = collect($response->json('data.sections.recent_solutions'));
        $match = $section->firstWhere('id', $solution->id);
        $this->assertNotNull($match);
        $this->assertSame($problem->id, $match['problem']['id']);
        $this->assertSame($problem->title, $match['problem']['title']);
    }

    public function test_no_private_fields_leak_in_any_section(): void
    {
        $problem = Problem::factory()->published()->create(['published_at' => now()->subDay()]);
        ProblemValidation::factory()->for($problem)->create(['created_at' => now()->subHour()]);
        ProblemBuilder::factory()->for($problem)->create(['created_at' => now()->subHour(), 'note' => 'a private note']);
        Solution::factory()->published()->for($problem)->create(['published_at' => now()->subHour()]);

        $response = $this->getJson('/api/v1/problem-pulse');

        $response->assertOk();
        $body = $response->json('data');

        foreach (['new_problems', 'recently_validated', 'builders_working'] as $section) {
            foreach ($body['sections'][$section] as $item) {
                $this->assertArrayNotHasKey('raw_submission', $item);
                $this->assertArrayNotHasKey('status', $item);
                $this->assertArrayNotHasKey('user_id', $item);
                $this->assertArrayNotHasKey('admin_notes', $item);
                $this->assertArrayNotHasKey('builders', $item);
                $this->assertArrayNotHasKey('solutions', $item);
            }
        }

        foreach ($body['sections']['recent_solutions'] as $item) {
            $this->assertArrayNotHasKey('status', $item);
            $this->assertArrayNotHasKey('deleted_at', $item);
            if (isset($item['user'])) {
                $this->assertArrayNotHasKey('email', $item['user']);
            }
        }
    }

    public function test_sections_respect_a_fixed_limit(): void
    {
        Problem::factory()->published()->count(15)->create(['published_at' => now()->subHour()]);

        $response = $this->getJson('/api/v1/problem-pulse');

        $this->assertLessThanOrEqual(9, count($response->json('data.sections.new_problems')));
    }
}
