<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\Category;
use App\Models\Location;
use App\Models\Problem;
use App\Models\User;
use App\Notifications\NewSubmissionForReview;
use App\Notifications\ProblemStatusChanged;
use App\Support\SafeNotifier;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Problem CRUD + lifecycle. Status changes never go through a generic
 * update — only submitForReview()/transitionStatus() below, each
 * validating the current status before writing a new one. See
 * docs/PROBLEM_DOMAIN_DESIGN.md §5/§7.
 */
class ProblemService
{
    protected const SORTABLE_COLUMNS = ['published_at', 'created_at'];

    protected const PUBLIC_PER_PAGE = 20;

    protected const PUBLIC_MAX_PER_PAGE = 100;

    protected const ADMIN_PER_PAGE = 20;

    protected const ADMIN_MAX_PER_PAGE = 100;

    /**
     * Transitions this endpoint is allowed to make: current status =>
     * allowed target statuses. draft/pending_review are never reached
     * through this map — draft is the creation state, pending_review is
     * only reached via submitForReview(). See docs/PROBLEM_DOMAIN_DESIGN.md §5.
     */
    protected const ALLOWED_TRANSITIONS = [
        Problem::STATUS_PENDING_REVIEW => [Problem::STATUS_PUBLISHED, Problem::STATUS_REJECTED],
        Problem::STATUS_PUBLISHED => [Problem::STATUS_ARCHIVED],
    ];

    public function __construct(
        protected AnalyticsService $analyticsService,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listPublic(array $filters = []): LengthAwarePaginator
    {
        $query = Problem::query()->published()->with(['category', 'industry', 'location']);

        $this->applyCommonFilters($query, $filters);

        $sort = in_array($filters['sort'] ?? null, self::SORTABLE_COLUMNS, true) ? $filters['sort'] : 'published_at';
        $direction = ($filters['direction'] ?? null) === 'asc' ? 'asc' : 'desc';

        $perPage = $this->clampPerPage($filters['per_page'] ?? null, self::PUBLIC_PER_PAGE, self::PUBLIC_MAX_PER_PAGE);

        return $query->orderBy($sort, $direction)->paginate($perPage);
    }

    public function findPublishedBySlug(string $slug): ?Problem
    {
        return Problem::query()
            ->published()
            ->where('slug', $slug)
            ->with(['category', 'industry', 'location', 'evidence' => fn ($q) => $q->visible()->with('user:id,name')])
            ->first();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listAdmin(array $filters = []): LengthAwarePaginator
    {
        $query = Problem::query()->with(['category', 'industry', 'location', 'user:id,name,email,phone']);

        $this->applyCommonFilters($query, $filters);

        if (in_array($filters['status'] ?? null, $this->allStatuses(), true)) {
            $query->where('status', $filters['status']);
        }

        $sort = in_array($filters['sort'] ?? null, self::SORTABLE_COLUMNS, true) ? $filters['sort'] : 'created_at';
        $direction = ($filters['direction'] ?? null) === 'asc' ? 'asc' : 'desc';

        $perPage = $this->clampPerPage($filters['per_page'] ?? null, self::ADMIN_PER_PAGE, self::ADMIN_MAX_PER_PAGE);

        return $query->orderBy($sort, $direction)->paginate($perPage);
    }

    public function findAdminById(int $id): ?Problem
    {
        return Problem::query()
            ->withTrashed()
            ->with(['category', 'industry', 'location', 'user:id,name,email,phone', 'reviewer:id,name', 'evidence.user:id,name', 'reports.user:id,name'])
            ->find($id);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function myList(User $user, array $filters = []): LengthAwarePaginator
    {
        $query = Problem::query()->ownedBy($user->id)->with(['category', 'industry', 'location']);

        if (in_array($filters['status'] ?? null, $this->allStatuses(), true)) {
            $query->where('status', $filters['status']);
        }

        $perPage = $this->clampPerPage($filters['per_page'] ?? null, self::ADMIN_PER_PAGE, self::ADMIN_MAX_PER_PAGE);

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function findOwnById(User $user, int $id): ?Problem
    {
        return Problem::query()
            ->ownedBy($user->id)
            ->with(['category', 'industry', 'location', 'evidence'])
            ->find($id);
    }

    /**
     * One-step submission: the problem goes straight to pending_review —
     * there is no owner "draft then submit" step any more (it only existed
     * to let the owner review AI suggestions, removed in Phase 5.32). The
     * submitter's own words seed `description` so the admin starts from
     * something publishable; `raw_submission` keeps the untouched original.
     * Both analytics events are still recorded so created→submitted
     * funnels keep working. See docs/PROBLEM_DOMAIN_DESIGN.md §7.
     */
    public function create(User $user, array $data): Problem
    {
        $problem = Problem::create([
            'user_id' => $user->id,
            'raw_submission' => $data['raw_submission'],
            'title' => $data['title'],
            'description' => $data['raw_submission'],
            'category_id' => $data['category_id'] ?? null,
            'industry_id' => $data['industry_id'] ?? null,
            'location_id' => $data['location_id'] ?? null,
            'suggested_category' => $this->cleanSuggestion($data['suggested_category'] ?? null),
            'suggested_location' => $this->cleanSuggestion($data['suggested_location'] ?? null),
            'status' => Problem::STATUS_PENDING_REVIEW,
        ]);

        $this->ensureSlug($problem);

        SafeNotifier::send($user, new ProblemStatusChanged($problem));
        $this->alertAdmins($problem);
        $this->analyticsService->record(AnalyticsEvent::PROBLEM_CREATED, $user, 'problem', $problem->id);
        $this->analyticsService->record(AnalyticsEvent::PROBLEM_SUBMITTED_FOR_REVIEW, $user, 'problem', $problem->id);

        return $problem->fresh();
    }

    /**
     * Owner edits their own structured fields — only while the problem is
     * still in draft or pending_review (docs/PROBLEM_DOMAIN_DESIGN.md §21:
     * a published problem is not owner-editable in this phase).
     */
    public function updateOwn(Problem $problem, array $data): Problem
    {
        if (! in_array($problem->status, [Problem::STATUS_DRAFT, Problem::STATUS_PENDING_REVIEW], true)) {
            throw ValidationException::withMessages([
                'status' => ['This problem can no longer be edited.'],
            ]);
        }

        return $this->applyStructuredFields($problem, $data);
    }

    /**
     * Admin edits structured fields — no status restriction, this is the
     * moderation privilege described in docs/PROBLEM_DOMAIN_DESIGN.md §21.
     */
    public function updateAdmin(Problem $problem, array $data): Problem
    {
        return $this->applyStructuredFields($problem, $data);
    }

    public function deleteOwn(Problem $problem): void
    {
        if ($problem->status !== Problem::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => ['Only a draft problem can be deleted.'],
            ]);
        }

        $problem->delete();
    }

    /**
     * draft -> pending_review, owner-triggered. New submissions skip draft
     * entirely (see create()); this remains only so problems saved as
     * drafts before Phase 5.38 can still be sent for review.
     */
    public function submitForReview(Problem $problem): Problem
    {
        if ($problem->status !== Problem::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => ['Only a draft problem can be submitted for review.'],
            ]);
        }

        $problem->update(['status' => Problem::STATUS_PENDING_REVIEW]);

        SafeNotifier::send($problem->user, new ProblemStatusChanged($problem));
        $this->alertAdmins($problem);
        $this->analyticsService->record(AnalyticsEvent::PROBLEM_SUBMITTED_FOR_REVIEW, $problem->user, 'problem', $problem->id);

        return $problem->fresh();
    }

    /**
     * The single admin status-change entry point
     * (PUT /admin/problems/{id}/status) — still whitelist-validated against
     * ALLOWED_TRANSITIONS, never an arbitrary column write.
     */
    public function transitionStatus(Problem $problem, string $targetStatus, ?string $reason, User $admin): Problem
    {
        $allowed = self::ALLOWED_TRANSITIONS[$problem->status] ?? [];

        if (! in_array($targetStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => ["Cannot change status from \"{$problem->status}\" to \"{$targetStatus}\"."],
            ]);
        }

        $update = [
            'status' => $targetStatus,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ];

        if ($targetStatus === Problem::STATUS_PUBLISHED) {
            $update['published_at'] = now();
            $update['rejection_reason'] = null;
        }

        if ($targetStatus === Problem::STATUS_REJECTED) {
            $update['rejection_reason'] = $reason;
        }

        $problem->update($update);

        if ($targetStatus === Problem::STATUS_PUBLISHED) {
            $this->ensureSlug($problem);
            $this->analyticsService->record(AnalyticsEvent::PROBLEM_PUBLISHED, $problem->user, 'problem', $problem->id);
        }

        SafeNotifier::send($problem->user, new ProblemStatusChanged($problem));

        return $problem->fresh();
    }

    /**
     * Only a PUBLISHED problem may be featured — featuring an unpublished
     * one would have no public meaning (there'd be nowhere for it to
     * appear). Independent of the lifecycle status machine otherwise —
     * this is a plain toggle, not a transition, so it doesn't go through
     * ALLOWED_TRANSITIONS/transitionStatus().
     */
    public function updateFeatured(Problem $problem, bool $isFeatured): Problem
    {
        if ($isFeatured && $problem->status !== Problem::STATUS_PUBLISHED) {
            throw ValidationException::withMessages([
                'is_featured' => ['Only a published problem can be featured.'],
            ]);
        }

        $problem->update(['is_featured' => $isFeatured]);

        return $problem->fresh();
    }

    /**
     * "Merge into duplicate" — an alternative outcome to Approve/Reject
     * from pending_review (docs/PROBLEM_DOMAIN_DESIGN.md §10), not a
     * plain status transition, so it's kept as its own method rather than
     * folded into ALLOWED_TRANSITIONS/transitionStatus() (it also writes
     * duplicate_of_id, which that map has no way to express). Mirrors
     * transitionStatus()'s reviewed_by/reviewed_at update shape.
     */
    public function mergeIntoDuplicate(Problem $problem, int $canonicalId, User $admin): Problem
    {
        if ($problem->status !== Problem::STATUS_PENDING_REVIEW) {
            throw ValidationException::withMessages([
                'status' => ["Cannot merge a problem from status \"{$problem->status}\" — merge is only available while pending review."],
            ]);
        }

        if ($canonicalId === $problem->id) {
            throw ValidationException::withMessages([
                'duplicate_of_id' => ['A problem cannot be merged into itself.'],
            ]);
        }

        $canonical = Problem::find($canonicalId);

        if (! $canonical) {
            throw ValidationException::withMessages([
                'duplicate_of_id' => ['The canonical problem does not exist.'],
            ]);
        }

        if ($canonical->duplicate_of_id !== null) {
            throw ValidationException::withMessages([
                'duplicate_of_id' => ['The canonical problem is itself a duplicate — merge into its own canonical instead, not a duplicate chain.'],
            ]);
        }

        $problem->update([
            'duplicate_of_id' => $canonical->id,
            'status' => Problem::STATUS_ARCHIVED,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        SafeNotifier::send($problem->user, new ProblemStatusChanged($problem));

        return $problem->fresh();
    }

    /**
     * Generates a slug from the English title the first time one exists —
     * docs/PROBLEM_DOMAIN_DESIGN.md §2.1. Unlike Categories/Industries/
     * Locations (admin-curated, so a slug collision is a correctable
     * mistake), Problem titles are free-form user text and collisions are
     * expected — so this appends -2/-3/... instead of rejecting.
     */
    public function ensureSlug(Problem $problem): Problem
    {
        if ($problem->slug !== null || ! $problem->title) {
            return $problem;
        }

        $base = Str::slug($problem->title) ?: 'problem';
        $slug = $base;
        $suffix = 2;

        while (Problem::where('slug', $slug)->whereKeyNot($problem->id)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        $problem->update(['slug' => $slug]);

        return $problem;
    }

    protected function applyStructuredFields(Problem $problem, array $data): Problem
    {
        $fields = array_intersect_key($data, array_flip(Problem::STRUCTURED_FIELDS));

        // Assigning a real category/location resolves any pending "Others"
        // suggestion for it — see ProblemSuggestionService.
        if (! empty($fields['category_id'])) {
            $fields['suggested_category'] = null;
        }

        if (! empty($fields['location_id'])) {
            $fields['suggested_location'] = null;
        }

        $problem->update($fields);

        return $this->ensureSlug($problem->fresh());
    }

    /** A new problem is waiting for review — e-mail every active admin. */
    protected function alertAdmins(Problem $problem): void
    {
        foreach (NewSubmissionForReview::recipients() as $admin) {
            SafeNotifier::send($admin, new NewSubmissionForReview($problem));
        }
    }

    protected function cleanSuggestion(?string $value): ?string
    {
        $value = $value === null ? null : trim(preg_replace('/\s+/', ' ', $value));

        return $value === '' ? null : $value;
    }

    /**
     * Shared by listPublic() and listAdmin() — see
     * docs/PROBLEM_DISCOVERY_DESIGN.md §4/§6/§8. Search is bilingual
     * (title/description + their _bn counterparts) and multi-word AND
     * (every whitespace-separated word must appear somewhere in one of
     * those four columns); category/location matching is
     * hierarchy-inclusive (a selected root category or location node also
     * matches its descendants) via a bounded, non-recursive lookup — the
     * category/location hierarchies are capped at two and three fixed
     * levels respectively, so "descendants" is never more than one or two
     * extra queries, never a recursive walk.
     */
    protected function applyCommonFilters($query, array $filters): void
    {
        if (filled($filters['search'] ?? null)) {
            $words = array_filter(preg_split('/\s+/', trim($filters['search'])), fn ($word) => $word !== '');

            foreach ($words as $word) {
                $query->where(function ($q) use ($word) {
                    $q->where('title', 'like', "%{$word}%")
                        ->orWhere('description', 'like', "%{$word}%")
                        ->orWhere('title_bn', 'like', "%{$word}%")
                        ->orWhere('description_bn', 'like', "%{$word}%");
                });
            }
        }

        if (filled($filters['category_id'] ?? null)) {
            $query->whereIn('category_id', $this->resolveCategoryIds($filters['category_id']));
        }

        if (filled($filters['industry_id'] ?? null)) {
            $query->where('industry_id', $filters['industry_id']);
        }

        if (filled($filters['location_id'] ?? null)) {
            $query->whereIn('location_id', $this->resolveLocationIds($filters['location_id']));
        }

        if (filled($filters['is_featured'] ?? null)) {
            $query->where('is_featured', filter_var($filters['is_featured'], FILTER_VALIDATE_BOOLEAN));
        }
    }

    /**
     * A root category (no parent) also matches its direct subcategories;
     * a subcategory matches only itself — the two-level cap means a
     * subcategory never has children of its own to expand into.
     *
     * @return array<int, int>
     */
    protected function resolveCategoryIds(int $categoryId): array
    {
        $category = Category::find($categoryId);

        if (! $category) {
            return [$categoryId];
        }

        if ($category->parent_id === null) {
            return [$category->id, ...Category::where('parent_id', $category->id)->pluck('id')->all()];
        }

        return [$category->id];
    }

    /**
     * A division also matches every district under it and every upazila
     * under those districts; a district also matches every upazila under
     * it; a upazila matches only itself. Bounded at two extra queries by
     * the fixed division -> district -> upazila depth — never recursive.
     *
     * @return array<int, int>
     */
    protected function resolveLocationIds(int $locationId): array
    {
        $location = Location::find($locationId);

        if (! $location) {
            return [$locationId];
        }

        if ($location->type === Location::TYPE_DISTRICT) {
            return [$location->id, ...Location::where('parent_id', $location->id)->pluck('id')->all()];
        }

        if ($location->type === Location::TYPE_DIVISION) {
            $districtIds = Location::where('parent_id', $location->id)->pluck('id')->all();
            $upazilaIds = $districtIds ? Location::whereIn('parent_id', $districtIds)->pluck('id')->all() : [];

            return [$location->id, ...$districtIds, ...$upazilaIds];
        }

        return [$location->id];
    }

    protected function allStatuses(): array
    {
        return [
            Problem::STATUS_DRAFT, Problem::STATUS_PENDING_REVIEW, Problem::STATUS_PUBLISHED,
            Problem::STATUS_REJECTED, Problem::STATUS_ARCHIVED,
        ];
    }

    protected function clampPerPage(mixed $value, int $default, int $max): int
    {
        $perPage = (int) ($value ?: $default);

        return min(max($perPage, 1), $max);
    }
}
