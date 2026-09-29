<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Admin-only — the review screen's "AI suggested" panel
 * (docs/ADMIN_MODULES.md §3). `input_payload` is intentionally omitted:
 * it's admin-only-in-principle per docs/AI_ARCHITECTURE.md §8, but the
 * raw submission it contains is already visible via AdminProblemResource,
 * so there's nothing this adds beyond noise.
 */
class AiJobResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'request_type' => $this->request_type,
            'status' => $this->status,
            'output_payload' => $this->output_payload,
            'error_message' => $this->error_message,
            'processing_time_ms' => $this->processing_time_ms,
            'created_at' => $this->created_at,
        ];
    }
}
