<?php

namespace App\Services;

/**
 * Normalises phone input to E.164. Ten-digit Indian mobiles (starting 6–9)
 * get the default country code; anything else must already carry a +CC prefix.
 */
class PhoneNumber
{
    public static function normalize(?string $input): ?string
    {
        $raw = trim((string) $input);
        if ($raw === '') {
            return null;
        }
        $hasPlus = str_starts_with($raw, '+');
        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === null || $digits === '') {
            return null;
        }

        $cc = (string) config('mdjob.auth.default_country_code', '91');

        if (! $hasPlus) {
            if (str_starts_with($digits, '00')) {
                $digits = substr($digits, 2);
            } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
                $digits = $cc.substr($digits, 1);
            } elseif (strlen($digits) === 10) {
                $digits = $cc.$digits;
            }
        }

        if (strlen($digits) < 10 || strlen($digits) > 15) {
            return null;
        }
        // Indian mobile numbers: +91 followed by 10 digits starting 6–9.
        if (str_starts_with($digits, '91') && ! preg_match('/^91[6-9]\d{9}$/', $digits)) {
            return null;
        }

        return '+'.$digits;
    }
}
