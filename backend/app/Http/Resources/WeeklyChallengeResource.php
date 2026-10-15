<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One shape for admin + public — see docs/WEEKLY_CHALLENGE_DESIGN.md.
 * Nothing on this table is sensitive (title/description/dates/status are
 * all admin-authored, meant to be public once active). The embedded
 * `problem` is deliberately a minimal summary, never the full
 * ProblemResource — this is "which problem," not a second copy of the
 * Problem detail page.
 */
class WeeklyChallengeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'title_bn' => $this->title_bn,
            'description' => $this->description,
            'description_bn' => $this->description_bn,
            'week_start' => $this->week_start?->toDateString(),
            'week_end' => $this->week_end?->toDateString(),
            'status' => $this->status,
            'sort_order' => $this->sort_order,
            'problem' => $this->whenLoaded('problem', fn () => $this->problem ? [
                'id' => $this->problem->id,
                'slug' => $this->problem->slug,
                'title' => $this->problem->title,
                'title_bn' => $this->problem->title_bn,
                'category' => $this->problem->relationLoaded('category') && $this->problem->category
                    ? ['id' => $this->problem->category->id, 'name' => $this->problem->category->name, 'name_bn' => $this->problem->category->name_bn]
                    : null,
                'industry' => $this->problem->relationLoaded('industry') && $this->problem->industry
                    ? ['id' => $this->problem->industry->id, 'name' => $this->problem->industry->name, 'name_bn' => $this->problem->industry->name_bn]
                    : null,
                'location' => $this->problem->relationLoaded('location') && $this->problem->location
                    ? ['id' => $this->problem->location->id, 'name' => $this->problem->location->name, 'name_bn' => $this->problem->location->name_bn]
                    : null,
                // Lets the frontend reuse BuilderCommitment.vue as-is
                // against this embedded problem. `builders` collides with
                // Problem's own builders() HasMany relation — a plain
                // isset() would silently lazy-load it and leak the raw
                // relation (see the fix already applied to ProblemResource
                // for the identical bug); array_key_exists(getAttributes())
                // reads only the explicitly-attached attribute.
                'builder_count' => $this->when(isset($this->problem->builder_count), fn () => $this->problem->builder_count),
                'builders' => $this->when(array_key_exists('builders', $this->problem->getAttributes()), fn () => $this->problem->builders),
                'am_building' => $this->when(isset($this->problem->am_building), fn () => $this->problem->am_building),
            ] : null),
            // Attached only by the public CurrentWeeklyChallengeController —
            // never on the admin list/detail response, which is managing
            // config, not displaying live stats. Same detail-only
            // attachment discipline as ProblemResource's own
            // validation_summary/builder_count/solution_count.
            'validation_summary' => $this->when(isset($this->validation_summary), fn () => $this->validation_summary),
            'builder_count' => $this->when(isset($this->builder_count), fn () => $this->builder_count),
            'solution_count' => $this->when(isset($this->solution_count), fn () => $this->solution_count),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
