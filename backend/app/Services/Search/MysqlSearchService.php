<?php

namespace App\Services\Search;

use App\Http\Resources\ProblemResource;
use App\Models\Category;
use App\Models\Industry;
use App\Models\Location;
use App\Models\Problem;
use Illuminate\Database\Eloquent\Builder;

/**
 * LIKE-based search over MySQL — the only implementation of
 * SearchServiceInterface today (see docs/API_DOCUMENTATION.md §7). Word
 * splitting/AND-of-words mirrors ProblemService::applyCommonFilters()
 * exactly; duplicated rather than extracted since the actual column sets
 * per entity differ and the shared piece is a few lines of string
 * splitting — not worth a new abstraction over the two call sites.
 */
class MysqlSearchService implements SearchServiceInterface
{
    public function search(?string $query, int $perType = 10): array
    {
        $words = $this->splitWords($query);

        if ($words === []) {
            return [
                'problems' => ['total' => 0, 'items' => []],
                'categories' => ['total' => 0, 'items' => []],
                'industries' => ['total' => 0, 'items' => []],
                'locations' => ['total' => 0, 'items' => []],
            ];
        }

        return [
            'problems' => $this->searchProblems($words, $perType),
            'categories' => $this->searchCategories($words, $perType),
            'industries' => $this->searchIndustries($words, $perType),
            'locations' => $this->searchLocations($words, $perType),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function splitWords(?string $query): array
    {
        if (! filled($query)) {
            return [];
        }

        return array_values(array_filter(preg_split('/\s+/', trim($query)), fn ($word) => $word !== ''));
    }

    /**
     * @param  array<int, string>  $words
     */
    protected function applyWordsAcross(Builder $query, array $words, array $columns): void
    {
        foreach ($words as $word) {
            $query->where(function ($q) use ($word, $columns) {
                foreach ($columns as $index => $column) {
                    $index === 0
                        ? $q->where($column, 'like', "%{$word}%")
                        : $q->orWhere($column, 'like', "%{$word}%");
                }
            });
        }
    }

    /**
     * @param  array<int, string>  $words
     */
    protected function searchProblems(array $words, int $perType): array
    {
        $query = Problem::query()->published();
        $this->applyWordsAcross($query, $words, ['title', 'description', 'title_bn', 'description_bn']);

        $total = (clone $query)->count();
        $items = (clone $query)
            ->with(['category:id,name,name_bn', 'industry:id,name,name_bn', 'location:id,name,name_bn'])
            ->latest()
            ->limit($perType)
            ->get();

        return ['total' => $total, 'items' => ProblemResource::collection($items)->resolve()];
    }

    /**
     * @param  array<int, string>  $words
     */
    protected function searchCategories(array $words, int $perType): array
    {
        $query = Category::query()->active();
        $this->applyWordsAcross($query, $words, ['name', 'name_bn']);

        $total = (clone $query)->count();
        $items = (clone $query)->orderBy('name')->limit($perType)->get(['id', 'name', 'name_bn', 'slug']);

        return [
            'total' => $total,
            'items' => $items->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
                'name_bn' => $category->name_bn,
                'slug' => $category->slug,
                'type' => 'category',
            ])->all(),
        ];
    }

    /**
     * @param  array<int, string>  $words
     */
    protected function searchIndustries(array $words, int $perType): array
    {
        $query = Industry::query()->active();
        $this->applyWordsAcross($query, $words, ['name', 'name_bn']);

        $total = (clone $query)->count();
        $items = (clone $query)->orderBy('name')->limit($perType)->get(['id', 'name', 'name_bn', 'slug']);

        return [
            'total' => $total,
            'items' => $items->map(fn ($industry) => [
                'id' => $industry->id,
                'name' => $industry->name,
                'name_bn' => $industry->name_bn,
                'slug' => $industry->slug,
                'type' => 'industry',
            ])->all(),
        ];
    }

    /**
     * @param  array<int, string>  $words
     */
    protected function searchLocations(array $words, int $perType): array
    {
        $query = Location::query()->active();
        $this->applyWordsAcross($query, $words, ['name', 'name_bn']);

        $total = (clone $query)->count();
        $items = (clone $query)->orderBy('name')->limit($perType)->get(['id', 'name', 'name_bn', 'slug']);

        return [
            'total' => $total,
            'items' => $items->map(fn ($location) => [
                'id' => $location->id,
                'name' => $location->name,
                'name_bn' => $location->name_bn,
                'slug' => $location->slug,
                'type' => 'location',
            ])->all(),
        ];
    }
}
