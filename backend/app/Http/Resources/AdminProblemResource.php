<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full moderation shape — admin-only. Includes raw_submission, status,
 * submitter identity, admin_notes, reviewer, evidence, reports. See
 * docs/PROBLEM_DOMAIN_DESIGN.md §13.
 */
class AdminProblemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
            ]),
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
            'is_featured' => (bool) $this->is_featured,
            'duplicate_of_id' => $this->duplicate_of_id,
            'status' => $this->status,
            'rejection_reason' => $this->rejection_reason,
            'admin_notes' => $this->admin_notes,
            'reviewer' => $this->whenLoaded('reviewer', fn () => $this->reviewer ? [
                'id' => $this->reviewer->id,
                'name' => $this->reviewer->name,
            ] : null),
            'reviewed_at' => $this->reviewed_at,
            'evidence' => ProblemEvidenceResource::collection($this->whenLoaded('evidence')),
            'reports' => ProblemReportResource::collection($this->whenLoaded('reports')),
            'published_at' => $this->published_at,
            'deleted_at' => $this->deleted_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            // Aggregate counts only — see docs/PROBLEM_VALIDATION_DESIGN.md
            // §15: no admin validations list/queue, just the same summary
            // the public page shows, attached by Admin\ProblemController::show().
            'validation_summary' => $this->when(isset($this->validation_summary), fn () => $this->validation_summary),
            // Dynamically computed, admin-only demand-intelligence numbers
            // — see docs/PROBLEM_OPPORTUNITY_DESIGN.md §4/§7. Never
            // persisted, never shown on the public ProblemResource.
            'unique_validators' => $this->when(isset($this->unique_validators), fn () => $this->unique_validators),
            'multi_signal_count' => $this->when(isset($this->multi_signal_count), fn () => $this->multi_signal_count),
            // Read-only supply-side visibility — see
            // docs/BUILDER_DOMAIN_DESIGN.md §11 and the Phase 4F.4 final
            // report. Richer than the public `builders` shape by exactly
            // one field (`note`) — no admin action exists to remove,
            // edit, or moderate a commitment; this is visibility only.
            'builder_count' => $this->when(isset($this->builder_count), fn () => $this->builder_count),
            'builders' => $this->when(isset($this->builders), fn () => $this->builders),
        ];
    }
}
