<?php

namespace App\Services\Sms;

/** No provider configured: phone OTP is reported as unavailable. */
class NullSmsSender implements SmsSender
{
    public function available(): bool
    {
        return false;
    }

    public function send(string $e164Phone, string $message): void
    {
        throw new SmsDeliveryException('No SMS provider is configured.');
    }
}
