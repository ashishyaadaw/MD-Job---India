@php $user = auth()->user(); @endphp
<div class="fixed inset-0 z-50 lg:hidden" x-bind:class="drawer ? 'pointer-events-auto' : 'pointer-events-none'" x-bind:aria-hidden="!drawer" x-cloak>
    <div x-on:click="drawer = false" class="absolute inset-0 bg-black/45 transition-opacity duration-300" x-bind:class="drawer ? 'opacity-100' : 'opacity-0'"></div>
    <aside id="mobile-drawer" role="dialog" aria-modal="true" aria-label="{{ __('ui.menu') }}"
           x-trap.inert.noscroll="drawer"
           class="absolute inset-y-0 left-0 flex w-[86%] max-w-[330px] flex-col surface shadow-2xl transition-transform duration-300"
           x-bind:class="drawer ? 'translate-x-0' : '-translate-x-full'">
        <div class="flex items-center gap-3 bg-gradient-to-br from-brand-600 to-brand-800 px-5 pb-5 pt-6 text-white">
            <x-logo :size="44" class="rounded-2xl" />
            <div class="min-w-0 flex-1">
                <p class="truncate text-[15px] font-bold">{{ __('ui.appName') }}</p>
                <p class="truncate text-[12px] text-white/75">{{ __('ui.tagline') }}</p>
            </div>
            <button type="button" x-on:click="drawer = false" aria-label="{{ __('ui.close') }}" class="rounded-full p-1.5 text-white/80 hover:bg-white/15">
                <x-icon name="close" :size="18" />
            </button>
        </div>

        <div class="flex-1 overflow-y-auto px-3 py-4">
            <a href="{{ $user ? route('profile.show') : route('login') }}" class="mb-4 flex w-full items-center gap-3 rounded-2xl border px-3.5 py-3 text-left transition hover:border-brand-400">
                <span class="grid h-10 w-10 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-brand-700 text-[14px] font-bold text-white">
                    @if ($user) {{ $user->initial() }} @else <x-icon name="user" :size="18" /> @endif
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[14px] font-semibold">{{ $user ? $user->name : __('ui.guest') }}</span>
                    <span class="muted block truncate text-[12px]">
                        {{ $user ? ($user->isEmployer() ? __('ui.employer') : __('ui.jobSeeker')) : __('ui.browsingAsGuest') }}
                    </span>
                </span>
            </a>

            @php
                $item = 'flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-[14px] font-medium transition hover:bg-black/5 dark:hover:bg-white/10';
                $meta = 'muted rounded-full bg-black/5 px-2 py-0.5 text-[11px] font-bold dark:bg-white/10';
            @endphp
            <div class="mb-3">
                <p class="muted mb-1 px-3 text-[11px] font-bold uppercase tracking-wide">{{ __('ui.navHome') }}</p>
                <ul class="space-y-0.5">
                    <li><a class="{{ $item }}" href="{{ route('home') }}"><x-icon name="home" :size="18" class="shrink-0 muted" /><span class="flex-1">{{ __('ui.navHome') }}</span></a></li>
                    <li><a class="{{ $item }}" href="{{ route('profile.show') }}"><x-icon name="user" :size="18" class="shrink-0 muted" /><span class="flex-1">{{ __('ui.navProfile') }}</span></a></li>
                    @if ($user?->isEmployer())
                        <li><a class="{{ $item }}" href="{{ route('employer.dashboard') }}"><x-icon name="chart" :size="18" class="shrink-0 muted" /><span class="flex-1">{{ __('ui.employerDashboard') }}</span></a></li>
                    @endif
                </ul>
            </div>

            <div class="mb-3">
                <p class="muted mb-1 px-3 text-[11px] font-bold uppercase tracking-wide">{{ __('ui.navJobs') }}</p>
                <ul class="space-y-0.5">
                    @foreach (\App\Support\Nav::scopes() as $key => $scope)
                        <li><a class="{{ $item }}" href="{{ route('jobs.index', ['scope' => $key]) }}">
                            <x-icon :name="$scope['icon']" :size="18" class="shrink-0 muted" />
                            <span class="min-w-0 flex-1 truncate">{{ __('ui.'.$scope['label']) }}</span>
                            <span class="{{ $meta }}">{{ $shell['scopeCounts'][$key] ?? 0 }}</span>
                        </a></li>
                    @endforeach
                </ul>
            </div>

            <div class="mb-3">
                <p class="muted mb-1 px-3 text-[11px] font-bold uppercase tracking-wide">{{ __('ui.servicesTitle') }}</p>
                <ul class="space-y-0.5">
                    @foreach (\App\Support\Nav::services() as $key => $svc)
                        <li><a class="{{ $item }}" href="{{ route('services.show', $key) }}">
                            <x-icon :name="$svc['icon']" :size="18" class="shrink-0 muted" />
                            <span class="min-w-0 flex-1 truncate">{{ __('ui.'.$svc['label']) }}</span>
                            @if ($key === 'centres') <span class="{{ $meta }}">{{ $shell['centreCount'] }}</span> @endif
                        </a></li>
                    @endforeach
                </ul>
            </div>

            <div class="mt-4 rounded-2xl border p-3">
                <p class="muted mb-2 text-[11px] font-bold uppercase tracking-wide">{{ __('ui.language') }}</p>
                <form method="POST" action="{{ route('locale.update') }}" class="mb-3 grid grid-cols-2 gap-2">
                    @csrf
                    @foreach (['en' => 'English', 'hi' => 'हिंदी'] as $code => $label)
                        <button type="submit" name="lang" value="{{ $code }}" lang="{{ $code }}"
                                class="rounded-xl border px-3 py-2 text-[13px] font-semibold transition {{ app()->getLocale() === $code ? 'border-brand-600 bg-brand-600 text-white' : 'hover:border-brand-400' }}">{{ $label }}</button>
                    @endforeach
                </form>
                <button type="button" x-on:click="$store.theme.toggle()" class="flex w-full items-center justify-between rounded-xl border px-3 py-2 text-[13px] font-semibold">
                    <span class="flex items-center gap-2"><x-icon name="sun" :size="16" /> {{ __('ui.theme') }}</span>
                    <span class="muted" x-text="$store.theme.dark ? @js(__('ui.dark')) : @js(__('ui.light'))"></span>
                </button>
            </div>
        </div>

        <div class="border-t px-3 py-3">
            @if ($user)
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-xl border px-3 py-2.5 text-[13.5px] font-semibold text-red-600 transition hover:bg-red-500/10">{{ __('ui.signOut') }}</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="block w-full rounded-xl bg-brand-600 px-3 py-2.5 text-center text-[13.5px] font-semibold text-white transition hover:bg-brand-700">{{ __('ui.signIn') }}</a>
            @endif
        </div>
    </aside>
</div>
