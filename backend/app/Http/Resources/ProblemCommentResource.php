<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One shape for both public and admin use — identity is public for every
 * viewer per docs/COMMENT_DOMAIN_DESIGN.md §8's confirmed decision, so
 * there is no separate anonymous variant to branch on (unlike
 * SolutionFeedbackResource's public/owner split). `status` is included
 * here too — admin's listAdmin() includes hidden comments and the admin
 * panel needs to show which ones are hidden; the public listPublic()
 * never hands this resource a hidden comment in the first place (visible-
 * only at the query level), so its presence here is harmless either way.
 */
class ProblemCommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'parent_id' => $this->parent_id,
            'status' => $this->status,
            'replies' => self::collection($this->whenLoaded('replies')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
