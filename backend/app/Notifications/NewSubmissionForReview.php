<?php

namespace App\Notifications;

use App\Models\Problem;
use App\Models\Solution;
use App\Models\User;
use App\Notifications\Concerns\BilingualMail;
use App\Notifications\Contracts\OperationalNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * To every active admin: a problem or solution is waiting for review — so
 * reviews happen quickly and the submitter hears back sooner. E-mail only
 * (the admin panel has no notification inbox). See
 * docs/NOTIFICATIONS_DESIGN.md.
 */
class NewSubmissionForReview extends Notification implements OperationalNotification
{
    use BilingualMail;

    public function __construct(protected Problem|Solution $item) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isProblem = $this->item instanceof Problem;
        $title = (string) ($this->item->title ?: '—');
        $path = ($isProblem ? '/problems/' : '/solutions/').$this->item->id;
        $adminUrl = config('app.admin_url');

        $mail = (new MailMessage)
            ->subject(($isProblem ? 'নতুন সমস্যা পর্যালোচনার অপেক্ষায়' : 'নতুন সমাধান পর্যালোচনার অপেক্ষায়').' · '.($isProblem ? 'New problem to review' : 'New solution to review'))
            ->greeting($isProblem ? 'New problem to review' : 'New solution to review')
            ->line("“{$title}”")
            ->line($isProblem
                ? 'A user just submitted this problem. The sooner it is reviewed, the sooner they hear back.'
                : 'A builder just submitted this solution for review.');

        if ($adminUrl) {
            $mail->action('Review in admin', $adminUrl.$path);
        }

        return $mail->salutation('Jogaar Bangladesh');
    }

    /**
     * Every active admin with an e-mail address.
     *
     * @return Collection<int, User>
     */
    public static function recipients(): Collection
    {
        return User::query()
            ->whereIn('role', User::ADMIN_ROLES)
            ->where('status', User::STATUS_ACTIVE)
            ->whereNotNull('email')
            ->get();
    }
}
