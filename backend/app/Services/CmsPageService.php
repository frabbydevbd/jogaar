<?php

namespace App\Services;

use App\Models\CmsPage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Mirrors CategoryService's exact shape/conventions — plain string status,
 * published-only public scope, no delete (status toggle only). See
 * docs/DATABASE_DESIGN.md §10 and the Phase 5.17 status note.
 */
class CmsPageService
{
    protected const ADMIN_PER_PAGE = 20;

    protected const ADMIN_MAX_PER_PAGE = 100;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listAdmin(array $filters): LengthAwarePaginator
    {
        $query = CmsPage::query();

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('title_bn', 'like', "%{$search}%");
            });
        }

        if (in_array($filters['status'] ?? null, [CmsPage::STATUS_DRAFT, CmsPage::STATUS_PUBLISHED], true)) {
            $query->where('status', $filters['status']);
        }

        $perPage = $this->clampPerPage($filters['per_page'] ?? null);

        return $query->orderBy('title')->paginate($perPage);
    }

    public function findAdminById(int $id): ?CmsPage
    {
        return CmsPage::query()->find($id);
    }

    public function findPublicBySlug(string $slug): ?CmsPage
    {
        return CmsPage::query()->published()->where('slug', $slug)->first();
    }

    /**
     * Every published page, lightest-first by title — the whole list, not
     * paginated. There's no admin-side volume concern here (a handful of
     * static pages: About, Terms, Privacy, ...), and the one real caller
     * (the public footer's page-links list) needs all of them in one
     * request, not a page at a time.
     */
    public function listPublic(): Collection
    {
        return CmsPage::query()->published()->orderBy('title')->get();
    }

    public function create(array $data): CmsPage
    {
        $data['slug'] = $this->resolveSlug($data['slug'] ?? null, $data['title']);
        $data['status'] = $data['status'] ?? CmsPage::STATUS_DRAFT;

        if ($data['status'] === CmsPage::STATUS_PUBLISHED) {
            $data['published_at'] = now();
        }

        return CmsPage::create($data);
    }

    public function update(CmsPage $page, array $data): CmsPage
    {
        $data['slug'] = $this->resolveSlug($data['slug'] ?? null, $data['title'], $page);

        if (($data['status'] ?? $page->status) === CmsPage::STATUS_PUBLISHED && $page->published_at === null) {
            $data['published_at'] = now();
        }

        $page->update($data);

        return $page->fresh();
    }

    public function updateStatus(CmsPage $page, string $status): CmsPage
    {
        $data = ['status' => $status];

        if ($status === CmsPage::STATUS_PUBLISHED && $page->published_at === null) {
            $data['published_at'] = now();
        }

        $page->update($data);

        return $page->fresh();
    }

    /**
     * Auto-generates the slug from "title" when the caller didn't supply
     * one — same precedent as CategoryService::resolveSlug().
     */
    protected function resolveSlug(?string $slug, string $title, ?CmsPage $ignoring = null): string
    {
        if ($slug !== null) {
            return $slug;
        }

        $generated = Str::slug($title);

        $exists = CmsPage::query()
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

    protected function clampPerPage(mixed $value): int
    {
        $perPage = (int) ($value ?: self::ADMIN_PER_PAGE);

        return min(max($perPage, 1), self::ADMIN_MAX_PER_PAGE);
    }
}
