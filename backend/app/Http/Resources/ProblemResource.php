<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public shape — only ever returned for status=published problems (see
 * ProblemService::listPublic()/findPublishedBySlug()). Never includes
 * raw_submission, status, submitter identity, or any moderation field —
 * see docs/PROBLEM_DOMAIN_DESIGN.md §13.
 */
class ProblemResource extends JsonResource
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
            'category' => $this->whenLoaded('category', fn () => $this->category ? new CategoryResource($this->category) : null),
            'industry' => $this->whenLoaded('industry', fn () => $this->industry ? new IndustryResource($this->industry) : null),
            'location' => $this->whenLoaded('location', fn () => $this->location ? new LocationResource($this->location) : null),
            'frequency' => $this->frequency,
            'severity' => $this->severity,
            'current_workaround' => $this->current_workaround,
            'current_workaround_bn' => $this->current_workaround_bn,
            'affected_people_count' => $this->affected_people_count,
            'is_featured' => (bool) $this->is_featured,
            'evidence' => ProblemEvidenceResource::collection($this->whenLoaded('evidence')),
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            // Attached by ProblemController::show() only — never present
            // (and never queried) on the paginated index() response. See
            // docs/PROBLEM_VALIDATION_DESIGN.md §13/§15.
            'validation_summary' => $this->when(isset($this->validation_summary), fn () => $this->validation_summary),
            // The current viewer's own signals only, never another
            // user's — empty array for a guest or a user with no signals.
            'my_signals' => $this->when(isset($this->my_signals), fn () => $this->my_signals),
            // Viewer-relative only — never reveals *who* the submitter is,
            // just whether the current viewer happens to be them. Lets the
            // frontend hide the validation buttons on a user's own problem
            // (docs/PROBLEM_VALIDATION_DESIGN.md §9) without exposing
            // submitter identity the way `user`/`user_id` would. No extra
            // query: `user_id` is already loaded on every Problem fetch.
            'is_own_problem' => (bool) ($request->user() && $request->user()->id === $this->user_id),
            // Supply-side — see docs/BUILDER_DOMAIN_DESIGN.md §7/§9. Same
            // detail-only attachment discipline as validation_summary/
            // my_signals: never queried on the paginated index() response.
            // `builders` is intentionally minimal (`{id, name}` only) — no
            // note, no timestamps, per the Phase 4F.3 task's explicit
            // tightening of this document's original proposal.
            //
            // `builders`/`solutions` below collide with this model's own
            // builders()/solutions() HasMany relation names, so a plain
            // isset($this->builders) check — unlike every other field on
            // this page — silently lazy-loads that relation the moment it's
            // evaluated and returns true, leaking the raw relation
            // (private builder `note`/`user_id`, and full Solution rows
            // including `status`/`deleted_at`) on every row of the
            // paginated index() response, where neither attribute is ever
            // actually attached. Same bug class already found and fixed for
            // SolutionResource::feedback (see that file's comment) — found
            // here via Problem Pulse's own no-leak check. getAttributes()
            // reads only explicitly-set attributes, never a relation.
            'builder_count' => $this->when(isset($this->builder_count), fn () => $this->builder_count),
            'builders' => $this->when(array_key_exists('builders', $this->resource->getAttributes()), fn () => $this->builders),
            'am_building' => $this->when(isset($this->am_building), fn () => $this->am_building),
            // Solutions actually submitted against this problem — distinct
            // from builder_count/builders (intent to build, not a
            // submission). Published-only, capped at a small fixed size —
            // see SolutionService::listPublicForProblem() (Phase 5.3,
            // docs/SOLUTION_DOMAIN_DESIGN.md §15). `solution_count` is the
            // true total; `solutions` may be fewer than that.
            'solution_count' => $this->when(isset($this->solution_count), fn () => $this->solution_count),
            'solutions' => $this->when(array_key_exists('solutions', $this->resource->getAttributes()), fn () => $this->solutions),
            // Attached only by ProblemPulseService's "recently validated"/
            // "builders working" sections — a count of activity within the
            // pulse's own recent window, not an all-time total and not a
            // score. See docs/PROBLEM_PULSE_DESIGN.md.
            'recent_validation_count' => $this->when(isset($this->recent_validation_count), fn () => $this->recent_validation_count),
            'recent_builder_count' => $this->when(isset($this->recent_builder_count), fn () => $this->recent_builder_count),
        ];
    }
}
