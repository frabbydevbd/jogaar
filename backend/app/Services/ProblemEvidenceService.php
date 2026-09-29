<?php

namespace App\Services;

use App\Models\Problem;
use App\Models\ProblemEvidence;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;

/**
 * See docs/PROBLEM_DOMAIN_DESIGN.md §2.3. No delete action — same
 * deactivate-instead-of-delete convention as Users/Categories/Industries/
 * Locations, here expressed as a visible/hidden status.
 */
class ProblemEvidenceService
{
    public function listForProblem(Problem $problem): Collection
    {
        return $problem->evidence()->with('user:id,name')->latest()->get();
    }

    public function create(Problem $problem, User $user, array $data): ProblemEvidence
    {
        $filePath = null;

        if (isset($data['file']) && $data['file'] instanceof UploadedFile) {
            $filePath = $data['file']->store('problem-evidence', 'public');
        }

        return $problem->evidence()->create([
            'user_id' => $user->id,
            'type' => $data['type'],
            'file_path' => $filePath,
            'url' => $data['url'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => ProblemEvidence::STATUS_VISIBLE,
        ]);
    }

    public function update(ProblemEvidence $evidence, array $data): ProblemEvidence
    {
        $evidence->update(array_intersect_key($data, array_flip(['type', 'url', 'description'])));

        return $evidence->fresh();
    }

    public function updateStatus(ProblemEvidence $evidence, string $status): ProblemEvidence
    {
        $evidence->update(['status' => $status]);

        return $evidence->fresh();
    }
}
