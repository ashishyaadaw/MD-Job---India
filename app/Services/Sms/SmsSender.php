<?php

namespace App\Services\Sms;

interface SmsSender
{
    /** Whether this driver can deliver messages in the current environment. */
    public function available(): bool;

    /** @throws SmsDeliveryException */
    public function send(string $e164Phone, string $message): void;
}
