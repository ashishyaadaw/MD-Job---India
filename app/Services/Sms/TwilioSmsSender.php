<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Twilio Programmable Messaging adapter (REST API). */
class TwilioSmsSender implements SmsSender
{
    public function __construct(
        private readonly ?string $sid,
        private readonly ?string $token,
        private readonly ?string $from,
    ) {}

    public function available(): bool
    {
        return (bool) ($this->sid && $this->token && $this->from);
    }

    public function send(string $e164Phone, string $message): void
    {
        if (! $this->available()) {
            throw new SmsDeliveryException('Twilio credentials are not configured.');
        }
        try {
            $response = Http::asForm()
                ->withBasicAuth($this->sid, $this->token)
                ->timeout(10)
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->sid}/Messages.json", [
                    'To' => $e164Phone,
                    'From' => $this->from,
                    'Body' => $message,
                ]);
        } catch (Throwable $e) {
            Log::warning('sms.delivery_failed', ['provider' => 'twilio', 'error' => class_basename($e)]);
            throw new SmsDeliveryException('SMS provider request failed.', previous: $e);
        }
        if (! $response->successful()) {
            // Never log the message body: it contains the OTP.
            Log::warning('sms.delivery_failed', ['provider' => 'twilio', 'status' => $response->status()]);
            throw new SmsDeliveryException('SMS provider rejected the message.');
        }
    }
}
