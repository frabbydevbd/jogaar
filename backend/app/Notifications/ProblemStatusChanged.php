<?php

namespace App\Notifications;

use App\Models\Problem;
use App\Notifications\Concerns\BilingualMail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Fired by ProblemService whenever the caller's own Problem reaches one of
 * the four tracked statuses (pending_review/published/rejected/archived) —
 * see docs/NOTIFICATIONS_DESIGN.md. Not queued (`ShouldQueue` omitted) —
 * this project has no queued jobs and no queue worker, so a synchronous
 * `database`-only notification is
 * the simplest correct choice, not a scalability shortcut taken for free.
 *
 * Stores stable, structured keys — never pre-rendered English/Bangla text
 * — so the frontend's own i18n renders the message, matching this
 * project's established "backend returns raw data, frontend renders
 * labels via t()" convention (e.g. `solutions.statuses.*`).
 */
class ProblemStatusChanged extends Notification
{
    use BilingualMail;

    public function __construct(protected Problem $problem) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // E-mail at every step the submitter cares about: received
        // (pending_review — a confirmation plus what happens next),
        // published, rejected. Not for archive.
        $mail = in_array($this->problem->status, [Problem::STATUS_PENDING_REVIEW, Problem::STATUS_PUBLISHED, Problem::STATUS_REJECTED], true);

        return $mail ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $titleBn = $this->titleBn($this->problem->title_bn, $this->problem->title);
        $title = (string) $this->problem->title;

        if ($this->problem->status === Problem::STATUS_PENDING_REVIEW) {
            return $this->bilingualMail(
                $notifiable,
                'আমরা আপনার সমস্যাটি পেয়েছি',
                'We received your problem',
                [
                    "ধন্যবাদ! “{$titleBn}” আমাদের কাছে পৌঁছেছে। আমাদের টিম পর্যালোচনা করে এটি প্রকাশ করবে।",
                    'এরপর কী হবে: প্রকাশের পর যাদের একই সমস্যা, তারা “আমারও আছে” বলে জানাবেন; যত বেশি মানুষ জানাবেন, নির্মাতারা তত আগ্রহী হবেন সমাধান বানাতে।',
                    'প্রকাশিত হলে, কেউ সমাধান বানানো শুরু করলে, আর সমাধান এলে — প্রতিবার আমরা আপনাকে email-এ জানাব।',
                ],
                [
                    "Thank you! “{$title}” has reached us. Our team will review it and publish it.",
                    'What happens next: once it is public, people with the same problem can say “me too”; the more people do, the more likely a builder takes it on.',
                    "We'll e-mail you when it's published, when someone starts building a solution, and when a solution is published.",
                ],
                'আপনার সমস্যা দেখুন', 'View your problem',
                '/account/problems/'.$this->problem->id,
            );
        }

        if ($this->problem->status === Problem::STATUS_PUBLISHED) {
            return $this->bilingualMail(
                $notifiable,
                'আপনার সমস্যাটি প্রকাশিত হয়েছে',
                'Your problem is now live',
                ["“{$titleBn}” এখন সবাই দেখতে পাচ্ছে। যাদের একই সমস্যা, তারা যাচাই করতে পারবেন, আর নির্মাতারা সমাধান বানানো শুরু করতে পারবেন।", 'কেউ সমাধান বানানো শুরু করলে বা সমাধান প্রকাশ করলে আমরা আপনাকে জানাব।'],
                ["“{$title}” is now public. People who face the same problem can validate it, and builders can start working on a solution.", "We'll let you know when someone starts building a solution or publishes one."],
                'সমস্যাটি দেখুন', 'View your problem',
                '/problems/'.$this->problem->slug,
            );
        }

        $reason = $this->problem->rejection_reason;

        return $this->bilingualMail(
            $notifiable,
            'আপনার সমস্যাটি প্রকাশ করা যায়নি',
            "Your problem wasn't published",
            array_filter(["“{$titleBn}” এবার প্রকাশ করা যায়নি।", $reason ? "কারণ: {$reason}" : null, 'আপনি নতুন করে আরও বিস্তারিত লিখে আবার জমা দিতে পারেন।']),
            array_filter(["“{$title}” couldn't be published this time.", $reason ? "Reason: {$reason}" : null, 'You can submit it again with more detail.']),
            'বিস্তারিত দেখুন', 'See details',
            '/account/problems/'.$this->problem->id,
        );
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
