<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sends one plain-text email through the configured mailer, so SMTP
// settings can be checked without going through the password-reset flow
// (which hides every failure by design). See docs/DEPLOYMENT.md §5.
Artisan::command('mail:test {to}', function (string $to) {
    $mailer = config('mail.default');
    $this->line("Sending via [{$mailer}] from ".config('mail.from.address')." to {$to}...");

    try {
        Mail::raw('This is a test email from '.config('app.name').'. If you can read this, mail delivery works.', function ($message) use ($to) {
            $message->to($to)->subject(config('app.name').' — test email');
        });
    } catch (Throwable $e) {
        $this->error('Failed: '.$e->getMessage());

        return 1;
    }

    $this->info($mailer === 'log'
        ? 'Written to storage/logs/laravel.log (MAIL_MAILER=log — nothing was actually sent).'
        : 'Sent.');

    return 0;
})->purpose('Send a test email to check the mail configuration');
