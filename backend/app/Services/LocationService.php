<?php

namespace App\Services;

use App\Models\Location;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LocationService
{
    protected const SORTABLE_COLUMNS = ['sort_order', 'name', 'created_at'];

    protected const PUBLIC_PER_PAGE = 50;

    protected const PUBLIC_MAX_PER_PAGE = 200;

    protected const ADMIN_PER_PAGE = 20;

    protected const ADMIN_MAX_PER_PAGE = 100;

    /**
     * Public listing is flat and filterable by type/parent_id so a client
     * can load one level of the division -> district -> upazila hierarchy
     * at a time (e.g. "districts under division 3") instead of the API
     * returning the whole tree in one large payload.
     *
     * @param  array<string, mixed>  $filters
     */
    public function listPublic(array $filters = []): LengthAwarePaginator
    {
        $query = Location::query()->active();

        if (in_array($filters['type'] ?? null, Location::TYPES, true)) {
            $query->where('type', $filters['type']);
        }

        if (filled($filters['parent_id'] ?? null)) {
            $query->where('parent_id', $filters['parent_id']);
        }

        $perPage = $this->clampPerPage($filters['per_page'] ?? null, self::PUBLIC_PER_PAGE, self::PUBLIC_MAX_PER_PAGE);

        return $query->orderBy('sort_order')->orderBy('name')->paginate($perPage);
    }

    public function findPublicBySlug(string $slug): ?Location
    {
        return Location::query()
            ->active()
            ->where('slug', $slug)
            ->with('parent:id,name,name_bn,slug,type')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listAdmin(array $filters): LengthAwarePaginator
    {
        $query = Location::query()->with('parent:id,name,name_bn,slug,type');

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('name_bn', 'like', "%{$search}%");
            });
        }

        if (in_array($filters['status'] ?? null, [Location::STATUS_ACTIVE, Location::STATUS_INACTIVE], true)) {
            $query->where('status', $filters['status']);
        }

        if (in_array($filters['type'] ?? null, Location::TYPES, true)) {
            $query->where('type', $filters['type']);
        }

        if (filled($filters['parent_id'] ?? null)) {
            $query->where('parent_id', $filters['parent_id']);
        }

        $sort = in_array($filters['sort'] ?? null, self::SORTABLE_COLUMNS, true) ? $filters['sort'] : 'sort_order';
        $direction = ($filters['direction'] ?? null) === 'desc' ? 'desc' : 'asc';

        $perPage = $this->clampPerPage($filters['per_page'] ?? null, self::ADMIN_PER_PAGE, self::ADMIN_MAX_PER_PAGE);

        return $query->orderBy($sort, $direction)->paginate($perPage);
    }

    public function create(array $data): Location
    {
        $data['slug'] = $this->resolveSlug($data['slug'] ?? null, $data['name']);
        $data['status'] = $data['status'] ?? Location::STATUS_ACTIVE;

        return Location::create($data);
    }

    public function update(Location $location, array $data): Location
    {
        $data['slug'] = $this->resolveSlug($data['slug'] ?? null, $data['name'], $location);
        $location->update($data);

        return $location->fresh();
    }

    public function updateStatus(Location $location, string $status): Location
    {
        $location->update(['status' => $status]);

        return $location->fresh();
    }

    protected function resolveSlug(?string $slug, string $name, ?Location $ignoring = null): string
    {
        if ($slug !== null) {
            return $slug;
        }

        $generated = Str::slug($name);

        $exists = Location::query()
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
