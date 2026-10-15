<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public shape — only ever returned for status=published solutions (see
 * SolutionService::findPublishedBySlug()). Never includes status,
 * timestamps beyond published_at, or the owner's email/phone — only
 * {id, name}, same minimal attribution shape already established for
 * Builder visibility (docs/BUILDER_DOMAIN_DESIGN.md §7). See
 * docs/SOLUTION_DOMAIN_DESIGN.md §15.
 */
class SolutionResource extends JsonResource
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
            'slug' => $this->slug,
            'description' => $this->description,
            'description_bn' => $this->description_bn,
            'website_url' => $this->website_url,
            'demo_url' => $this->demo_url,
            'problem' => $this->whenLoaded('problem', fn () => $this->problem ? [
                'id' => $this->problem->id,
                'slug' => $this->problem->slug,
                'title' => $this->problem->title,
            ] : null),
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : null),
            'published_at' => $this->published_at,
            // Attached by SolutionController::show() only — never present
            // (and never queried) on a paginated list response. See
            // docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §14/§17.
            'signal_summary' => $this->when(isset($this->signal_summary), fn () => $this->signal_summary),
            'feedback_count' => $this->when(isset($this->feedback_count), fn () => $this->feedback_count),
            // Visible-only, capped, anonymous — no author identity. See §10/§11.
            // `feedback` collides with the Solution::feedback() HasMany
            // relation name, so a plain isset($this->feedback) check (as
            // every other field on this line uses) would silently trigger
            // a per-row lazy-load of that relation on a paginated list
            // where it was never attached — an N+1 query plus an accidental
            // leak of the relation's raw Collection. getAttributes() reads
            // only the model's own explicitly-set attributes, never falling
            // through to a relation, so this stays false (and untouched)
            // for every row SolutionController::index() returns. Found via
            // SolutionListApiTest's explicit no-leak test — see
            // docs/SOLUTION_DOMAIN_DESIGN.md's updated status note.
            'feedback' => $this->when(array_key_exists('feedback', $this->resource->getAttributes()), fn () => $this->feedback),
            // The current viewer's own signals/feedback only, never another
            // user's — empty/null for a guest.
            'my_signals' => $this->when(isset($this->my_signals), fn () => $this->my_signals),
            'my_feedback' => $this->when(isset($this->my_feedback), fn () => $this->my_feedback),
        ];
    }
}
