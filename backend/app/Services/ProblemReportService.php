<?php

namespace App\Services;

use App\Models\Problem;
use App\Models\ProblemReport;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * See docs/PROBLEM_DOMAIN_DESIGN.md §2.4 — an internal moderation queue,
 * independent of the reported problem's own lifecycle status.
 */
class ProblemReportService
{
    protected const PER_PAGE = 20;

    protected const MAX_PER_PAGE = 100;

    public function create(Problem $problem, User $user, array $data): ProblemReport
    {
        if (ProblemReport::where('problem_id', $problem->id)->where('user_id', $user->id)->exists()) {
            throw ValidationException::withMessages([
                'problem_id' => ['You have already reported this problem.'],
            ]);
        }

        return ProblemReport::create([
            'problem_id' => $problem->id,
            'user_id' => $user->id,
            'reason' => $data['reason'],
            'note' => $data['note'] ?? null,
            'status' => ProblemReport::STATUS_OPEN,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listAdmin(array $filters = []): LengthAwarePaginator
    {
        $query = ProblemReport::query()->with(['problem:id,title,slug,status', 'user:id,name,email,phone']);

        if (in_array($filters['status'] ?? null, ProblemReport::STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        $perPage = (int) ($filters['per_page'] ?? self::PER_PAGE);
        $perPage = min(max($perPage, 1), self::MAX_PER_PAGE);

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function findAdminById(int $id): ?ProblemReport
    {
        return ProblemReport::query()
            ->with(['problem:id,title,slug,status', 'user:id,name,email,phone', 'resolver:id,name'])
            ->find($id);
    }

    public function updateStatus(ProblemReport $report, string $status, User $admin): ProblemReport
    {
        $update = ['status' => $status];

        if ($status !== ProblemReport::STATUS_OPEN) {
            $update['resolved_by'] = $admin->id;
            $update['resolved_at'] = now();
        }

        $report->update($update);

        return $report->fresh();
    }
}
