<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The owner's view of their own solution (any status) — "my/solutions"
 * endpoints. Never includes deleted_at (docs/SOLUTION_DOMAIN_DESIGN.md
 * §15) — the owner already knows their own draft was never soft-deleted,
 * since a deleted solution is never returned by findOwnById() in the
 * first place (Eloquent's default soft-delete scope excludes it).
 */
class OwnSolutionResource extends JsonResource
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
            'status' => $this->status,
            'problem' => $this->whenLoaded('problem', fn () => $this->problem ? [
                'id' => $this->problem->id,
                'slug' => $this->problem->slug,
                'title' => $this->problem->title,
            ] : null),
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
