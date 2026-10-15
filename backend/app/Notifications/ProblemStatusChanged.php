<?php

namespace App\Notifications;

use App\Models\Problem;
use Illuminate\Notifications\Notification;

/**
 * Fired by ProblemService whenever the caller's own Problem reaches one of
 * the four tracked statuses (pending_review/published/rejected/archived) —
 * see docs/NOTIFICATIONS_DESIGN.md. Not queued (`ShouldQueue` omitted) —
 * this project has no queue worker running yet (`ProcessProblemWithAi` is
 * the only queued job, dispatched to the `sync` driver in every
 * environment so far), so a synchronous `database`-only notification is
 * the simplest correct choice, not a scalability shortcut taken for free.
 *
 * Stores stable, structured keys — never pre-rendered English/Bangla text
 * — so the frontend's own i18n renders the message, matching this
 * project's established "backend returns raw data, frontend renders
 * labels via t()" convention (e.g. `solutions.statuses.*`).
 */
class ProblemStatusChanged extends Notification
{
    public function __construct(protected Problem $problem) {}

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
            'event' => 'problem_status_changed',
            'status' => $this->problem->status,
            'problem_id' => $this->problem->id,
            'problem_slug' => $this->problem->slug,
            'problem_title' => $this->problem->title,
            'problem_title_bn' => $this->problem->title_bn,
        ];
    }
}
