<x-layouts.app :title="__('ui.centersHeading')">
    <div class="animate-fade-up">
        <x-page-header :title="__('ui.centersHeading')" :back="route('services.index')" />
        <div class="space-y-3 px-4 pb-8">
            <p class="muted text-[13px] leading-relaxed">{{ __('ui.svcCentersDesc') }}</p>
            @forelse ($centres as $centre)
                <article class="rounded-2xl border surface p-4">
                    <div class="flex items-start gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-500/12 text-brand-600 dark:text-brand-300"><x-icon name="building" :size="21" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[14.5px] font-bold leading-tight">{{ $centre->name }} <x-demo-badge :show="$centre->is_demo" /></p>
                            <p class="muted mt-0.5 text-[11.5px] font-semibold">{{ __('ui.centerCode') }} {{ $centre->code }}</p>
                        </div>
                    </div>
                    <div class="mt-3 space-y-1.5 text-[12.5px]">
                        <p class="flex items-start gap-1.5"><x-icon name="pin" :size="13" class="mt-0.5 shrink-0 muted" />{{ $centre->address }}, {{ $centre->city }}</p>
                        @unless ($centre->timings->isEmpty())
                            <p class="flex items-center gap-1.5"><x-icon name="clock" :size="13" class="shrink-0 muted" />{{ __('ui.timings') }}: {{ $centre->timings }}</p>
                        @endunless
                        @if ($centre->phone)
                            <a href="{{ $centre->telHref() }}" class="flex items-center gap-1.5 font-semibold text-brand-600 dark:text-brand-300"><x-icon name="phone" :size="13" class="shrink-0" />{{ $centre->phone }}</a>
                        @endif
                    </div>
                    @if ($centre->services)
                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                            @foreach ($centre->services as $s)<x-badge>{{ $s }}</x-badge>@endforeach
                        </div>
                    @endif
                    <a href="{{ route('jobs.index', ['scope' => 'centre', 'centre' => $centre->id]) }}"
                       class="mt-3 flex w-full items-center justify-between rounded-xl bg-brand-600 px-4 py-2.5 text-[13px] font-bold text-white transition hover:bg-brand-700">
                        <span>{{ __('ui.viewCenterJobs') }} · {{ $centre->open_jobs_count }} {{ __('ui.openJobs') }}</span>
                        <x-icon name="chevron-right" :size="16" />
                    </a>
                </article>
            @empty
                <x-empty :title="__('ui.noResults')" class="mx-0" />
            @endforelse
            {{ $centres->links() }}
        </div>
    </div>
</x-layouts.app>
