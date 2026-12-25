<?php

namespace Tests\Support;

use App\Services\Sms\SmsSender;

/** Captures outgoing SMS in memory so tests can read the one-time code. */
class FakeSms implements SmsSender
{
    /** @var list<array{to:string, message:string}> */
    public array $sent = [];

    public bool $enabled = true;

    public function available(): bool
    {
        return $this->enabled;
    }

    public function send(string $e164Phone, string $message): void
    {
        $this->sent[] = ['to' => $e164Phone, 'message' => $message];
    }

    public function lastCode(): ?string
    {
        $last = end($this->sent);

        return $last && preg_match('/\b(\d{6})\b/', $last['message'], $m) ? $m[1] : null;
    }
}
