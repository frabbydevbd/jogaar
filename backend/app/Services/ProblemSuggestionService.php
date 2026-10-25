<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Location;
use App\Models\Problem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Resolves a submitter's "Others" category/location suggestion during
 * admin review: approve (create a real, active Category/Location from the
 * admin-edited name and assign it to the problem — from then on it's a
 * normal option everywhere) or dismiss. Picking an existing option instead
 * goes through the ordinary structured-field edit, which clears the
 * suggestion on its own (ProblemService::applyStructuredFields()).
 * See docs/PROBLEM_DOMAIN_DESIGN.md §7.
 */
class ProblemSuggestionService
{
    public const KIND_CATEGORY = 'category';

    public const KIND_LOCATION = 'location';

    public const KINDS = [self::KIND_CATEGORY, self::KIND_LOCATION];

    public function __construct(
        protected CategoryService $categoryService,
        protected LocationService $locationService,
    ) {}

    /**
     * @param  array{name: string, name_bn: string, slug?: ?string, parent_id?: ?int}  $data
     */
    public function approveCategory(Problem $problem, array $data): Category
    {
        $this->ensurePending($problem, self::KIND_CATEGORY);

        return DB::transaction(function () use ($problem, $data) {
            $category = $this->categoryService->create([
                ...$data,
                'status' => Category::STATUS_ACTIVE,
            ]);

            $problem->update(['category_id' => $category->id, 'suggested_category' => null]);

            return $category;
        });
    }

    /**
     * @param  array{name: string, name_bn: string, slug?: ?string, type: string, parent_id?: ?int}  $data
     */
    public function approveLocation(Problem $problem, array $data): Location
    {
        $this->ensurePending($problem, self::KIND_LOCATION);

        return DB::transaction(function () use ($problem, $data) {
            $location = $this->locationService->create([
                ...$data,
                'status' => Location::STATUS_ACTIVE,
            ]);

            $problem->update(['location_id' => $location->id, 'suggested_location' => null]);

            return $location;
        });
    }

    public function dismiss(Problem $problem, string $kind): void
    {
        $this->ensurePending($problem, $kind);

        $problem->update(["suggested_{$kind}" => null]);
    }

    protected function ensurePending(Problem $problem, string $kind): void
    {
        if ($problem->{"suggested_{$kind}"} === null) {
            throw ValidationException::withMessages([
                'suggestion' => ["This problem has no pending {$kind} suggestion."],
            ]);
        }
    }
}
