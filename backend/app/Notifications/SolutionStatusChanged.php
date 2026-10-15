<?php

namespace App\Notifications;

use App\Models\Solution;
use Illuminate\Notifications\Notification;

/**
 * Fired by SolutionService whenever the caller's own Solution reaches one
 * of the four tracked statuses (pending_review/published/rejected/
 * archived) — mirrors ProblemStatusChanged exactly, see its own doc
 * comment and docs/NOTIFICATIONS_DESIGN.md.
 */
class SolutionStatusChanged extends Notification
{
    public function __construct(protected Solution $solution) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => 'solution_status_changed',
            'status' => $this->solution->status,
            'solution_id' => $this->solution->id,
            'solution_slug' => $this->solution->slug,
            'solution_title' => $this->solution->title,
            'solution_title_bn' => $this->solution->title_bn,
        ];
    }
}
