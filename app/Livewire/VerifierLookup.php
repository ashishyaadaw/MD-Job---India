<?php

namespace App\Livewire;

use App\Models\VerificationRecord;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Exact-reference lookup against admin-maintained verification records.
 * Rate-limited per user/IP; only published records and public fields are shown.
 */
class VerifierLookup extends Component
{
    public string $reference = '';

    public ?array $result = null;

    public bool $searched = false;

    /** @var list<string> Demo references offered as one-tap samples. */
    public array $samples = [];

    public function check(): void
    {
        $this->validate(['reference' => ['required', 'string', 'min:3', 'max:120']]);

        $key = 'verifier:'.(auth()->id() ?: request()->ip());
        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->addError('reference', __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }
        RateLimiter::hit($key, 60);

        $record = VerificationRecord::published()
            ->where('reference_normalized', VerificationRecord::normalize($this->reference))
            ->first();

        $this->searched = true;
        $this->result = $record ? [
            'reference' => $record->reference,
            'kind' => $record->kind,
            'name' => (string) $record->subject_name,
            'status' => $record->effectiveStatus(),
            'note' => (string) $record->public_note,
            'issued' => $record->issued_on ? fmt_date($record->issued_on) : '—',
            'valid' => $record->valid_until ? fmt_date($record->valid_until) : '—',
            'source' => $record->source,
            'checked' => $record->last_checked_at ? fmt_date($record->last_checked_at) : null,
            'demo' => $record->is_demo,
        ] : null;
    }

    public function useSample(string $reference): void
    {
        $this->reference = mb_substr($reference, 0, 120);
        $this->result = null;
        $this->searched = false;
    }

    public function render()
    {
        return view('livewire.verifier-lookup');
    }
}
