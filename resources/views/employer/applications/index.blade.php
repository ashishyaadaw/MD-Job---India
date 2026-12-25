<x-layouts.app :title="__('ui.applicationsReceived')">
    <div class="animate-fade-up pb-10">
        <x-page-header :title="__('ui.applicationsReceived')" :subtitle="$job->title->get().' · '.$job->reference" :back="route('employer.dashboard')" />
        <div class="hide-scrollbar mb-3 flex gap-1.5 overflow-x-auto px-4">
            <x-chip :href="route('employer.jobs.applications', $job)" :active="! $status">{{ __('portal.all') }}</x-chip>
            @foreach (\App\Models\Application::STATUSES as $s)
                <x-chip :href="route('employer.jobs.applications', [$job, 'status' => $s])" :active="$status === $s">{{ __('ui.status_'.$s) }}</x-chip>
            @endforeach
        </div>
        <div class="space-y-2.5 px-4">
            @forelse ($applications as $a)
                <a href="{{ route('employer.applications.show', $a) }}" class="flex items-center gap-3 rounded-2xl border surface p-3.5 transition hover:border-brand-400">
                    <x-avatar :name="$a->applicant?->name" :size="40" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[14px] font-bold">{{ $a->applicant?->trashed() ? __('portal.deletedUser') : $a->applicant?->name }}</p>
                        <p class="muted truncate text-[12px]">
                            {{ $a->applicant?->seekerProfile?->headline ?: '—' }} · {{ __('ui.submittedOn', ['date' => fmt_date($a->submitted_at)]) }}
                            @if ($a->type === 'interest') · {{ __('ui.interestRecorded') }} @endif
                            @if ($a->share_cv) · CV @endif
                        </p>
                    </div>
                    <x-badge :tone="\App\Support\Tone::applicationStatus($a->status)">{{ __('ui.status_'.$a->status) }}</x-badge>
                </a>
            @empty
                <x-empty :title="__('ui.noApplications')" class="!mx-0" />
            @endforelse
            {{ $applications->links() }}
        </div>
    </div>
</x-layouts.app>
