<x-layouts.admin title="Verification submission">
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-2 rounded-2xl border surface p-4 text-[13px] lg:col-span-2">
            <p class="text-[16px] font-bold">{{ $profile->organization_name->get('en') }} <span class="muted">/ {{ $profile->organization_name->get('hi') }}</span></p>
            <p>Account holder: {{ $profile->user?->name }} · Contact: {{ $profile->contact_person ?: '—' }}, {{ $profile->contact_phone ?: '—' }}, {{ $profile->contact_email ?: '—' }}</p>
            <p>Address: {{ $profile->address ?: '—' }}, {{ $profile->city }} {{ $profile->state }} · Website: {{ $profile->website ?: '—' }}</p>
            <p>Self-declared licence: <b>{{ $submission->licence_number ?: '—' }}</b> · Registration: <b>{{ $submission->registration_number ?: '—' }}</b></p>
            @if ($submission->notes)<p>Notes: {{ $submission->notes }}</p>@endif
            @if ($agencyMatch)
                <x-alert tone="brand" icon="info">Register match: <b>{{ $agencyMatch->name->get('en') }}</b> ({{ $agencyMatch->licence_number }}, status {{ $agencyMatch->status }}). A matching number is only a hint — confirm the documents belong to this organisation.</x-alert>
            @elseif ($submission->licence_number)
                <x-alert>No agency in the register has this licence number.</x-alert>
            @endif
            @if ($submission->document_path)
                <x-button variant="outline" :href="route('admin.employers.document', $submission)"><x-icon name="download" :size="15" /> Download document ({{ $submission->document_mime }}, {{ number_format(($submission->document_size ?? 0) / 1024) }} KB)</x-button>
            @endif
            <p class="muted">Status: {{ $submission->status }} @if ($submission->reviewer) — by {{ $submission->reviewer->name }} {{ fmt_datetime($submission->reviewed_at) }}: {{ $submission->review_note }}@endif</p>
        </div>
        @if ($submission->status === 'pending')
            <form method="POST" action="{{ route('admin.employers.decide', $submission) }}" class="space-y-3 rounded-2xl border surface p-4 text-[13px]">
                @csrf
                <p class="font-semibold">Decision</p>
                <label class="flex items-center gap-2"><input type="radio" name="decision" value="approve" required> Approve — mark verified</label>
                <label class="flex items-center gap-2"><input type="radio" name="decision" value="reject"> Reject</label>
                <x-field label="Confirmed licence number (only if checked against the official register)" name="verified_licence_number"><input name="verified_licence_number" maxlength="80" class="input"></x-field>
                <x-field label="Note (required to reject; shown to the employer)" name="note"><textarea name="note" rows="3" maxlength="1000" class="input"></textarea></x-field>
                <x-button type="submit">Record decision</x-button>
            </form>
        @endif
    </div>
</x-layouts.admin>
