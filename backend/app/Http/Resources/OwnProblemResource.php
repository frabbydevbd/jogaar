<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The owner's view of their own problem (any status) — "my/problems"
 * endpoints. Distinct from both ProblemResource (public, published-only)
 * and AdminProblemResource: an owner may see their own raw_submission
 * (it's literally what they wrote — no new exposure) and status/
 * rejection_reason, but never `admin_notes` or reviewer identity, which
 * stay strictly internal per docs/PROBLEM_DOMAIN_DESIGN.md §13.
 */
class OwnProblemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'raw_submission' => $this->raw_submission,
            'title' => $this->title,
            'title_bn' => $this->title_bn,
            'slug' => $this->slug,
            'description' => $this->description,
            'description_bn' => $this->description_bn,
            'category' => $this->whenLoaded('category', fn () => $this->category ? new CategoryResource($this->category) : null),
            'industry' => $this->whenLoaded('industry', fn () => $this->industry ? new IndustryResource($this->industry) : null),
            'location' => $this->whenLoaded('location', fn () => $this->location ? new LocationResource($this->location) : null),
            // "Others" free text awaiting admin review — never on the public ProblemResource.
            'suggested_category' => $this->suggested_category,
            'suggested_location' => $this->suggested_location,
            'frequency' => $this->frequency,
            'severity' => $this->severity,
            'current_workaround' => $this->current_workaround,
            'current_workaround_bn' => $this->current_workaround_bn,
            'affected_people_count' => $this->affected_people_count,
            'status' => $this->status,
            'rejection_reason' => $this->rejection_reason,
            'evidence' => ProblemEvidenceResource::collection($this->whenLoaded('evidence')),
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
