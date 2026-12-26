<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Remembers, in the session only, that this session proved the account's
 * phone with a one-time code. Shortly after an OTP sign-in a user may set a
 * new password without typing the old one: that is the "forgot password"
 * route for phone accounts (and staff), and the proof is as strong as the
 * sign-in itself. Password sign-ins clear it.
 */
final class OtpProof
{
    private const KEY = 'auth_otp_verified_at';

    private const TTL_SECONDS = 900;

    public static function record(Request $request, string $method): void
    {
        if ($method === 'otp') {
            $request->session()->put(self::KEY, time());
        } else {
            $request->session()->forget(self::KEY);
        }
    }

    public static function isRecent(Request $request): bool
    {
        $at = (int) $request->session()->get(self::KEY, 0);

        return $at > 0 && time() - $at <= self::TTL_SECONDS;
    }

    public static function consume(Request $request): void
    {
        $request->session()->forget(self::KEY);
    }

    public static function minutes(): int
    {
        return intdiv(self::TTL_SECONDS, 60);
    }
}
