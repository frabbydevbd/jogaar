<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Development driver: writes the SMS to the application log instead of
 * sending it, so phone sign-in can be tried locally without a provider.
 * Only ever counts as "configured" outside production (SmsManager).
 */
class LogSmsSender implements SmsSender
{
    public function send(string $to, string $message): void
    {
        Log::info("[sms:log] to {$to}: {$message}");
    }
}
