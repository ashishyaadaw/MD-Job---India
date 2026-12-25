<?php

namespace Tests\Feature;

use App\Livewire\VerifierLookup;
use App\Models\VerificationRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VerifierTest extends TestCase
{
    use RefreshDatabase;

    private function record(array $attrs = []): VerificationRecord
    {
        $r = new VerificationRecord(array_merge([
            'reference' => 'RA-IN/0257/UP/DOM/2021', 'kind' => 'agency', 'subject_name' => ['en' => 'Bharat Domestic Staffing'],
            'status' => 'verified', 'public_note' => ['en' => 'Registered agent'], 'valid_until' => now()->addYear()->toDateString(),
            'evidence_reference' => 'INTERNAL-CASE-4471 scanned register page', 'is_published' => true,
        ], $attrs));
        $r->save();

        return $r;
    }

    public function test_exact_lookup_shows_public_fields_only(): void
    {
        $this->record();
        Livewire::test(VerifierLookup::class)
            ->set('reference', ' ra-in/0257/up/dom/2021 ')->call('check')
            ->assertSee('Bharat Domestic Staffing')
            ->assertDontSee('INTERNAL-CASE-4471');
    }

    public function test_unpublished_and_partial_references_are_not_found(): void
    {
        $this->record(['is_published' => false]);
        Livewire::test(VerifierLookup::class)->set('reference', 'RA-IN/0257/UP/DOM/2021')->call('check')->assertSet('result', null)->assertDontSee('Bharat');
        $this->record(['reference' => 'B-1', 'is_published' => true]);
        Livewire::test(VerifierLookup::class)->set('reference', 'B-')->call('check')->assertSet('result', null);
    }

    public function test_verified_record_past_validity_is_reported_expired(): void
    {
        $r = $this->record(['valid_until' => now()->subDay()->toDateString()]);
        $this->assertSame('expired', $r->fresh()->effectiveStatus());
    }

    public function test_lookups_are_rate_limited(): void
    {
        $component = Livewire::test(VerifierLookup::class);
        for ($i = 0; $i < 25; $i++) {
            $component->set('reference', 'NOPE-'.$i)->call('check');
        }
        $component->assertHasErrors('reference');
    }
}
