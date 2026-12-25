@php $services = \App\Support\Nav::services(); @endphp
<x-layouts.app>
    <div class="animate-fade-up space-y-6 pb-6">
        @if ($slides->isNotEmpty())
            <section class="px-4 pt-3" aria-roledescription="carousel" aria-label="{{ __('ui.carouselLabel') }}"
                     x-data="carousel({{ $slides->count() }})" x-on:mouseenter="paused = true" x-on:mouseleave="paused = false"
                     x-on:focusin="paused = true" x-on:focusout="paused = false">
                <div class="relative overflow-hidden rounded-3xl" x-on:touchstart.passive="touchStart($event)" x-on:touchend="touchEnd($event)">
                    <div class="flex transition-transform duration-500 ease-out" x-bind:style="`transform: translateX(-${index * 100}%)`">
                        @foreach ($slides as $i => $slide)
                            <div class="w-full shrink-0" role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} / {{ $slides->count() }}" x-bind:aria-hidden="index !== {{ $i }}">
                                <div class="flex min-h-[178px] flex-col justify-end bg-gradient-to-br p-5 text-white {{ \App\Support\Tone::slide($slide->tone) }}">
                                    <p class="text-[19px] font-extrabold leading-tight drop-shadow-sm">{{ $slide->title }}</p>
                                    @unless ($slide->subtitle->isEmpty())
                                        <p class="mt-1.5 max-w-[85%] text-[13px] leading-snug text-white/85">{{ $slide->subtitle }}</p>
                                    @endunless
                                    <a href="{{ $slide->href() }}" x-bind:tabindex="index === {{ $i }} ? 0 : -1"
                                       class="mt-3.5 w-fit rounded-full bg-white px-4 py-2 text-[13px] font-bold text-brand-800 shadow-sm transition hover:bg-white/90 active:scale-95">{{ $slide->cta }}</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" x-on:click="go(index - 1)" aria-label="{{ __('ui.previous') }}"
                            class="absolute left-2 top-1/2 hidden -translate-y-1/2 rounded-full bg-black/25 p-1.5 text-white backdrop-blur transition hover:bg-black/40 sm:block">
                        <x-icon name="chevron-left" :size="18" />
                    </button>
                    <button type="button" x-on:click="go(index + 1)" aria-label="{{ __('ui.next') }}"
                            class="absolute right-2 top-1/2 hidden -translate-y-1/2 rounded-full bg-black/25 p-1.5 text-white backdrop-blur transition hover:bg-black/40 sm:block">
                        <x-icon name="chevron-right" :size="18" />
                    </button>
                    <div class="absolute bottom-3 right-4 flex gap-1.5">
                        @foreach ($slides as $i => $slide)
                            <button type="button" x-on:click="go({{ $i }})" aria-label="{{ $i + 1 }}"
                                    class="h-1.5 rounded-full transition-all" x-bind:class="index === {{ $i }} ? 'w-5 bg-white' : 'w-1.5 bg-white/50'"></button>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="grid grid-cols-3 gap-2 px-4">
            @foreach ([[$liveJobs, 'statsJobs'], [$agencyCount, 'svcLicence'], [$centreCount, 'statsCenters']] as [$value, $label])
                <div class="rounded-2xl border surface px-3 py-2.5 text-center">
                    <p class="text-[17px] font-black text-brand-600 dark:text-brand-300">{{ fmt_num($value) }}</p>
                    <p class="muted text-[11px] font-semibold">{{ __('ui.'.$label) }}</p>
                </div>
            @endforeach
        </section>

        @if ($nearbyCategories->isNotEmpty())
            <section>
                <x-section-title :title="__('ui.nearbyJobs')" :action="__('ui.viewAll')" :href="route('jobs.index', ['scope' => 'local'])" />
                <div class="hide-scrollbar flex gap-2 overflow-x-auto px-4 pb-1">
                    @foreach ($nearbyCategories as $cat)
                        <a href="{{ route('jobs.index', ['scope' => 'local', 'category' => $cat->key]) }}"
                           class="flex w-[74px] shrink-0 flex-col items-center gap-1.5 rounded-2xl border surface px-2 py-3 transition hover:border-brand-400">
                            <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-500/10 text-[17px]" aria-hidden="true">{{ $cat->icon }}</span>
                            <span class="text-center text-[10.5px] font-semibold leading-tight">{{ $cat->name }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <section>
            <x-section-title :title="__('ui.quickLinks')" />
            <div class="hide-scrollbar flex gap-2.5 overflow-x-auto px-4 pb-1">
                @foreach ($services as $key => $svc)
                    <a href="{{ route('services.show', $key) }}"
                       class="flex w-[132px] shrink-0 flex-col gap-2 rounded-2xl bg-gradient-to-br {{ $svc['tone'] }} p-3.5 text-left text-white shadow-sm transition active:scale-[0.98]">
                        <x-icon :name="$svc['icon']" :size="22" />
                        <span class="text-[12.5px] font-bold leading-tight">{{ __('ui.'.$svc['label']) }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section>
            <x-section-title :title="__('ui.trending')" :action="__('ui.viewAll')" :href="route('jobs.index', ['scope' => 'local'])" />
            <div class="space-y-2.5 px-4">
                @forelse ($trending as $job)
                    <x-job-card :job="$job" />
                @empty
                    <x-empty :title="__('ui.noResults')" class="mx-0" />
                @endforelse
            </div>
        </section>

        @if ($govt->isNotEmpty())
            <section>
                <x-section-title :title="__('ui.svcGovt')" :action="__('ui.viewAll')" :href="route('services.show', 'govt')" />
                <div class="hide-scrollbar flex gap-2.5 overflow-x-auto px-4 pb-1">
                    @foreach ($govt as $g)
                        <a href="{{ route('services.show', 'govt') }}#govt-{{ $g->id }}" class="w-[220px] shrink-0 rounded-2xl border surface p-3.5 text-left transition hover:border-brand-400">
                            <p class="muted text-[11px] font-bold uppercase tracking-wide">{{ $g->department }}</p>
                            <p class="mt-1 line-clamp-2 text-[13.5px] font-bold leading-tight">{{ $g->title }}</p>
                            <p class="mt-1.5 text-[12.5px] font-bold text-saffron-600 dark:text-saffron-300">
                                @if ($g->posts_count) {{ fmt_num($g->posts_count) }} {{ __('ui.posts') }} @endif
                                <x-demo-badge :show="$g->is_demo" />
                            </p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($centres->isNotEmpty())
            <section>
                <x-section-title :title="__('ui.svcCenters')" :action="__('ui.viewAll')" :href="route('services.show', 'centres')" />
                <div class="hide-scrollbar flex gap-2.5 overflow-x-auto px-4 pb-1">
                    @foreach ($centres as $c)
                        <a href="{{ route('jobs.index', ['scope' => 'centre', 'centre' => $c->id]) }}" class="w-[210px] shrink-0 rounded-2xl border surface p-3.5 text-left transition hover:border-brand-400">
                            <p class="line-clamp-2 text-[13px] font-bold leading-tight">{{ $c->name }}</p>
                            <p class="muted mt-1 text-[11.5px]">{{ $c->code }}</p>
                            <p class="mt-1.5 text-[12.5px] font-bold text-brand-600 dark:text-brand-300">{{ $c->open_jobs_count }} {{ __('ui.openJobs') }}</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="px-4">
            <x-alert tone="saffron">
                <p class="text-[13.5px] font-bold">{{ __('ui.safetyTitle') }}</p>
                <p class="muted mt-0.5">{{ __('ui.safetyBody') }}</p>
                <a href="{{ route('services.show', 'verifier') }}" class="mt-2 inline-block font-bold text-saffron-700 underline dark:text-saffron-300">{{ __('ui.verifyNow') }}</a>
            </x-alert>
        </section>

        <section class="space-y-3" id="feed">
            <div class="px-4">
                <h2 class="text-[15px] font-bold tracking-tight">{{ __('ui.feed') }}</h2>
                <p class="muted text-[12.5px]">{{ __('ui.feedSubtitle') }}</p>
            </div>
            <p class="muted mx-4 rounded-xl border border-dashed px-3.5 py-2.5 text-center text-[12px]">{{ __('ui.readOnlyFeed') }}</p>
            <div class="space-y-3 sm:px-4">
                @forelse ($posts as $post)
                    <x-post-card :post="$post" :compact="true" />
                @empty
                    <x-empty :title="__('ui.noResults')" />
                @endforelse
            </div>
            @if ($posts->hasPages())
                <nav class="flex items-center justify-between px-4" aria-label="Pagination">
                    @if ($posts->onFirstPage())
                        <span></span>
                    @else
                        <a href="{{ $posts->previousPageUrl() }}#feed" class="rounded-xl border surface px-4 py-2 text-[13px] font-semibold">{{ __('ui.previous') }}</a>
                    @endif
                    @if ($posts->hasMorePages())
                        <a href="{{ $posts->nextPageUrl() }}#feed" class="rounded-xl border surface px-4 py-2 text-[13px] font-semibold">{{ __('ui.loadMore') }}</a>
                    @endif
                </nav>
            @endif
        </section>
    </div>
</x-layouts.app>
