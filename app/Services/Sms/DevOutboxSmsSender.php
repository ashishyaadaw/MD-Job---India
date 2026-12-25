<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Storage;

/**
 * DEVELOPMENT ONLY. Appends messages to a private outbox file instead of
 * sending them, so OTPs can be read locally with `php artisan sms:outbox`.
 * Refuses to operate outside the local/testing environments.
 */
class DevOutboxSmsSender implements SmsSender
{
    public const PATH = 'dev-sms/outbox.log';

    public function available(): bool
    {
        return app()->environment(['local', 'testing']);
    }

    public function send(string $e164Phone, string $message): void
    {
        if (! $this->available()) {
            throw new SmsDeliveryException('The dev_outbox SMS driver is disabled outside local/testing.');
        }
        Storage::disk('local')->append(self::PATH, sprintf('[%s] to %s: %s', now()->toIso8601String(), $e164Phone, $message));
    }
}
