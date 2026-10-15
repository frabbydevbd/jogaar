<?php

namespace Tests\Feature\Seo;

use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Industry;
use App\Models\Location;
use App\Models\Problem;
use App\Models\ProblemBuilder;
use App\Models\Solution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/v1/sitemap — see SitemapService and docs/FRONTEND_ROUTES.md §5.
 */
class SitemapTest extends TestCase
{
    use RefreshDatabase;

    protected function slugs(string $section): array
    {
        return collect($this->getJson('/api/v1/sitemap')->assertOk()->json("data.{$section}"))->pluck('slug')->all();
    }

    public function test_it_is_public_and_has_every_section(): void
    {
        $this->getJson('/api/v1/sitemap')
            ->assertOk()
            ->assertJsonStructure(['success', 'data' => ['problems', 'solutions', 'categories', 'industries', 'locations', 'cms_pages']]);
    }

    public function test_only_published_problems_are_listed(): void
    {
        $published = Problem::factory()->published()->create();
        Problem::factory()->pendingReview()->create(['slug' => 'pending-one']);
        Problem::factory()->archived()->create(['slug' => 'archived-one']);
        Problem::factory()->published()->create()->delete(); // soft-deleted

        $this->assertSame([$published->slug], $this->slugs('problems'));
    }

    public function test_only_published_solutions_are_listed(): void
    {
        $published = Solution::factory()->published()->create();
        Solution::factory()->create(); // draft
        Solution::factory()->archived()->create();

        $this->assertSame([$published->slug], $this->slugs('solutions'));
    }

    public function test_only_active_taxonomies_are_listed(): void
    {
        $category = Category::factory()->create();
        Category::factory()->inactive()->create();
        $industry = Industry::factory()->create();
        Industry::factory()->inactive()->create();
        $location = Location::factory()->create();
        Location::factory()->inactive()->create();

        $this->assertSame([$category->slug], $this->slugs('categories'));
        $this->assertSame([$industry->slug], $this->slugs('industries'));
        $this->assertSame([$location->slug], $this->slugs('locations'));
    }

    public function test_only_published_cms_pages_are_listed(): void
    {
        $published = CmsPage::factory()->published()->create();
        CmsPage::factory()->create(); // draft

        $this->assertSame([$published->slug], $this->slugs('cms_pages'));
    }

    public function test_entries_carry_an_iso8601_updated_at(): void
    {
        Problem::factory()->published()->create(['updated_at' => '2026-10-01 12:00:00']);

        $entry = $this->getJson('/api/v1/sitemap')->json('data.problems.0');

        $this->assertSame(['slug', 'updated_at'], array_keys($entry));
        $this->assertSame('2026-10-01T12:00:00+00:00', $entry['updated_at']);
    }

    public function test_builder_profiles_and_user_data_are_not_exposed(): void
    {
        ProblemBuilder::factory()->create();

        $json = $this->getJson('/api/v1/sitemap')->json('data');

        $this->assertArrayNotHasKey('builders', $json);
        $this->assertArrayNotHasKey('users', $json);
    }
}
