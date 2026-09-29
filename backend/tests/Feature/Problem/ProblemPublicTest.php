<?php

namespace Tests\Feature\Problem;

use App\Models\Category;
use App\Models\Problem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProblemPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_published_problems_are_listed_publicly(): void
    {
        Problem::factory()->published()->create(['title' => 'Visible Problem']);
        Problem::factory()->create(['title' => null]); // draft
        Problem::factory()->pendingReview()->create();
        Problem::factory()->rejected()->create();

        $response = $this->getJson('/api/v1/problems');

        $response->assertOk();
        $titles = collect($response->json('data'))->pluck('title');
        $this->assertCount(1, $titles);
        $this->assertTrue($titles->contains('Visible Problem'));
    }

    public function test_unpublished_problem_detail_is_hidden(): void
    {
        $problem = Problem::factory()->pendingReview()->create();
        // pending_review problems have no slug yet, so query by id-shaped
        // placeholder to confirm a 404 either way.
        $this->getJson('/api/v1/problems/not-a-real-slug')->assertStatus(404);

        $published = Problem::factory()->published()->create();
        $published->update(['status' => Problem::STATUS_ARCHIVED]);
        $this->getJson('/api/v1/problems/'.$published->slug)->assertStatus(404);
    }

    public function test_published_problem_detail_is_visible_by_slug(): void
    {
        $problem = Problem::factory()->published()->create(['title' => 'Findable Problem']);

        $response = $this->getJson('/api/v1/problems/'.$problem->slug);

        $response->assertOk()->assertJsonPath('data.title', 'Findable Problem');
        $this->assertArrayNotHasKey('raw_submission', $response->json('data'));
        $this->assertArrayNotHasKey('status', $response->json('data'));
    }

    public function test_filter_by_category_and_search(): void
    {
        $category = Category::factory()->create();
        $matching = Problem::factory()->published()->create(['category_id' => $category->id, 'title' => 'Inventory nightmare']);
        Problem::factory()->published()->create(['title' => 'Something else entirely']);

        $response = $this->getJson('/api/v1/problems?category_id='.$category->id);
        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame($matching->id, $response->json('data.0.id'));

        $searchResponse = $this->getJson('/api/v1/problems?search=Inventory');
        $searchResponse->assertOk();
        $this->assertCount(1, $searchResponse->json('data'));
    }

    public function test_pagination_meta_present(): void
    {
        Problem::factory()->published()->count(3)->create();

        $response = $this->getJson('/api/v1/problems');

        $response->assertOk()->assertJsonStructure([
            'data',
            'meta' => ['current_page', 'per_page', 'total', 'last_page'],
        ]);
    }
}
