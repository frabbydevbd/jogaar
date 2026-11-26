<?php

namespace App\Notifications;

use App\Models\Problem;
use App\Models\Solution;
use App\Notifications\Concerns\BilingualMail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To a problem's owner: a solution to their problem was just published —
 * the payoff of submitting it. Links to the solution. See
 * docs/NOTIFICATIONS_DESIGN.md.
 */
class SolutionPublishedForProblem extends Notification
{
    use BilingualMail;

    public function __construct(protected Solution $solution, protected Problem $problem) {}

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
            'event' => 'solution_for_problem',
            'status' => 'published',
            'problem_id' => $this->problem->id,
            'problem_slug' => $this->problem->slug,
            'problem_title' => $this->problem->title,
            'problem_title_bn' => $this->problem->title_bn,
            'solution_id' => $this->solution->id,
            'solution_slug' => $this->solution->slug,
            'solution_title' => $this->solution->title,
            'solution_title_bn' => $this->solution->title_bn,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $problemBn = $this->titleBn($this->problem->title_bn, $this->problem->title);
        $solutionBn = $this->titleBn($this->solution->title_bn, $this->solution->title);

        return $this->bilingualMail(
            $notifiable,
            'আপনার সমস্যার একটি সমাধান প্রকাশিত হয়েছে',
            'A solution to your problem was published',
            ["আপনার জমা দেওয়া “{$problemBn}” সমস্যার জন্য একটি সমাধান এসেছে: “{$solutionBn}”।", 'দেখে জানান এটি আপনার কাজে লাগে কি না — আপনার মতামত নির্মাতাকে আরও ভালো করতে সাহায্য করবে।'],
            ["A solution to “{$this->problem->title}”, the problem you submitted, is now live: “{$this->solution->title}”.", 'Take a look and tell the builder whether it works for you.'],
            'সমাধানটি দেখুন', 'View the solution',
            '/solutions/'.$this->solution->slug,
        );
    }
}
