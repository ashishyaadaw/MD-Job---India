<?php

namespace App\Services;

use App\Services\Sms\SmsSender;

/**
 * Single source of truth for which sign-in methods actually work right now.
 * A method that is enabled but has no delivery provider is reported as
 * unavailable (fail closed) instead of pretending a code or email was sent.
 */
class AuthMethods
{
    public function __construct(private readonly SmsSender $sms) {}

    public function phoneOtp(): bool
    {
        return (bool) config('mdjob.auth.phone_otp') && $this->sms->available();
    }

    /** Email sign-up/sign-in needs a real mail transport (verification + reset emails). */
    public function emailPassword(): bool
    {
        return (bool) config('mdjob.auth.email_password') && $this->mailConfigured();
    }

    /**
     * Password sign-in with a mobile number or an email. Phone accounts get a
     * password only after proving the number by OTP (then setting one in
     * account settings), so this needs either method to be available.
     */
    public function passwordLogin(): bool
    {
        return $this->emailPassword() || $this->phoneOtp();
    }

    public function passwordReset(): bool
    {
        return $this->emailPassword();
    }

    public function mailConfigured(): bool
    {
        if (app()->environment(['local', 'testing'])) {
            return true;
        }

        return ! in_array(config('mail.default'), ['log', 'array', null], true);
    }

    public function any(): bool
    {
        return $this->phoneOtp() || $this->emailPassword();
    }
}
