<?php

namespace App\Notifications;

use App\Models\Problem;
use App\Notifications\Concerns\BilingualMail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To a problem's owner: someone committed to building a solution for it
 * ("I'm building this"). The builder isn't named — their commitment is
 * public on the problem page, which the link opens. See
 * docs/NOTIFICATIONS_DESIGN.md.
 */
class BuilderJoinedProblem extends Notification
{
    use BilingualMail;

    public function __construct(protected Problem $problem) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => 'builder_joined',
            'status' => 'new',
            'problem_id' => $this->problem->id,
            'problem_slug' => $this->problem->slug,
            'problem_title' => $this->problem->title,
            'problem_title_bn' => $this->problem->title_bn,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $titleBn = $this->titleBn($this->problem->title_bn, $this->problem->title);

        return $this->bilingualMail(
            $notifiable,
            'কেউ আপনার সমস্যার সমাধান বানাচ্ছেন',
            'Someone is building a solution to your problem',
            ["একজন নির্মাতা “{$titleBn}” সমস্যাটির সমাধান বানানো শুরু করেছেন।", 'সমাধান প্রকাশিত হলে আমরা আপনাকে আবার জানাব।'],
            ["A builder has started working on a solution to “{$this->problem->title}”.", "We'll let you know again when the solution is published."],
            'সমস্যাটি দেখুন', 'View your problem',
            '/problems/'.$this->problem->slug,
        );
    }
}
