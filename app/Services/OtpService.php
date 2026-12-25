<?php

namespace App\Services;

use App\Models\OtpChallenge;
use App\Services\Sms\SmsDeliveryException;
use App\Services\Sms\SmsSender;
use App\Services\Sms\TemplatedOtpSender;
use Illuminate\Support\Carbon;

/**
 * Issues and checks one-time passcodes. Codes are random, short-lived, stored
 * only as an HMAC, limited in attempts and resends, and never logged.
 */
class OtpService
{
    public function __construct(private readonly SmsSender $sms) {}

    /**
     * @return array{ok:bool, error?:string, retry_after?:int}
     */
    public function send(string $phone, ?string $ip): array
    {
        $cfg = config('mdjob.otp');
        $active = $this->activeChallenge($phone);

        if ($active) {
            $wait = $cfg['resend_cooldown_seconds'] - (int) $active->last_sent_at->diffInSeconds(now(), true);
            if ($wait > 0) {
                return ['ok' => false, 'error' => 'cooldown', 'retry_after' => $wait];
            }
            if ($active->send_count >= $cfg['max_sends_per_challenge']) {
                return ['ok' => false, 'error' => 'too_many_sends'];
            }
        }

        $code = $this->generateCode((int) $cfg['length']);
        $message = __('auth.otp_sms', ['code' => $code, 'minutes' => $cfg['ttl_minutes']]);

        try {
            if ($this->sms instanceof TemplatedOtpSender) {
                $this->sms->sendOtp($phone, $code);
            } else {
                $this->sms->send($phone, $message);
            }
        } catch (SmsDeliveryException) {
            return ['ok' => false, 'error' => 'delivery_failed'];
        }

        if ($active) {
            $active->forceFill([
                'code_hash' => $this->hash($phone, $code),
                'attempts' => 0,
                'send_count' => $active->send_count + 1,
                'expires_at' => now()->addMinutes($cfg['ttl_minutes']),
                'last_sent_at' => now(),
                'ip_address' => $ip,
            ])->save();
        } else {
            OtpChallenge::create([
                'phone' => $phone,
                'purpose' => 'login',
                'code_hash' => $this->hash($phone, $code),
                'expires_at' => now()->addMinutes($cfg['ttl_minutes']),
                'last_sent_at' => now(),
                'ip_address' => $ip,
            ]);
        }

        return ['ok' => true];
    }

    /**
     * @return array{ok:bool, error?:string}
     */
    public function verify(string $phone, string $code): array
    {
        $challenge = $this->activeChallenge($phone);
        if (! $challenge) {
            return ['ok' => false, 'error' => 'expired'];
        }
        if ($challenge->attempts >= config('mdjob.otp.max_attempts')) {
            return ['ok' => false, 'error' => 'locked'];
        }

        $challenge->increment('attempts');

        if (! hash_equals($challenge->code_hash, $this->hash($phone, trim($code)))) {
            return ['ok' => false, 'error' => $challenge->attempts >= config('mdjob.otp.max_attempts') ? 'locked' : 'invalid'];
        }

        $challenge->forceFill(['consumed_at' => now()])->save();

        return ['ok' => true];
    }

    public function cooldownRemaining(string $phone): int
    {
        $active = $this->activeChallenge($phone);
        if (! $active) {
            return 0;
        }

        return max(0, config('mdjob.otp.resend_cooldown_seconds') - (int) $active->last_sent_at->diffInSeconds(now(), true));
    }

    private function activeChallenge(string $phone): ?OtpChallenge
    {
        return OtpChallenge::query()
            ->where('phone', $phone)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', Carbon::now())
            ->latest('id')
            ->first();
    }

    private function generateCode(int $length): string
    {
        return str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);
    }

    private function hash(string $phone, string $code): string
    {
        return hash_hmac('sha256', $phone.'|'.$code, (string) config('app.key'));
    }
}
