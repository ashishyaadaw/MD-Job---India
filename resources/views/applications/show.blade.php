@php $job = $application->jobListing; @endphp
<x-layouts.app :title="__('ui.applications')">
    <div class="animate-fade-up pb-10">
        <x-page-header :title="$job?->title->get() ?? '—'" :subtitle="$job?->employerName()" :back="route('profile.show', ['tab' => 'applications'])" />
        <div class="space-y-4 px-4">
            <div class="rounded-3xl border surface p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge :tone="\App\Support\Tone::applicationStatus($application->status)">{{ __('ui.status_'.$application->status) }}</x-badge>
                    <x-badge>{{ $application->type === 'online' ? __('ui.applyOnline') : __('ui.interestRecorded') }}</x-badge>
                    @if ($job?->is_demo)<x-demo-badge />@endif
                </div>
                <p class="muted mt-2 text-[12.5px]">{{ __('ui.submittedOn', ['date' => fmt_datetime($application->submitted_at)]) }}</p>
                <p class="mt-1 text-[12.5px]">{{ $application->share_cv ? __('portal.cvShared') : __('portal.cvNotShared') }}</p>
                @if ($application->cover_note)
                    <div class="mt-3 rounded-xl bg-black/5 px-3 py-2.5 text-[13px] dark:bg-white/5">
                        <p class="muted mb-1 text-[11px] font-bold uppercase">{{ __('ui.coverNote') }}</p>
                        <p class="whitespace-pre-line">{{ $application->cover_note }}</p>
                    </div>
                @endif
                @if ($job)
                    <x-button class="mt-3" variant="outline" :href="route('jobs.show', $job)">{{ __('portal.viewJob') }}</x-button>
                @endif
            </div>

            <section class="rounded-3xl border surface p-4">
                <h2 class="text-[15px] font-bold">{{ __('ui.statusHistory') }}</h2>
                <ol class="mt-3 space-y-2.5 border-l pl-4">
                    @foreach ($application->history as $h)
                        <li class="relative text-[13px]">
                            <span class="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full bg-brand-600"></span>
                            <span class="font-semibold">{{ __('ui.status_'.$h->to_status) }}</span>
                            <span class="muted text-[12px]">· {{ fmt_datetime($h->created_at) }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            @can('withdraw', $application)
                <form method="POST" action="{{ route('applications.withdraw', $application) }}" onsubmit="return confirm(@js(__('portal.confirmWithdraw')))">
                    @csrf
                    <x-button type="submit" variant="danger-outline" full>{{ __('ui.withdraw') }}</x-button>
                </form>
            @endcan
        </div>
    </div>
</x-layouts.app>
