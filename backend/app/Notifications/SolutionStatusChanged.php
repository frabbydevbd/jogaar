<?php

namespace App\Notifications;

use App\Models\Solution;
use App\Notifications\Concerns\BilingualMail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Fired by SolutionService whenever the caller's own Solution reaches one
 * of the four tracked statuses (pending_review/published/rejected/
 * archived) — mirrors ProblemStatusChanged exactly, see its own doc
 * comment and docs/NOTIFICATIONS_DESIGN.md.
 */
class SolutionStatusChanged extends Notification
{
    use BilingualMail;

    public function __construct(protected Solution $solution) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // E-mail for received / published / rejected — not for archive.
        $mail = in_array($this->solution->status, [Solution::STATUS_PENDING_REVIEW, Solution::STATUS_PUBLISHED, Solution::STATUS_REJECTED], true);

        return $mail ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $titleBn = $this->titleBn($this->solution->title_bn, $this->solution->title);
        $title = (string) $this->solution->title;

        return match ($this->solution->status) {
            Solution::STATUS_PENDING_REVIEW => $this->bilingualMail(
                $notifiable,
                'আমরা আপনার সমাধানটি পেয়েছি',
                'We received your solution',
                ["ধন্যবাদ! “{$titleBn}” আমাদের কাছে পৌঁছেছে। আমাদের টিম পর্যালোচনা করে এটি প্রকাশ করবে।", 'প্রকাশিত হলে যিনি সমস্যাটি জমা দিয়েছিলেন, তিনিসহ সবাই দেখতে পাবেন, আর আমরা আপনাকে email-এ জানাব।'],
                ["Thank you! “{$title}” has reached us. Our team will review it and publish it.", "Once it's published, the person who submitted the problem — and everyone else — can see it, and we'll e-mail you."],
                'আপনার সমাধান দেখুন', 'View your solution',
                '/account/solutions/'.$this->solution->id,
            ),
            Solution::STATUS_PUBLISHED => $this->bilingualMail(
                $notifiable,
                'আপনার সমাধানটি প্রকাশিত হয়েছে',
                'Your solution is now live',
                ["“{$titleBn}” এখন সবাই দেখতে পাচ্ছে। যিনি সমস্যাটি জমা দিয়েছিলেন, তাকেও আমরা জানিয়েছি।", 'মানুষ “আগ্রহী”, “ব্যবহার করব” বা “টাকা দেব” জানালে তা আপনার সমাধানের পাতায় দেখা যাবে।'],
                ["“{$title}” is now public. We've let the person who submitted the problem know too.", 'When people mark it “interested”, “would use” or “would pay”, it shows on your solution page.'],
                'সমাধানটি দেখুন', 'View your solution',
                '/solutions/'.$this->solution->slug,
            ),
            default => $this->bilingualMail(
                $notifiable,
                'আপনার সমাধানটি প্রকাশ করা যায়নি',
                "Your solution wasn't published",
                ["“{$titleBn}” এবার প্রকাশ করা যায়নি।", 'বিবরণ আরও স্পষ্ট করে বা ওয়েবসাইট/ডেমো লিংক যোগ করে আবার জমা দিতে পারেন।'],
                ["“{$title}” couldn't be published this time.", 'You can make the description clearer or add a website/demo link and submit it again.'],
                'বিস্তারিত দেখুন', 'See details',
                '/account/solutions/'.$this->solution->id,
            ),
        };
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
