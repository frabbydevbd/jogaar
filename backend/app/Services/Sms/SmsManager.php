<?php

namespace App\Services\Sms;

/**
 * Resolves the configured SMS driver (config/services.php `sms`) and says
 * whether phone sign-in can be offered at all. Nothing about phone
 * sign-in is shown to users until this returns a sender: no driver, or a
 * provider driver without its credentials, means "off".
 */
class SmsManager
{
    public function sender(): ?SmsSender
    {
        $config = config('services.sms');

        return match ($config['driver'] ?? null) {
            // The log driver never delivers anything — never "on" in production.
            'log' => app()->environment('production') ? null : new LogSmsSender,
            'bulksmsbd' => filled($config['bulksmsbd']['api_key'] ?? null) && filled($config['sender_id'] ?? null)
                ? new BulkSmsBdSender($config['bulksmsbd']['api_key'], $config['sender_id'], $config['bulksmsbd']['url'])
                : null,
            default => null,
        };
    }

    public function isConfigured(): bool
    {
        return $this->sender() !== null;
    }
}
