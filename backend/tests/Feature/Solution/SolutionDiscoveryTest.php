<?php

namespace Tests\Feature\Solution;

use App\Models\Category;
use App\Models\Industry;
use App\Models\Location;
use App\Models\Problem;
use App\Models\Solution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Solution Global Browse & Search phase — see
 * docs/SOLUTION_DOMAIN_DESIGN.md §22's updated status note. Covers
 * search (own title/description, bilingual), filtering by the related
 * Problem's category/industry/location, sorting, and discovery-parameter
 * validation. Basic published-only visibility, pagination meta, and the
 * Problem/author attachment shape are already covered by
 * SolutionListApiTest — not duplicated here.
 */
class SolutionDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function published(array $attributes = []): Solution
    {
        return Solution::factory()->published()->create($attributes);
    }

    // --- Status visibility ---

    public function test_guest_can_browse_published_solutions(): void
    {
        $solution = $this->published();

        $this->getJson('/api/v1/solutions')->assertOk()
            ->assertJsonPath('data.0.id', $solution->id);
    }

    public function test_draft_solutions_are_excluded(): void
    {
        Solution::factory()->create(['status' => Solution::STATUS_DRAFT]);

        $response = $this->getJson('/api/v1/solutions');

        $this->assertCount(0, $response->json('data'));
    }

    public function test_pending_review_solutions_are_excluded(): void
    {
        Solution::factory()->pendingReview()->create();

        $response = $this->getJson('/api/v1/solutions');

        $this->assertCount(0, $response->json('data'));
    }

    public function test_rejected_solutions_are_excluded(): void
    {
        Solution::factory()->rejected()->create();

        $response = $this->getJson('/api/v1/solutions');

        $this->assertCount(0, $response->json('data'));
    }

    public function test_archived_solutions_are_excluded(): void
    {
        Solution::factory()->archived()->create();

        $response = $this->getJson('/api/v1/solutions');

        $this->assertCount(0, $response->json('data'));
    }

    // --- Search: own columns, bilingual ---

    public function test_search_matches_english_title(): void
    {
        $match = $this->published(['title' => 'Delivery tracking app']);
        $noMatch = $this->published(['title' => 'Something else']);

        $response = $this->getJson('/api/v1/solutions?search=Delivery');

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($noMatch->id));
    }

    public function test_search_matches_english_description(): void
    {
        $match = $this->published(['description' => 'Tracks delivery delays in real time']);
        $noMatch = $this->published(['description' => 'Unrelated content']);

        $response = $this->getJson('/api/v1/solutions?search=delays');

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($noMatch->id));
    }

    public function test_search_matches_bangla_title(): void
    {
        $match = $this->published(['title_bn' => 'ডেলিভারি ট্র্যাকিং অ্যাপ']);
        $noMatch = $this->published(['title_bn' => 'অন্য কিছু']);

        $response = $this->getJson('/api/v1/solutions?'.urlencode('search').'='.urlencode('ডেলিভারি'));

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($noMatch->id));
    }

    public function test_search_matches_bangla_description(): void
    {
        $match = $this->published(['description_bn' => 'রিয়েল টাইমে ডেলিভারি বিলম্ব ট্র্যাক করে']);
        $noMatch = $this->published(['description_bn' => 'সম্পর্কহীন বিষয়বস্তু']);

        $response = $this->getJson('/api/v1/solutions?'.urlencode('search').'='.urlencode('বিলম্ব'));

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($noMatch->id));
    }

    public function test_multi_word_search_requires_all_words_to_match(): void
    {
        $match = $this->published(['title' => 'Delivery tracking app']);
        $partial = $this->published(['title' => 'Delivery only']);

        $response = $this->getJson('/api/v1/solutions?search=Delivery+tracking');

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($partial->id));
    }

    public function test_search_does_not_match_the_related_problems_title(): void
    {
        $problem = Problem::factory()->published()->create(['title' => 'Very specific problem title xyz']);
        $solution = $this->published(['problem_id' => $problem->id, 'title' => 'Unrelated solution title']);

        $response = $this->getJson('/api/v1/solutions?search=xyz');

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertFalse($ids->contains($solution->id));
    }

    public function test_empty_search_returns_all_published_solutions(): void
    {
        $this->published();
        $this->published();

        $response = $this->getJson('/api/v1/solutions?search=');

        $this->assertCount(2, $response->json('data'));
    }

    // --- Category filter (via related Problem, hierarchy-inclusive) ---

    public function test_category_filter_matches_via_related_problem(): void
    {
        $root = Category::factory()->create();
        $onRoot = Problem::factory()->published()->create(['category_id' => $root->id]);
        $other = Problem::factory()->published()->create();

        $match = $this->published(['problem_id' => $onRoot->id]);
        $noMatch = $this->published(['problem_id' => $other->id]);

        $response = $this->getJson("/api/v1/solutions?category_id={$root->id}");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($noMatch->id));
    }

    public function test_root_category_filter_includes_direct_children(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();
        $onChild = Problem::factory()->published()->create(['category_id' => $child->id]);

        $match = $this->published(['problem_id' => $onChild->id]);

        $response = $this->getJson("/api/v1/solutions?category_id={$root->id}");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
    }

    // --- Industry filter (exact, via related Problem) ---

    public function test_industry_filter_matches_exactly(): void
    {
        $industry = Industry::factory()->create();
        $other = Industry::factory()->create();

        $onIndustry = Problem::factory()->published()->create(['industry_id' => $industry->id]);
        $onOther = Problem::factory()->published()->create(['industry_id' => $other->id]);

        $match = $this->published(['problem_id' => $onIndustry->id]);
        $noMatch = $this->published(['problem_id' => $onOther->id]);

        $response = $this->getJson("/api/v1/solutions?industry_id={$industry->id}");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($noMatch->id));
    }

    // --- Location filter (hierarchy-inclusive, via related Problem) ---

    public function test_division_filter_includes_districts_and_upazilas(): void
    {
        $division = Location::factory()->create();
        $district = Location::factory()->district($division)->create();
        $upazila = Location::factory()->upazila($district)->create();
        $otherDivision = Location::factory()->create();

        $onUpazila = Problem::factory()->published()->create(['location_id' => $upazila->id]);
        $onOther = Problem::factory()->published()->create(['location_id' => $otherDivision->id]);

        $match = $this->published(['problem_id' => $onUpazila->id]);
        $noMatch = $this->published(['problem_id' => $onOther->id]);

        $response = $this->getJson("/api/v1/solutions?location_id={$division->id}");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($noMatch->id));
    }

    // --- Combined filters ---

    public function test_combined_category_industry_and_search_use_and_semantics(): void
    {
        $category = Category::factory()->create();
        $industry = Industry::factory()->create();

        $problem = Problem::factory()->published()->create(['category_id' => $category->id, 'industry_id' => $industry->id]);
        $wrongIndustryProblem = Problem::factory()->published()->create(['category_id' => $category->id]);

        $match = $this->published(['problem_id' => $problem->id, 'title' => 'Delivery tracker']);
        $wrongIndustry = $this->published(['problem_id' => $wrongIndustryProblem->id, 'title' => 'Delivery tracker']);

        $response = $this->getJson("/api/v1/solutions?category_id={$category->id}&industry_id={$industry->id}&search=Delivery");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($wrongIndustry->id));
    }

    // --- Sorting ---

    public function test_default_sort_is_newest_published_first(): void
    {
        $older = $this->published(['published_at' => now()->subDays(3)]);
        $newer = $this->published(['published_at' => now()->subDay()]);

        $response = $this->getJson('/api/v1/solutions');

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertSame([$newer->id, $older->id], $ids);
    }

    public function test_oldest_sort_works(): void
    {
        $older = $this->published(['published_at' => now()->subDays(3)]);
        $newer = $this->published(['published_at' => now()->subDay()]);

        $response = $this->getJson('/api/v1/solutions?sort=published_at&direction=asc');

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertSame([$older->id, $newer->id], $ids);
    }

    public function test_invalid_sort_value_is_rejected(): void
    {
        $this->getJson('/api/v1/solutions?sort=popularity')
            ->assertStatus(422)->assertJsonValidationErrors('sort');
    }

    // --- Validation ---

    public function test_invalid_category_id_is_rejected(): void
    {
        $this->getJson('/api/v1/solutions?category_id=999999')
            ->assertStatus(422)->assertJsonValidationErrors('category_id');
    }

    public function test_invalid_industry_id_is_rejected(): void
    {
        $this->getJson('/api/v1/solutions?industry_id=999999')
            ->assertStatus(422)->assertJsonValidationErrors('industry_id');
    }

    public function test_invalid_location_id_is_rejected(): void
    {
        $this->getJson('/api/v1/solutions?location_id=999999')
            ->assertStatus(422)->assertJsonValidationErrors('location_id');
    }

    public function test_non_integer_category_id_is_rejected(): void
    {
        $this->getJson('/api/v1/solutions?category_id=not-a-number')
            ->assertStatus(422)->assertJsonValidationErrors('category_id');
    }

    // --- Pagination ---

    public function test_per_page_is_respected(): void
    {
        $this->published();
        $this->published();
        $this->published();

        $response = $this->getJson('/api/v1/solutions?per_page=2');

        $this->assertCount(2, $response->json('data'));
        $this->assertSame(2, $response->json('meta.per_page'));
    }

    public function test_pagination_meta_is_present(): void
    {
        $this->published();

        $response = $this->getJson('/api/v1/solutions');

        $response->assertJsonStructure(['meta' => ['current_page', 'per_page', 'total', 'last_page']]);
    }

    // --- Private fields / Problem relation correctness ---

    public function test_listing_never_exposes_private_or_moderation_fields(): void
    {
        $solution = $this->published();

        $response = $this->getJson('/api/v1/solutions');

        $item = $response->json('data.0');
        $this->assertArrayNotHasKey('status', $item);
        $this->assertArrayNotHasKey('deleted_at', $item);
        $this->assertArrayHasKey('user', $item);
        $this->assertArrayNotHasKey('email', $item['user']);
    }

    public function test_response_problem_relation_matches_the_actual_related_problem(): void
    {
        $problem = Problem::factory()->published()->create(['title' => 'A specific problem']);
        $this->published(['problem_id' => $problem->id]);

        $response = $this->getJson('/api/v1/solutions');

        $response->assertJsonPath('data.0.problem.id', $problem->id);
        $response->assertJsonPath('data.0.problem.slug', $problem->slug);
        $response->assertJsonPath('data.0.problem.title', 'A specific problem');
    }
}
