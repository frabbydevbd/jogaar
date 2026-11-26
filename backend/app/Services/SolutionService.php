<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use App\Models\Category;
use App\Models\Location;
use App\Models\Problem;
use App\Models\Solution;
use App\Models\User;
use App\Notifications\NewSubmissionForReview;
use App\Notifications\SolutionPublishedForProblem;
use App\Notifications\SolutionStatusChanged;
use App\Support\SafeNotifier;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Solution CRUD + lifecycle — see docs/SOLUTION_DOMAIN_DESIGN.md. Status
 * changes never go through a generic update, only the explicit workflow
 * methods below, each validating the current status before writing a new
 * one — same discipline as ProblemService, but three separate named
 * methods (publish/reject/archive) rather than one whitelist-validated
 * transitionStatus(), per this phase's explicit "no generic status mutation"
 * instruction.
 */
class SolutionService
{
    public function __construct(
        protected AnalyticsService $analyticsService,
    ) {}

    protected const PER_PAGE = 20;

    protected const MAX_PER_PAGE = 100;

    /**
     * A small, fixed cap — not a paginated list — see
     * docs/SOLUTION_DOMAIN_DESIGN.md §14 (Phase 5.3): the Problem detail
     * page shows only the latest few published Solutions, no browse/search
     * page in this phase.
     */
    protected const PROBLEM_DETAIL_LIMIT = 5;

    public function findPublishedBySlug(string $slug): ?Solution
    {
        return Solution::query()
            ->published()
            ->where('slug', $slug)
            ->with(['problem:id,slug,title', 'user:id,name'])
            ->first();
    }

    /**
     * Published Solutions across the whole platform — backs both the
     * homepage's fixed "Recent Solutions" section (no filters passed) and
     * the full `/solutions` browse/search page. Search is bilingual
     * (title/description + their _bn counterparts) and multi-word AND,
     * mirroring ProblemService::applyCommonFilters()'s own search exactly,
     * but against the Solution's own columns, never the related Problem's
     * (see §SEARCH of the Solution Global Browse & Search phase — a
     * Solution's own title/description is what's being searched here, not
     * its Problem's). category/industry/location filter via the related
     * Problem instead, since a Solution has no taxonomy of its own (see
     * applyPublicFilters()). Sorting is deliberately limited to
     * `published_at` only — no popularity/traction/signal-count ranking,
     * ever (see docs/SOLUTION_DOMAIN_DESIGN.md §19's deferred traction
     * concept — explicitly not wired into this or any sort).
     */
    public function listPublic(array $filters = []): LengthAwarePaginator
    {
        $query = Solution::query()->published()->with(['problem:id,slug,title', 'user:id,name']);

        $this->applyPublicFilters($query, $filters);

        $direction = ($filters['direction'] ?? null) === 'asc' ? 'asc' : 'desc';

        $perPage = $this->clampPerPage($filters['per_page'] ?? null);

        return $query->orderBy('published_at', $direction)->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function applyPublicFilters($query, array $filters): void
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

        $hasCategory = filled($filters['category_id'] ?? null);
        $hasIndustry = filled($filters['industry_id'] ?? null);
        $hasLocation = filled($filters['location_id'] ?? null);

        if ($hasCategory || $hasIndustry || $hasLocation) {
            $query->whereHas('problem', function ($q) use ($filters, $hasCategory, $hasIndustry, $hasLocation) {
                if ($hasCategory) {
                    $q->whereIn('category_id', $this->resolveCategoryIds($filters['category_id']));
                }

                if ($hasIndustry) {
                    $q->where('industry_id', $filters['industry_id']);
                }

                if ($hasLocation) {
                    $q->whereIn('location_id', $this->resolveLocationIds($filters['location_id']));
                }
            });
        }
    }

    /**
     * Same hierarchy-inclusive rule as ProblemService::resolveCategoryIds()
     * — duplicated rather than shared, since the two services have no
     * other reason to depend on each other and this is a ~10-line method,
     * not a abstraction worth introducing a shared base/trait for.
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
     * Same hierarchy-inclusive rule as ProblemService::resolveLocationIds()
     * — duplicated for the same reason as resolveCategoryIds() above.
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

    /**
     * The latest few published Solutions for a Problem's own detail page —
     * a small, fixed-size summary shape (not the full SolutionResource,
     * which would redundantly re-nest this same Problem), mirroring
     * ProblemBuilderService::listPublic()'s exact "plain array, eager-load
     * only what's shown" convention. Phase 5.3 (docs/SOLUTION_DOMAIN_DESIGN.md §15).
     *
     * @return array<int, array{id: int, title: string, title_bn: string, slug: string, website_url: ?string, demo_url: ?string, published_at: mixed, user: array{id: int, name: string}}>
     */
    public function listPublicForProblem(Problem $problem): array
    {
        return Solution::query()
            ->published()
            ->where('problem_id', $problem->id)
            ->with('user:id,name')
            ->latest('published_at')
            ->limit(self::PROBLEM_DETAIL_LIMIT)
            ->get()
            ->map(fn (Solution $solution) => [
                'id' => $solution->id,
                'title' => $solution->title,
                'title_bn' => $solution->title_bn,
                'slug' => $solution->slug,
                'website_url' => $solution->website_url,
                'demo_url' => $solution->demo_url,
                'published_at' => $solution->published_at,
                'user' => ['id' => $solution->user->id, 'name' => $solution->user->name],
            ])
            ->all();
    }

    /**
     * The true total (not capped by PROBLEM_DETAIL_LIMIT) — lets the
     * frontend show "N solutions, showing latest 5" rather than silently
     * implying the fixed-size list above is exhaustive.
     */
    public function publishedCountForProblem(Problem $problem): int
    {
        return Solution::query()->published()->where('problem_id', $problem->id)->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function myList(User $user, array $filters = []): LengthAwarePaginator
    {
        $query = Solution::query()->ownedBy($user->id)->with('problem:id,slug,title');

        if (in_array($filters['status'] ?? null, Solution::STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        $perPage = $this->clampPerPage($filters['per_page'] ?? null);

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function findOwnById(User $user, int $id): ?Solution
    {
        return Solution::query()
            ->ownedBy($user->id)
            ->with(['problem:id,slug,title'])
            ->find($id);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listAdmin(array $filters = []): LengthAwarePaginator
    {
        $query = Solution::query()->withTrashed()->with(['problem:id,slug,title', 'user:id,name,email,phone']);

        if (in_array($filters['status'] ?? null, Solution::STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        $perPage = $this->clampPerPage($filters['per_page'] ?? null);

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function findAdminById(int $id): ?Solution
    {
        return Solution::query()
            ->withTrashed()
            ->with(['problem:id,slug,title', 'user:id,name,email,phone'])
            ->find($id);
    }

    /**
     * @param  array{title: string, title_bn: string, description: string, description_bn: string, website_url?: string|null, demo_url?: string|null}  $data
     */
    public function create(Problem $problem, User $user, array $data): Solution
    {
        $solution = Solution::create([
            'problem_id' => $problem->id,
            'user_id' => $user->id,
            'title' => $data['title'],
            'title_bn' => $data['title_bn'],
            'slug' => $this->generateSlug($data['title']),
            'description' => $data['description'],
            'description_bn' => $data['description_bn'],
            'website_url' => $data['website_url'] ?? null,
            'demo_url' => $data['demo_url'] ?? null,
            'status' => Solution::STATUS_DRAFT,
        ]);

        $this->analyticsService->record(AnalyticsEvent::SOLUTION_CREATED, $user, 'solution', $solution->id);

        return $solution->fresh();
    }

    /**
     * Owner edits — only while draft or rejected (docs/SOLUTION_DOMAIN_DESIGN.md
     * §17: pending_review/published/archived are not owner-editable).
     * Unlike Problem, the slug never regenerates on a title change once set
     * — same "immutable once assigned" rule Problem's own ensureSlug()
     * already follows, just reached here because Solution's slug is set at
     * creation instead of deferred.
     */
    public function updateOwn(Solution $solution, array $data): Solution
    {
        if (! in_array($solution->status, [Solution::STATUS_DRAFT, Solution::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'status' => ['This solution can no longer be edited.'],
            ]);
        }

        $solution->update(array_intersect_key($data, array_flip([
            'title', 'title_bn', 'description', 'description_bn', 'website_url', 'demo_url',
        ])));

        return $solution->fresh();
    }

    /**
     * Owner-initiated hard restriction: only a still-draft solution may be
     * removed — mirrors ProblemService::deleteOwn() exactly. A soft delete,
     * not the archive workflow (§13/§14 of the domain design — the two are
     * separate concepts).
     */
    public function deleteOwn(Solution $solution): void
    {
        if ($solution->status !== Solution::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => ['Only a draft solution can be deleted.'],
            ]);
        }

        $solution->delete();
    }

    /**
     * draft|rejected -> pending_review, owner-triggered. All required
     * content fields are already NOT NULL at creation time (unlike Problem,
     * which starts from just raw_submission), so there is nothing further
     * to validate here beyond the status check itself.
     */
    public function submitForReview(Solution $solution): Solution
    {
        if (! in_array($solution->status, [Solution::STATUS_DRAFT, Solution::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'status' => ['Only a draft or rejected solution can be submitted for review.'],
            ]);
        }

        $solution->update(['status' => Solution::STATUS_PENDING_REVIEW]);

        SafeNotifier::send($solution->user, new SolutionStatusChanged($solution));

        // A solution is waiting for review — e-mail every active admin.
        foreach (NewSubmissionForReview::recipients() as $admin) {
            SafeNotifier::send($admin, new NewSubmissionForReview($solution));
        }
        $this->analyticsService->record(AnalyticsEvent::SOLUTION_SUBMITTED_FOR_REVIEW, $solution->user, 'solution', $solution->id);

        return $solution->fresh();
    }

    public function publish(Solution $solution): Solution
    {
        if ($solution->status !== Solution::STATUS_PENDING_REVIEW) {
            throw ValidationException::withMessages([
                'status' => ['Only a pending-review solution can be published.'],
            ]);
        }

        $solution->update(['status' => Solution::STATUS_PUBLISHED, 'published_at' => now()]);

        SafeNotifier::send($solution->user, new SolutionStatusChanged($solution));
        $this->analyticsService->record(AnalyticsEvent::SOLUTION_PUBLISHED, $solution->user, 'solution', $solution->id);

        // The payoff for whoever submitted the problem: a solution exists.
        // Not when they published the solution to their own problem. Loaded
        // fresh: callers (e.g. findAdminById) eager-load only a few problem
        // columns, without user_id/title_bn.
        $problem = Problem::with('user')->find($solution->problem_id);
        if ($problem && $problem->user && $problem->user_id !== $solution->user_id) {
            SafeNotifier::send($problem->user, new SolutionPublishedForProblem($solution->fresh(), $problem));
        }

        return $solution->fresh();
    }

    public function reject(Solution $solution): Solution
    {
        if ($solution->status !== Solution::STATUS_PENDING_REVIEW) {
            throw ValidationException::withMessages([
                'status' => ['Only a pending-review solution can be rejected.'],
            ]);
        }

        $solution->update(['status' => Solution::STATUS_REJECTED]);

        SafeNotifier::send($solution->user, new SolutionStatusChanged($solution));

        return $solution->fresh();
    }

    public function archive(Solution $solution): Solution
    {
        if ($solution->status !== Solution::STATUS_PUBLISHED) {
            throw ValidationException::withMessages([
                'status' => ['Only a published solution can be archived.'],
            ]);
        }

        $solution->update(['status' => Solution::STATUS_ARCHIVED]);

        SafeNotifier::send($solution->user, new SolutionStatusChanged($solution));

        return $solution->fresh();
    }

    /**
     * Generated at creation time (unlike Problem, whose title/slug are
     * deferred until AI/admin structuring) — Solution's title is required
     * upfront, so there is no reason to defer. Same free-form-text,
     * collision-suffix strategy as ProblemService::ensureSlug().
     */
    protected function generateSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'solution';
        $slug = $base;
        $suffix = 2;

        while (Solution::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    protected function clampPerPage(mixed $value): int
    {
        $perPage = (int) ($value ?: self::PER_PAGE);

        return min(max($perPage, 1), self::MAX_PER_PAGE);
    }
}
