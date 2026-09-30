<?php

namespace App\Services;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Mirrors CategoryService's exact shape/conventions. See
 * docs/DATABASE_DESIGN.md §10 and the Phase 5.17 status note.
 */
class FaqService
{
    protected const ADMIN_PER_PAGE = 20;

    protected const ADMIN_MAX_PER_PAGE = 100;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listAdmin(array $filters): LengthAwarePaginator
    {
        $query = Faq::query();

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('question', 'like', "%{$search}%")
                    ->orWhere('question_bn', 'like', "%{$search}%");
            });
        }

        if (in_array($filters['status'] ?? null, [Faq::STATUS_ACTIVE, Faq::STATUS_INACTIVE], true)) {
            $query->where('status', $filters['status']);
        }

        $perPage = $this->clampPerPage($filters['per_page'] ?? null);

        return $query->orderBy('sort_order')->orderBy('id')->paginate($perPage);
    }

    public function findAdminById(int $id): ?Faq
    {
        return Faq::query()->find($id);
    }

    /**
     * Active-only, ordered by sort_order then id — grouping by `category`
     * (when more than one is present) is left to the frontend, since a
     * client-side group-by over an already-small, already-ordered list is
     * trivial and doesn't need a dedicated backend shape.
     *
     * @return Collection<int, Faq>
     */
    public function listPublic(): Collection
    {
        return Faq::query()->active()->orderBy('sort_order')->orderBy('id')->get();
    }

    public function create(array $data): Faq
    {
        $data['status'] = $data['status'] ?? Faq::STATUS_ACTIVE;
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return Faq::create($data);
    }

    public function update(Faq $faq, array $data): Faq
    {
        $faq->update($data);

        return $faq->fresh();
    }

    public function updateStatus(Faq $faq, string $status): Faq
    {
        $faq->update(['status' => $status]);

        return $faq->fresh();
    }

    protected function clampPerPage(mixed $value): int
    {
        $perPage = (int) ($value ?: self::ADMIN_PER_PAGE);

        return min(max($perPage, 1), self::ADMIN_MAX_PER_PAGE);
    }
}
