<?php

namespace App\Http\Controllers\Admin;

use App\Models\VerificationRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class VerificationRecordController extends ResourceController
{
    protected function model(): string
    {
        return VerificationRecord::class;
    }

    protected function routePrefix(): string
    {
        return 'admin.verification-records';
    }

    protected function title(): string
    {
        return 'Verifier records';
    }

    protected function searchable(): array
    {
        return ['reference', 'subject_name'];
    }

    protected function fields(?Model $record): array
    {
        return [
            'reference' => ['type' => 'text', 'label' => 'Reference (licence / employer / job / offer ID)', 'required' => true, 'max' => 120,
                'rules' => [function ($attr, $value, $fail) use ($record) {
                    $exists = VerificationRecord::where('reference_normalized', VerificationRecord::normalize($value))
                        ->when($record?->exists, fn ($q) => $q->whereKeyNot($record->id))->exists();
                    if ($exists) {
                        $fail('A record with this reference already exists.');
                    }
                }]],
            'kind' => ['type' => 'select', 'label' => 'Kind', 'required' => true, 'options' => ['employer' => 'Employer', 'agency' => 'Agency', 'job' => 'Job', 'offer' => 'Offer letter']],
            'subject_name' => ['type' => 'loc', 'label' => 'Subject name', 'required' => true, 'max' => 160],
            'status' => ['type' => 'select', 'label' => 'Status', 'required' => true, 'options' => ['verified' => 'Verified', 'expired' => 'Expired', 'flagged' => 'Flagged (do not trust)']],
            'public_note' => ['type' => 'loc', 'label' => 'Public note', 'max' => 500],
            'issued_on' => ['type' => 'date', 'label' => 'Issued on'],
            'valid_until' => ['type' => 'date', 'label' => 'Valid until (a verified record is shown as expired after this date)', 'rules' => ['after_or_equal:issued_on']],
            'source' => ['type' => 'text', 'label' => 'Public source (e.g. "eMigrate register, checked by staff")', 'max' => 255],
            'evidence_reference' => ['type' => 'textarea', 'label' => 'Internal evidence reference (never shown publicly, not logged)', 'max' => 2000, 'private' => true],
            'is_published' => ['type' => 'bool', 'label' => 'Published (visible in the public verifier)'],
        ];
    }

    protected function columns(): array
    {
        return [
            'Reference' => fn ($r) => e($r->reference).($r->is_demo ? ' <span class="text-violet-600">[sample]</span>' : ''),
            'Kind' => fn ($r) => e($r->kind),
            'Subject' => fn ($r) => e($r->subject_name->get('en')),
            'Status' => fn ($r) => e($r->effectiveStatus()),
            'Valid until' => fn ($r) => e($r->valid_until?->format('d M Y') ?? '—'),
            'Published' => fn ($r) => $r->is_published ? 'Yes' : 'No',
        ];
    }

    protected function beforeSave(Model $record, Request $request, bool $creating): void
    {
        if ($creating) {
            $record->created_by = $request->user()->id;
        }
        $record->updated_by = $request->user()->id;
        $record->last_checked_at ??= now();
    }
}
