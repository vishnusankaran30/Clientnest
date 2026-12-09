<?php

namespace App\Support;

/** Turns a typed phone number into E.164 (+91XXXXXXXXXX). Indian numbers are assumed. */
class PhoneNumber
{
    public static function e164(?string $phone): ?string
    {
        $phone = trim((string) $phone);
        $digits = (string) preg_replace('/\D/', '', $phone);

        // Already international: "+..." or "00...".
        if (str_starts_with($phone, '+') || str_starts_with($digits, '00')) {
            $digits = ltrim($digits, '0');

            return strlen($digits) >= 8 && strlen($digits) <= 15 ? '+'.$digits : null;
        }

        $digits = ltrim($digits, '0');

        return match (true) {
            strlen($digits) === 10 => '+91'.$digits,
            strlen($digits) === 12 && str_starts_with($digits, '91') => '+'.$digits,
            default => null,
        };
    }
}
