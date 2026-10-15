<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Admin-facing shape — see docs/CAN_YOU_SOLVE_THIS_DESIGN.md. Shows the
 * raw stored override fields (title/intro may be null — the admin form
 * needs to know whether a custom value was actually set, unlike the
 * public endpoint which always resolves the effective value).
 */
class ProblemChallengeResource extends JsonResource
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
            'title' => $this->title,
            'title_bn' => $this->title_bn,
            'intro' => $this->intro,
            'intro_bn' => $this->intro_bn,
            'status' => $this->status,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'sort_order' => $this->sort_order,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
