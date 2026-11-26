<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * BulkSMSBD (bulksmsbd.net) HTTP API. Needs SMS_BULKSMSBD_API_KEY and an
 * approved SMS_SENDER_ID. Their API takes numbers as 8801XXXXXXXXX and
 * answers `response_code: 202` on success. Check the provider's current
 * docs before go-live — field names are theirs, not ours.
 */
class BulkSmsBdSender implements SmsSender
{
    public function __construct(
        protected string $apiKey,
        protected string $senderId,
        protected string $url,
    ) {}

    public function send(string $to, string $message): void
    {
        $response = Http::asForm()->timeout(15)->post($this->url, [
            'api_key' => $this->apiKey,
            'senderid' => $this->senderId,
            'number' => ltrim($to, '+'),
            'message' => $message,
            'type' => 'text',
        ]);

        if (! $response->successful() || (int) $response->json('response_code') !== 202) {
            throw new RuntimeException('BulkSMSBD send failed: '.$response->status().' '.mb_substr((string) $response->body(), 0, 200));
        }
    }
}
