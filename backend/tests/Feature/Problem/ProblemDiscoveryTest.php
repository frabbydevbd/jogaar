<?php

namespace Tests\Feature\Problem;

use App\Models\Category;
use App\Models\Industry;
use App\Models\Location;
use App\Models\Problem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 4E — see docs/PROBLEM_DISCOVERY_DESIGN.md. Covers the new bilingual/
 * multi-word search, hierarchy-inclusive category/location filtering, and
 * discovery-parameter validation. Basic published-only visibility, single
 * category filter, and pagination meta are already covered by
 * ProblemPublicTest — not duplicated here.
 */
class ProblemDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function published(array $attributes = []): Problem
    {
        return Problem::factory()->published()->create($attributes);
    }

    // --- Search: bilingual ---

    public function test_search_matches_english_title(): void
    {
        $match = $this->published(['title' => 'Inventory tracking is a nightmare']);
        $other = $this->published(['title' => 'Something unrelated entirely']);

        $response = $this->getJson('/api/v1/problems?search=Inventory');

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($other->id));
    }

    public function test_search_matches_english_description(): void
    {
        $match = $this->published(['description' => 'Customers cannot track their delivery status.']);

        $response = $this->getJson('/api/v1/problems?search=delivery');

        $this->assertTrue(collect($response->json('data'))->pluck('id')->contains($match->id));
    }

    public function test_search_matches_bangla_title(): void
    {
        $match = $this->published(['title_bn' => 'দোকানে স্টক শেষ হয়ে যায়']);
        $other = $this->published(['title_bn' => 'সম্পূর্ণ ভিন্ন বিষয়']);

        $response = $this->getJson('/api/v1/problems?'.http_build_query(['search' => 'স্টক']));

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($other->id));
    }

    public function test_search_matches_bangla_description(): void
    {
        $match = $this->published(['description_bn' => 'গ্রাহকরা তাদের ডেলিভারি ট্র্যাক করতে পারে না।']);

        $response = $this->getJson('/api/v1/problems?'.http_build_query(['search' => 'ডেলিভারি']));

        $this->assertTrue(collect($response->json('data'))->pluck('id')->contains($match->id));
    }

    public function test_search_matches_across_mixed_language_content(): void
    {
        // English search term must still find a problem whose title is
        // English even when its description is Bangla, and vice versa.
        $match = $this->published(['title' => 'Stock tracking problem', 'description_bn' => 'আমার দোকানে সমস্যা আছে']);

        $response = $this->getJson('/api/v1/problems?search=Stock');

        $this->assertTrue(collect($response->json('data'))->pluck('id')->contains($match->id));
    }

    // --- Search: multi-word AND ---

    public function test_multi_word_search_requires_all_words_to_match(): void
    {
        $bothWords = $this->published(['title' => 'Online delivery is always late', 'description' => null]);
        $onlyOneWord = $this->published(['title' => 'Online payments keep failing', 'description' => null]);

        $response = $this->getJson('/api/v1/problems?search=online+delivery');

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($bothWords->id));
        $this->assertFalse($ids->contains($onlyOneWord->id));
    }

    public function test_multi_word_search_matches_words_across_different_fields(): void
    {
        $match = $this->published(['title' => 'Online store issue', 'description' => 'Delivery always arrives late.']);

        $response = $this->getJson('/api/v1/problems?search=online+delivery');

        $this->assertTrue(collect($response->json('data'))->pluck('id')->contains($match->id));
    }

    public function test_search_normalizes_repeated_and_surrounding_whitespace(): void
    {
        $match = $this->published(['title' => 'Online delivery problem']);

        $response = $this->getJson('/api/v1/problems?'.http_build_query(['search' => '   online    delivery   ']));

        $response->assertOk();
        $this->assertTrue(collect($response->json('data'))->pluck('id')->contains($match->id));
    }

    public function test_empty_search_returns_all_published_problems(): void
    {
        $this->published();
        $this->published();

        $response = $this->getJson('/api/v1/problems?'.http_build_query(['search' => '   ']));

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    // --- Category hierarchy ---

    public function test_root_category_filter_includes_itself_and_direct_children(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();
        $unrelated = Category::factory()->create();

        $onRoot = $this->published(['category_id' => $root->id]);
        $onChild = $this->published(['category_id' => $child->id]);
        $onUnrelated = $this->published(['category_id' => $unrelated->id]);

        $response = $this->getJson("/api/v1/problems?category_id={$root->id}");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($onRoot->id));
        $this->assertTrue($ids->contains($onChild->id));
        $this->assertFalse($ids->contains($onUnrelated->id));
    }

    public function test_child_category_filter_matches_only_itself(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();

        $onRoot = $this->published(['category_id' => $root->id]);
        $onChild = $this->published(['category_id' => $child->id]);

        $response = $this->getJson("/api/v1/problems?category_id={$child->id}");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($onChild->id));
        $this->assertFalse($ids->contains($onRoot->id));
    }

    public function test_category_filter_combined_with_another_filter(): void
    {
        $root = Category::factory()->create();
        $industry = Industry::factory()->create();

        $match = $this->published(['category_id' => $root->id, 'industry_id' => $industry->id]);
        $wrongIndustry = $this->published(['category_id' => $root->id]);

        $response = $this->getJson("/api/v1/problems?category_id={$root->id}&industry_id={$industry->id}");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($wrongIndustry->id));
    }

    // --- Industry ---

    public function test_industry_filter_matches_exactly(): void
    {
        $industry = Industry::factory()->create();
        $other = Industry::factory()->create();

        $match = $this->published(['industry_id' => $industry->id]);
        $notMatch = $this->published(['industry_id' => $other->id]);

        $response = $this->getJson("/api/v1/problems?industry_id={$industry->id}");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($notMatch->id));
    }

    public function test_industry_filter_combined_with_search(): void
    {
        $industry = Industry::factory()->create();
        $match = $this->published(['industry_id' => $industry->id, 'title' => 'Delivery delays']);
        $wrongTitle = $this->published(['industry_id' => $industry->id, 'title' => 'Something else']);

        $response = $this->getJson("/api/v1/problems?industry_id={$industry->id}&search=Delivery");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($wrongTitle->id));
    }

    // --- Location hierarchy ---

    public function test_division_filter_includes_districts_and_upazilas(): void
    {
        $division = Location::factory()->create();
        $district = Location::factory()->district($division)->create();
        $upazila = Location::factory()->upazila($district)->create();
        $otherDivision = Location::factory()->create();

        $onDivision = $this->published(['location_id' => $division->id]);
        $onDistrict = $this->published(['location_id' => $district->id]);
        $onUpazila = $this->published(['location_id' => $upazila->id]);
        $onOther = $this->published(['location_id' => $otherDivision->id]);

        $response = $this->getJson("/api/v1/problems?location_id={$division->id}");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($onDivision->id));
        $this->assertTrue($ids->contains($onDistrict->id));
        $this->assertTrue($ids->contains($onUpazila->id));
        $this->assertFalse($ids->contains($onOther->id));
    }

    public function test_district_filter_includes_its_upazilas(): void
    {
        $division = Location::factory()->create();
        $district = Location::factory()->district($division)->create();
        $upazila = Location::factory()->upazila($district)->create();
        $otherDistrict = Location::factory()->district($division)->create();

        $onDistrict = $this->published(['location_id' => $district->id]);
        $onUpazila = $this->published(['location_id' => $upazila->id]);
        $onOtherDistrict = $this->published(['location_id' => $otherDistrict->id]);

        $response = $this->getJson("/api/v1/problems?location_id={$district->id}");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($onDistrict->id));
        $this->assertTrue($ids->contains($onUpazila->id));
        $this->assertFalse($ids->contains($onOtherDistrict->id));
    }

    public function test_upazila_filter_matches_only_itself(): void
    {
        $division = Location::factory()->create();
        $district = Location::factory()->district($division)->create();
        $upazila = Location::factory()->upazila($district)->create();

        $onUpazila = $this->published(['location_id' => $upazila->id]);
        $onDistrict = $this->published(['location_id' => $district->id]);

        $response = $this->getJson("/api/v1/problems?location_id={$upazila->id}");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($onUpazila->id));
        $this->assertFalse($ids->contains($onDistrict->id));
    }

    public function test_location_filter_combined_with_category(): void
    {
        $division = Location::factory()->create();
        $category = Category::factory()->create();

        $match = $this->published(['location_id' => $division->id, 'category_id' => $category->id]);
        $wrongCategory = $this->published(['location_id' => $division->id]);

        $response = $this->getJson("/api/v1/problems?location_id={$division->id}&category_id={$category->id}");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($wrongCategory->id));
    }

    public function test_location_filter_combined_with_search(): void
    {
        $division = Location::factory()->create();
        $match = $this->published(['location_id' => $division->id, 'title' => 'Water shortage problem']);
        $wrongTitle = $this->published(['location_id' => $division->id, 'title' => 'Unrelated issue']);

        $response = $this->getJson("/api/v1/problems?location_id={$division->id}&search=Water");

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($wrongTitle->id));
    }

    public function test_location_id_null_never_matches_a_location_filter(): void
    {
        $division = Location::factory()->create();
        $noLocation = $this->published(['location_id' => null]);

        $response = $this->getJson("/api/v1/problems?location_id={$division->id}");

        $this->assertFalse(collect($response->json('data'))->pluck('id')->contains($noLocation->id));
    }

    // --- Sorting ---

    public function test_default_sort_is_newest_published_first(): void
    {
        $older = $this->published(['published_at' => now()->subDays(2)]);
        $newer = $this->published(['published_at' => now()->subDay()]);

        $response = $this->getJson('/api/v1/problems');

        $ordered = collect($response->json('data'))
            ->pluck('id')
            ->filter(fn ($id) => in_array($id, [$older->id, $newer->id], true))
            ->values()
            ->all();

        $this->assertSame([$newer->id, $older->id], $ordered);
    }

    public function test_oldest_sort_works(): void
    {
        $older = $this->published(['published_at' => now()->subDays(2)]);
        $newer = $this->published(['published_at' => now()->subDay()]);

        $response = $this->getJson('/api/v1/problems?sort=published_at&direction=asc');

        $ordered = collect($response->json('data'))
            ->pluck('id')
            ->filter(fn ($id) => in_array($id, [$older->id, $newer->id], true))
            ->values()
            ->all();

        $this->assertSame([$older->id, $newer->id], $ordered);
    }

    public function test_invalid_sort_value_is_rejected(): void
    {
        $this->getJson('/api/v1/problems?sort=willing_to_pay_count')
            ->assertStatus(422)->assertJsonValidationErrors('sort');
    }

    // --- Invalid discovery parameters ---

    public function test_invalid_category_id_is_rejected(): void
    {
        $this->getJson('/api/v1/problems?category_id=999999')
            ->assertStatus(422)->assertJsonValidationErrors('category_id');
    }

    public function test_invalid_industry_id_is_rejected(): void
    {
        $this->getJson('/api/v1/problems?industry_id=999999')
            ->assertStatus(422)->assertJsonValidationErrors('industry_id');
    }

    public function test_invalid_location_id_is_rejected(): void
    {
        $this->getJson('/api/v1/problems?location_id=999999')
            ->assertStatus(422)->assertJsonValidationErrors('location_id');
    }

    public function test_non_integer_category_id_is_rejected(): void
    {
        $this->getJson('/api/v1/problems?category_id=not-a-number')
            ->assertStatus(422)->assertJsonValidationErrors('category_id');
    }

    // --- Pagination ---

    public function test_per_page_is_respected(): void
    {
        Problem::factory()->published()->count(5)->create();

        $response = $this->getJson('/api/v1/problems?per_page=2');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
        $this->assertSame(2, $response->json('meta.per_page'));
    }

    public function test_maximum_per_page_is_enforced(): void
    {
        Problem::factory()->published()->count(3)->create();

        $response = $this->getJson('/api/v1/problems?per_page=500');

        $response->assertOk();
        $this->assertSame(100, $response->json('meta.per_page'));
    }

    public function test_out_of_range_page_returns_empty_data_not_an_error(): void
    {
        $this->published();

        $response = $this->getJson('/api/v1/problems?page=999');

        $response->assertOk();
        $this->assertCount(0, $response->json('data'));
    }

    // --- Combined filters (all four together) ---

    public function test_search_category_industry_and_location_combine_with_and_semantics(): void
    {
        $division = Location::factory()->create();
        $category = Category::factory()->create();
        $industry = Industry::factory()->create();

        $match = $this->published([
            'title' => 'Cold storage shortage',
            'category_id' => $category->id,
            'industry_id' => $industry->id,
            'location_id' => $division->id,
        ]);

        $missingOneCriterion = $this->published([
            'title' => 'Cold storage shortage',
            'category_id' => $category->id,
            'industry_id' => $industry->id,
            'location_id' => null,
        ]);

        $response = $this->getJson(
            "/api/v1/problems?search=Cold+storage&category_id={$category->id}&industry_id={$industry->id}&location_id={$division->id}"
        );

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($match->id));
        $this->assertFalse($ids->contains($missingOneCriterion->id));
    }

    // --- Privacy (still enforced through the new filtering path) ---

    public function test_listing_never_exposes_private_or_moderation_fields(): void
    {
        $this->published(['raw_submission' => 'the private raw text', 'admin_notes' => 'internal note']);

        $response = $this->getJson('/api/v1/problems');

        $row = $response->json('data.0');
        $this->assertArrayNotHasKey('raw_submission', $row);
        $this->assertArrayNotHasKey('admin_notes', $row);
        $this->assertArrayNotHasKey('status', $row);
        $this->assertArrayNotHasKey('user', $row);
    }
}
