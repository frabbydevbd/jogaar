<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Admin-only (the reports queue is internal moderation, never public) —
 * see docs/PROBLEM_DOMAIN_DESIGN.md §2.4.
 */
class ProblemReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'problem' => $this->whenLoaded('problem', fn () => $this->problem ? [
                'id' => $this->problem->id,
                'title' => $this->problem->title,
                'slug' => $this->problem->slug,
                'status' => $this->problem->status,
            ] : null),
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'phone' => $this->user->phone,
            ] : null),
            'reason' => $this->reason,
            'note' => $this->note,
            'status' => $this->status,
            'resolver' => $this->whenLoaded('resolver', fn () => $this->resolver ? [
                'id' => $this->resolver->id,
                'name' => $this->resolver->name,
            ] : null),
            'resolved_at' => $this->resolved_at,
            'created_at' => $this->created_at,
        ];
    }
}
