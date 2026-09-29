<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One resource for both public and admin use — nothing here (status,
 * sort_order, parent) is sensitive the way a user's password/role is, so a
 * separate Admin* resource isn't justified. See docs/API_DOCUMENTATION.md.
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'name_bn' => $this->name_bn,
            'slug' => $this->slug,
            'description' => $this->description,
            'description_bn' => $this->description_bn,
            'icon' => $this->icon,
            'parent_id' => $this->parent_id,
            'status' => $this->status,
            'sort_order' => $this->sort_order,
            'parent' => $this->whenLoaded('parent', fn () => $this->parent ? [
                'id' => $this->parent->id,
                'name' => $this->parent->name,
                'name_bn' => $this->parent->name_bn,
                'slug' => $this->parent->slug,
            ] : null),
            'children' => $this->whenLoaded('children', fn () => $this->children->map(fn ($child) => [
                'id' => $child->id,
                'name' => $child->name,
                'name_bn' => $child->name_bn,
                'slug' => $child->slug,
            ])),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
