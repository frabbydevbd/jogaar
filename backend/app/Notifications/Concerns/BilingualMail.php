<?php

namespace App\Notifications\Concerns;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

/**
 * Users have no stored language preference, so notification e-mails are
 * bilingual: Bangla first, then English, one call-to-action button.
 */
trait BilingualMail
{
    /**
     * @param  array<int, string>  $bnLines
     * @param  array<int, string>  $enLines
     */
    protected function bilingualMail(object $notifiable, string $subjectBn, string $subjectEn, array $bnLines, array $enLines, string $actionBn, string $actionEn, string $path): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("{$subjectBn} · {$subjectEn}")
            ->greeting($subjectBn);

        foreach ($bnLines as $line) {
            $mail->line($line);
        }

        $mail->action("{$actionBn} · {$actionEn}", config('app.frontend_url').$path);

        $mail->line('—');

        foreach ($enLines as $line) {
            $mail->line($line);
        }

        // One-click opt-out (signed, no login needed) — see EmailPreferenceController.
        if ($notifiable instanceof User && $notifiable->exists) {
            $unsubscribe = URL::signedRoute('email.unsubscribe', ['user' => $notifiable->id]);
            $mail->line("এ ধরনের ইমেইল আর না চাইলে: [unsubscribe]({$unsubscribe}) · Don't want these e-mails? [Unsubscribe]({$unsubscribe})");
        }

        return $mail->salutation('জোগাড় বাংলাদেশ · Jogaar Bangladesh');
    }

    /** "Title" in Bangla when one exists, else the English title. */
    protected function titleBn(?string $titleBn, ?string $title): string
    {
        return (string) ($titleBn ?: $title);
    }
}
