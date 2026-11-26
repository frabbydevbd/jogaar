<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Admin moderation shape — adds submitter identity (id/name/email) over
 * OwnSolutionResource; still never includes deleted_at, per this phase's
 * explicit instruction (a deliberate divergence from AdminProblemResource,
 * which does expose it — see docs/SOLUTION_DOMAIN_DESIGN.md and the Phase
 * 5.2 final report §L).
 */
class AdminSolutionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
            ] : null),
            'title' => $this->title,
            'title_bn' => $this->title_bn,
            'slug' => $this->slug,
            'description' => $this->description,
            'description_bn' => $this->description_bn,
            'website_url' => $this->website_url,
            'demo_url' => $this->demo_url,
            'status' => $this->status,
            'problem' => $this->whenLoaded('problem', fn () => $this->problem ? [
                'id' => $this->problem->id,
                'slug' => $this->problem->slug,
                'title' => $this->problem->title,
            ] : null),
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            // Attached by Admin\SolutionController::show() only — never on
            // the paginated index() response. See
            // docs/SOLUTION_FEEDBACK_ADOPTION_DESIGN.md §10/§16: no
            // per-user signal identity even here — would_pay_prices is a
            // plain array of amounts, never tied to a user.
            'signal_summary' => $this->when(isset($this->signal_summary), fn () => $this->signal_summary),
            'would_pay_prices' => $this->when(isset($this->would_pay_prices), fn () => $this->would_pay_prices),
            'feedback_count' => $this->when(isset($this->feedback_count), fn () => $this->feedback_count),
            // Full list, including hidden, with author {id, name, email}.
            'feedback' => $this->when(isset($this->feedback), fn () => $this->feedback),
        ];
    }
}
