<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    protected const SORTABLE_COLUMNS = ['sort_order', 'name', 'created_at'];

    protected const PUBLIC_PER_PAGE = 50;

    protected const PUBLIC_MAX_PER_PAGE = 200;

    protected const ADMIN_PER_PAGE = 20;

    protected const ADMIN_MAX_PER_PAGE = 100;

    public function listPublic(array $filters = []): LengthAwarePaginator
    {
        $perPage = $this->clampPerPage($filters['per_page'] ?? null, self::PUBLIC_PER_PAGE, self::PUBLIC_MAX_PER_PAGE);

        return Category::query()
            ->active()
            ->with('parent:id,name,name_bn,slug')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function findPublicBySlug(string $slug): ?Category
    {
        return Category::query()
            ->active()
            ->where('slug', $slug)
            ->with([
                'parent:id,name,name_bn,slug',
                'children' => fn ($query) => $query->active()->orderBy('sort_order'),
            ])
            ->first();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listAdmin(array $filters): LengthAwarePaginator
    {
        $query = Category::query()->with('parent:id,name,name_bn,slug');

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('name_bn', 'like', "%{$search}%");
            });
        }

        if (in_array($filters['status'] ?? null, [Category::STATUS_ACTIVE, Category::STATUS_INACTIVE], true)) {
            $query->where('status', $filters['status']);
        }

        if (filled($filters['parent_id'] ?? null)) {
            $query->where('parent_id', $filters['parent_id']);
        }

        $sort = in_array($filters['sort'] ?? null, self::SORTABLE_COLUMNS, true) ? $filters['sort'] : 'sort_order';
        $direction = ($filters['direction'] ?? null) === 'desc' ? 'desc' : 'asc';

        $perPage = $this->clampPerPage($filters['per_page'] ?? null, self::ADMIN_PER_PAGE, self::ADMIN_MAX_PER_PAGE);

        return $query->orderBy($sort, $direction)->paginate($perPage);
    }

    public function create(array $data): Category
    {
        $data['slug'] = $this->resolveSlug($data['slug'] ?? null, $data['name']);
        $data['status'] = $data['status'] ?? Category::STATUS_ACTIVE;

        return Category::create($data);
    }

    public function update(Category $category, array $data): Category
    {
        $data['slug'] = $this->resolveSlug($data['slug'] ?? null, $data['name'], $category);
        $category->update($data);

        return $category->fresh();
    }

    public function updateStatus(Category $category, string $status): Category
    {
        $category->update(['status' => $status]);

        return $category->fresh();
    }

    /**
     * Auto-generates the slug from "name" when the caller didn't supply
     * one. An explicit slug is already uniqueness-checked by the Form
     * Request; an auto-generated one is checked here, since a collision
     * (e.g. two categories both named "Payments") would otherwise surface
     * as a raw database error instead of a clean validation message.
     */
    protected function resolveSlug(?string $slug, string $name, ?Category $ignoring = null): string
    {
        if ($slug !== null) {
            return $slug;
        }

        $generated = Str::slug($name);

        $exists = Category::query()
            ->where('slug', $generated)
            ->when($ignoring, fn ($q) => $q->whereKeyNot($ignoring->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'slug' => ["The generated slug \"{$generated}\" is already in use — please provide one explicitly."],
            ]);
        }

        return $generated;
    }

    protected function clampPerPage(mixed $value, int $default, int $max): int
    {
        $perPage = (int) ($value ?: $default);

        return min(max($perPage, 1), $max);
    }
}
