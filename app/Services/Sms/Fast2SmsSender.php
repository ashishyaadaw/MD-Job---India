<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Fast2SMS "DLT" route (India only). The SMS text is the DLT template
 * registered against SMS_MESSAGE_ID, e.g.
 *
 *   Your verification code is {#VAR#}. Do not share this code with anyone.
 *
 *   {#VAR#} -ONE ADVERTISERS
 *
 * Variables are sent pipe-separated: the OTP fills the first {#VAR#} and
 * SMS_OTP_VAR2 fills the second. The API key goes in a header, never the URL,
 * and neither the key nor the code is ever logged.
 */
class Fast2SmsSender implements SmsSender, TemplatedOtpSender
{
    public function __construct(
        private readonly ?string $url,
        private readonly ?string $apiKey,
        private readonly ?string $senderId,
        private readonly ?string $messageId,
        private readonly string $secondVar = '',
    ) {}

    public function available(): bool
    {
        return (bool) ($this->url && $this->apiKey && $this->senderId && $this->messageId);
    }

    public function sendOtp(string $e164Phone, string $code): void
    {
        $this->dispatch($e164Phone, [$code, $this->secondVar]);
    }

    /** Free text is not allowed on the DLT route; only the OTP template can be sent. */
    public function send(string $e164Phone, string $message): void
    {
        throw new SmsDeliveryException('Fast2SMS DLT route only supports the registered OTP template.');
    }

    /** @param list<string> $variables */
    private function dispatch(string $e164Phone, array $variables): void
    {
        if (! $this->available()) {
            throw new SmsDeliveryException('Fast2SMS is not configured.');
        }
        // Fast2SMS delivers to Indian numbers only, as 10 digits without +91.
        if (! preg_match('/^\+91([6-9]\d{9})$/', $e164Phone, $m)) {
            throw new SmsDeliveryException('Fast2SMS can only deliver to Indian mobile numbers.');
        }

        try {
            $response = Http::withHeaders(['authorization' => $this->apiKey])
                ->acceptJson()
                ->asForm()
                ->timeout(10)
                ->post($this->url, [
                    'route' => 'dlt',
                    'sender_id' => $this->senderId,
                    'message' => $this->messageId,
                    'variables_values' => implode('|', array_map(fn ($v) => str_replace('|', ' ', $v), $variables)),
                    'flash' => 0,
                    'numbers' => $m[1],
                ]);
        } catch (Throwable $e) {
            Log::warning('sms.delivery_failed', ['provider' => 'fast2sms', 'error' => class_basename($e)]);
            throw new SmsDeliveryException('SMS provider request failed.', previous: $e);
        }

        // Fast2SMS can answer HTTP 200 with {"return": false} for rejected requests.
        if (! $response->successful() || $response->json('return') !== true) {
            Log::warning('sms.delivery_failed', [
                'provider' => 'fast2sms',
                'status' => $response->status(),
                'provider_message' => mb_substr((string) json_encode($response->json('message')), 0, 200),
            ]);
            throw new SmsDeliveryException('SMS provider rejected the message.');
        }
        Log::info('sms.sent', ['provider' => 'fast2sms', 'request_id' => $response->json('request_id')]);
    }
}
