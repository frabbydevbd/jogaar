<?php

namespace App\Services\Sms;

/**
 * One SMS provider. Add a provider by implementing this and registering a
 * driver name in SmsManager. `send()` throws on failure.
 */
interface SmsSender
{
    /** @param string $to E.164, e.g. +8801712345678 */
    public function send(string $to, string $message): void;
}
