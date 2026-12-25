<x-layouts.app :title="__('ui.govtHeading')">
    <div class="animate-fade-up">
        <x-page-header :title="__('ui.govtHeading')" :back="route('services.index')" />
        <div class="space-y-3 px-4 pb-8">
            <p class="muted text-[13px] leading-relaxed">{{ __('ui.govtIntro') }}</p>

            <div class="flex items-center justify-between gap-3">
                <div class="flex gap-2">
                    <x-chip :href="route('services.show', 'govt')" :active="! $level">{{ __('ui.allCategories') }}</x-chip>
                    <x-chip :href="route('services.show', ['service' => 'govt', 'level' => 'central'])" :active="$level === 'central'">{{ __('ui.level_central') }}</x-chip>
                    <x-chip :href="route('services.show', ['service' => 'govt', 'level' => 'state'])" :active="$level === 'state'">{{ __('ui.level_state') }}</x-chip>
                </div>
                <p class="muted shrink-0 text-[12px] font-bold">{{ fmt_num($open->sum('posts_count')) }} {{ __('ui.posts') }}</p>
            </div>

            @if ($open->isEmpty() && $closed->isEmpty())
                <x-empty :title="__('ui.noResults')" :hint="__('ui.noResultsHint')" class="mx-0" />
            @endif

            @foreach ($open->concat($closed) as $g)
                @php $left = $g->daysLeft(); @endphp
                <article id="govt-{{ $g->id }}" class="rounded-2xl border surface p-4 {{ $left < 0 ? 'opacity-75' : '' }}">
                    <div class="flex items-start gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-saffron-500/12 text-saffron-600 dark:text-saffron-300"><x-icon name="bank" :size="21" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="muted truncate text-[11px] font-bold uppercase tracking-wide">{{ $g->department }}</p>
                            <p class="text-[14.5px] font-bold leading-tight">{{ $g->title }}</p>
                            @if ($g->notification_number)<p class="muted mt-0.5 text-[11.5px]">{{ __('ui.notification') }}: {{ $g->notification_number }}</p>@endif
                        </div>
                    </div>

                    <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 rounded-xl page-bg px-3 py-2.5 text-[12.5px]">
                        @foreach ([
                            ['posts', $g->posts_count ? fmt_num($g->posts_count) : '—', true],
                            ['ageLimit', $g->age_limit->isEmpty() ? '—' : (string) $g->age_limit, false],
                            ['qualification', $g->qualification->isEmpty() ? '—' : (string) $g->qualification, false],
                            ['fee', $g->fee->isEmpty() ? '—' : (string) $g->fee, false],
                            ['lastDate', fmt_date($g->last_date), false],
                            ['examDate', fmt_date($g->exam_date), false],
                        ] as [$label, $value, $strong])
                            <div class="min-w-0">
                                <dt class="muted text-[10.5px] font-bold uppercase tracking-wide">{{ __('ui.'.$label) }}</dt>
                                <dd class="truncate {{ $strong ? 'text-[14px] font-black text-saffron-600 dark:text-saffron-300' : 'font-semibold' }}" title="{{ $value }}">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                        <x-badge tone="saffron">{{ __('ui.level_'.$g->level) }}</x-badge>
                        <x-badge>{{ $g->state }}</x-badge>
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $left <= 10 ? 'bg-red-500/12 text-red-600 dark:text-red-300' : 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300' }}">
                            <x-icon name="clock" :size="11" />
                            {{ $left < 0 ? __('ui.closed') : ($left === 0 ? __('ui.lastDay') : __('ui.daysLeft', ['count' => $left])) }}
                        </span>
                        <x-demo-badge :show="$g->is_demo" />
                    </div>

                    <p class="muted mt-2 text-[11px]">
                        @if ($g->source_url)
                            <a href="{{ $g->source_url }}" target="_blank" rel="noopener noreferrer nofollow" class="font-semibold text-brand-600 underline dark:text-brand-300">{{ __('ui.officialNotice') }}</a>
                        @endif
                        @if ($g->last_checked_at) · {{ __('ui.lastChecked') }}: {{ fmt_date($g->last_checked_at) }}@endif
                    </p>
                </article>
            @endforeach
        </div>
    </div>
</x-layouts.app>
