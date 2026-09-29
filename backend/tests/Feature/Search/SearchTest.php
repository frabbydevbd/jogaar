<?php

namespace Tests\Feature\Search;

use App\Models\Category;
use App\Models\Industry;
use App\Models\Location;
use App\Models\Problem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5.11 — see docs/API_DOCUMENTATION.md §7. Word-splitting/AND-of-words
 * semantics mirror ProblemService's own search (already covered exhaustively
 * by ProblemDiscoveryTest) — not re-tested word-by-word here beyond a single
 * multi-word case; this suite instead focuses on what's new: grouping by
 * type, per-type caps/counts, cross-entity visibility rules, and the
 * empty-query behavior specific to this endpoint.
 */
class SearchTest extends TestCase
{
    use RefreshDatabase;

    protected function published(array $attributes = []): Problem
    {
        return Problem::factory()->published()->create($attributes);
    }

    // --- Empty / absent query ---

    public function test_absent_query_returns_empty_result_shape_for_every_type(): void
    {
        $this->published(['title' => 'Something searchable']);
        Category::factory()->create();

        $response = $this->getJson('/api/v1/search');

        $response->assertOk();
        foreach (['problems', 'categories', 'industries', 'locations'] as $type) {
            $this->assertSame(0, $response->json("data.{$type}.total"));
            $this->assertSame([], $response->json("data.{$type}.items"));
        }
    }

    public function test_whitespace_only_query_returns_empty_result_shape(): void
    {
        $this->published();

        $response = $this->getJson('/api/v1/search?'.http_build_query(['q' => '   ']));

        $response->assertOk();
        $this->assertSame(0, $response->json('data.problems.total'));
    }

    public function test_malformed_query_parameter_returns_validation_error(): void
    {
        $this->getJson('/api/v1/search?'.http_build_query(['q' => ['not', 'a', 'string']]))
            ->assertStatus(422)->assertJsonValidationErrors('q');
    }

    // --- Single-word match per entity ---

    public function test_matches_problems_by_title(): void
    {
        $match = $this->published(['title' => 'Inventory tracking nightmare']);
        $other = $this->published(['title' => 'Something unrelated']);

        $response = $this->getJson('/api/v1/search?q=Inventory');

        $ids = collect($response->json('data.problems.items'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($other->id));
    }

    public function test_matches_categories_by_name(): void
    {
        $match = Category::factory()->create(['name' => 'Agriculture Tools']);
        $other = Category::factory()->create(['name' => 'Something else']);

        $response = $this->getJson('/api/v1/search?q=Agriculture');

        $items = collect($response->json('data.categories.items'));
        $this->assertTrue($items->pluck('id')->contains($match->id));
        $this->assertFalse($items->pluck('id')->contains($other->id));
        $this->assertSame('category', $items->firstWhere('id', $match->id)['type']);
    }

    public function test_matches_industries_by_name(): void
    {
        $match = Industry::factory()->create(['name' => 'Textile Manufacturing']);

        $response = $this->getJson('/api/v1/search?q=Textile');

        $this->assertTrue(collect($response->json('data.industries.items'))->pluck('id')->contains($match->id));
    }

    public function test_matches_locations_by_name(): void
    {
        $match = Location::factory()->create(['name' => 'Rangpur Division']);

        $response = $this->getJson('/api/v1/search?q=Rangpur');

        $this->assertTrue(collect($response->json('data.locations.items'))->pluck('id')->contains($match->id));
    }

    // --- Multi-word AND-of-words ---

    public function test_multi_word_query_requires_all_words_to_match_within_an_entity(): void
    {
        $bothWords = $this->published(['title' => 'Online delivery is always late', 'description' => null]);
        $onlyOneWord = $this->published(['title' => 'Online payments keep failing', 'description' => null]);

        $response = $this->getJson('/api/v1/search?'.http_build_query(['q' => 'online delivery']));

        $ids = collect($response->json('data.problems.items'))->pluck('id');
        $this->assertTrue($ids->contains($bothWords->id));
        $this->assertFalse($ids->contains($onlyOneWord->id));
    }

    // --- Bilingual match ---

    public function test_matches_bangla_problem_title(): void
    {
        $match = $this->published(['title_bn' => 'দোকানে স্টক শেষ হয়ে যায়']);

        $response = $this->getJson('/api/v1/search?'.http_build_query(['q' => 'স্টক']));

        $this->assertTrue(collect($response->json('data.problems.items'))->pluck('id')->contains($match->id));
    }

    public function test_matches_bangla_category_name(): void
    {
        $match = Category::factory()->create(['name' => 'Agriculture', 'name_bn' => 'কৃষি']);

        $response = $this->getJson('/api/v1/search?'.http_build_query(['q' => 'কৃষি']));

        $this->assertTrue(collect($response->json('data.categories.items'))->pluck('id')->contains($match->id));
    }

    // --- Exclusions ---

    public function test_unpublished_problems_are_excluded(): void
    {
        $draft = Problem::factory()->create(['status' => Problem::STATUS_DRAFT, 'title' => 'Unique draft phrase']);

        $response = $this->getJson('/api/v1/search?q=Unique+draft');

        $this->assertFalse(collect($response->json('data.problems.items'))->pluck('id')->contains($draft->id));
    }

    public function test_inactive_category_is_excluded(): void
    {
        $inactive = Category::factory()->inactive()->create(['name' => 'Hidden Category']);

        $response = $this->getJson('/api/v1/search?q=Hidden');

        $this->assertFalse(collect($response->json('data.categories.items'))->pluck('id')->contains($inactive->id));
    }

    public function test_inactive_industry_is_excluded(): void
    {
        $inactive = Industry::factory()->inactive()->create(['name' => 'Hidden Industry']);

        $response = $this->getJson('/api/v1/search?q=Hidden');

        $this->assertFalse(collect($response->json('data.industries.items'))->pluck('id')->contains($inactive->id));
    }

    public function test_inactive_location_is_excluded(): void
    {
        $inactive = Location::factory()->inactive()->create(['name' => 'Hidden Location']);

        $response = $this->getJson('/api/v1/search?q=Hidden');

        $this->assertFalse(collect($response->json('data.locations.items'))->pluck('id')->contains($inactive->id));
    }

    // --- Per-type cap + count correctness ---

    public function test_per_type_cap_limits_items_but_total_reflects_true_count(): void
    {
        Category::factory()->count(15)->create(['name' => 'Capped Category']);

        $response = $this->getJson('/api/v1/search?'.http_build_query(['q' => 'Capped', 'per_type' => 5]));

        $response->assertOk();
        $this->assertCount(5, $response->json('data.categories.items'));
        $this->assertSame(15, $response->json('data.categories.total'));
    }

    public function test_default_cap_is_ten(): void
    {
        Category::factory()->count(12)->create(['name' => 'DefaultCap Category']);

        $response = $this->getJson('/api/v1/search?q=DefaultCap');

        $this->assertCount(10, $response->json('data.categories.items'));
        $this->assertSame(12, $response->json('data.categories.total'));
    }

    // --- Multi-type match ---

    public function test_a_single_query_can_match_multiple_types_at_once(): void
    {
        $problem = $this->published(['title' => 'Water crisis in villages']);
        $location = Location::factory()->create(['name' => 'Water Valley']);

        $response = $this->getJson('/api/v1/search?q=Water');

        $this->assertTrue(collect($response->json('data.problems.items'))->pluck('id')->contains($problem->id));
        $this->assertTrue(collect($response->json('data.locations.items'))->pluck('id')->contains($location->id));
    }

    // --- No auth required ---

    public function test_search_does_not_require_authentication(): void
    {
        $this->published(['title' => 'Public search test']);

        $response = $this->getJson('/api/v1/search?q=Public');

        $response->assertOk();
    }

    // --- Privacy ---

    public function test_problem_results_never_expose_private_or_moderation_fields(): void
    {
        $this->published(['title' => 'Privacy check title', 'raw_submission' => 'private text']);

        $response = $this->getJson('/api/v1/search?q=Privacy');

        $row = $response->json('data.problems.items.0');
        $this->assertArrayNotHasKey('raw_submission', $row);
        $this->assertArrayNotHasKey('status', $row);
    }
}
