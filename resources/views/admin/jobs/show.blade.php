<x-layouts.admin :title="'Listing '.$job->reference">
    <div class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-3 rounded-2xl border surface p-4 text-[13px] lg:col-span-2">
            <div class="flex flex-wrap items-center gap-2">
                <x-badge :tone="\App\Support\Tone::moderationStatus($job->status)">{{ $job->status }}</x-badge>
                @if ($job->is_demo)<x-badge tone="demo">sample</x-badge>@endif
                @if ($openReports)<x-badge tone="danger">{{ $openReports }} open report(s)</x-badge>@endif
                <span class="muted">Scopes: {{ implode(', ', $job->scopeKeys()) ?: '—' }}</span>
            </div>
            @foreach (['en' => 'English', 'hi' => 'Hindi'] as $lang => $label)
                <div class="rounded-xl border p-3" lang="{{ $lang }}">
                    <p class="muted text-[11px] font-bold uppercase">{{ $label }}</p>
                    <p class="text-[15px] font-bold">{{ $job->title->has($lang) ? $job->title->get($lang) : '—' }}</p>
                    <p class="mt-1 whitespace-pre-line">{{ $job->description->has($lang) ? $job->description->get($lang) : '—' }}</p>
                    <p class="muted mt-1">{{ $job->salary_label->has($lang) ? $job->salary_label->get($lang) : '' }} · {{ $job->city->has($lang) ? $job->city->get($lang) : '' }}</p>
                </div>
            @endforeach
            <dl class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                <div><dt class="muted text-[11px]">Employer</dt><dd>{{ $job->employerName()->get('en') }} ({{ $job->employer?->employerProfile?->verification_status }})</dd></div>
                <div><dt class="muted text-[11px]">Category / type</dt><dd>{{ $job->category?->name->get('en') }} / {{ $job->employment_type }}</dd></div>
                <div><dt class="muted text-[11px]">Country</dt><dd>{{ $job->country_code }}</dd></div>
                <div><dt class="muted text-[11px]">Apply mode</dt><dd>{{ $job->apply_mode }} {{ $job->centre?->name->get('en') }}</dd></div>
                <div><dt class="muted text-[11px]">Contact</dt><dd>{{ $job->contact_phone }} {{ $job->contact_email }}</dd></div>
                <div><dt class="muted text-[11px]">Vacancies / expires</dt><dd>{{ $job->vacancies }} / {{ $job->expires_at ? fmt_date($job->expires_at) : '—' }}</dd></div>
                <div class="col-span-full"><dt class="muted text-[11px]">Skills</dt><dd>{{ $job->skills->map(fn ($s) => $s->name->get('en'))->implode(', ') ?: '—' }}</dd></div>
            </dl>
            @if ($job->rejection_reason)<x-alert tone="danger">Rejection reason: {{ $job->rejection_reason }}</x-alert>@endif
            <div class="text-[12.5px]">
                <p class="font-semibold">Decisions</p>
                @forelse ($decisions as $d)<p>{{ fmt_datetime($d->created_at) }} — <b>{{ $d->decision }}</b> by {{ $d->moderator?->name }} {{ $d->reason ? ': '.$d->reason : '' }}</p>@empty<p class="muted">None.</p>@endforelse
            </div>
        </div>
        <div class="space-y-3">
            @if (in_array($job->status, ['pending', 'rejected']))
                <form method="POST" action="{{ route('admin.jobs.approve', $job) }}" class="space-y-2 rounded-2xl border surface p-4">
                    @csrf
                    <p class="font-semibold">Approve</p>
                    <input name="note" maxlength="1000" placeholder="Internal note (optional)" class="input">
                    <x-button type="submit">Approve & publish</x-button>
                </form>
            @endif
            @if (in_array($job->status, ['pending', 'approved']))
                <form method="POST" action="{{ route('admin.jobs.reject', $job) }}" class="space-y-2 rounded-2xl border surface p-4">
                    @csrf
                    <p class="font-semibold">Reject</p>
                    <textarea name="reason" required maxlength="1000" rows="2" placeholder="Reason (shown to the employer)" class="input"></textarea>
                    <x-button type="submit" variant="danger">Reject</x-button>
                </form>
            @endif
            @if (! in_array($job->status, ['closed', 'expired']))
                <form method="POST" action="{{ route('admin.jobs.status', $job) }}" class="space-y-2 rounded-2xl border surface p-4">
                    @csrf
                    <p class="font-semibold">Take down</p>
                    <select name="status" class="input"><option value="closed">Close</option><option value="expired">Expire</option></select>
                    <input name="reason" required maxlength="1000" placeholder="Reason (recorded)" class="input">
                    <x-button type="submit" variant="danger-outline">Apply</x-button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.admin>
