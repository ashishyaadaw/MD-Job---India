<x-layouts.app :title="__('ui.licenceHeading')">
    <div class="animate-fade-up">
        <x-page-header :title="__('ui.licenceHeading')" :back="route('services.index')" />
        <div class="space-y-3 px-4 pb-8">
            <p class="muted text-[13px] leading-relaxed">{{ __('ui.licenceIntro') }}</p>
            <div class="flex gap-2">
                <x-chip :href="route('services.show', 'licence')" :active="! $onlyActive">{{ __('ui.allCategories') }}</x-chip>
                <x-chip :href="route('services.show', ['service' => 'licence', 'status' => 'active'])" :active="$onlyActive">{{ __('ui.statusActive') }}</x-chip>
            </div>

            @forelse ($agencies as $agency)
                <article class="rounded-2xl border surface p-4">
                    <div class="flex items-start gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-cyan-500 to-blue-600 text-[15px] font-black text-white" aria-hidden="true">{{ mb_substr((string) $agency->name, 0, 1) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[14.5px] font-bold">{{ $agency->name }}</p>
                            <p class="muted truncate text-[12px]">{{ $agency->city }}, {{ $agency->state }}@if ($agency->licensed_since) · {{ __('ui.since') }} {{ $agency->licensed_since }}@endif</p>
                        </div>
                        @if ($agency->rating)
                            <div class="flex shrink-0 items-center gap-1 rounded-full bg-amber-500/12 px-2 py-1 text-[12px] font-bold text-amber-700 dark:text-amber-300" title="{{ __('ui.rating') }}">
                                <x-icon name="star" :size="12" /> {{ number_format((float) $agency->rating, 1) }}
                            </div>
                        @endif
                    </div>

                    <p class="muted mt-2.5 break-all rounded-lg page-bg px-2.5 py-1.5 text-[11.5px] font-semibold">{{ __('ui.licenceNo') }} {{ $agency->licence_number }}</p>

                    <div class="mt-2.5 flex flex-wrap gap-1.5">
                        @switch($agency->status)
                            @case('active')<x-badge tone="success"><x-icon name="check" :size="11" :stroke="3" /> {{ __('ui.statusActive') }}</x-badge>@break
                            @case('renewal')<x-badge tone="saffron">{{ __('ui.statusRenewal') }}</x-badge>@break
                            @case('expired')<x-badge tone="danger">{{ __('ui.statusExpired') }}</x-badge>@break
                            @default<x-badge tone="danger">{{ __('ui.statusSuspended') }}</x-badge>
                        @endswitch
                        @if ($agency->placements)<x-badge tone="brand">{{ fmt_num($agency->placements) }} {{ __('ui.placements') }}</x-badge>@endif
                        <x-demo-badge :show="$agency->is_demo" />
                    </div>

                    <div class="mt-3 grid gap-2 text-[12.5px] sm:grid-cols-2">
                        @if ($agency->services)
                            <div>
                                <p class="muted text-[10.5px] font-bold uppercase tracking-wide">{{ __('ui.supportsFor') }}</p>
                                <ul class="mt-1 space-y-0.5">
                                    @foreach ($agency->services as $s)
                                        <li class="flex items-start gap-1.5"><x-icon name="check" :size="13" class="mt-0.5 shrink-0 text-brand-600 dark:text-brand-300" />{{ $s }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($agency->destinations)
                            <div>
                                <p class="muted text-[10.5px] font-bold uppercase tracking-wide">{{ __('ui.destinations') }}</p>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @foreach ($agency->destinations as $c)<span class="rounded-full page-bg px-2 py-0.5 text-[11.5px] font-medium">{{ $c }}</span>@endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    @if ($agency->last_checked_at || $agency->source_note)
                        <p class="muted mt-2 text-[11px]">
                            @if ($agency->source_note){{ __('ui.source') }}: {{ $agency->source_note }}@endif
                            @if ($agency->last_checked_at) · {{ __('ui.lastChecked') }}: {{ fmt_date($agency->last_checked_at) }}@endif
                        </p>
                    @endif

                    @if ($agency->phone)
                        <a href="{{ $agency->telHref() }}" class="mt-3 flex items-center justify-center gap-2 rounded-xl border px-4 py-2.5 text-[13px] font-semibold transition hover:border-brand-400">
                            <x-icon name="phone" :size="15" /> {{ __('ui.callAgency') }} · {{ $agency->phone }}
                        </a>
                    @endif
                </article>
            @empty
                <x-empty :title="__('ui.noResults')" class="mx-0" />
            @endforelse
            {{ $agencies->links() }}
        </div>
    </div>
</x-layouts.app>
