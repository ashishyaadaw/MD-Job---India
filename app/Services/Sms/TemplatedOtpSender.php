<?php

namespace App\Services\Sms;

/**
 * A provider that sends OTPs through a pre-approved (DLT) template: the
 * provider renders the registered text, and only the variable values are sent.
 */
interface TemplatedOtpSender
{
    /** @throws SmsDeliveryException */
    public function sendOtp(string $e164Phone, string $code): void;
}
