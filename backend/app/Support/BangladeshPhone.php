<?php

namespace App\Support;

/**
 * Bangladeshi mobile numbers in every common written form — 01712345678,
 * 01712-345678, +8801712345678, 8801712345678 — normalised to E.164
 * (+8801712345678). Only real mobile prefixes (013–019) are accepted.
 */
class BangladeshPhone
{
    public static function normalize(?string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $input);

        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        }

        return preg_match('/^01[3-9]\d{8}$/', $digits) ? '+88'.$digits : null;
    }
}
