<?php

namespace Tests\Feature\Solution;

use App\Models\Problem;
use App\Models\Solution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/v1/solutions — the homepage's "Recent Solutions" need. A small,
 * explicit reversal of docs/SOLUTION_DOMAIN_DESIGN.md §15's original
 * "no browse page in this phase" scope, not a full discovery feature: no
 * search, no filters, published-only, newest-first. See
 * SolutionService::listPublic()'s own doc-comment.
 */
class SolutionListApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_only_published_solutions(): void
    {
        $problem = Problem::factory()->published()->create();
        $published = Solution::factory()->for($problem)->create([
            'status' => Solution::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        Solution::factory()->for($problem)->create(['status' => Solution::STATUS_DRAFT]);
        Solution::factory()->for($problem)->create(['status' => Solution::STATUS_PENDING_REVIEW]);
        Solution::factory()->for($problem)->create(['status' => Solution::STATUS_REJECTED]);
        Solution::factory()->for($problem)->create(['status' => Solution::STATUS_ARCHIVED]);

        $response = $this->getJson('/api/v1/solutions');

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id');
        $this->assertCount(1, $ids);
        $this->assertTrue($ids->contains($published->id));
    }

    public function test_it_orders_newest_published_first(): void
    {
        $problem = Problem::factory()->published()->create();
        $older = Solution::factory()->for($problem)->create([
            'status' => Solution::STATUS_PUBLISHED,
            'published_at' => now()->subDays(3),
        ]);
        $newer = Solution::factory()->for($problem)->create([
            'status' => Solution::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->getJson('/api/v1/solutions');

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertSame([$newer->id, $older->id], $ids);
    }

    public function test_it_requires_no_authentication(): void
    {
        Solution::factory()->create(['status' => Solution::STATUS_PUBLISHED, 'published_at' => now()]);

        $this->getJson('/api/v1/solutions')->assertOk();
    }

    public function test_response_includes_the_related_problem_and_author(): void
    {
        $problem = Problem::factory()->published()->create(['title' => 'A real problem']);
        Solution::factory()->for($problem)->create([
            'status' => Solution::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/solutions');

        $response->assertJsonPath('data.0.problem.title', 'A real problem');
        $response->assertJsonPath('data.0.problem.slug', $problem->slug);
        $this->assertArrayHasKey('name', $response->json('data.0.user'));
    }

    public function test_per_page_is_respected_and_clamped(): void
    {
        Solution::factory()->count(3)->create(['status' => Solution::STATUS_PUBLISHED, 'published_at' => now()]);

        $response = $this->getJson('/api/v1/solutions?per_page=2');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
        $this->assertSame(2, $response->json('meta.per_page'));
    }

    public function test_no_per_item_signal_or_feedback_fields_on_the_list(): void
    {
        Solution::factory()->create(['status' => Solution::STATUS_PUBLISHED, 'published_at' => now()]);

        $response = $this->getJson('/api/v1/solutions');

        $item = $response->json('data.0');
        $this->assertArrayNotHasKey('signal_summary', $item);
        $this->assertArrayNotHasKey('feedback_count', $item);
        $this->assertArrayNotHasKey('feedback', $item);
    }
}
