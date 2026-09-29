<?php

namespace App\Services;

use App\Models\Industry;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IndustryService
{
    protected const SORTABLE_COLUMNS = ['sort_order', 'name', 'created_at'];

    protected const PUBLIC_PER_PAGE = 50;

    protected const PUBLIC_MAX_PER_PAGE = 200;

    protected const ADMIN_PER_PAGE = 20;

    protected const ADMIN_MAX_PER_PAGE = 100;

    public function listPublic(array $filters = []): LengthAwarePaginator
    {
        $perPage = $this->clampPerPage($filters['per_page'] ?? null, self::PUBLIC_PER_PAGE, self::PUBLIC_MAX_PER_PAGE);

        return Industry::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function findPublicBySlug(string $slug): ?Industry
    {
        return Industry::query()->active()->where('slug', $slug)->first();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listAdmin(array $filters): LengthAwarePaginator
    {
        $query = Industry::query();

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('name_bn', 'like', "%{$search}%");
            });
        }

        if (in_array($filters['status'] ?? null, [Industry::STATUS_ACTIVE, Industry::STATUS_INACTIVE], true)) {
            $query->where('status', $filters['status']);
        }

        $sort = in_array($filters['sort'] ?? null, self::SORTABLE_COLUMNS, true) ? $filters['sort'] : 'sort_order';
        $direction = ($filters['direction'] ?? null) === 'desc' ? 'desc' : 'asc';

        $perPage = $this->clampPerPage($filters['per_page'] ?? null, self::ADMIN_PER_PAGE, self::ADMIN_MAX_PER_PAGE);

        return $query->orderBy($sort, $direction)->paginate($perPage);
    }

    public function create(array $data): Industry
    {
        $data['slug'] = $this->resolveSlug($data['slug'] ?? null, $data['name']);
        $data['status'] = $data['status'] ?? Industry::STATUS_ACTIVE;

        return Industry::create($data);
    }

    public function update(Industry $industry, array $data): Industry
    {
        $data['slug'] = $this->resolveSlug($data['slug'] ?? null, $data['name'], $industry);
        $industry->update($data);

        return $industry->fresh();
    }

    public function updateStatus(Industry $industry, string $status): Industry
    {
        $industry->update(['status' => $status]);

        return $industry->fresh();
    }

    protected function resolveSlug(?string $slug, string $name, ?Industry $ignoring = null): string
    {
        if ($slug !== null) {
            return $slug;
        }

        $generated = Str::slug($name);

        $exists = Industry::query()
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
