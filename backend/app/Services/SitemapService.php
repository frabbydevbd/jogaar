<?php

namespace App\Services;

use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Industry;
use App\Models\Location;
use App\Models\Problem;
use App\Models\Solution;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every publicly reachable, slug-addressed record, in one response — the
 * input for the frontend's /sitemap.xml (frontend/server/routes/
 * sitemap.xml.js). Same visibility rules as each entity's own public
 * findBySlug: published Problems/Solutions/CMS pages, active taxonomies.
 * Builder profiles are deliberately left out (thin {id, name} pages; not
 * worth pushing users' names at search engines). See
 * docs/FRONTEND_ROUTES.md §5.
 *
 * Plain unpaginated slug+timestamp lists — a sitemap holds up to 50,000
 * URLs, far past this project's current volume; switch to a sitemap index
 * before any one list gets near that.
 */
class SitemapService
{
    /**
     * @return array<string, list<array{slug: string, updated_at: ?string}>>
     */
    public function entries(): array
    {
        return [
            'problems' => $this->pluck(Problem::query()->published()->whereNotNull('slug')),
            'solutions' => $this->pluck(Solution::query()->published()),
            'categories' => $this->pluck(Category::query()->active()),
            'industries' => $this->pluck(Industry::query()->active()),
            'locations' => $this->pluck(Location::query()->active()),
            'cms_pages' => $this->pluck(CmsPage::query()->published()),
        ];
    }

    /**
     * @return list<array{slug: string, updated_at: ?string}>
     */
    protected function pluck(Builder $query): array
    {
        return $query->orderBy('id')
            ->get(['slug', 'updated_at'])
            ->map(fn ($row) => ['slug' => $row->slug, 'updated_at' => $row->updated_at?->toIso8601String()])
            ->all();
    }
}
