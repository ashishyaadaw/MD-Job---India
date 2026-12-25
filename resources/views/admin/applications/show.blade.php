<x-layouts.admin :title="'Application #'.$application->id">
    <div class="space-y-2 rounded-2xl border surface p-4 text-[13px]">
        <p>Job: <b>{{ $application->jobListing?->reference }}</b> — {{ $application->jobListing?->title->get('en') }} ({{ $application->jobListing?->employerName()->get('en') }})</p>
        <p>Applicant: {{ $application->applicant?->name }} (user #{{ $application->user_id }}, {{ $application->applicant?->status }})
            @can('users.view')<a href="{{ route('admin.users.show', $application->user_id) }}" class="font-semibold text-brand-600 dark:text-brand-300">view account</a>@endcan</p>
        <p>Type: {{ $application->type }} · Status: <b>{{ $application->status }}</b> · CV shared: {{ $application->share_cv ? 'yes' : 'no' }}</p>
        <p class="font-semibold pt-2">Timeline</p>
        @foreach ($application->history as $h)
            <p>{{ fmt_datetime($h->created_at) }} — {{ $h->from_status ? $h->from_status.' → ' : '' }}<b>{{ $h->to_status }}</b> by {{ $h->actor?->name ?? 'system' }}</p>
        @endforeach
    </div>
</x-layouts.admin>
