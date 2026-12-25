<aside class="sticky top-0 hidden h-dvh w-72 shrink-0 flex-col gap-4 overflow-y-auto py-5 xl:flex" aria-label="{{ __('ui.quickLinks') }}">
    <div class="rounded-2xl border surface p-4">
        <p class="text-[13px] font-bold">{{ __('ui.statsJobs') }}</p>
        <div class="mt-2.5 grid grid-cols-3 gap-2 text-center">
            @foreach ([[$shell['liveJobs'], 'navJobs'], [$shell['agencyCount'], 'svcLicence'], [$shell['centreCount'], 'statsCenters']] as [$value, $label])
                <div>
                    <p class="text-[16px] font-black text-brand-600 dark:text-brand-300">{{ fmt_num($value) }}</p>
                    <p class="muted text-[10.5px] font-semibold leading-tight">{{ __('ui.'.$label) }}</p>
                </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-2xl border surface p-4">
        <div class="mb-2.5 flex items-baseline justify-between">
            <p class="text-[13px] font-bold">{{ __('ui.govtHeading') }}</p>
            <a href="{{ route('services.show', 'govt') }}" class="text-[12px] font-semibold text-brand-600 dark:text-brand-300">{{ __('ui.viewAll') }}</a>
        </div>
        @forelse ($shell['upcomingGovt'] as $g)
            <a href="{{ route('services.show', 'govt') }}#govt-{{ $g->id }}" class="mb-2.5 block last:mb-0">
                <p class="line-clamp-2 text-[12.5px] font-semibold leading-snug">{{ $g->title }}</p>
                <p class="muted text-[11px]">
                    @if ($g->posts_count) {{ fmt_num($g->posts_count) }} {{ __('ui.posts') }} · @endif
                    {{ $g->daysLeft() === 0 ? __('ui.lastDay') : __('ui.daysLeft', ['count' => $g->daysLeft()]) }}
                    @if ($g->is_demo) · {{ __('ui.sample') }} @endif
                </p>
            </a>
        @empty
            <p class="muted text-[12px]">{{ __('ui.noResults') }}</p>
        @endforelse
    </div>

    <div class="rounded-2xl border surface p-4">
        <div class="mb-2.5 flex items-baseline justify-between">
            <p class="text-[13px] font-bold">{{ __('ui.licenceHeading') }}</p>
            <a href="{{ route('services.show', 'licence') }}" class="text-[12px] font-semibold text-brand-600 dark:text-brand-300">{{ __('ui.viewAll') }}</a>
        </div>
        <ul class="space-y-2.5">
            @forelse ($shell['topAgencies'] as $a)
                <li class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-cyan-500 to-blue-600 text-[12px] font-black text-white" aria-hidden="true">{{ mb_substr((string) $a->name, 0, 1) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[12.5px] font-semibold">{{ $a->name }}</span>
                        <span class="muted block truncate text-[11px]">
                            @if ($a->rating) ★ {{ number_format((float) $a->rating, 1) }} · @endif{{ $a->city }}@if ($a->is_demo) · {{ __('ui.sample') }} @endif
                        </span>
                    </span>
                </li>
            @empty
                <li class="muted text-[12px]">{{ __('ui.noResults') }}</li>
            @endforelse
        </ul>
    </div>

    <p class="muted px-2 text-[11px] leading-relaxed">{{ __('ui.safetyBody') }}</p>
</aside>
