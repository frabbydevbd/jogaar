<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class UserResource extends JsonResource
{
    /**
     * Explicit allow-list — never passes through password or remember_token.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            // True when this phone was proven by an SMS code (can sign in with it).
            'phone_verified' => $this->phone_verified_at !== null,
            // Computed from the stored relative path, same pattern as
            // ProblemEvidenceResource's file_url — never a bare path or a
            // baked-in host, always Storage::url() at request time.
            'avatar_url' => $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null,
            'role' => $this->role,
            'email_notifications' => (bool) ($this->email_notifications ?? true),
            'created_at' => $this->created_at,
        ];
    }
}
