<?php

namespace App\Support;

use App\Notifications\Contracts\OperationalNotification;
use Illuminate\Notifications\Notification;
use Throwable;

/**
 * Sends a notification so that e-mail can never break the action that
 * triggered it. The in-app (database) notification is always stored; the
 * mail channel, if the notification uses one, is attempted separately and
 * a failure (SMTP down, bad credentials, …) is reported to the log instead
 * of bubbling up — an admin's "Publish" must not fail because a mail
 * server is unreachable. Sent synchronously: this project runs no queue
 * worker. See docs/NOTIFICATIONS_DESIGN.md.
 */
class SafeNotifier
{
    public static function send(object $notifiable, Notification $notification): void
    {
        $channels = $notification->via($notifiable);
        $others = array_values(array_diff($channels, ['mail']));

        if ($others !== []) {
            $notifiable->notifyNow($notification, $others);
        }

        // The user's own opt-out (profile toggle / unsubscribe link) — except
        // for operational mail such as admin review alerts.
        $optedOut = ($notifiable->email_notifications ?? true) === false && ! $notification instanceof OperationalNotification;

        if (in_array('mail', $channels, true) && filled($notifiable->email ?? null) && ! $optedOut) {
            try {
                $notifiable->notifyNow($notification, ['mail']);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
