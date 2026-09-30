<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * {id, name} is the ceiling for what's ever shown about a builder publicly
 * — see docs/BUILDER_DOMAIN_DESIGN.md §7. One resource for both the list
 * (`commitment_count`) and detail (`problems`) shapes, same convention as
 * ProblemResource/AdminProblemResource attaching extra fields via
 * `$this->when(isset(...))` rather than a separate resource class per
 * shape.
 */
class BuilderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'commitment_count' => (int) $this->commitment_count,
            'problems' => $this->when(isset($this->problems), fn () => $this->problems),
        ];
    }
}
